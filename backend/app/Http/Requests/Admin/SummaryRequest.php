<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi parameter untuk GET /api/admin/dashboard/summary — AB-17.
 *
 * Parameter opsional:
 *   date     : YYYY-MM-DD  — tanggal referensi (default: hari ini)
 *   kiosk_id : string      — filter per kiosk (opsional)
 */
class SummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi ditangani middleware auth:sanctum + role.admin
    }

    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
            'kiosk_id' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ];
    }
}
