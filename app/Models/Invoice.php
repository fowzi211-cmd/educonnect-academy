<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToCenter;

    public const STATUS_PAID = 'paid';

    public const STATUS_VOID = 'void';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = [
        'invoice_number', 'user_id', 'transaction_id', 'subtotal', 'discount_amount',
        'tax_amount', 'total', 'currency', 'status', 'issued_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public static function nextInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $count = static::whereYear('created_at', $year)->count() + 1;

        return sprintf('INV-%s-%05d', $year, $count);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /** Scoped through the transaction's course. */
    public function constrainToCenter(\Illuminate\Database\Eloquent\Builder $builder, int $centerId): void
    {
        $builder->whereIn($this->qualifyColumn('transaction_id'), Transaction::withoutGlobalScopes()
            ->whereIn('course_id', Course::withoutGlobalScopes()->where('center_id', $centerId)->select('id'))
            ->select('id'));
    }
}
