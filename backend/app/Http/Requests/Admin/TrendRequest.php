<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * FormRequest untuk validasi parameter endpoint tren dashboard — AB-18.
 *
 * GET /api/admin/dashboard/trend
 *
 * Parameter:
 *   - granularity : string (wajib) — daily | weekly | monthly
 *   - date_from   : string (opsional) — format YYYY-MM-DD, default 30 hari lalu
 *   - date_to     : string (opsional) — format YYYY-MM-DD, default hari ini
 *   - kiosk_id    : string (opsional) — filter per kiosk
 */
class TrendRequest extends FormRequest
{
    /**
     * Admin sudah lolos middleware auth:sanctum + role.admin, selalu authorized.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'granularity' => ['required', 'string', 'in:daily,weekly,monthly'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'kiosk_id' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'granularity.required' => 'Parameter granularity wajib diisi (daily, weekly, atau monthly).',
            'granularity.in' => 'Granularity harus salah satu dari: daily, weekly, monthly.',
            'date_from.date_format' => 'Format date_from harus YYYY-MM-DD.',
            'date_to.date_format' => 'Format date_to harus YYYY-MM-DD.',
            'date_to.after_or_equal' => 'date_to tidak boleh sebelum date_from.',
        ];
    }
}
