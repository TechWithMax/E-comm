<?php

namespace App\Http\Requests\Admin;

use App\Models\Colour;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ColourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('categories.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => filled($this->input('slug')) ? $this->input('slug') : null,
            'sort_order' => $this->input('sort_order', 0),
        ]);
    }

    public function rules(): array
    {
        /** @var Colour|null $colour */
        $colour = $this->route('colour');

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('colours', 'name')->ignore($colour)],
            'slug' => [
                'nullable',
                'string',
                'max:60',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('colours', 'slug')->ignore($colour),
            ],
            'hex_code' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sort_order' => ['integer', 'min:0', 'max:9999'],
        ];
    }
}
