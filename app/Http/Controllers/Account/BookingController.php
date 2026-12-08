<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    private function own(Request $request, Booking $booking): void
    {
        abort_unless($booking->customer_id === $request->user()->customer->id, 403);
    }

    public function index(Request $request)
    {
        $bookings = $request->user()->customer->bookings()->with('items.product')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))->paginate(10)->withQueryString();

        return view('account.bookings', compact('bookings'));
    }

    public function show(Request $request, Booking $booking)
    {
        $this->own($request, $booking);
        $booking->load('items.product', 'contract', 'promotion');

        return view('account.booking-show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking, BookingService $service)
    {
        $this->own($request, $booking);
        $data = $request->validate(['reason' => 'required|string|max:255']);
        $service->cancel($booking, 'Khách hàng hủy: ' . $data['reason']);

        return back()->with('success', 'Đã hủy booking ' . $booking->code . '.');
    }
}
