<?php

namespace App\Http\Requests\Admin;

use App\Models\InventoryMovement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('inventory.manage');
    }

    public function rules(): array
    {
        return [
            'quantity_change' => ['required', 'integer', 'not_in:0', 'min:-1000000', 'max:1000000'],
            'type' => ['required', Rule::in(array_keys(InventoryMovement::adjustmentTypes()))],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['required', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('type') === InventoryMovement::TYPE_DAMAGE && (int) $this->input('quantity_change') > 0) {
                $validator->errors()->add('quantity_change', 'Damage and shrinkage must reduce stock.');
            }
        });
    }
}
