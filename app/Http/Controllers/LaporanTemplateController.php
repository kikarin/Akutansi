<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporanTemplateRequest;
use App\Models\LaporanData;
use App\Models\LaporanUangMasuk;
use App\Repositories\LaporanTemplateRepository;
use App\Traits\BaseTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class LaporanTemplateController extends Controller implements HasMiddleware
{
    use BaseTrait;
    
    private $repository;
    private $request;
    
    private $routeName = 'laporan-templates'; // Route name untuk redirect (plural)
    
    public function __construct(LaporanTemplateRepository $repository, Request $request)
    {
        $this->repository = $repository;
        $this->request = LaporanTemplateRequest::createFromBase($request);
        $this->initialize();
        $this->commonData['kode_first_menu'] = 'LAPORAN-KEUANGAN';
        $this->commonData['kode_second_menu'] = $this->kode_menu;
        // $this->route tetap 'laporan-template' (singular) untuk path Inertia
        // $this->routeName = 'laporan-templates' (plural) untuk route name redirect
    }
    
    /**
     * Override redirectWithSuccess untuk menggunakan route name yang benar
     */
    private function redirectWithSuccess(string $messageKey)
    {
        return redirect()->route($this->routeName . '.index')
            ->with('success', trans("message.{$messageKey}"));
    }
    
    public static function middleware(): array
    {
        $className = class_basename(__CLASS__);
        $permission = str_replace('Controller', '', $className);
        $permission = trim(implode(' ', preg_split('/(?=[A-Z])/', $permission)));
        
        return [
            new Middleware("can:$permission Add", only: ['create', 'store']),
            new Middleware("can:$permission Detail", only: ['show']),
            new Middleware("can:$permission Edit", only: ['edit', 'update']),
            new Middleware("can:$permission Delete", only: ['destroy', 'destroy_selected']),
            // Tabel dapat diakses oleh user dengan permission "Tabel" atau "View Tabel"
            // Check dilakukan di dalam method tabel()
        ];
    }
    
    /**
     * API endpoint untuk Index page
     */
    public function apiIndex()
    {
        $data = $this->repository->customIndex([]);
        return response()->json([
            'data' => $data['templates'],
            'meta' => $data['meta'],
        ]);
    }
    
    /**
     * Tampilkan tabel laporan sesuai template (seperti di gambar)
     */
    public function tabel($id)
    {
        // Check permission: user harus punya "Tabel" atau "View Tabel"
        if (!checkPermission("{$this->permission_main} Tabel") && !checkPermission("{$this->permission_main} View Tabel")) {
            abort(403, 'Unauthorized action.');
        }
        
        $template = $this->repository->getById($id);
        
        // Hanya tampilkan data yang sudah approved atau null (data yang dibuat langsung admin tanpa pengajuan)
        // Data dengan status pending atau rejected tidak ditampilkan di tabel
        $laporanDatas = LaporanData::with([
            'laporan_kategori',
            'created_by_user:id,name',
            'approved_by_user:id,name',
            'rejected_by_user:id,name'
        ])
            ->where('laporan_template_id', $id)
            ->where(function($query) {
                $query->whereNull('status')
                      ->orWhere('status', 'approved');
            })
            ->get();
        
        // Sort di PHP untuk menghindari MySQL sort buffer issue
        $laporanDatas = $laporanDatas->sortBy([
            ['tanggal_transaksi', 'asc'],
            ['laporan_kategori_id', 'asc'],
        ])->values();
        
        // Group by kategori
        $groupedByKategori = $laporanDatas->groupBy('laporan_kategori_id');
        
        // Ambil data uang masuk (hanya yang sudah approved atau null)
        $uangMasukDatas = LaporanUangMasuk::with([
            'created_by_user:id,name',
            'approved_by_user:id,name',
            'rejected_by_user:id,name'
        ])
            ->where('laporan_template_id', $id)
            ->where(function($query) {
                $query->whereNull('status')
                      ->orWhere('status', 'approved');
            })
            ->orderBy('tanggal_transaksi')
            ->get();
        
        $data = $this->buildViewData([
            'template' => $template,
            'laporan_datas' => $laporanDatas,
            'grouped_by_kategori' => $groupedByKategori,
            'uang_masuk_datas' => $uangMasukDatas,
        ]);
        
        return inertia("modules/{$this->route}/Tabel", $data);
    }
    
    /**
     * Save bulk data laporan
     */
    public function saveData(Request $request, $id)
    {
        // Check permission: hanya user dengan "Tabel" yang bisa edit
        if (!checkPermission("{$this->permission_main} Tabel")) {
            abort(403, 'Unauthorized action.');
        }
        
        $request->validate([
            'data' => 'required|array',
            'data.*.laporan_kategori_id' => 'required|exists:laporan_kategoris,id',
            'data.*.tanggal_transaksi' => 'required|date',
            'data.*.data_json' => 'required|array',
        ]);
        
        try {
            DB::beginTransaction();
            
            foreach ($request->data as $dataItem) {
                // Pastikan tanggal_transaksi ada dan valid
                $tanggalTransaksi = $dataItem['tanggal_transaksi'] ?? null;
                if (!$tanggalTransaksi || $tanggalTransaksi === '') {
                    $tanggalTransaksi = now()->format('Y-m-d');
                }
                
                $dataToSave = [
                    'laporan_template_id' => $id,
                    'laporan_kategori_id' => $dataItem['laporan_kategori_id'],
                    'tanggal_transaksi' => $tanggalTransaksi,
                    'data_json' => $dataItem['data_json'] ?? [],
                ];
                
                if (isset($dataItem['id']) && $dataItem['id']) {
                    // Update existing
                    $laporanData = LaporanData::findOrFail($dataItem['id']);
                    $laporanData->update($dataToSave);
                } else {
                    // Create new
                    LaporanData::create($dataToSave);
                }
            }
            
            DB::commit();
            
            return redirect()->back()->with('success', 'Data berhasil disimpan');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Gagal menyimpan data: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Save bulk data uang masuk
     */
    public function saveUangMasuk(Request $request, $id)
    {
        // Check permission: hanya user dengan "Tabel" yang bisa edit uang masuk
        if (!checkPermission("{$this->permission_main} Tabel")) {
            abort(403, 'Unauthorized action.');
        }
        
        $request->validate([
            'data' => 'required|array',
            'data.*.tanggal_transaksi' => 'required|date',
        ]);
        
        try {
            DB::beginTransaction();
            
            foreach ($request->data as $dataItem) {
                $tanggalTransaksi = $dataItem['tanggal_transaksi'] ?? null;
                if (!$tanggalTransaksi || $tanggalTransaksi === '') {
                    $tanggalTransaksi = now()->format('Y-m-d');
                }
                
                $dataToSave = [
                    'laporan_template_id' => $id,
                    'tanggal_transaksi' => $tanggalTransaksi,
                    'keterangan' => $dataItem['keterangan'] ?? '',
                    'jumlah' => $dataItem['jumlah'] ?? 0,
                    'foto' => $dataItem['foto'] ?? null,
                ];
                
                if (isset($dataItem['id']) && $dataItem['id']) {
                    $uangMasuk = LaporanUangMasuk::findOrFail($dataItem['id']);
                    $uangMasuk->update($dataToSave);
                } else {
                    LaporanUangMasuk::create($dataToSave);
                }
            }
            
            DB::commit();
            
            return redirect()->back()->with('success', 'Data uang masuk berhasil disimpan');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Gagal menyimpan data: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Delete data uang masuk
     */
    public function deleteUangMasuk($templateId, $uangMasukId)
    {
        // Check permission: hanya user dengan "Tabel" yang bisa delete uang masuk
        if (!checkPermission("{$this->permission_main} Tabel")) {
            abort(403, 'Unauthorized action.');
        }
        
        try {
            $uangMasuk = LaporanUangMasuk::findOrFail($uangMasukId);
            
            if ($uangMasuk->laporan_template_id != $templateId) {
                return redirect()->back()->withErrors(['error' => 'Data tidak ditemukan']);
            }
            
            $uangMasuk->delete();
            
            return redirect()->back()->with('success', 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menghapus data: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Delete data laporan
     */
    public function deleteData($templateId, $dataId)
    {
        // Check permission: hanya user dengan "Tabel" yang bisa delete data
        if (!checkPermission("{$this->permission_main} Tabel")) {
            abort(403, 'Unauthorized action.');
        }
        
        try {
            $laporanData = LaporanData::findOrFail($dataId);
            
            // Verify it belongs to the template
            if ($laporanData->laporan_template_id != $templateId) {
                return redirect()->back()->withErrors(['error' => 'Data tidak ditemukan']);
            }
            
            $laporanData->delete();
            
            return redirect()->back()->with('success', 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menghapus data: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Bulk delete data laporan
     */
    public function bulkDeleteData(Request $request, $templateId)
    {
        // Check permission: hanya user dengan "Tabel" yang bisa delete data
        if (!checkPermission("{$this->permission_main} Tabel")) {
            abort(403, 'Unauthorized action.');
        }
        
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer',
        ]);
        
        try {
            DB::beginTransaction();
            
            $laporanDatas = LaporanData::whereIn('id', $request->ids)
                ->where('laporan_template_id', $templateId)
                ->get();
            
            if ($laporanDatas->count() !== count($request->ids)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Beberapa data tidak ditemukan atau tidak sesuai dengan template.',
                ], 422);
            }
            
            $deletedCount = LaporanData::whereIn('id', $request->ids)
                ->where('laporan_template_id', $templateId)
                ->delete();
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} data berhasil dihapus.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Bulk delete data uang masuk
     */
    public function bulkDeleteUangMasuk(Request $request, $templateId)
    {
        // Check permission: hanya user dengan "Tabel" yang bisa delete uang masuk
        if (!checkPermission("{$this->permission_main} Tabel")) {
            abort(403, 'Unauthorized action.');
        }
        
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer',
        ]);
        
        try {
            DB::beginTransaction();
            
            $uangMasukDatas = LaporanUangMasuk::whereIn('id', $request->ids)
                ->where('laporan_template_id', $templateId)
                ->get();
            
            if ($uangMasukDatas->count() !== count($request->ids)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Beberapa data tidak ditemukan atau tidak sesuai dengan template.',
                ], 422);
            }
            
            $deletedCount = LaporanUangMasuk::whereIn('id', $request->ids)
                ->where('laporan_template_id', $templateId)
                ->delete();
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} data berhasil dihapus.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    /**
     * Submit pengajuan data laporan oleh user
     */
    public function submitData(Request $request, $id)
    {
        // Check permission: user harus punya "Input Uang"
        if (!checkPermission("{$this->permission_main} Input Uang")) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'data' => 'required|array',
            'data.*.laporan_kategori_id' => 'required|exists:laporan_kategoris,id',
            'data.*.tanggal_transaksi' => 'required|date',
            'data.*.data_json' => 'required|array',
        ]);

        try {
            DB::beginTransaction();
            
            foreach ($request->data as $dataItem) {
                $tanggalTransaksi = $dataItem['tanggal_transaksi'] ?? null;
                if (!$tanggalTransaksi || $tanggalTransaksi === '') {
                    $tanggalTransaksi = now()->format('Y-m-d');
                }
                
                $dataToSave = [
                    'laporan_template_id' => $id,
                    'laporan_kategori_id' => $dataItem['laporan_kategori_id'],
                    'tanggal_transaksi' => $tanggalTransaksi,
                    'data_json' => $dataItem['data_json'] ?? [],
                    'status' => 'pending',
                    'submitted_at' => now(),
                ];
                
                if (isset($dataItem['id']) && $dataItem['id']) {
                    $laporanData = LaporanData::findOrFail($dataItem['id']);
                    $laporanData->update($dataToSave);
                } else {
                    LaporanData::create($dataToSave);
                }
            }
            
            DB::commit();
            
            return redirect()->back()->with('success', 'Pengajuan data berhasil dikirim');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Gagal mengirim pengajuan: ' . $e->getMessage()]);
        }
    }

    /**
     * Submit pengajuan uang masuk oleh user
     */
    public function submitUangMasuk(Request $request, $id)
    {
        // Check permission: user harus punya "Input Uang"
        if (!checkPermission("{$this->permission_main} Input Uang")) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'data' => 'required|array',
            'data.*.tanggal_transaksi' => 'required|date',
            'data.*.keterangan' => 'nullable|string',
            'data.*.jumlah' => 'required|numeric|min:0',
            'data.*.foto' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();
            
            foreach ($request->data as $dataItem) {
                $tanggalTransaksi = $dataItem['tanggal_transaksi'] ?? null;
                if (!$tanggalTransaksi || $tanggalTransaksi === '') {
                    $tanggalTransaksi = now()->format('Y-m-d');
                }
                
                $dataToSave = [
                    'laporan_template_id' => $id,
                    'tanggal_transaksi' => $tanggalTransaksi,
                    'keterangan' => $dataItem['keterangan'] ?? '',
                    'jumlah' => $dataItem['jumlah'] ?? 0,
                    'foto' => $dataItem['foto'] ?? null,
                    'status' => 'pending',
                    'submitted_at' => now(),
                ];
                
                if (isset($dataItem['id']) && $dataItem['id']) {
                    $uangMasuk = LaporanUangMasuk::findOrFail($dataItem['id']);
                    $uangMasuk->update($dataToSave);
                } else {
                    LaporanUangMasuk::create($dataToSave);
                }
            }
            
            DB::commit();
            
            return redirect()->back()->with('success', 'Pengajuan uang masuk berhasil dikirim');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => 'Gagal mengirim pengajuan: ' . $e->getMessage()]);
        }
    }

    /**
     * Approve pengajuan data laporan oleh admin
     */
    public function approveData($templateId, $dataId)
    {
        // Check permission: admin harus punya "Approve"
        if (!checkPermission("{$this->permission_main} Approve")) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $laporanData = LaporanData::findOrFail($dataId);
            
            if ($laporanData->laporan_template_id != $templateId) {
                return redirect()->back()->withErrors(['error' => 'Data tidak ditemukan']);
            }
            
            if ($laporanData->status !== 'pending') {
                return redirect()->back()->withErrors(['error' => 'Data sudah diproses sebelumnya']);
            }
            
            $laporanData->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            
            return redirect()->back()->with('success', 'Pengajuan berhasil disetujui');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menyetujui: ' . $e->getMessage()]);
        }
    }

    /**
     * Bulk approve pengajuan data laporan oleh admin
     */
    public function bulkApproveData(Request $request, $templateId)
    {
        // Check permission: admin harus punya "Approve"
        if (!checkPermission("{$this->permission_main} Approve")) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer|exists:laporan_datas,id',
        ]);

        try {
            $laporanDatas = LaporanData::whereIn('id', $request->ids)
                ->where('laporan_template_id', $templateId)
                ->where('status', 'pending')
                ->get();

            if ($laporanDatas->isEmpty()) {
                return redirect()->back()->withErrors(['error' => 'Tidak ada data pending yang dapat disetujui']);
            }

            $count = 0;
            foreach ($laporanDatas as $laporanData) {
                $laporanData->update([
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);
                $count++;
            }
            
            return redirect()->back()->with('success', "{$count} pengajuan berhasil disetujui");
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menyetujui: ' . $e->getMessage()]);
        }
    }

    /**
     * Bulk reject pengajuan data laporan oleh admin
     */
    public function bulkRejectData(Request $request, $templateId)
    {
        // Check permission: admin harus punya "Reject"
        if (!checkPermission("{$this->permission_main} Reject")) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer|exists:laporan_datas,id',
            'rejection_reason' => 'required|string|max:500',
        ]);

        try {
            $laporanDatas = LaporanData::whereIn('id', $request->ids)
                ->where('laporan_template_id', $templateId)
                ->where('status', 'pending')
                ->get();

            if ($laporanDatas->isEmpty()) {
                return redirect()->back()->withErrors(['error' => 'Tidak ada data pending yang dapat ditolak']);
            }

            $count = 0;
            foreach ($laporanDatas as $laporanData) {
                $laporanData->update([
                    'status' => 'rejected',
                    'rejected_by' => auth()->id(),
                    'rejected_at' => now(),
                    'rejection_reason' => $request->rejection_reason,
                ]);
                $count++;
            }
            
            return redirect()->back()->with('success', "{$count} pengajuan ditolak");
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menolak: ' . $e->getMessage()]);
        }
    }

    /**
     * Reject pengajuan data laporan oleh admin
     */
    public function rejectData(Request $request, $templateId, $dataId)
    {
        // Check permission: admin harus punya "Reject"
        if (!checkPermission("{$this->permission_main} Reject")) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        try {
            $laporanData = LaporanData::findOrFail($dataId);
            
            if ($laporanData->laporan_template_id != $templateId) {
                return redirect()->back()->withErrors(['error' => 'Data tidak ditemukan']);
            }
            
            if ($laporanData->status !== 'pending') {
                return redirect()->back()->withErrors(['error' => 'Data sudah diproses sebelumnya']);
            }
            
            $laporanData->update([
                'status' => 'rejected',
                'rejected_by' => auth()->id(),
                'rejected_at' => now(),
                'rejection_reason' => $request->rejection_reason,
            ]);
            
            return redirect()->back()->with('success', 'Pengajuan ditolak');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menolak: ' . $e->getMessage()]);
        }
    }

    /**
     * Approve pengajuan uang masuk oleh admin
     */
    public function approveUangMasuk($templateId, $uangMasukId)
    {
        // Check permission: admin harus punya "Approve"
        if (!checkPermission("{$this->permission_main} Approve")) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $uangMasuk = LaporanUangMasuk::findOrFail($uangMasukId);
            
            if ($uangMasuk->laporan_template_id != $templateId) {
                return redirect()->back()->withErrors(['error' => 'Data tidak ditemukan']);
            }
            
            if ($uangMasuk->status !== 'pending') {
                return redirect()->back()->withErrors(['error' => 'Data sudah diproses sebelumnya']);
            }
            
            $uangMasuk->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
            
            return redirect()->back()->with('success', 'Pengajuan berhasil disetujui');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menyetujui: ' . $e->getMessage()]);
        }
    }

    /**
     * Reject pengajuan uang masuk oleh admin
     */
    public function rejectUangMasuk(Request $request, $templateId, $uangMasukId)
    {
        // Check permission: admin harus punya "Reject"
        if (!checkPermission("{$this->permission_main} Reject")) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        try {
            $uangMasuk = LaporanUangMasuk::findOrFail($uangMasukId);
            
            if ($uangMasuk->laporan_template_id != $templateId) {
                return redirect()->back()->withErrors(['error' => 'Data tidak ditemukan']);
            }
            
            if ($uangMasuk->status !== 'pending') {
                return redirect()->back()->withErrors(['error' => 'Data sudah diproses sebelumnya']);
            }
            
            $uangMasuk->update([
                'status' => 'rejected',
                'rejected_by' => auth()->id(),
                'rejected_at' => now(),
                'rejection_reason' => $request->rejection_reason,
            ]);
            
            return redirect()->back()->with('success', 'Pengajuan ditolak');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Gagal menolak: ' . $e->getMessage()]);
        }
    }

    /**
     * Form pengajuan untuk users (create)
     */
    public function pengajuan($id)
    {
        // Check permission: user harus punya "Input Uang"
        if (!checkPermission("{$this->permission_main} Input Uang")) {
            abort(403, 'Unauthorized action.');
        }

        $template = $this->repository->getById($id);
        
        $data = $this->buildViewData([
            'template' => $template,
        ]);
        
        return inertia("modules/{$this->route}/Pengajuan", $data);
    }

    /**
     * Halaman persetujuan pengajuan untuk admin
     */
    public function approval($id)
    {
        if (!checkPermission("{$this->permission_main} Approve") && !checkPermission("{$this->permission_main} Reject")) {
            abort(403, 'Unauthorized action.');
        }
    
        $template = $this->repository->getById($id);
        
        // Ambil hanya data pending tanpa ORDER BY di DB (sort di PHP untuk menghindari MySQL sort buffer issue)
        $laporanDatas = LaporanData::with(['laporan_kategori', 'created_by_user'])
            ->where('laporan_template_id', $id)
            ->where('status', 'pending')
            ->whereNotNull('submitted_at')
            ->get();
        
        // Sort di PHP untuk menghindari MySQL sort buffer issue
        $laporanDatas = $laporanDatas->sortBy('submitted_at')->values();
        
        $data = $this->buildViewData([
            'template' => $template,
            'laporan_datas' => $laporanDatas,
        ]);
    
        return inertia("modules/{$this->route}/Approval", $data);
    }

    /**
     * Rekap pengajuan - menampilkan semua pengajuan dengan nama user
     */
    public function rekap($id)
    {
        if (!checkPermission("{$this->permission_main} Rekap")) {
            abort(403, 'Unauthorized action.');
        }
    
        $template = $this->repository->getById($id);
    
        $query = LaporanData::with(['laporan_kategori', 'created_by_user', 'approved_by_user', 'rejected_by_user'])
            ->where('laporan_template_id', $id)
            ->whereNotNull('submitted_at');
    
        if (!checkPermission("{$this->permission_main} Rekap")) {
            $query->where('created_by', auth()->id());
        }
    
        // Ambil data tanpa ORDER BY di DB (sort di PHP untuk menghindari MySQL sort buffer issue)
        $laporanDatas = $query->get();
        
        // Sort di PHP untuk menghindari MySQL sort buffer issue
        $laporanDatas = $laporanDatas->sortByDesc('submitted_at')->values();
        
        $data = $this->buildViewData([
            'template' => $template,
            'laporan_datas' => $laporanDatas,
        ]);
    
        return inertia("modules/{$this->route}/Rekap", $data);
    }
    /**
     * Override destroy method untuk handle JSON response dan route name yang benar
     */
    public function destroy($id)
    {
        try {
            $this->repository->customProperty(__FUNCTION__, ['id' => $id]);
            $model = $this->repository->delete($id);
            $callback = $this->repository->callbackAfterDelete($model, $id);
            
            if (!($callback instanceof Model)) {
                return $callback;
            }
            
            // Return JSON response untuk AJAX request
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data berhasil dihapus.',
                ]);
            }
            
            return redirect()->route($this->routeName . '.index')
                ->with('success', 'Data berhasil dihapus.');
                
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan.',
                ], 404);
            }
            return redirect()->route($this->routeName . '.index')
                ->with('error', 'Data tidak ditemukan.');
        } catch (\Exception $e) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus data: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->route($this->routeName . '.index')
                ->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }
    
    /**
     * Override destroy_selected method untuk handle JSON response dan route name yang benar
     */
    public function destroy_selected(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'required|integer',
            ]);

            $model = $this->repository->delete_selected($request->ids);
            $callback = $this->repository->callbackAfterDeleteSelected($model, $request->ids);
            
            if (!($callback instanceof Model)) {
                return $callback;
            }

            // Always return JSON response untuk destroy_selected
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus.',
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: ' . implode(', ', $e->errors()['ids'] ?? []),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage(),
            ], 500);
        }
    }
}

