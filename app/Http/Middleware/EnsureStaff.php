<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Chỉ nhân viên/quản lý/quản trị mới vào khu vực quản trị. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isStaff()) {
            abort(403, 'Khu vực dành cho nhân viên cửa hàng.');
        }

        return $next($request);
    }
}
