<?php

namespace App\Http\Controllers;

use App\Models\DailyClosing;
use App\Models\SalesReport;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        $request->mergeIfMissing(['from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()]);
        $dates = $request->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $report = new SalesReport($dates['from'], $dates['to']);

        return view('reports.sales', $dates + [
            'totals' => $report->calculateRevenue(), 'methods' => $report->byMethod(),
            'days' => $report->byDay(), 'products' => $report->rankProducts(), 'categories' => $report->rankCategories(),
        ]);
    }

    public function closings()
    {
        return view('reports.closings', ['closings' => DailyClosing::with('user')->withCount('orders')->orderByDesc('date')->paginate(15)]);
    }

    public function close(Request $request)
    {
        $cash = ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/D'];
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'opening_cash' => $cash, 'counted_cash' => $cash, 'confirm' => ['accepted']]);
        unset($data['confirm']);
        DailyClosing::reconcileCash($data, $request->user());

        return redirect()->route('closings')->with('status', 'Cash reconciliation saved. Review the difference below.');
    }
}
