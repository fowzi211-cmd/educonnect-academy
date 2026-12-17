<?php

namespace App\Models\Concerns;

use App\Models\Course;
use App\Models\Scopes\CenterScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * For models that belong to a training center. By default through their course
 * (a course_id column); models with their own center_id or another path override
 * constrainToCenter().
 */
trait BelongsToCenter
{
    public static function bootBelongsToCenter(): void
    {
        static::addGlobalScope(new CenterScope);
    }

    public function constrainToCenter(Builder $builder, int $centerId): void
    {
        $builder->whereIn($this->qualifyColumn('course_id'), Course::withoutGlobalScopes()->where('center_id', $centerId)->select('id'));
    }
}
