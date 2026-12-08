<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 – Không có quyền truy cập</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/wdrms.css') }}" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh">
    <div class="text-center card-lux p-5" style="max-width:520px">
        <div class="modal-icon"><i class="bi bi-shield-lock"></i></div>
        <h1 class="serif">403</h1>
        <h4>Bạn không có quyền thực hiện thao tác này</h4>
        <p class="text-muted">{{ $exception->getMessage() ?: 'Chức năng chưa được cấp cho vai trò của bạn. Vui lòng liên hệ quản trị viên.' }}</p>
        <a href="{{ url()->previous() }}" class="btn btn-outline-lux">Quay lại</a>
        <a href="{{ url('/') }}" class="btn btn-lux">Trang chủ</a>
    </div>
</body>
</html>
