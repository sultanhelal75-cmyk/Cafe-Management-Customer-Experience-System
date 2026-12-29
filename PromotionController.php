<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromotionRequest;
use App\Models\Coupon;
use App\Models\HappyHour;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionController extends Controller
{
    public function index()
    {
        return view('admin.promotions.index', ['promotions' => Promotion::orderByDesc('starts_at')->get()]);
    }

    public function create(Request $r)
    {
        return view('admin.promotions.form', ['promotion' => new Promotion(['kind' => $r->query('kind') === 'happy_hour' ? 'happy_hour' : 'coupon', 'is_enabled' => true, 'minimum_spend' => '0.00'])]);
    }

    public function edit(Promotion $promotion)
    {
        return view('admin.promotions.form', compact('promotion'));
    }

    public function store(PromotionRequest $r)
    {
        $class = $r->input('kind') === 'coupon' ? Coupon::class : HappyHour::class;
        $class::create($r->validated());

        return redirect()->route('admin.promotions.index')->with('status', 'Promotion created. Happy hours apply automatically inside their time window.');
    }

    public function update(PromotionRequest $r, Promotion $promotion)
    {
        DB::transaction(function () use ($r, $promotion) {
            $p = Promotion::lockForUpdate()->findOrFail($promotion->id);
            if ($p->kind === 'coupon' && $r->integer('usage_limit') < $p->times_used) {
                throw ValidationException::withMessages(['usage_limit' => 'The usage limit cannot be below the number already reserved/used.']);
            }$p->update($r->validated());
        });

        return redirect()->route('admin.promotions.index')->with('status', 'Promotion updated.');
    }
}
