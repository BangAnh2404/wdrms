<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Contract;
use App\Models\InventoryItem;
use App\Models\MaintenanceTask;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\ReturnRecord;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->startOfDay();
        $revenueTypes = ['rental', 'fee'];

        $stats = [
            'revenue_month' => (int) Payment::where('status', 'success')->whereIn('type', $revenueTypes)->whereBetween('paid_at', [now()->startOfMonth(), now()])->sum('amount'),
            'revenue_today' => (int) Payment::where('status', 'success')->whereIn('type', $revenueTypes)->whereDate('paid_at', $today)->sum('amount'),
            'pending_bookings' => Booking::where('status', 'pending')->count(),
            'active_contracts' => Contract::where('status', 'active')->count(),
            'overdue' => Contract::where('status', 'active')->whereDate('end_date', '<', $today)->whereDoesntHave('returnRecord')->count(),
            'available_items' => InventoryItem::where('status', 'available')->count(),
            'total_items' => InventoryItem::where('status', '!=', 'retired')->count(),
            'maintenance_open' => MaintenanceTask::whereIn('status', ['pending', 'in_progress'])->count(),
            'refunds_pending' => Refund::where('status', 'pending')->count(),
            'fees_pending' => ReturnRecord::where('fee_status', 'pending')->count(),
        ];

        // Doanh thu 6 tháng gần nhất
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $chart = [
            'labels' => $months->map(fn ($m) => 'T' . $m->format('m/Y'))->all(),
            'revenue' => $months->map(fn ($m) => (int) Payment::where('status', 'success')->whereIn('type', $revenueTypes)
                ->whereBetween('paid_at', [$m->copy(), $m->copy()->endOfMonth()])->sum('amount'))->all(),
            'bookings' => $months->map(fn ($m) => Booking::whereBetween('created_at', [$m->copy(), $m->copy()->endOfMonth()])->count())->all(),
        ];
        $itemStatus = InventoryItem::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        $upcomingHandovers = Contract::with('customer')->whereIn('status', ['active', 'pending_confirmation'])->whereDoesntHave('handovers')
            ->whereBetween('start_date', [$today, $today->copy()->addDays(7)])->orderBy('start_date')->take(6)->get();
        $upcomingReturns = Contract::with('customer')->where('status', 'active')->whereHas('handovers')->whereDoesntHave('returnRecord')
            ->whereDate('end_date', '<=', $today->copy()->addDays(3))->orderBy('end_date')->take(6)->get();
        $latestBookings = Booking::with('customer')->latest()->take(6)->get();

        return view('admin.dashboard', compact('stats', 'chart', 'itemStatus', 'upcomingHandovers', 'upcomingReturns', 'latestBookings'));
    }
}
