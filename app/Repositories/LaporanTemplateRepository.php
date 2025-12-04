<?php

namespace App\Repositories;

use App\Models\LaporanTemplate;
use App\Traits\RepositoryTrait;
use Illuminate\Support\Facades\DB;

class LaporanTemplateRepository
{
    use RepositoryTrait;
    
    protected $model;
    private $kategoris = [];
    private $columns = [];
    
    public function __construct(LaporanTemplate $model)
    {
        $this->model = $model;
        $this->with = [
            'kategoris',
            'columns.atributs',
            'created_by_user',
            'updated_by_user',
        ];
    }
    
    public function customCreateEdit($data, $item = null)
    {
        // Data untuk form
        $data['tipe_column_options'] = [
            'text' => 'Text',
            'number' => 'Number',
            'decimal' => 'Decimal',
            'date' => 'Date',
            'file' => 'File',
            'image' => 'Image (Foto)',
            'textarea' => 'Textarea',
        ];
        
        $data['format_number_options'] = [
            'number' => 'Number Biasa',
            'currency' => 'Currency (IDR/RP)',
        ];
        
        // Jika edit, load kategoris dan columns
        if ($item) {
            $data['kategoris'] = $item->kategoris;
            $data['columns'] = $item->columns->map(function ($column) {
                $columnData = $column->toArray();
                $columnData['atributs'] = $column->atributs->pluck('value', 'key')->toArray();
                return $columnData;
            });
        }
        
        return $data;
    }
    
    public function customDataCreateUpdate($data, $record = null)
    {
        // Pisahkan kategoris dan columns dari data utama
        $this->kategoris = $data['kategoris'] ?? [];
        $this->columns = $data['columns'] ?? [];
        
        // Hapus dari data utama
        unset($data['kategoris']);
        unset($data['columns']);
        
        return $data;
    }
    
