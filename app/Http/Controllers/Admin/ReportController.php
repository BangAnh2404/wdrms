<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Category;
use App\Models\Contract;
use App\Models\ContractItem;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Báo cáo & thống kê (FR-063 → FR-067, UC-010).
 * Quy tắc doanh thu: tổng các khoản thu thành công loại "tiền thuê" + "phí phát sinh" theo ngày thu;
 * tiền cọc không tính là doanh thu; hoàn tiền điều chỉnh được trừ ra.
 */
class ReportController extends Controller
{
    private function range(Request $request): array
    {
        $from = $request->from ? Carbon::parse($request->from)->startOfDay() : now()->subMonths(5)->startOfMonth();
        $to = $request->to ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        $group = in_array($request->group, ['day', 'month', 'year'], true) ? $request->group : 'month';

        return [$from, $to, $group];
    }

    private function data(Request $request): array
    {
        [$from, $to, $group] = $this->range($request);
        $format = ['day' => 'd/m/Y', 'month' => 'm/Y', 'year' => 'Y'][$group];

        $payments = Payment::where('status', 'success')->whereIn('type', ['rental', 'fee'])->whereBetween('paid_at', [$from, $to])->get(['amount', 'paid_at', 'type']);
        $adjustRefunds = Refund::where('status', 'approved')->where('type', 'adjust')->whereBetween('approved_at', [$from, $to])->get(['amount', 'approved_at']);

        // Chuỗi thời gian đầy đủ
        $period = [];
        $cursor = $from->copy()->{'startOf' . ucfirst($group)}();
        while ($cursor->lte($to) && count($period) < 400) {
            $period[$cursor->format($format)] = ['rental' => 0, 'fee' => 0];
            $cursor->{'add' . ucfirst($group)}();
        }
        foreach ($payments as $p) {
            $key = $p->paid_at->format($format);
            if (isset($period[$key])) {
                $period[$key][$p->type] += $p->amount;
            }
        }
        foreach ($adjustRefunds as $r) {
            $key = $r->approved_at->format($format);
            if (isset($period[$key])) {
                $period[$key]['rental'] -= $r->amount;
            }
        }

        $contractItems = ContractItem::with('product.category')
            ->whereHas('contract', fn ($q) => $q->whereIn('status', ['active', 'completed'])->whereBetween('confirmed_at', [$from, $to]))->get();
        $byProduct = $contractItems->groupBy('product_id')->map(fn ($g) => [
            'name' => $g->first()->product_name, 'code' => $g->first()->product?->code, 'count' => $g->count(), 'revenue' => $g->sum('line_total'),
        ])->sortByDesc('revenue')->values();
        $byCategory = $contractItems->groupBy(fn ($i) => $i->product?->category?->name ?? 'Khác')
            ->map(fn ($g, $name) => ['name' => $name, 'count' => $g->count(), 'revenue' => $g->sum('line_total')])->sortByDesc('revenue')->values();

        $bookingsInRange = Booking::whereBetween('created_at', [$from, $to]);
        $bookingStats = [
            'total' => (clone $bookingsInRange)->count(),
            'confirmed' => (clone $bookingsInRange)->whereIn('status', ['confirmed', 'contracted', 'completed'])->count(),
            'active' => Contract::where('status', 'active')->count(),
            'completed' => (clone $bookingsInRange)->where('status', 'completed')->count(),
            'cancelled' => (clone $bookingsInRange)->where('status', 'cancelled')->count(),
            'overdue' => Contract::where('status', 'active')->whereDate('end_date', '<', now())->whereDoesntHave('returnRecord')->count(),
        ];

        $rentCounts = BookingItem::selectRaw('product_id, count(*) c')->whereHas('booking', fn ($q) => $q->whereIn('status', ['contracted', 'completed'])->whereBetween('pickup_date', [$from, $to]))->groupBy('product_id')->pluck('c', 'product_id');
        $products = Product::with('category')->withCount('items')->get()->map(function ($p) use ($rentCounts, $from, $to) {
            $p->rent_count = (int) ($rentCounts[$p->id] ?? 0);
            $p->frequency = $p->items_count ? round($p->rent_count / $p->items_count, 1) : 0;

            return $p;
        });
        $productStats = [
            'most' => $products->sortByDesc('rent_count')->take(8)->values(),
            'least' => $products->where('status', 'active')->sortBy('rent_count')->take(8)->values(),
            'maintenance' => InventoryItem::with('product')->whereIn('status', ['cleaning', 'repairing'])->get(),
            'damaged' => InventoryItem::with('product')->whereIn('status', ['damaged', 'lost'])->get(),
        ];

        $customerValues = Payment::selectRaw('customer_id, sum(amount) total, count(distinct contract_id) contracts')
            ->where('status', 'success')->whereIn('type', ['rental', 'fee'])->groupBy('customer_id')->orderByDesc('total')->take(10)->get();
        $customerNames = Customer::whereIn('id', $customerValues->pluck('customer_id'))->get()->keyBy('id');
        $customerStats = [
            'new' => Customer::whereBetween('created_at', [$from, $to])->count(),
            'returning' => Customer::has('contracts', '>=', 2)->count(),
            'total' => Customer::count(),
            'top' => $customerValues->map(fn ($r) => ['customer' => $customerNames[$r->customer_id] ?? null, 'total' => (int) $r->total, 'contracts' => $r->contracts]),
        ];

        return compact('from', 'to', 'group', 'period', 'byProduct', 'byCategory', 'bookingStats', 'productStats', 'customerStats') + [
            'revenueTotal' => array_sum(array_map(fn ($v) => $v['rental'] + $v['fee'], $period)),
            'categories' => Category::orderBy('name')->get(),
        ];
    }

    public function index(Request $request)
    {
        return view('admin.reports.index', $this->data($request));
    }

    /** Xuất CSV (mở được bằng Excel – UTF-8 BOM). Bản PDF: dùng nút In → Lưu PDF trên trang báo cáo. */
    public function export(Request $request): StreamedResponse
    {
        $type = $request->input('type', 'revenue');
        $d = $this->data($request);
        AuditService::log('report.export', null, "Xuất báo cáo {$type}");

        $rows = match ($type) {
            'products' => array_merge([['Mã', 'Sản phẩm', 'Số lượt thuê', 'Doanh thu (VND)']], $d['byProduct']->map(fn ($r) => [$r['code'], $r['name'], $r['count'], $r['revenue']])->all()),
            'categories' => array_merge([['Nhóm sản phẩm', 'Số lượt thuê', 'Doanh thu (VND)']], $d['byCategory']->map(fn ($r) => [$r['name'], $r['count'], $r['revenue']])->all()),
            'bookings' => array_merge([['Chỉ tiêu', 'Số lượng']], collect($d['bookingStats'])->map(fn ($v, $k) => [$k, $v])->values()->all()),
            'customers' => array_merge([['Mã KH', 'Khách hàng', 'SĐT', 'Số hợp đồng', 'Giá trị giao dịch (VND)']], $d['customerStats']['top']->map(fn ($r) => [$r['customer']?->code, $r['customer']?->name, $r['customer']?->phone, $r['contracts'], $r['total']])->all()),
            default => array_merge([['Kỳ', 'Tiền thuê (VND)', 'Phí phát sinh (VND)', 'Tổng (VND)']], collect($d['period'])->map(fn ($v, $k) => [$k, $v['rental'], $v['fee'], $v['rental'] + $v['fee']])->values()->all()),
        };

        $filename = "wdrms-{$type}-" . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
