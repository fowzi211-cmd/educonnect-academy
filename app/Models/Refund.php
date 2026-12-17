<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use BelongsToCenter;

    protected $fillable = [
        'transaction_id', 'amount', 'reason', 'status', 'processed_by',
        'ends_access_immediately', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'ends_access_immediately' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /** Scoped through the transaction's course. */
    public function constrainToCenter(\Illuminate\Database\Eloquent\Builder $builder, int $centerId): void
    {
        $builder->whereIn($this->qualifyColumn('transaction_id'), Transaction::withoutGlobalScopes()
            ->whereIn('course_id', Course::withoutGlobalScopes()->where('center_id', $centerId)->select('id'))
            ->select('id'));
    }
}
