<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Payment;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** FR-046 → FR-051, UC-007 */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['contract', 'customer', 'user'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', 'like', "%$s%")->orWhere('reference', 'like', "%$s%")->orWhereHas('contract', fn ($c) => $c->where('code', 'like', "%$s%"))->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%"))))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->method, fn ($q, $m) => $q->where('method', $m))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->from, fn ($q, $d) => $q->whereDate('paid_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('paid_at', '<=', $d));
        $sum = (int) (clone $query)->where('status', 'success')->sum('amount');
        $payments = $query->latest('paid_at')->paginate($this->perPage())->withQueryString();

        return view('admin.payments.index', compact('payments', 'sum'));
    }

    public function create(Request $request)
    {
        $contracts = Contract::with('customer', 'payments')->whereIn('status', ['pending_confirmation', 'active', 'disputed'])->latest()->get();
        $contract = $request->contract ? Contract::with('customer', 'payments', 'refunds', 'returnRecord')->find($request->contract) : null;

        return view('admin.payments.create', compact('contracts', 'contract'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'contract_id' => 'required|exists:contracts,id',
            'type' => 'required|in:deposit,rental,fee',
            'amount' => 'required|integer|min:1000',
            'method' => 'required|in:cash,transfer,online',
            'reference' => 'nullable|required_if:method,transfer,online|string|max:100',
            'status' => 'required|in:success,failed,pending',
            'due_date' => 'nullable|date',
            'note' => 'nullable|string|max:500',
        ], ['reference.required_if' => 'Chuyển khoản / thanh toán trực tuyến cần mã tham chiếu giao dịch.'], ['amount' => 'số tiền']);

        $payment = DB::transaction(function () use ($data) {
            $contract = Contract::lockForUpdate()->with('payments', 'refunds')->findOrFail($data['contract_id']);
            if (in_array($contract->status, ['cancelled', 'completed'], true)) {
                throw ValidationException::withMessages(['contract_id' => 'Hợp đồng đã đóng, không thể ghi nhận thanh toán.']);
            }
            // BR-011: không thu vượt số tiền cần thu
            $limit = match ($data['type']) {
                'deposit' => $contract->depositRemaining(),
                'rental' => max(0, $contract->rental_total - (int) $contract->payments->where('status', 'success')->where('type', 'rental')->sum('amount')),
                'fee' => max(0, $contract->fees() - (int) $contract->payments->where('status', 'success')->where('type', 'fee')->sum('amount')),
            };
            if ($data['status'] === 'success' && $data['amount'] > $limit) {
                throw ValidationException::withMessages(['amount' => 'Số tiền vượt quá số cần thu (' . money($limit) . ') – UC-007 A3.']);
            }

            $payment = Payment::create($data + [
                'code' => next_code('PT', Payment::class),
                'customer_id' => $contract->customer_id,
                'paid_at' => now(),
                'user_id' => auth()->id(),
            ]);
            AuditService::log('payment.create', $payment, "Thu {$payment->code} – {$contract->code}: " . money($payment->amount) . ' (' . $payment->status . ')', null, $payment->only(['type', 'amount', 'method', 'status']));

            $title = match ($payment->status) {
                'success' => 'Thanh toán thành công', 'failed' => 'Thanh toán thất bại', default => 'Thanh toán đang xử lý',
            };
            NotificationService::toCustomer($contract->customer, $title, config('wdrms.payment_types.' . $payment->type) . ' ' . money($payment->amount) . " – {$contract->code}",
                route('account.payments'), $payment->status === 'success' ? 'success' : 'warning');

            return $payment;
        });

        return redirect()->route('admin.contracts.show', $payment->contract_id)->with(
            $payment->status === 'success' ? 'success' : 'error',
            $payment->status === 'success' ? "Đã ghi nhận thanh toán {$payment->code}." : "Giao dịch {$payment->code} được ghi nhận với trạng thái " . status_label('payment', $payment->status) . '.'
        );
    }

    public function receipt(Payment $payment)
    {
        $payment->load('contract', 'customer', 'user');

        return view('admin.payments.receipt', compact('payment'));
    }

    /** Công nợ (FR-050) */
    public function debts(Request $request)
    {
        $contracts = Contract::with('customer', 'payments', 'refunds', 'returnRecord', 'handovers')
            ->whereIn('status', ['pending_confirmation', 'active', 'disputed'])->orderBy('end_date')->get()
            ->map(function ($c) {
                $c->debt_status = $c->debtStatus();

                return $c;
            })
            ->when($request->status, fn ($col, $s) => $col->where('debt_status', $s))
            ->filter(fn ($c) => $request->boolean('all') || $c->balance() > 0 || $c->depositRemaining() > 0);

        $totals = [
            'due' => $contracts->sum(fn ($c) => $c->totalPayable()),
            'paid' => $contracts->sum(fn ($c) => $c->paidAmount()),
            'balance' => $contracts->sum(fn ($c) => $c->balance()),
            'deposit_missing' => $contracts->sum(fn ($c) => $c->depositRemaining()),
        ];

        return view('admin.payments.debts', compact('contracts', 'totals'));
    }
}
