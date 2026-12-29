<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Combo extends MenuItem
{
    protected $table = 'menu_items';

    protected static function booted(): void
    {
        static::addGlobalScope('combo', fn (Builder $q) => $q->where('kind', 'combo'));
        static::creating(function ($item) {
            $item->kind = 'combo';
        });
    }
}
