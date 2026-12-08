<?php

use App\Http\Controllers\Account;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Website khách hàng (Guest / Customer)
|--------------------------------------------------------------------------
*/
Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/trang-phuc', [SiteController::class, 'catalog'])->name('site.catalog');
Route::get('/trang-phuc/{product:slug}', [SiteController::class, 'product'])->name('site.product');
Route::get('/kiem-tra-lich/{product}', [SiteController::class, 'availability'])->name('site.availability');

Route::get('/gio-thue', [CartController::class, 'index'])->name('cart.index');
Route::post('/gio-thue/them/{product}', [CartController::class, 'add'])->name('cart.add');
Route::post('/gio-thue/cap-nhat', [CartController::class, 'update'])->name('cart.update');
Route::post('/gio-thue/xoa/{product}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/gio-thue/dat-thue', [CartController::class, 'checkout'])->middleware(['auth', 'customer'])->name('cart.checkout');

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/dang-ky', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/dang-ky', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/quen-mat-khau', [PasswordController::class, 'request'])->name('password.request');
    Route::post('/quen-mat-khau', [PasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/dat-lai-mat-khau/{token}', [PasswordController::class, 'reset'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [PasswordController::class, 'update'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout');
    Route::get('/thong-bao', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/thong-bao/{notification}/doc', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/thong-bao/doc-tat-ca', [NotificationController::class, 'readAll'])->name('notifications.readAll');
});

