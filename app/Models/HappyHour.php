<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class HappyHour extends Promotion
{
    protected $table = 'promotions';

    protected static function booted(): void
    {
        static::addGlobalScope('happy_hour', fn (Builder $q) => $q->where('kind', 'happy_hour'));
        static::creating(function ($p) {
            $p->kind = 'happy_hour';
        });
    }
}
