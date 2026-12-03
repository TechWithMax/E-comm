<?php

namespace App\Support;

use Illuminate\Support\Str;

trait GeneratesUniqueSlug
{
    protected static function bootGeneratesUniqueSlug(): void
    {
        static::saving(function (self $model): void {
            $source = $model->slugSource ?? 'name';

            if (blank($model->slug)) {
                $model->slug = Str::slug((string) $model->{$source});
            }

            $base = Str::slug((string) $model->slug);
            $slug = $base !== '' ? $base : 'item';
            $suffix = 2;

            while ($model->slugExists($slug)) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            $model->slug = $slug;
        });
    }

    protected function slugExists(string $slug): bool
    {
        $query = method_exists($this, 'trashed') ? static::withTrashed() : static::query();

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        return $query->where('slug', $slug)->exists();
    }
}
