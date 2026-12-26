<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public static function generate(Order $order): self
    {
        abort_unless($order->payment_status === 'paid', 404);

        return self::firstOrCreate(['order_id' => $order->id], ['number' => 'R-'.$order->number, 'issued_at' => $order->paid_at]);
    }
}
