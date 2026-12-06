<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasUuidIdentifier
{
    public static function bootHasUuidIdentifier(): void
    {
        static::creating(function (Model $model): void {
            if (empty($model->getAttribute('uuid'))) {
                $model->setAttribute('uuid', (string) Str::uuid());
            }
        });
    }

    /**
     * Use UUID as the default route key when generating URLs with route().
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Resolve route bindings by UUID (primary) with safe fallback to integer ID if numeric.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if ($field !== null) {
            return $this->where($field, $value)->first();
        }

        $strVal = (string) $value;
        if (Str::isUuid($strVal)) {
            return $this->where('uuid', $strVal)->first();
        }

        if (ctype_digit($strVal)) {
            return $this->where('id', (int) $strVal)->first();
        }

        return null;
    }
}

