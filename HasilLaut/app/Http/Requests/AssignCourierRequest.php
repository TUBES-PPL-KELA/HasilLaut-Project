<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AssignCourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kurir_detail_id' => ['required', 'integer', 'exists:kurir_detail,id_kurir_detail'],
        ];
    }

    public function messages(): array
    {
        return [
            'kurir_detail_id.required' => 'Silakan pilih kurir internal yang tersedia terlebih dahulu.',
            'kurir_detail_id.integer'  => 'Format data kurir tidak valid.',
            'kurir_detail_id.exists'   => 'Kurir internal yang dipilih tidak ditemukan.',
        ];
    }

    /**
     * Pertahankan flash session 'error_popup' agar pesan popup UI & test tetap sesuai.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            back()
                ->withErrors($validator)
                ->withInput()
                ->with('error_popup', $validator->errors()->first())
        );
    }
}