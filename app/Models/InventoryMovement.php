<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryMovement extends Model
{
    use HasFactory;

    public const TYPE_INITIAL = 'initial';

    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_RETURN = 'return';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_DAMAGE = 'damage';

    public const TYPE_SALE = 'sale';

    public const TYPE_CANCELLATION = 'cancellation';

    public static function adjustmentTypes(): array
    {
        return [
            self::TYPE_PURCHASE => 'Stock received',
            self::TYPE_RETURN => 'Customer return',
            self::TYPE_ADJUSTMENT => 'Manual correction',
            self::TYPE_DAMAGE => 'Damage / shrinkage',
        ];
    }

    public static function types(): array
    {
        return [
            ...self::adjustmentTypes(),
            self::TYPE_INITIAL => 'Opening stock',
            self::TYPE_SALE => 'Order sale',
            self::TYPE_CANCELLATION => 'Order cancellation',
        ];
    }

    protected $fillable = [
        'variant_id',
        'user_id',
        'type',
        'quantity_change',
        'quantity_before',
        'quantity_after',
        'reference',
        'note',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
