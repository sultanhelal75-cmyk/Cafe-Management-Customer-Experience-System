<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $guarded = ['id'];

    public function restocks()
    {
        return $this->hasMany(RestockRecord::class);
    }

    public function updateDetails(array $data): void
    {
        $this->update($data);
    }
}
