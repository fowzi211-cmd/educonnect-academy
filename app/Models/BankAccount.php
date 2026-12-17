<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    use BelongsToCenter;

    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->center_id ??= \App\Support\CenterContext::restrictedId() ?: Center::MOTHER_ID;
        });
    }

    protected $fillable = [
        'center_id',
        'bank_name', 'account_name', 'account_number', 'iban', 'swift_code',
        'currency', 'is_active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function constrainToCenter(\Illuminate\Database\Eloquent\Builder $builder, int $centerId): void
    {
        $builder->where($this->qualifyColumn('center_id'), $centerId);
    }
}
