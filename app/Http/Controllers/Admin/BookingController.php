<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** FR-026 → FR-032, UC-003 */
class BookingController extends Controller
{
    public function __construct(private BookingService $service, private AvailabilityService $availability, private PricingService $pricing)
    {
    }

    public function index(Request $request)
    {
        $bookings = Booking::with(['customer', 'items.product', 'creator'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"))))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->product, fn ($q, $p) => $q->whereHas('items', fn ($i) => $i->where('product_id', $p)))
            ->when($request->staff, fn ($q, $u) => $q->where('created_by', $u))
            ->when($request->from, fn ($q, $d) => $q->whereDate('pickup_date', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('pickup_date', '<=', $d))
            ->latest()->paginate($this->perPage())->withQueryString();
        $counts = Booking::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $products = Product::orderBy('name')->get(['id', 'name']);
        $staff = \App\Models\User::whereHas('role', fn ($q) => $q->where('slug', '!=', 'customer'))->orderBy('name')->get(['id', 'name']);

        return view('admin.bookings.index', compact('bookings', 'counts', 'products', 'staff'));
    }

    /** Lịch đặt thuê dạng ngày / tuần / tháng (FR-032). */
    public function calendar(Request $request)
    {
        $view = in_array($request->view, ['day', 'week', 'month'], true) ? $request->view : 'month';
        $date = $request->date ? Carbon::parse($request->date) : now();
        [$start, $end] = match ($view) {
            'day' => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            default => [$date->copy()->startOfMonth()->startOfWeek(), $date->copy()->endOfMonth()->endOfWeek()],
        };

        $bookings = Booking::with(['customer', 'items.product', 'items.inventoryItem'])
            ->whereIn('status', $request->status ? [$request->status] : ['pending', 'confirmed', 'contracted', 'completed'])
            ->when($request->product, fn ($q, $p) => $q->whereHas('items', fn ($i) => $i->where('product_id', $p)))
            ->whereDate('pickup_date', '<=', $end)->whereDate('return_date', '>=', $start)
            ->orderBy('pickup_date')->get();
        $products = Product::orderBy('name')->get(['id', 'name']);

        return view('admin.bookings.calendar', compact('view', 'date', 'start', 'end', 'bookings', 'products'));
    }

    public function create(Request $request)
    {
        return view('admin.bookings.form', [
            'booking' => new Booking(['pickup_date' => now()->addDays(3), 'return_date' => now()->addDays(5)]),
            'customers' => Customer::where('status', 'active')->orderBy('name')->get(['id', 'name', 'phone', 'code']),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'code', 'rental_price', 'deposit_amount', 'size']),
            'selected' => $request->customer_id,
            'lines' => [],
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (! empty($data['customer_id'])) {
            $customer = Customer::findOrFail($data['customer_id']);
        } else {
            $request->validate([
                'new_name' => 'required|string|max:100',
                'new_phone' => ['required', 'regex:/^(0|\+84)[0-9]{9,10}$/', 'unique:customers,phone'],
            ], [], ['new_name' => 'họ tên khách mới', 'new_phone' => 'SĐT khách mới']);
            $customer = Customer::create(['code' => next_code('KH', Customer::class), 'name' => $request->new_name, 'phone' => $request->new_phone]);
        }

        $booking = $this->service->create($customer, $this->quantities($data), $data['pickup_date'], $data['return_date'], [
            'promo_code' => $data['promo_code'] ?? null, 'note' => $data['note'] ?? null, 'source' => 'store',
            'contact_name' => $data['contact_name'] ?? $customer->name, 'contact_phone' => $data['contact_phone'] ?? $customer->phone,
        ]);

        return redirect()->route('admin.bookings.show', $booking)->with('success', "Đã tạo booking {$booking->code}.");
    }

    public function show(Booking $booking)
    {
        $booking->load(['customer', 'items.product', 'items.inventoryItem', 'contract', 'promotion', 'creator', 'confirmer']);

        return view('admin.bookings.show', compact('booking'));
    }

    public function edit(Booking $booking)
    {
        abort_unless($booking->canEdit(), 403, 'Booking không thể chỉnh sửa ở trạng thái hiện tại.');
        $booking->load('items');
        $lines = $booking->items->groupBy('product_id')->map->count()->all();

        return view('admin.bookings.form', [
            'booking' => $booking,
            'customers' => Customer::where('id', $booking->customer_id)->get(['id', 'name', 'phone', 'code']),
            'products' => Product::active()->orderBy('name')->get(['id', 'name', 'code', 'rental_price', 'deposit_amount', 'size']),
            'selected' => $booking->customer_id,
            'lines' => $lines,
        ]);
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $this->validated($request);
        $this->service->update($booking, $this->quantities($data), $data['pickup_date'], $data['return_date'], $data);

        return redirect()->route('admin.bookings.show', $booking)->with('success', 'Đã cập nhật booking – đã kiểm tra lại lịch trống.');
    }

    public function confirm(Booking $booking)
    {
        $this->service->confirm($booking);

        return back()->with('success', "Đã xác nhận booking {$booking->code}.");
    }

    public function cancel(Request $request, Booking $booking)
    {
        $data = $request->validate(['reason' => 'required|string|max:255'], [], ['reason' => 'lý do hủy']);
        $this->service->cancel($booking, $data['reason']);

        return back()->with('success', "Đã hủy booking {$booking->code}.");
    }

    /** API báo giá + tồn trống cho form tạo booking (FR-028). */
    public function quote(Request $request)
    {
        if ($error = $this->availability->validateRange($request->pickup, $request->return, true)) {
            return response()->json(['ok' => false, 'message' => $error]);
        }
        $p = Carbon::parse($request->pickup);
        $r = Carbon::parse($request->return);
        $exclude = $request->integer('exclude') ?: null;
        $list = [];
        $availability = [];
        foreach ((array) $request->input('items', []) as $id => $qty) {
            $product = Product::find($id);
            if (! $product || (int) $qty < 1) {
                continue;
            }
            $free = $this->availability->availableCount($product, $p, $r, $exclude);
            $availability[$id] = ['free' => $free, 'enough' => $free >= (int) $qty];
            for ($i = 0; $i < (int) $qty; $i++) {
                $list[] = $product;
            }
        }
        $promo = $request->promo ? Promotion::where('code', strtoupper($request->promo))->first() : null;
        $quote = $this->pricing->quote($list, $p, $r);
        $promoError = $promo || $request->promo ? $this->pricing->validatePromotion($promo, $quote['subtotal']) : null;
        if ($promo && ! $promoError) {
            $quote = $this->pricing->quote($list, $p, $r, $promo);
        }

        return response()->json([
            'ok' => true, 'days' => $quote['days'], 'availability' => $availability, 'promo_error' => $promoError,
            'subtotal' => money($quote['subtotal']), 'discount' => money($quote['discount']),
            'total' => money($quote['total']), 'deposit' => money($quote['deposit']),
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'pickup_date' => 'required|date',
            'return_date' => 'required|date|after:pickup_date',
            'items' => 'required|array',
            'items.*' => 'nullable|integer|min:0|max:10',
            'promo_code' => 'nullable|string|max:30',
            'contact_name' => 'nullable|string|max:100',
            'contact_phone' => 'nullable|string|max:20',
            'note' => 'nullable|string|max:1000',
        ], ['return_date.after' => 'Ngày trả phải sau ngày nhận (BR-004).'], ['pickup_date' => 'ngày nhận', 'return_date' => 'ngày trả', 'items' => 'sản phẩm']);
    }

    private function quantities(array $data): array
    {
        return array_filter(array_map('intval', $data['items'] ?? []));
    }
}
