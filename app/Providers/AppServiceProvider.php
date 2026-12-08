<?php

namespace App\Providers;

use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

require_once app_path('Support/helpers.php');

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        config(['app.timezone' => 'Asia/Ho_Chi_Minh']);
        \Illuminate\Support\Carbon::setLocale('vi');

        Paginator::useBootstrapFive();

        // RBAC: mọi permission key đều dùng được với Gate / @can / middleware "can:..." (NFR-006, NFR-007).
        Gate::before(function (User $user, string $ability) {
            return $user->hasPermission($ability) ? true : null;
        });

        View::composer(['layouts.admin', 'layouts.site', 'account._layout'], function ($view) {
            $user = auth()->user();
            $view->with('unreadNotifications', $user
                ? SystemNotification::where('user_id', $user->id)->whereNull('read_at')->latest()->take(6)->get()
                : collect());
            $view->with('unreadCount', $user
                ? SystemNotification::where('user_id', $user->id)->whereNull('read_at')->count()
                : 0);
        });
    }
}
