<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A payment a center made to the mother center under their agreement. */
class CenterSettlement extends Model
{
    protected $fillable = ['center_id', 'amount', 'currency', 'paid_on', 'note', 'recorded_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date'];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class);
    }
}