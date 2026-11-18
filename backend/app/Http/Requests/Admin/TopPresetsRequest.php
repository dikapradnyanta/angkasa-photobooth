<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi parameter untuk GET /api/admin/dashboard/top-presets — AB-19.
 *
 * Parameter:
 *   period : month | week | year  (opsional, default: month)
 *   limit  : integer 1–20         (opsional, default: 4)
 */
class TopPresetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', 'string', 'in:week,month,year'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'period.in' => 'Period harus salah satu dari: week, month, year.',
            'limit.integer' => 'Limit harus berupa angka.',
            'limit.min' => 'Limit minimal 1.',
            'limit.max' => 'Limit maksimal 20.',
        ];
    }
}
