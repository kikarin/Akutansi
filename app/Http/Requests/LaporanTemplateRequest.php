<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LaporanTemplateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => 'required|string|max:200',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'deskripsi' => 'nullable|string',
            
            // Validasi kategoris
            'kategoris' => 'required|array|min:1',
            'kategoris.*.nama_kategori' => 'required|string|max:100',
            'kategoris.*.urutan' => 'required|integer|min:0',
            'kategoris.*.deskripsi' => 'nullable|string',
            
            // Validasi columns
            'columns' => 'required|array|min:1',
            'columns.*.nama_column' => 'required|string|max:100',
            'columns.*.label_column' => 'required|string|max:100',
            'columns.*.tipe_column' => 'required|in:text,number,decimal,date,file,textarea,image',
            'columns.*.format_number' => 'nullable|in:number,currency',
            'columns.*.urutan' => 'required|integer|min:0',
            'columns.*.is_required' => 'boolean',
            'columns.*.is_visible' => 'boolean',
            'columns.*.deskripsi' => 'nullable|string',
            
            // Validasi atributs (optional) - associative array dengan key-value pairs
            'columns.*.atributs' => 'nullable|array',
            // Atributs adalah associative array, jadi tidak perlu validate setiap item
            // Hanya pastikan itu adalah array jika ada
        ];
        
        if ($this->isMethod('patch') || $this->isMethod('put')) {
            $rules['id'] = 'required|integer|exists:laporan_templates,id';
        }
        
        return $rules;
    }
}

