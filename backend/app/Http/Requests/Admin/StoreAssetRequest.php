<?php

namespace App\Http\Requests\Admin;

use App\Models\Asset;
use Closure;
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
            'meta.canvas' => ['nullable', 'array'],
            'meta.canvas.layout' => ['nullable', 'string', Rule::in(['strip_2x6', 'full_4r'])],
            'meta.canvas.orientation' => ['nullable', 'string', Rule::in(['portrait', 'landscape'])],
            'meta.canvas.width' => ['nullable', 'integer', 'min:1'],
            'meta.canvas.height' => ['nullable', 'integer', 'min:1'],
            'meta.canvas.duplicate' => ['nullable', 'boolean'],
            'meta.canvas.mirror' => ['nullable', 'boolean'],
            'meta.canvas.frame_layer' => ['nullable', 'string', Rule::in(['background', 'foreground'])],
            'meta.canvas.padding.top' => ['nullable', 'numeric', 'min:0', 'max:0.5'],
            'meta.canvas.padding.right' => ['nullable', 'numeric', 'min:0', 'max:0.5'],
            'meta.canvas.padding.bottom' => ['nullable', 'numeric', 'min:0', 'max:0.5'],
            'meta.canvas.padding.left' => ['nullable', 'numeric', 'min:0', 'max:0.5'],
            'meta.slots' => ['nullable', 'array', 'max:20'],
            'meta.slots.*' => ['array', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_array($value)) {
                    return;
                }
                $x = $value['x'] ?? null;
                $y = $value['y'] ?? null;
                $w = $value['w'] ?? null;
                $h = $value['h'] ?? null;
                if (is_numeric($x) && is_numeric($w) && ((float) $x + (float) $w) > 1.0001) {
                    $fail("The {$attribute}.x plus w must not exceed 1.");
                }
                if (is_numeric($y) && is_numeric($h) && ((float) $y + (float) $h) > 1.0001) {
                    $fail("The {$attribute}.y plus h must not exceed 1.");
                }
            }],
            'meta.slots.*.x' => ['required_with:meta.slots', 'numeric', 'min:0', 'max:1'],
            'meta.slots.*.y' => ['required_with:meta.slots', 'numeric', 'min:0', 'max:1'],
            'meta.slots.*.w' => ['required_with:meta.slots', 'numeric', 'min:0.01', 'max:1'],
            'meta.slots.*.h' => ['required_with:meta.slots', 'numeric', 'min:0.01', 'max:1'],
            'meta.slots.*.anchor' => ['nullable', 'string', Rule::in(['top', 'bottom'])],
            'meta.slots.*.rotation' => ['nullable', 'numeric', 'min:-360', 'max:360'],
            'meta.slots.*.shape' => ['nullable', 'string', Rule::in(['rect', 'rounded', 'circle', 'oval'])],
            'meta.slots.*.fit' => ['nullable', 'string', Rule::in(['cover', 'contain'])],
            'meta.slots.*.background' => ['nullable', 'string', Rule::in(['transparent', 'white', 'black', 'sample_edge'])],
            'meta.slots.*.focal_point' => ['nullable', 'array'],
            'meta.slots.*.focal_point.x' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'meta.slots.*.focal_point.y' => ['nullable', 'numeric', 'min:0', 'max:1'],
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
