<?php

/*
|--------------------------------------------------------------------------
| WDRMS – cấu hình nghiệp vụ dùng chung
|--------------------------------------------------------------------------
| Danh sách quyền (permission), vai trò mặc định (SRS 9.1) và nhãn trạng thái.
*/

return [

    'permissions' => [
        'Tổng quan' => [
            'dashboard.view' => 'Xem dashboard quản trị',
        ],
        'Khách hàng' => [
            'customers.view' => 'Xem khách hàng',
            'customers.manage' => 'Tạo / cập nhật khách hàng',
            'customers.restrict' => 'Khóa / hạn chế khách hàng',
        ],
        'Sản phẩm & kho' => [
            'products.view' => 'Xem sản phẩm',
            'products.manage' => 'Tạo / cập nhật sản phẩm',
            'categories.manage' => 'Quản lý danh mục',
            'inventory.view' => 'Xem kho & tài sản',
            'inventory.manage' => 'Nhập kho / điều chỉnh tài sản',
        ],
        'Đặt thuê & hợp đồng' => [
            'bookings.view' => 'Xem booking & lịch thuê',
            'bookings.create' => 'Tạo / sửa booking',
            'bookings.confirm' => 'Xác nhận booking',
            'bookings.cancel' => 'Hủy booking',
            'contracts.view' => 'Xem hợp đồng',
            'contracts.manage' => 'Sinh / cập nhật hợp đồng',
            'contracts.confirm' => 'Kích hoạt / quyết toán hợp đồng',
            'handovers.manage' => 'Giao trang phục',
            'returns.manage' => 'Nhận trả trang phục',
            'fees.approve' => 'Phê duyệt phí hư hỏng',
        ],
        'Tài chính' => [
            'payments.view' => 'Xem thanh toán & công nợ',
            'payments.create' => 'Ghi nhận thanh toán / đặt cọc',
            'refunds.request' => 'Tạo yêu cầu hoàn tiền',
            'refunds.approve' => 'Phê duyệt hoàn tiền',
        ],
        'Vệ sinh & bảo trì' => [
            'maintenance.view' => 'Xem vệ sinh / bảo trì',
            'maintenance.manage' => 'Tạo / cập nhật nhiệm vụ',
            'maintenance.approve' => 'Nghiệm thu, đưa tài sản về Sẵn sàng',
        ],
        'Giá & khuyến mãi' => [
            'pricing.manage' => 'Quản lý bảng giá',
            'promotions.manage' => 'Quản lý khuyến mãi',
        ],
        'Báo cáo' => [
            'reports.view' => 'Xem báo cáo',
            'reports.export' => 'Xuất báo cáo',
        ],
        'Hệ thống' => [
            'users.manage' => 'Quản lý tài khoản nhân viên',
            'roles.manage' => 'Quản lý vai trò & phân quyền',
            'audit.view' => 'Xem nhật ký hoạt động',
            'settings.manage' => 'Cấu hình hệ thống',
        ],
    ],

    // Vai trò mặc định & quyền đề xuất (SRS 9.1). Có thể chỉnh trong màn hình Phân quyền.
    'roles' => [
        'admin' => ['name' => 'Administrator', 'permissions' => '*'],
        'manager' => ['name' => 'Manager', 'permissions' => [
            'dashboard.view', 'customers.view', 'customers.manage', 'customers.restrict',
            'products.view', 'products.manage', 'categories.manage', 'inventory.view', 'inventory.manage',
            'bookings.view', 'bookings.create', 'bookings.confirm', 'bookings.cancel',
            'contracts.view', 'contracts.manage', 'contracts.confirm', 'handovers.manage', 'returns.manage', 'fees.approve',
            'payments.view', 'payments.create', 'refunds.request', 'refunds.approve',
            'maintenance.view', 'maintenance.manage', 'maintenance.approve',
            'pricing.manage', 'promotions.manage', 'reports.view', 'reports.export', 'users.manage', 'audit.view',
        ]],
        'staff' => ['name' => 'Staff', 'permissions' => [
            'dashboard.view', 'customers.view', 'customers.manage', 'products.view', 'inventory.view',
            'bookings.view', 'bookings.create', 'contracts.view', 'handovers.manage', 'returns.manage',
        ]],
        'rental_staff' => ['name' => 'Rental Staff', 'permissions' => [
            'dashboard.view', 'customers.view', 'customers.manage', 'products.view', 'inventory.view',
            'bookings.view', 'bookings.create', 'bookings.confirm', 'bookings.cancel',
            'contracts.view', 'contracts.manage', 'contracts.confirm', 'handovers.manage', 'returns.manage', 'payments.view',
        ]],
        'cashier' => ['name' => 'Cashier', 'permissions' => [
            'dashboard.view', 'customers.view', 'products.view', 'bookings.view', 'contracts.view',
            'payments.view', 'payments.create', 'refunds.request', 'reports.view',
        ]],
        'inventory_staff' => ['name' => 'Inventory Staff', 'permissions' => [
            'dashboard.view', 'products.view', 'products.manage', 'inventory.view', 'inventory.manage',
            'maintenance.view', 'maintenance.manage', 'reports.view',
        ]],
        'customer' => ['name' => 'Customer', 'permissions' => []],
    ],

    // [nhãn, class màu]
    'statuses' => [
        'item' => [
            'available' => ['Sẵn sàng', 'success'], 'reserved' => ['Đã giữ chỗ', 'info'],
            'rented' => ['Đang thuê', 'primary'], 'returned' => ['Đã trả – chờ kiểm tra', 'warning'],
            'cleaning' => ['Đang vệ sinh', 'info'], 'repairing' => ['Đang sửa chữa', 'warning'],
            'damaged' => ['Hư hỏng', 'danger'], 'lost' => ['Thất lạc', 'dark'], 'retired' => ['Ngừng sử dụng', 'secondary'],
        ],
        'booking' => [
            'pending' => ['Chờ xác nhận', 'warning'], 'confirmed' => ['Đã xác nhận', 'info'],
            'contracted' => ['Đã lập hợp đồng', 'primary'], 'completed' => ['Hoàn tất', 'success'],
            'cancelled' => ['Đã hủy', 'secondary'],
        ],
        'contract' => [
            'draft' => ['Nháp', 'secondary'], 'pending_confirmation' => ['Chờ xác nhận', 'warning'],
            'active' => ['Đang hiệu lực', 'primary'], 'completed' => ['Hoàn tất', 'success'],
            'cancelled' => ['Đã hủy', 'secondary'], 'disputed' => ['Tranh chấp', 'danger'],
        ],
        'payment' => [
            'success' => ['Thành công', 'success'], 'pending' => ['Đang xử lý', 'warning'], 'failed' => ['Thất bại', 'danger'],
        ],
        'refund' => [
            'pending' => ['Chờ duyệt', 'warning'], 'approved' => ['Đã hoàn', 'success'], 'rejected' => ['Từ chối', 'danger'],
        ],
        'maintenance' => [
            'pending' => ['Chờ xử lý', 'warning'], 'in_progress' => ['Đang thực hiện', 'info'],
            'completed' => ['Hoàn tất', 'success'], 'failed' => ['Không đạt', 'danger'],
        ],
        'fee' => [
            'none' => ['Không phát sinh', 'secondary'], 'pending' => ['Chờ duyệt phí', 'warning'], 'approved' => ['Đã duyệt phí', 'success'],
        ],
        'customer' => ['active' => ['Hoạt động', 'success'], 'restricted' => ['Bị hạn chế', 'danger']],
        'user' => ['active' => ['Hoạt động', 'success'], 'locked' => ['Đã khóa', 'danger']],
        'product' => ['active' => ['Đang kinh doanh', 'success'], 'discontinued' => ['Ngừng kinh doanh', 'secondary']],
        'debt' => ['paid' => ['Đã tất toán', 'success'], 'partial' => ['Thanh toán một phần', 'warning'], 'unpaid' => ['Chưa thanh toán', 'danger'], 'overdue' => ['Quá hạn', 'danger']],
    ],

    'conditions' => [
        'normal' => 'Bình thường',
        'dirty' => 'Bẩn – cần vệ sinh',
        'minor_damage' => 'Hư hỏng nhẹ',
        'major_damage' => 'Hư hỏng nghiêm trọng',
        'missing_accessory' => 'Thiếu phụ kiện',
        'lost' => 'Thất lạc',
    ],

    'payment_methods' => ['cash' => 'Tiền mặt', 'transfer' => 'Chuyển khoản', 'online' => 'Thanh toán trực tuyến'],
    'payment_types' => ['deposit' => 'Tiền cọc', 'rental' => 'Tiền thuê', 'fee' => 'Phí phát sinh'],
    'refund_types' => ['deposit' => 'Hoàn tiền cọc', 'cancel' => 'Hoàn do hủy hợp đồng', 'adjust' => 'Điều chỉnh thanh toán'],
];
