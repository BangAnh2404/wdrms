<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

if (! function_exists('money')) {
    /** Định dạng tiền VND: 1.500.000 ₫ */
    function money($amount, bool $symbol = true): string
    {
        return number_format((int) $amount, 0, ',', '.') . ($symbol ? ' ₫' : '');
    }
}

if (! function_exists('media_url')) {
    /** Ảnh mẫu nằm trong public/images, ảnh upload nằm trong storage/app/public. */
    function media_url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }
        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/' . $path);
    }
}

if (! function_exists('status_label')) {
    function status_label(string $group, ?string $status): string
    {
        return config("wdrms.statuses.$group.$status.0", (string) $status);
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $group, ?string $status): HtmlString
    {
        [$label, $color] = config("wdrms.statuses.$group.$status", [$status, 'secondary']);

        return new HtmlString('<span class="badge-soft badge-soft-' . e($color) . '">' . e($label) . '</span>');
    }
}

if (! function_exists('next_code')) {
    /** Sinh mã nghiệp vụ duy nhất, ví dụ BK2612020001 (BR-001, BR-002, BR-010). */
    function next_code(string $prefix, string $modelClass, string $column = 'code'): string
    {
        $base = $prefix . now()->format('ymd');
        /** @var Model $model */
        $last = $modelClass::where($column, 'like', $base . '%')->orderByDesc($column)->value($column);
        $seq = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('fdate')) {
    function fdate($date, string $format = 'd/m/Y'): string
    {
        return $date ? \Illuminate\Support\Carbon::parse($date)->format($format) : '—';
    }
}

if (! function_exists('setting')) {
    function setting(string $key, $default = null)
    {
        return \App\Models\Setting::get($key, $default);
    }
}
