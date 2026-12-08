<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Contract extends Model
{
    protected $fillable = [
        'code', 'booking_id', 'customer_id', 'start_date', 'end_date', 'rental_total', 'discount', 'deposit',
        'late_fee', 'damage_fee', 'deposit_deduction', 'lessor_info', 'customer_info', 'terms', 'late_policy',
        'damage_policy', 'status', 'customer_accepted_at', 'created_by', 'confirmed_by', 'confirmed_at',
        'completed_at', 'cancel_reason',
    ];

    protected $casts = [
        'start_date' => 'date', 'end_date' => 'date', 'customer_accepted_at' => 'datetime',
        'confirmed_at' => 'datetime', 'completed_at' => 'datetime',
        'lessor_info' => 'array', 'customer_info' => 'array',
        'rental_total' => 'integer', 'discount' => 'integer', 'deposit' => 'integer', 'late_fee' => 'integer',
        'damage_fee' => 'integer', 'deposit_deduction' => 'integer',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ContractItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('paid_at');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->latest();
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(Handover::class)->latest('handed_at');
    }

    public function returnRecord(): HasOne
    {
        return $this->hasOne(ReturnRecord::class)->latestOfMany();
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    // ---------- Tài chính (SRS 6.1) ----------

    private function sumPayments(array $types): int
    {
        return (int) $this->payments->where('status', 'success')->whereIn('type', $types)->sum('amount');
    }

    public function fees(): int
    {
        return $this->late_fee + $this->damage_fee;
    }

    /** Tổng thanh toán = Tiền thuê (đã trừ giảm giá) + Phí phát sinh. */
    public function totalPayable(): int
    {
        return $this->rental_total + $this->fees();
    }

    public function paidAmount(): int
    {
        return $this->sumPayments(['rental', 'fee']);
    }

    public function depositPaid(): int
    {
        return $this->sumPayments(['deposit']);
    }

    public function refundedAmount(): int
    {
        return (int) $this->refunds->where('status', 'approved')->sum('amount');
    }

    public function pendingRefundAmount(): int
    {
        return (int) $this->refunds->where('status', 'pending')->sum('amount');
    }

    /** Số tiền còn phải thanh toán = Tổng thanh toán − Đã thanh toán − Khấu trừ từ cọc. */
    public function balance(): int
    {
        return max(0, $this->totalPayable() - $this->paidAmount() - $this->deposit_deduction);
    }

    /** Tiền cọc còn giữ = cọc đã nộp − khấu trừ − tiền đã hoàn/chờ hoàn từ cọc. */
    public function depositHeld(): int
    {
        $refundedFromDeposit = (int) $this->refunds->whereIn('status', ['approved', 'pending'])->whereIn('type', ['deposit', 'cancel'])->sum('amount');

        return max(0, $this->depositPaid() - $this->deposit_deduction - $refundedFromDeposit);
    }

    public function depositRemaining(): int
    {
        return max(0, $this->deposit - $this->depositPaid());
    }

    public function debtStatus(): string
    {
        if ($this->balance() === 0) {
            return 'paid';
        }
        if ($this->status === 'active' && $this->end_date->isPast() && ! $this->returnRecord) {
            return 'overdue';
        }

        return $this->paidAmount() > 0 ? 'partial' : 'unpaid';
    }

    public function isHandedOver(): bool
    {
        return $this->handovers->isNotEmpty();
    }

    public function isReturned(): bool
    {
        return $this->returnRecord !== null;
    }
}
