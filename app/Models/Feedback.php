<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Feedback extends Model
{
    protected $guarded = ['id'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    protected $table = 'feedback';

    public static function submit(Order $given, User $user, array $data): void
    {
        DB::transaction(function () use ($given, $user, $data) {
            $order = Order::where('customer_id', $user->id)->lockForUpdate()->findOrFail($given->id);
            if ($order->status !== 'completed' || $order->feedback()->exists()) {
                throw ValidationException::withMessages(['rating' => 'You can review each completed order once.']);
            }
            $order->feedback()->create(['user_id' => $user->id, 'rating' => $data['rating'], 'comment' => $data['comment'] ?? null]);
        });
    }
}
