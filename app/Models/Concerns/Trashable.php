<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Carbon;

trait Trashable
{
    /**
     * Boot the Trashable trait for a model.
     */
    public static function bootTrashable(): void
    {
        static::addGlobalScope('not_trashed', new class implements Scope
        {
            public function apply(Builder $builder, Model $model): void
            {
                $builder->whereNull($model->qualifyColumn('deleted_at'));
            }
        });
    }

    /**
     * Scope a query to include trashed records.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithTrashed(Builder $query): Builder
    {
        return $query->withoutGlobalScope('not_trashed');
    }

    /**
     * Scope a query to only trashed records.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOnlyTrashed(Builder $query): Builder
    {
        return $query->withoutGlobalScope('not_trashed')
            ->whereNotNull($this->qualifyColumn('deleted_at'));
    }

    public function isTrashed(): bool
    {
        return $this->getAttribute('deleted_at') !== null;
    }

    public function trashedAt(): ?Carbon
    {
        $value = $this->getAttribute('deleted_at');

        if ($value === null) {
            return null;
        }

        return $value instanceof Carbon ? $value : Carbon::parse($value);
    }
}
