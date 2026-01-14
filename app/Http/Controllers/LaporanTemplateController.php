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
        
        // Ambil semua data laporan untuk template ini tanpa sorting di database
        // Sorting dilakukan di PHP untuk menghindari MySQL sort buffer memory issue
        $laporanDatas = LaporanData::with(['laporan_kategori'])
            ->where('laporan_template_id', $id)
            ->get();
        
        // Sort di PHP untuk menghindari MySQL sort buffer issue
        $laporanDatas = $laporanDatas->sortBy([
            ['tanggal_transaksi', 'asc'],
            ['laporan_kategori_id', 'asc'],
        ])->values();
        
        // Group by kategori
        $groupedByKategori = $laporanDatas->groupBy('laporan_kategori_id');
        
        // Ambil data uang masuk
        $uangMasukDatas = LaporanUangMasuk::where('laporan_template_id', $id)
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

