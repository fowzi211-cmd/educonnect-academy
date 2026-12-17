<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrolment extends Model
{
    use BelongsToCenter;

    protected static function booted(): void
    {
        // A student who enrols in a center's course is a member of that center, so its administrator can reach them.
        static::created(function (self $enrolment) {
            $centerId = Course::withoutGlobalScopes()->whereKey($enrolment->course_id)->value('center_id');

            if ($centerId) {
                \Illuminate\Support\Facades\DB::table('center_user')->insertOrIgnore([
                    'center_id' => $centerId, 'user_id' => $enrolment->user_id, 'is_admin' => false, 'is_lecturer' => false,
                    'joined_via' => 'enrolment', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'user_id', 'course_id', 'status', 'source', 'granted_by', 'enrolled_at', 'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
