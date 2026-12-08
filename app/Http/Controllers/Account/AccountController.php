<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $customer = $request->user()->customer;
        $bookings = $customer->bookings()->with('items.product')->take(5)->get();
        $activeContracts = $customer->contracts()->with('payments', 'refunds', 'returnRecord', 'handovers')->whereIn('status', ['pending_confirmation', 'active'])->get();
        $stats = [
            'bookings' => $customer->bookings()->count(),
            'active' => $activeContracts->count(),
            'completed' => $customer->contracts()->where('status', 'completed')->count(),
            'spent' => (int) $customer->payments()->where('status', 'success')->whereIn('type', ['rental', 'fee'])->sum('amount'),
        ];

        return view('account.dashboard', compact('customer', 'bookings', 'activeContracts', 'stats'));
    }

    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user(), 'customer' => $request->user()->customer]);
    }

    /** FR-005 – thay đổi email/SĐT yêu cầu nhập lại mật khẩu (xác thực lại). */
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $customer = $user->customer;
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => ['required', 'regex:/^(0|\+84)[0-9]{9,10}$/', Rule::unique('users')->ignore($user->id), Rule::unique('customers')->ignore($customer->id)],
            'address' => 'nullable|string|max:255',
            'birthday' => 'nullable|date|before:today',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'current_password' => 'nullable|string',
        ]);

        $identityChanged = $data['email'] !== $user->email || $data['phone'] !== $user->phone;
        if ($identityChanged && ! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
            return back()->withInput()->withErrors(['current_password' => 'Thay đổi email/số điện thoại cần nhập đúng mật khẩu hiện tại.']);
        }

        $original = $user->getAttributes();
        if ($request->hasFile('avatar')) {
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }
        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'address' => $data['address'] ?? null])->save();
        $customer->update(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'address' => $data['address'] ?? null, 'birthday' => $data['birthday'] ?? null]);
        AuditService::changes('profile.update', $user, $original, 'Khách hàng cập nhật hồ sơ');

        return back()->with('success', 'Đã cập nhật hồ sơ.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
        ]);
        $request->user()->update(['password' => $request->password]);
        AuditService::log('profile.password', $request->user(), 'Đổi mật khẩu');

        return back()->with('success', 'Đã đổi mật khẩu.');
    }
}
