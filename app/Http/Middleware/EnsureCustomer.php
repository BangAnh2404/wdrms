<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->isCustomer()) {
            return redirect()->route('admin.dashboard')->with('error', 'Tài khoản nhân viên không dùng cổng khách hàng.');
        }
        if (! $user->customer) {
            abort(403, 'Tài khoản chưa có hồ sơ khách hàng.');
        }

        return $next($request);
    }
}