    public function callbackAfterStoreOrUpdate($model, $data, $method = 'store', $record_sebelumnya = null)
    {
        DB::beginTransaction();
        try {
            // Handle kategoris
            if (!empty($this->kategoris)) {
                if ($method === 'update') {
                    // Collect IDs dari request yang sudah ada (bukan baru)
                    $requestKategoriIds = collect($this->kategoris)
                        ->filter(fn($k) => isset($k['id']) && $k['id'])
                        ->pluck('id')
                        ->toArray();
                    
                    // Hapus kategoris yang tidak ada di request DAN tidak memiliki data
                    $model->kategoris()
                        ->whereNotIn('id', $requestKategoriIds)
                        ->whereDoesntHave('laporan_datas')
                        ->delete();
                    
                    foreach ($this->kategoris as $kategori) {
                        if (isset($kategori['id']) && $kategori['id']) {
                            // Update existing kategori
                            $model->kategoris()->where('id', $kategori['id'])->update([
                                'nama_kategori' => $kategori['nama_kategori'],
                                'urutan' => $kategori['urutan'] ?? 0,
                                'deskripsi' => $kategori['deskripsi'] ?? null,
                            ]);
                        } else {
                            // Create new kategori
                            $model->kategoris()->create([
                                'nama_kategori' => $kategori['nama_kategori'],
                                'urutan' => $kategori['urutan'] ?? 0,
                                'deskripsi' => $kategori['deskripsi'] ?? null,
                            ]);
                        }
                    }
                } else {
                    // Store: create all
                    foreach ($this->kategoris as $kategori) {
                        $model->kategoris()->create([
                            'nama_kategori' => $kategori['nama_kategori'],
                            'urutan' => $kategori['urutan'] ?? 0,
                            'deskripsi' => $kategori['deskripsi'] ?? null,
                        ]);
                    }
                }
            }
            
            // Handle columns
            if (!empty($this->columns)) {
                if ($method === 'update') {
                    // Collect IDs dari request yang sudah ada (bukan baru)
                    $requestColumnIds = collect($this->columns)
                        ->filter(fn($c) => isset($c['id']) && $c['id'])
                        ->pluck('id')
                        ->toArray();
                    
                    // Hapus columns yang tidak ada di request
                    $columnsToDelete = $model->columns()->whereNotIn('id', $requestColumnIds)->get();
                    foreach ($columnsToDelete as $col) {
                        $col->atributs()->delete();
                        $col->delete();
                    }
                    
                    foreach ($this->columns as $column) {
                        $atributs = $column['atributs'] ?? [];
                        unset($column['atributs']);
                        
                        if (isset($column['id']) && $column['id']) {
                            // Update existing column
                            $columnModel = $model->columns()->where('id', $column['id'])->first();
                            if ($columnModel) {
                                $columnModel->update([
                                    'nama_column' => $column['nama_column'],
                                    'label_column' => $column['label_column'],
                                    'tipe_column' => $column['tipe_column'],
                                    'format_number' => $column['format_number'] ?? 'number',
                                    'urutan' => $column['urutan'] ?? 0,
                                    'is_required' => $column['is_required'] ?? false,
                                    'is_visible' => $column['is_visible'] ?? true,
                                    'deskripsi' => $column['deskripsi'] ?? null,
                                ]);
                                
                                // Update atributs: hapus lama, create baru
                                $columnModel->atributs()->delete();
                                if (!empty($atributs) && is_array($atributs)) {
                                    foreach ($atributs as $key => $value) {
                                        if ($value !== null && $value !== '') {
                                            $columnModel->atributs()->create([
                                                'key' => $key,
                                                'value' => $value,
                                            ]);
                                        }
                                    }
                                }
                            }
                        } else {
                            // Create new column
                            $columnModel = $model->columns()->create([
                                'nama_column' => $column['nama_column'],
                                'label_column' => $column['label_column'],
                                'tipe_column' => $column['tipe_column'],
                                'format_number' => $column['format_number'] ?? 'number',
                                'urutan' => $column['urutan'] ?? 0,
                                'is_required' => $column['is_required'] ?? false,
                                'is_visible' => $column['is_visible'] ?? true,
                                'deskripsi' => $column['deskripsi'] ?? null,
                            ]);
                            
                            // Handle atributs
                            if (!empty($atributs) && is_array($atributs)) {
                                foreach ($atributs as $key => $value) {
                                    if ($value !== null && $value !== '') {
                                        $columnModel->atributs()->create([
                                            'key' => $key,
                                            'value' => $value,
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                } else {
                    // Store: create all
                    foreach ($this->columns as $column) {
                        $atributs = $column['atributs'] ?? [];
                        unset($column['atributs']);
                        
                        $columnModel = $model->columns()->create([
                            'nama_column' => $column['nama_column'],
                            'label_column' => $column['label_column'],
                            'tipe_column' => $column['tipe_column'],
                            'format_number' => $column['format_number'] ?? 'number',
                            'urutan' => $column['urutan'] ?? 0,
                            'is_required' => $column['is_required'] ?? false,
                            'is_visible' => $column['is_visible'] ?? true,
                            'deskripsi' => $column['deskripsi'] ?? null,
                        ]);
                        
                        // Handle atributs
                        if (!empty($atributs) && is_array($atributs)) {
                            foreach ($atributs as $key => $value) {
                                if ($value !== null && $value !== '') {
                                    $columnModel->atributs()->create([
                                        'key' => $key,
                                        'value' => $value,
                                    ]);
                                }
                            }
                        }
                    }
                }
            }
            
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
        
        return $model;
    }
    
    public function customIndex($data)
    {
        $query = $this->model->withCount(['kategoris', 'columns']);
        
        // Search
        if (request('search')) {
            $search = request('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%');
            });
        }
        
        // Sort
        if (request('sort')) {
            $order = request('order', 'asc');
            $query->orderBy(request('sort'), $order);
        } else {
            $query->orderBy('created_at', 'desc');
        }
        
        // Pagination
        $perPage = request('per_page', 10);
        $page = request('page', 0);
        
        if ($perPage == -1) {
            $templates = $query->get();
            $total = $templates->count();
            $currentPage = 1;
        } else {
            $templates = $query->skip($page * $perPage)->take($perPage)->get();
            $total = $this->model->count();
            $currentPage = $page + 1;
        }
        
        // Format data untuk response
        $formattedTemplates = $templates->map(function ($template) {
            return [
                'id' => $template->id,
                'title' => $template->title,
                'tanggal_mulai' => $template->tanggal_mulai,
                'tanggal_selesai' => $template->tanggal_selesai,
                'deskripsi' => $template->deskripsi,
                'kategoris_count' => $template->kategoris_count,
                'columns_count' => $template->columns_count,
                'created_at' => $template->created_at,
                'updated_at' => $template->updated_at,
            ];
        });
        
        $data['templates'] = $formattedTemplates;
        $data['meta'] = [
            'total' => $total,
            'current_page' => $currentPage,
            'per_page' => $perPage == -1 ? $total : $perPage,
            'search' => request('search', ''),
            'sort' => request('sort', ''),
            'order' => request('order', 'asc'),
        ];
        
        return $data;
    }
}

