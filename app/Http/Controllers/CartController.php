<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Promotion;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Giỏ thuê (lưu trong session) → tạo booking (UC-003). */
class CartController extends Controller
{
    public function __construct(private AvailabilityService $availability, private PricingService $pricing, private BookingService $bookings)
    {
    }

    private function cart(Request $request): array
    {
        return $request->session()->get('cart', ['items' => [], 'pickup' => null, 'return' => null]);
    }

    public function index(Request $request)
    {
        $cart = $this->cart($request);
        $products = Product::with('category', 'items')->whereIn('id', array_keys($cart['items']))->get()->keyBy('id');
        $lines = [];
        $quote = null;
        $dateError = null;
        $promo = null;
        $promoError = null;

        if ($cart['pickup'] && $cart['return']) {
            $dateError = $this->availability->validateRange($cart['pickup'], $cart['return']);
        }
        if ($products->isNotEmpty() && $cart['pickup'] && ! $dateError) {
            $p = Carbon::parse($cart['pickup']);
            $r = Carbon::parse($cart['return']);
            $list = [];
            foreach ($cart['items'] as $id => $qty) {
                if ($products->has($id)) {
                    $lines[$id] = $this->availability->availableCount($products[$id], $p, $r);
                    for ($i = 0; $i < $qty; $i++) {
                        $list[] = $products[$id];
                    }
                }
            }
            if (! empty($cart['promo'])) {
                $promo = Promotion::where('code', $cart['promo'])->first();
                $promoError = $this->pricing->validatePromotion($promo, $this->pricing->quote($list, $p, $r)['subtotal']);
            }
            $quote = $this->pricing->quote($list, $p, $r, $promoError ? null : $promo);
        }

        return view('site.cart', compact('cart', 'products', 'lines', 'quote', 'dateError', 'promo', 'promoError'));
    }

    public function add(Request $request, Product $product)
    {
        abort_if($product->status !== 'active', 404);
        $cart = $this->cart($request);
        $cart['items'][$product->id] = min(5, ($cart['items'][$product->id] ?? 0) + max(1, (int) $request->input('qty', 1)));
        if ($request->filled('pickup') && $request->filled('return')) {
            $cart['pickup'] = $request->pickup;
            $cart['return'] = $request->return;
        }
        $request->session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', "Đã thêm \"{$product->name}\" vào giỏ thuê.");
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'pickup' => 'nullable|date', 'return' => 'nullable|date',
            'qty' => 'array', 'qty.*' => 'integer|min:1|max:5', 'promo' => 'nullable|string|max:30',
        ]);
        $cart = $this->cart($request);
        $cart['pickup'] = $data['pickup'] ?? $cart['pickup'];
        $cart['return'] = $data['return'] ?? $cart['return'];
        $cart['promo'] = isset($data['promo']) ? strtoupper(trim($data['promo'])) : null;
        foreach ($data['qty'] ?? [] as $id => $qty) {
            if (isset($cart['items'][$id])) {
                $cart['items'][$id] = (int) $qty;
            }
        }
        $request->session()->put('cart', $cart);

        return back()->with('success', 'Đã cập nhật giỏ thuê.');
    }

    public function remove(Request $request, Product $product)
    {
        $cart = $this->cart($request);
        unset($cart['items'][$product->id]);
        $request->session()->put('cart', $cart);

        return back()->with('success', 'Đã xóa sản phẩm khỏi giỏ.');
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'contact_name' => 'required|string|max:100',
            'contact_phone' => ['required', 'regex:/^(0|\+84)[0-9]{9,10}$/'],
            'note' => 'nullable|string|max:1000',
            'agree' => 'accepted',
        ], ['agree.accepted' => 'Bạn cần đồng ý với chính sách thuê, đặt cọc và hủy đơn.']);

        $cart = $this->cart($request);
        if (! $cart['items']) {
            return redirect()->route('site.catalog')->with('error', 'Giỏ thuê đang trống.');
        }

        $booking = $this->bookings->create($request->user()->customer, $cart['items'], (string) $cart['pickup'], (string) $cart['return'], $data + [
            'promo_code' => $cart['promo'] ?? null, 'source' => 'online',
        ]);
        $request->session()->forget('cart');

        return redirect()->route('account.bookings.show', $booking)->with('success', "Đặt thuê thành công! Mã booking {$booking->code}. Cửa hàng sẽ liên hệ xác nhận sớm.");
    }
}
