<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SalesReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'customer_id' => 'nullable|integer',
        ]);

        $period = $request->get('period', 'today');
        $type = $request->get('type', 'all');
        $tab = $request->get('tab', 'memo');
        $customerId = $request->get('customer_id');

        [$from, $to, $prevFrom, $prevTo] = $this->range($period, $request);

        $base = Sale::query()
            ->whereBetween('sale_date', [$from, $to])
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId));

        $filtered = (clone $base)->when(
            in_array($type, ['paid', 'partial', 'due'], true),
            fn ($q) => $q->where('status', $type)
        );

        $summary = (clone $filtered)->selectRaw('
            COUNT(*) as count,
            COALESCE(SUM(net_amount), 0) as net,
            COALESCE(SUM(discount_amount), 0) as discount,
            COALESCE(SUM(paid_amount), 0) as paid,
            COALESCE(SUM(due_amount), 0) as due
        ')->first();

        // আগের সমান সময়ের বিক্রি (একই কাস্টমার ও ধরন)
        $previous = (float) Sale::query()
            ->whereBetween('sale_date', [$prevFrom, $prevTo])
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
            ->when(in_array($type, ['paid', 'partial', 'due'], true), fn ($q) => $q->where('status', $type))
            ->sum('net_amount');

        $change = $previous > 0 ? (($summary->net - $previous) / $previous) * 100 : null;

        // আদায়ের হিসাবে "ধরন" ফিল্টার প্রযোজ্য নয়
        $paidAtSale = (float) (clone $base)->sum('initial_paid_amount');
        $duePayments = (float) CustomerPayment::query()
            ->whereBetween('payment_date', [$from, $to])
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
            ->sum('amount');

        if ($tab === 'customer') {
            $rows = (clone $filtered)
                ->selectRaw('customer_id, COUNT(*) as count, SUM(net_amount) as net, SUM(paid_amount) as paid, SUM(due_amount) as due')
                ->with('customer')
                ->groupBy('customer_id')
                ->orderByDesc('net');
        } else {
            $rows = (clone $filtered)
                ->with('customer')
                ->orderByDesc('sale_date')
                ->orderByDesc('id');
        }

        $rows = $rows->paginate(20)->withQueryString();

        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone', 'current_due']);
        $selectedCustomer = $customerId ? $customers->firstWhere('id', (int) $customerId) : null;

        return view('admin.pos.sales_report', compact(
            'period', 'type', 'tab', 'from', 'to', 'summary', 'change',
            'paidAtSale', 'duePayments', 'rows', 'customers', 'selectedCustomer'
        ));
    }

    /** [শুরু, শেষ, আগের শুরু, আগের শেষ] */
    private function range(string $period, Request $request): array
    {
        $now = Carbon::now('Asia/Dhaka');
        $start = $now->copy()->startOfDay();
        $end = $now->copy()->endOfDay();

        switch ($period) {
            case 'yesterday':
                $start->subDay();
                $end->subDay();
                break;
            case 'week': // সপ্তাহ শুরু শনিবার
                $start = $now->copy()->startOfWeek(Carbon::SATURDAY);
                return [$start, $end, $start->copy()->subWeek(), $end->copy()->subWeek()];
            case 'month':
                $start = $now->copy()->startOfMonth();
                return [$start, $end, $start->copy()->subMonthNoOverflow(), $end->copy()->subMonthNoOverflow()];
            case 'last_month':
                $start = $now->copy()->startOfMonth()->subMonthNoOverflow();
                $end = $start->copy()->endOfMonth();
                $prev = $start->copy()->subMonthNoOverflow();
                return [$start, $end, $prev, $prev->copy()->endOfMonth()];
            case 'year':
                $start = $now->copy()->startOfYear();
                return [$start, $end, $start->copy()->subYear(), $end->copy()->subYear()];
            case 'custom':
                $start = Carbon::parse($request->get('from') ?: $now->toDateString())->startOfDay();
                $end = Carbon::parse($request->get('to') ?: $now->toDateString())->endOfDay();
                if ($start->gt($end)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }
                break;
        }

        $days = (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;

        return [$start, $end, $start->copy()->subDays($days), $end->copy()->subDays($days)];
    }
}