<?php

namespace App\Services;

use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function recordInitial(ProductVariant $variant, int $quantity, ?User $user = null): ?InventoryMovement
    {
        if ($quantity < 1) {
            return null;
        }

        return $this->apply(
            $variant,
            $quantity,
            InventoryMovement::TYPE_INITIAL,
            'Opening stock',
            $user,
            null,
        );
    }

    public function adjust(
        ProductVariant $variant,
        int $quantityChange,
        string $type,
        ?string $note = null,
        ?User $user = null,
        ?string $reference = null,
    ): InventoryMovement {
        if ($quantityChange === 0) {
            throw ValidationException::withMessages([
                'quantity_change' => 'Enter a positive or negative stock change.',
            ]);
        }

        if (! array_key_exists($type, InventoryMovement::adjustmentTypes())) {
            throw ValidationException::withMessages([
                'type' => 'Choose a valid adjustment reason.',
            ]);
        }

        return $this->apply($variant, $quantityChange, $type, $note, $user, $reference);
    }

    private function apply(
        ProductVariant $variant,
        int $quantityChange,
        string $type,
        ?string $note,
        ?User $user,
        ?string $reference,
    ): InventoryMovement {
        return DB::transaction(function () use ($variant, $quantityChange, $type, $note, $user, $reference) {
            $lockedVariant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->getKey());
            $before = (int) $lockedVariant->stock_quantity;
            $after = $before + $quantityChange;

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity_change' => 'This adjustment would reduce stock below zero.',
                ]);
            }

            $lockedVariant->update(['stock_quantity' => $after]);

            $movement = InventoryMovement::create([
                'variant_id' => $lockedVariant->id,
                'user_id' => $user?->id ?? auth()->id(),
                'type' => $type,
                'quantity_change' => $quantityChange,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference' => $reference,
                'note' => $note,
            ]);

            $this->auditLogger->log(
                'inventory.adjusted',
                $lockedVariant,
                ['stock_quantity' => $before],
                [
                    'stock_quantity' => $after,
                    'quantity_change' => $quantityChange,
                    'type' => $type,
                    'note' => $note,
                ],
                $user,
            );

            return $movement;
        });
    }
}
