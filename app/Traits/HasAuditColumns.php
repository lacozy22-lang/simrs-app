<?php

namespace App\Traits;

use Illuminate\Support\Facades\Auth;

/**
 * Automatically stamps created_by and updated_by with the authenticated
 * user's ID on every save. Tables that use this trait must have both columns.
 *
 * WHY: Medical records require an audit trail. Rather than repeating
 * Auth::id() in every controller, we centralise it here so no save ever
 * slips through without a creator stamp.
 */
trait HasAuditColumns
{
    public static function bootHasAuditColumns(): void
    {
        static::creating(function ($model) {
            if (Auth::check()) {
                $model->created_by ??= Auth::id();
                $model->updated_by = Auth::id();
            }
        });

        static::updating(function ($model) {
            if (Auth::check()) {
                $model->updated_by = Auth::id();
            }
        });
    }
}