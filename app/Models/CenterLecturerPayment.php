<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A payment a center made to one of its lecturers. */
class CenterLecturerPayment extends Model
{
    protected $fillable = ['center_id', 'user_id', 'amount', 'currency', 'paid_on', 'note', 'recorded_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_on' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}