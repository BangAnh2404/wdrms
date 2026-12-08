<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** FR-009 → FR-013 */
class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::query()
            ->withCount('bookings')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")->orWhere('code', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('created_at', $request->sort === 'oldest' ? 'asc' : 'desc')
            ->paginate($this->perPage())->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function create()
    {
        return view('admin.customers.form', ['customer' => new Customer()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $customer = Customer::create($data + ['code' => next_code('KH', Customer::class)]);
        AuditService::log('customer.create', $customer, "Tạo khách hàng {$customer->code}", null, $data);

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Đã tạo khách hàng ' . $customer->name . '.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['user', 'restrictedBy']);
        $contracts = $customer->contracts()->with('payments', 'refunds', 'returnRecord')->get();
        $bookings = $customer->bookings()->with('items.product')->get();
        $payments = $customer->payments()->with('contract')->get();
        $violations = $contracts->filter(fn ($c) => $c->late_fee > 0 || $c->damage_fee > 0);
        $stats = [
            'rentals' => $contracts->whereIn('status', ['active', 'completed'])->count(),
            'value' => (int) $payments->where('status', 'success')->whereIn('type', ['rental', 'fee'])->sum('amount'),
        ];

        return view('admin.customers.show', compact('customer', 'contracts', 'bookings', 'payments', 'violations', 'stats'));
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $this->validated($request, $customer);
        $original = $customer->getAttributes();
        $customer->update($data);
        // Đồng bộ thông tin sang tài khoản đăng nhập nếu có
        $customer->user?->update(['name' => $customer->name]);
        AuditService::changes('customer.update', $customer, $original, "Cập nhật khách hàng {$customer->code}");

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Đã cập nhật thông tin khách hàng.');
    }

    /** Hạn chế / gỡ hạn chế giao dịch (FR-013). */
    public function restrict(Request $request, Customer $customer)
    {
        if ($customer->isRestricted()) {
            $customer->update(['status' => 'active', 'restricted_reason' => null, 'restricted_by' => null, 'restricted_at' => null]);
            AuditService::log('customer.unrestrict', $customer, "Gỡ hạn chế {$customer->code}", ['status' => 'restricted'], ['status' => 'active']);

            return back()->with('success', 'Đã gỡ hạn chế khách hàng.');
        }
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $customer->update(['status' => 'restricted', 'restricted_reason' => $data['reason'], 'restricted_by' => auth()->id(), 'restricted_at' => now()]);
        AuditService::log('customer.restrict', $customer, "Hạn chế {$customer->code}: {$data['reason']}", ['status' => 'active'], ['status' => 'restricted']);

        return back()->with('success', 'Đã hạn chế giao dịch khách hàng.');
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'regex:/^(0|\+84)[0-9]{9,10}$/', Rule::unique('customers')->ignore($customer?->id)],
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'birthday' => 'nullable|date|before:today',
            'gender' => 'nullable|in:female,male,other',
            'note' => 'nullable|string|max:2000',
        ], ['phone.regex' => 'Số điện thoại không đúng định dạng.'], ['name' => 'họ tên', 'phone' => 'số điện thoại']);
    }
}
