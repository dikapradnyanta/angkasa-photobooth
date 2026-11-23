<?php

namespace App\Http\Requests\Admin;

use App\Models\Asset;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', Rule::in(Asset::TYPES)],
            'layout' => ['nullable', 'string', Rule::in(Asset::FRAME_LAYOUTS)],
            'file' => ['required', 'file', 'max:10240', 'mimetypes:image/png,image/jpeg,image/webp,image/gif,image/svg+xml'],
            'thumbnail' => ['nullable', 'file', 'max:5120', 'mimetypes:image/png,image/jpeg,image/webp'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'meta' => ['nullable', 'array'],
            'bounding_box' => ['nullable', 'array'],
            'bounding_box.x' => ['nullable', 'numeric'],
            'bounding_box.y' => ['nullable', 'numeric'],
            'bounding_box.width' => ['nullable', 'numeric', 'min:0'],
            'bounding_box.height' => ['nullable', 'numeric', 'min:0'],
            'bounding_box.rotation' => ['nullable', 'numeric'],
            'bounding_box.scale' => ['nullable', 'numeric', 'min:0'],
            'folder' => ['nullable', 'string', 'max:120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('type') && is_string($this->type)) {
            $this->merge(['type' => strtoupper($this->type)]);
        }

        foreach (['tags', 'meta', 'bounding_box'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $this->merge([$field => $decoded]);
                }
            }
        }
    }
}
