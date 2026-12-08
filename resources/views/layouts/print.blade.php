<!doctype html>
<html lang="vi">
<head>
    @include('partials.head')
    <style>body{background:#EFE9E3}.print-doc td,.print-doc th{padding:.45rem .5rem;border-bottom:1px solid #eee}.sign{height:90px}</style>
</head>
<body>
<div class="text-center my-3 no-print">
    <button onclick="window.print()" class="btn btn-lux"><i class="bi bi-printer me-1"></i>In / Lưu PDF</button>
    <button onclick="window.close()" class="btn btn-outline-lux">Đóng</button>
</div>
<div class="print-doc">
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div><div class="serif fs-4 text-cocoa">{{ setting('store_name') }}</div><small class="text-muted">{{ setting('store_address') }}<br>ĐT: {{ setting('store_phone') }} · {{ setting('store_email') }}</small></div>
        <div class="text-end small text-muted">@yield('meta')</div>
    </div>
    @yield('doc')
</div>
</body>
</html>
