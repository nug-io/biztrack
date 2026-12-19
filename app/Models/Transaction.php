<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'date', 'type', 'category', 'item_name', 'cost_price', 'selling_price', 'amount'])]
class Transaction extends Model
{
    use HasFactory;

    public const TYPE_SALE = 'sale';

    public const TYPE_STOCK_PURCHASE = 'stock_purchase';

    public const TYPE_OPERATIONAL = 'operational';

    public const TYPE_OTHER = 'other';

    public const CATEGORY_LABELS = [
        self::TYPE_SALE => 'Penjualan',
        self::TYPE_STOCK_PURCHASE => 'Beli stok barang',
        self::TYPE_OPERATIONAL => 'Operasional',
        self::TYPE_OTHER => 'Lain-lain',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'cost_price' => 'integer',
            'selling_price' => 'integer',
            'amount' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeInMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->whereYear('date', $year)->whereMonth('date', $month);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function isSale(): bool
    {
        return $this->type === self::TYPE_SALE;
    }

    public function label(): string
    {
        return self::CATEGORY_LABELS[$this->category] ?? $this->category;
    }
}