Route::middleware(['auth', 'customer'])->prefix('tai-khoan')->name('account.')->group(function () {
    Route::get('/', [Account\AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/ho-so', [Account\AccountController::class, 'profile'])->name('profile');
    Route::put('/ho-so', [Account\AccountController::class, 'updateProfile'])->name('profile.update');
    Route::put('/mat-khau', [Account\AccountController::class, 'updatePassword'])->name('password.update');
    Route::get('/booking', [Account\BookingController::class, 'index'])->name('bookings.index');
    Route::get('/booking/{booking}', [Account\BookingController::class, 'show'])->name('bookings.show');
    Route::post('/booking/{booking}/huy', [Account\BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/hop-dong', [Account\ContractController::class, 'index'])->name('contracts.index');
    Route::get('/hop-dong/{contract}', [Account\ContractController::class, 'show'])->name('contracts.show');
    Route::post('/hop-dong/{contract}/dong-y', [Account\ContractController::class, 'accept'])->name('contracts.accept');
    Route::get('/thanh-toan', [Account\ContractController::class, 'payments'])->name('payments');
});

/*
|--------------------------------------------------------------------------
| Khu vực quản trị – mọi route đều kiểm tra quyền ở backend (can:permission)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'staff'])->prefix('quan-tri')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->middleware('can:dashboard.view')->name('dashboard');

    // Khách hàng
    Route::middleware('can:customers.view')->group(function () {
        Route::get('khach-hang', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('khach-hang/{customer}', [Admin\CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
    });
    Route::middleware('can:customers.manage')->group(function () {
        Route::get('khach-hang/tao', [Admin\CustomerController::class, 'create'])->name('customers.create');
        Route::post('khach-hang', [Admin\CustomerController::class, 'store'])->name('customers.store');
        Route::get('khach-hang/{customer}/sua', [Admin\CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('khach-hang/{customer}', [Admin\CustomerController::class, 'update'])->name('customers.update');
    });
    Route::post('khach-hang/{customer}/han-che', [Admin\CustomerController::class, 'restrict'])->middleware('can:customers.restrict')->name('customers.restrict');

    // Danh mục & sản phẩm
    Route::middleware('can:categories.manage')->group(function () {
        Route::get('danh-muc', [Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::post('danh-muc', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::put('danh-muc/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('danh-muc/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');
    });
    Route::middleware('can:products.view')->group(function () {
        Route::get('san-pham', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::get('san-pham/{product}', [Admin\ProductController::class, 'show'])->whereNumber('product')->name('products.show');
    });
    Route::middleware('can:products.manage')->group(function () {
        Route::get('san-pham/tao', [Admin\ProductController::class, 'create'])->name('products.create');
        Route::post('san-pham', [Admin\ProductController::class, 'store'])->name('products.store');
        Route::get('san-pham/{product}/sua', [Admin\ProductController::class, 'edit'])->name('products.edit');
        Route::put('san-pham/{product}', [Admin\ProductController::class, 'update'])->name('products.update');
        Route::post('san-pham/{product}/trang-thai', [Admin\ProductController::class, 'toggleStatus'])->name('products.toggle');
        Route::post('anh-san-pham/{image}/dai-dien', [Admin\ProductController::class, 'primaryImage'])->name('products.images.primary');
        Route::delete('anh-san-pham/{image}', [Admin\ProductController::class, 'destroyImage'])->name('products.images.destroy');
    });

    // Kho & tài sản
    Route::get('kho', [Admin\InventoryController::class, 'index'])->middleware('can:inventory.view')->name('inventory.index');
    Route::get('kho/tai-san/{item}', [Admin\InventoryController::class, 'show'])->middleware('can:inventory.view')->name('inventory.show');
    Route::get('kho/phieu-nhap', [Admin\InventoryController::class, 'receipts'])->middleware('can:inventory.view')->name('inventory.receipts');
    Route::middleware('can:inventory.manage')->group(function () {
        Route::post('kho/phieu-nhap', [Admin\InventoryController::class, 'storeReceipt'])->name('inventory.receipts.store');
        Route::post('kho/tai-san/{item}/trang-thai', [Admin\InventoryController::class, 'updateStatus'])->name('inventory.status');
    });

    // Booking
    Route::middleware('can:bookings.view')->group(function () {
        Route::get('booking', [Admin\BookingController::class, 'index'])->name('bookings.index');
        Route::get('lich-thue', [Admin\BookingController::class, 'calendar'])->name('bookings.calendar');
        Route::get('booking/{booking}', [Admin\BookingController::class, 'show'])->whereNumber('booking')->name('bookings.show');
    });
    Route::middleware('can:bookings.create')->group(function () {
        Route::get('booking/tao', [Admin\BookingController::class, 'create'])->name('bookings.create');
        Route::post('booking', [Admin\BookingController::class, 'store'])->name('bookings.store');
        Route::get('booking/{booking}/sua', [Admin\BookingController::class, 'edit'])->name('bookings.edit');
        Route::put('booking/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
        Route::get('booking-bao-gia', [Admin\BookingController::class, 'quote'])->name('bookings.quote');
    });
    Route::post('booking/{booking}/xac-nhan', [Admin\BookingController::class, 'confirm'])->middleware('can:bookings.confirm')->name('bookings.confirm');
    Route::post('booking/{booking}/huy', [Admin\BookingController::class, 'cancel'])->middleware('can:bookings.cancel')->name('bookings.cancel');

    // Hợp đồng, giao nhận, trả đồ
    Route::middleware('can:contracts.view')->group(function () {
        Route::get('hop-dong', [Admin\ContractController::class, 'index'])->name('contracts.index');
        Route::get('hop-dong/{contract}', [Admin\ContractController::class, 'show'])->name('contracts.show');
        Route::get('hop-dong/{contract}/in', [Admin\ContractController::class, 'print'])->name('contracts.print');
        Route::get('tra-do/{returnRecord}', [Admin\ReturnController::class, 'show'])->name('returns.show');
        Route::get('giao-nhan/{handover}/in', [Admin\HandoverController::class, 'print'])->name('handovers.print');
    });
    Route::middleware('can:contracts.manage')->group(function () {
        Route::post('booking/{booking}/sinh-hop-dong', [Admin\ContractController::class, 'store'])->name('contracts.store');
        Route::post('hop-dong/{contract}/huy', [Admin\ContractController::class, 'cancel'])->name('contracts.cancel');
        Route::post('hop-dong/{contract}/tranh-chap', [Admin\ContractController::class, 'dispute'])->name('contracts.dispute');
    });
    Route::middleware('can:contracts.confirm')->group(function () {
        Route::post('hop-dong/{contract}/kich-hoat', [Admin\ContractController::class, 'confirm'])->name('contracts.confirm');
        Route::post('hop-dong/{contract}/quyet-toan', [Admin\ContractController::class, 'settle'])->name('contracts.settle');
    });
    Route::middleware('can:handovers.manage')->group(function () {
        Route::get('hop-dong/{contract}/giao-do', [Admin\HandoverController::class, 'create'])->name('handovers.create');
        Route::post('hop-dong/{contract}/giao-do', [Admin\HandoverController::class, 'store'])->name('handovers.store');
    });
    Route::middleware('can:returns.manage')->group(function () {
        Route::get('tra-do', [Admin\ReturnController::class, 'index'])->name('returns.index');
        Route::get('hop-dong/{contract}/tra-do', [Admin\ReturnController::class, 'create'])->name('returns.create');
        Route::post('hop-dong/{contract}/tra-do', [Admin\ReturnController::class, 'store'])->name('returns.store');
    });
    Route::post('tra-do/{returnRecord}/duyet-phi', [Admin\ReturnController::class, 'approve'])->middleware('can:fees.approve')->name('returns.approve');

    // Thanh toán
    Route::middleware('can:payments.view')->group(function () {
        Route::get('thanh-toan', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('thanh-toan/{payment}/bien-nhan', [Admin\PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::get('cong-no', [Admin\PaymentController::class, 'debts'])->name('debts.index');
        Route::get('hoan-tien', [Admin\RefundController::class, 'index'])->name('refunds.index');
    });
    Route::middleware('can:payments.create')->group(function () {
        Route::get('thanh-toan/tao', [Admin\PaymentController::class, 'create'])->name('payments.create');
        Route::post('thanh-toan', [Admin\PaymentController::class, 'store'])->name('payments.store');
    });
    Route::post('hoan-tien', [Admin\RefundController::class, 'store'])->middleware('can:refunds.request')->name('refunds.store');
    Route::middleware('can:refunds.approve')->group(function () {
        Route::post('hoan-tien/{refund}/duyet', [Admin\RefundController::class, 'approve'])->name('refunds.approve');
        Route::post('hoan-tien/{refund}/tu-choi', [Admin\RefundController::class, 'reject'])->name('refunds.reject');
    });

    // Vệ sinh & bảo trì
    Route::get('bao-tri', [Admin\MaintenanceController::class, 'index'])->middleware('can:maintenance.view')->name('maintenance.index');
    Route::middleware('can:maintenance.manage')->group(function () {
        Route::post('bao-tri', [Admin\MaintenanceController::class, 'store'])->name('maintenance.store');
        Route::put('bao-tri/{task}', [Admin\MaintenanceController::class, 'update'])->name('maintenance.update');
    });
    Route::post('bao-tri/{task}/nghiem-thu', [Admin\MaintenanceController::class, 'complete'])->middleware('can:maintenance.approve')->name('maintenance.complete');

    // Giá & khuyến mãi
    Route::middleware('can:pricing.manage')->group(function () {
        Route::get('bang-gia', [Admin\PricingController::class, 'index'])->name('pricing.index');
        Route::post('bang-gia/quy-tac', [Admin\PricingController::class, 'store'])->name('pricing.store');
        Route::delete('bang-gia/quy-tac/{rule}', [Admin\PricingController::class, 'destroy'])->name('pricing.destroy');
        Route::post('bang-gia/san-pham', [Admin\PricingController::class, 'updatePrices'])->name('pricing.products');
    });
    Route::middleware('can:promotions.manage')->group(function () {
        Route::get('khuyen-mai', [Admin\PromotionController::class, 'index'])->name('promotions.index');
        Route::post('khuyen-mai', [Admin\PromotionController::class, 'store'])->name('promotions.store');
        Route::put('khuyen-mai/{promotion}', [Admin\PromotionController::class, 'update'])->name('promotions.update');
        Route::delete('khuyen-mai/{promotion}', [Admin\PromotionController::class, 'destroy'])->name('promotions.destroy');
    });

    // Báo cáo
    Route::get('bao-cao', [Admin\ReportController::class, 'index'])->middleware('can:reports.view')->name('reports.index');
    Route::get('bao-cao/xuat', [Admin\ReportController::class, 'export'])->middleware('can:reports.export')->name('reports.export');

    // Hệ thống
    Route::middleware('can:users.manage')->group(function () {
        Route::get('nhan-vien', [Admin\UserController::class, 'index'])->name('users.index');
        Route::post('nhan-vien', [Admin\UserController::class, 'store'])->name('users.store');
        Route::put('nhan-vien/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::post('nhan-vien/{user}/khoa', [Admin\UserController::class, 'toggle'])->name('users.toggle');
    });
    Route::middleware('can:roles.manage')->group(function () {
        Route::get('phan-quyen', [Admin\RoleController::class, 'index'])->name('roles.index');
        Route::post('phan-quyen', [Admin\RoleController::class, 'store'])->name('roles.store');
        Route::put('phan-quyen', [Admin\RoleController::class, 'update'])->name('roles.update');
        Route::delete('phan-quyen/{role}', [Admin\RoleController::class, 'destroy'])->name('roles.destroy');
    });
    Route::get('nhat-ky', [Admin\AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('cau-hinh', [Admin\SettingController::class, 'index'])->name('settings.index');
        Route::put('cau-hinh', [Admin\SettingController::class, 'update'])->name('settings.update');
    });
});
