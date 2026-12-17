<?php

namespace App\Models\Scopes;

use App\Support\CenterContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits a model to the center the signed-in person works in. Does nothing for
 * everyone who is not limited to a center. The model decides what "belongs to a
 * center" means by implementing constrainToCenter().
 */
class CenterScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $centerId = CenterContext::restrictedId();

        if ($centerId !== null) {
            $model->constrainToCenter($builder, $centerId);
        }
    }
}
