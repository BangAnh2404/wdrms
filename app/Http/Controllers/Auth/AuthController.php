<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** FR-001 → FR-003, UC-001 */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string',
        ], [], ['login' => 'email / số điện thoại', 'password' => 'mật khẩu']);

        // Giới hạn đăng nhập thất bại: 5 lần / 5 phút (SRS 9.2)
        $key = 'login:' . Str::lower($data['login']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['login' => 'Bạn đã đăng nhập sai quá nhiều lần. Thử lại sau ' . RateLimiter::availableIn($key) . ' giây.']);
        }

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $user = User::where($field, $data['login'])->first();

        if (! $user || ! Auth::validate([$field => $data['login'], 'password' => $data['password']])) {
            RateLimiter::hit($key, 300);
            AuditService::log('auth.login', $user, 'Đăng nhập thất bại: ' . $data['login'], result: 'failed', userId: $user?->id);
            throw ValidationException::withMessages(['login' => 'Thông tin đăng nhập không chính xác.']);
        }
        if (! $user->isActive()) {
            AuditService::log('auth.login', $user, 'Tài khoản bị khóa cố gắng đăng nhập', result: 'denied', userId: $user->id);
            throw ValidationException::withMessages(['login' => 'Tài khoản đã bị khóa, không thể đăng nhập.']);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        AuditService::log('auth.login', $user, 'Đăng nhập thành công');

        $home = $user->isStaff() ? route('admin.dashboard') : route('account.dashboard');

        return redirect()->intended($home)->with('success', 'Chào mừng ' . $user->name . '!');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

public function register(Request $request)
{
    $data = $request->validate([
        'name' => 'required|string|max:100',
        'email' => 'required|email|max:255|unique:users,email',
        'phone' => [
            'required',
            'regex:/^(0|\+84)[0-9]{9,10}$/',
            'unique:users,phone',
            'unique:customers,phone',
        ],
        'password' => [
            'required',
            'confirmed',
            Password::min(8)->letters()->mixedCase()->numbers()
        ],
        'terms' => 'accepted',
    ], [
        'phone.regex' => 'Số điện thoại không đúng định dạng Việt Nam.',
        'phone.unique' => 'Số điện thoại đã tồn tại. Vui lòng liên hệ cửa hàng để được hỗ trợ.',
        'terms.accepted' => 'Bạn phải đồng ý với điều khoản sử dụng và chính sách quyền riêng tư.',
    ], [
        'name' => 'họ tên',
        'phone' => 'số điện thoại',
        'password' => 'mật khẩu'
    ]);

    $user = DB::transaction(function () use ($data) {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role_id' => Role::where('slug', 'customer')->value('id'),
            'status' => 'active',
        ]);

        Customer::create([
            'code' => next_code('KH', Customer::class),
            'user_id' => $user->id,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
        ]);

        return $user;
    });

    AuditService::log(
        'auth.register',
        $user,
        'Khách hàng đăng ký tài khoản',
        userId: $user->id
    );

    Auth::login($user);
    $request->session()->regenerate();

    return redirect()->route('account.dashboard')
        ->with(
            'success',
            'Tạo tài khoản thành công. Chào mừng bạn đến với '
            . setting('store_name') . '!'
        );
}


    public function logout(Request $request)
    {
        AuditService::log('auth.logout', $request->user(), 'Đăng xuất');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('site.home')->with('success', 'Bạn đã đăng xuất.');
    }
}
