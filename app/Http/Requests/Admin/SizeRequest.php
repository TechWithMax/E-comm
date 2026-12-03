<?php

namespace App\Http\Requests\Admin;

use App\Models\Size;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('categories.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper((string) $this->input('code')),
            'sort_order' => $this->input('sort_order', 0),
        ]);
    }

    public function rules(): array
    {
        /** @var Size|null $size */
        $size = $this->route('size');

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('sizes', 'name')->ignore($size)],
            'code' => ['required', 'string', 'max:20', Rule::unique('sizes', 'code')->ignore($size)],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
        ];
    }
}
