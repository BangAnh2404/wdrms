<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * Quên & đặt lại mật khẩu (FR-004). Token có thời hạn (60 phút) và chỉ dùng một lần.
 * Khi MAIL_MAILER=log, liên kết đặt lại mật khẩu được ghi vào storage/logs/laravel.log.
 */
class PasswordController extends Controller
{
    public function request()
    {
        return view('auth.forgot');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        // Luôn trả cùng một thông báo để tránh dò email.
        return back()->with('success', 'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được gửi (hiệu lực 60 phút).');
    }

    public function reset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->email]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => 'required', 'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->mixedCase()->numbers()],
        ]);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password])->setRememberToken(\Illuminate\Support\Str::random(60));
            $user->save();
            AuditService::log('auth.password_reset', $user, 'Đặt lại mật khẩu', userId: $user->id);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập.')
            : back()->withErrors(['email' => 'Liên kết không hợp lệ hoặc đã hết hạn.']);
    }
}
