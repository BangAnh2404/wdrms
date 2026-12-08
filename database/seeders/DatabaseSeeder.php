<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Handover;
use App\Models\InventoryItem;
use App\Models\InventoryReceipt;
use App\Models\MaintenanceTask;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\PriceRule;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Refund;
use App\Models\ReturnRecord;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Dữ liệu mẫu WDRMS: vai trò & quyền, tài khoản demo, danh mục, sản phẩm,
 * tài sản, khuyến mãi, quy tắc giá và ~6 tháng lịch sử giao dịch.
 * Mật khẩu mọi tài khoản demo: Password@123
 */
class DatabaseSeeder extends Seeder
{
    private array $codeSeq = [];
    private array $schedule = []; // item_id => [[start, end], ...]
    private array $staff = [];

    public function run(): void
    {
        mt_srand(2026);
        Cache::forget('wdrms_settings');

        $this->rolesAndPermissions();
        foreach (Setting::DEFAULTS as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        $this->users();
        $customers = $this->customers();
        $products = $this->catalog();
        $this->promotions();
        $this->history($customers, $products);
        $this->finishInventoryStates();

        $this->command?->info('WDRMS: đã tạo dữ liệu mẫu. Đăng nhập admin@wdrms.vn / Password@123');
    }

    // ------------------------------------------------------------------

    private function rolesAndPermissions(): void
    {
        foreach (config('wdrms.permissions') as $group => $perms) {
            foreach ($perms as $key => $label) {
                Permission::updateOrCreate(['key' => $key], ['group' => $group, 'label' => $label]);
            }
        }
        $all = Permission::pluck('id', 'key');
        foreach (config('wdrms.roles') as $slug => $def) {
            $role = Role::updateOrCreate(['slug' => $slug], ['name' => $def['name'], 'is_system' => true]);
            $ids = $def['permissions'] === '*' ? $all->values() : $all->only($def['permissions'])->values();
            $role->permissions()->sync($ids);
        }
    }

    private function users(): void
    {
        $roles = Role::pluck('id', 'slug');
        $list = [
            ['admin', 'Nguyễn Quản Trị', 'admin@wdrms.vn', '0901000001'],
            ['manager', 'Trần Thu Hà', 'manager@wdrms.vn', '0901000002'],
            ['staff', 'Lê Minh Anh', 'staff@wdrms.vn', '0901000003'],
            ['rental_staff', 'Phạm Ngọc Lan', 'rental@wdrms.vn', '0901000004'],
            ['cashier', 'Võ Thanh Tâm', 'cashier@wdrms.vn', '0901000005'],
            ['inventory_staff', 'Đặng Quốc Bảo', 'inventory@wdrms.vn', '0901000006'],
            ['inventory_staff', 'Hồ Thị Mai', 'mai.kho@wdrms.vn', '0901000007'],
        ];
        foreach ($list as [$role, $name, $email, $phone]) {
            $this->staff[$role] = User::create([
                'name' => $name, 'email' => $email, 'phone' => $phone, 'password' => 'Password@123',
                'role_id' => $roles[$role], 'status' => 'active', 'last_login_at' => now()->subHours(mt_rand(1, 72)),
            ]);
        }
    }

    private function customers(): array
    {
        $customerRole = Role::where('slug', 'customer')->value('id');
        $names = [
            ['Nguyễn Thị Hoa', '0912345678', 'customer@wdrms.vn', true],
            ['Trần Bảo Ngọc', '0912345679', 'ngoc.tran@gmail.com', true],
            ['Lê Phương Thảo', '0912345680', 'thao.le@gmail.com', true],
            ['Phạm Hoàng Yến', '0912345681', 'yen.pham@gmail.com', false],
            ['Hoàng Minh Châu', '0912345682', 'chau.hoang@gmail.com', true],
            ['Vũ Thùy Linh', '0912345683', null, false],
            ['Đỗ Khánh Vy', '0912345684', 'vy.do@gmail.com', false],
            ['Bùi Gia Hân', '0912345685', 'han.bui@gmail.com', true],
            ['Ngô Thanh Trúc', '0912345686', null, false],
            ['Dương Mỹ Duyên', '0912345687', 'duyen.duong@gmail.com', false],
            ['Lý Quỳnh Như', '0912345688', 'nhu.ly@gmail.com', false],
            ['Mai Anh Thư', '0912345689', null, false],
            ['Trịnh Hải Đăng', '0912345690', 'dang.trinh@gmail.com', false],
            ['Cao Minh Tuấn', '0912345691', 'tuan.cao@gmail.com', false],
        ];
        $out = [];
        foreach ($names as $i => [$name, $phone, $email, $hasAccount]) {
            $created = now()->subDays(200 - $i * 12);
            $userId = null;
            if ($hasAccount) {
                $userId = User::create(['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => 'Password@123', 'role_id' => $customerRole, 'status' => 'active'])->id;
            }
            $out[] = Customer::forceCreate([
                'code' => 'KH' . str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT), 'user_id' => $userId, 'name' => $name, 'phone' => $phone,
                'email' => $email, 'address' => ['Quận 1', 'Quận 3', 'Quận 7', 'Bình Thạnh', 'Thủ Đức', 'Phú Nhuận'][$i % 6] . ', TP. Hồ Chí Minh',
                'gender' => $i >= 12 ? 'male' : 'female', 'status' => 'active', 'created_at' => $created, 'updated_at' => $created,
                'note' => $i === 0 ? 'Số đo 84-62-90, cao 1m60. Ngày cưới dự kiến tháng 1.' : null,
            ]);
        }
        // Một khách bị hạn chế (FR-013)
        $out[13]->update(['status' => 'restricted', 'restricted_reason' => 'Làm hư hỏng trang phục nhiều lần, chưa thanh toán bồi thường', 'restricted_by' => $this->staff['manager']->id, 'restricted_at' => now()->subDays(20)]);

        return $out;
    }

    private function catalog(): array
    {
        $cats = [
            ['Váy cưới', 'vay-cuoi', 'Váy cưới ballgown, đuôi cá, chữ A cho cô dâu'],
            ['Áo dài cưới', 'ao-dai-cuoi', 'Áo dài truyền thống cho lễ gia tiên'],
            ['Vest chú rể', 'vest-chu-re', 'Vest may đo phong cách hiện đại'],
            ['Váy phù dâu', 'vay-phu-dau', 'Đầm phù dâu đồng bộ màu sắc'],
            ['Trang phục mẹ cô dâu/chú rể', 'trang-phuc-me', 'Áo dài, đầm sang trọng cho phụ huynh'],
            ['Phụ kiện cưới', 'phu-kien-cuoi', 'Khăn voan, vương miện, hoa cầm tay'],
            ['Giày cưới', 'giay-cuoi', 'Giày cao gót cô dâu'],
            ['Khác', 'khac', 'Các sản phẩm khác'],
        ];
        $c = [];
        foreach ($cats as $i => [$name, $slug, $desc]) {
            $c[$slug] = Category::create(['name' => $name, 'slug' => $slug, 'description' => $desc, 'sort_order' => $i, 'is_active' => true]);
        }
        // Danh mục con
        Category::create(['name' => 'Khăn voan & vương miện', 'slug' => 'khan-voan-vuong-mien', 'parent_id' => $c['phu-kien-cuoi']->id, 'sort_order' => 1, 'is_active' => true]);
        $flower = Category::create(['name' => 'Hoa cưới', 'slug' => 'hoa-cuoi', 'parent_id' => $c['phu-kien-cuoi']->id, 'sort_order' => 2, 'is_active' => true]);

        // [code, name, cat, image, size, color, material, brand, price/day, deposit, asset, units, featured, desc]
        $rows = [
            ['WD001', 'Váy cưới Ballgown Ivory Royal', 'vay-cuoi', 'vay-ballgown-ivory', 'M', 'Trắng ngà', 'Ren Pháp, lụa satin', 'Maison Blanche', 2500000, 5000000, 45000000, 3, true, 'Thiết kế ballgown cổ điển với phần thân ren Pháp đính ngọc trai thủ công, chân váy nhiều lớp tulle bồng bềnh – lựa chọn hoàn hảo cho tiệc cưới trong khách sạn.'],
            ['WD002', 'Váy cưới Ballgown Blush Dream', 'vay-cuoi', 'vay-ballgown-blush', 'S', 'Hồng phấn', 'Tulle, kim sa', 'Maison Blanche', 2200000, 4500000, 38000000, 2, true, 'Tông hồng phấn ngọt ngào, chân váy rắc kim sa lấp lánh dưới ánh đèn sân khấu.'],
            ['WD003', 'Váy cưới đuôi cá Champagne Grace', 'vay-cuoi', 'vay-mermaid-champagne', 'M', 'Champagne', 'Satin, ren', 'Atelier Lumière', 2800000, 6000000, 52000000, 2, true, 'Dáng đuôi cá ôm sát tôn đường cong, tông champagne sang trọng và hiện đại.'],
            ['WD004', 'Váy cưới đuôi cá Pure White', 'vay-cuoi', 'vay-mermaid-white', 'L', 'Trắng tinh', 'Crepe cao cấp', 'Atelier Lumière', 2600000, 5500000, 48000000, 2, false, 'Thiết kế tối giản thanh lịch, phù hợp cô dâu yêu phong cách minimalism.'],
            ['WD005', 'Váy cưới chữ A Pearl Garden', 'vay-cuoi', 'vay-aline-pearl', 'M', 'Trắng ngọc trai', 'Organza', 'Maison Blanche', 1900000, 4000000, 30000000, 3, true, 'Váy chữ A nhẹ nhàng, dễ di chuyển – lý tưởng cho tiệc cưới ngoài trời và chụp ảnh.'],
            ['WD006', 'Váy cưới chữ A Rosé', 'vay-cuoi', 'vay-aline-rose', 'S', 'Hồng đào', 'Chiffon', 'Rosé Bridal', 1700000, 3500000, 26000000, 2, false, 'Chất chiffon bay bổng với tông hồng đào ngọt ngào.'],
            ['AD001', 'Áo dài cưới Đỏ Song Hỷ', 'ao-dai-cuoi', 'aodai-do', 'M', 'Đỏ', 'Gấm thêu', 'Áo Dài Việt', 900000, 2000000, 12000000, 4, true, 'Áo dài gấm đỏ thêu hoa mẫu đơn và chữ Song Hỷ, kèm khăn vấn – dành cho lễ gia tiên.'],
            ['AD002', 'Áo dài cưới Trắng Ngọc', 'ao-dai-cuoi', 'aodai-trang', 'S', 'Trắng', 'Lụa tơ tằm', 'Áo Dài Việt', 950000, 2000000, 13000000, 3, false, 'Lụa tơ tằm trắng ngà, thêu tay hoa sen tinh tế.'],
            ['AD003', 'Áo dài cưới Vàng Hoàng Gia', 'ao-dai-cuoi', 'aodai-vang', 'M', 'Vàng', 'Gấm', 'Áo Dài Việt', 1000000, 2500000, 15000000, 2, true, 'Áo dài nhật bình vàng hoàng gia, phong cách cung đình Huế.'],
            ['AD004', 'Áo dài cưới Hồng Sen', 'ao-dai-cuoi', 'aodai-hong', 'L', 'Hồng', 'Lụa', 'Áo Dài Việt', 850000, 1800000, 10000000, 2, false, 'Sắc hồng sen dịu dàng, phù hợp lễ ăn hỏi.'],
            ['VS001', 'Vest chú rể Black Tuxedo', 'vest-chu-re', 'vest-den', 'L', 'Đen', 'Wool blend', 'Gentleman', 800000, 2000000, 9000000, 4, true, 'Tuxedo đen cổ sam kinh điển, kèm sơ mi trắng và nơ.'],
            ['VS002', 'Vest chú rể Navy Modern', 'vest-chu-re', 'vest-navy', 'M', 'Xanh navy', 'Wool', 'Gentleman', 750000, 2000000, 8500000, 3, false, 'Vest xanh navy slim-fit hiện đại, cà vạt champagne.'],
            ['VS003', 'Vest chú rể Beige Linen', 'vest-chu-re', 'vest-be', 'XL', 'Be', 'Linen', 'Gentleman', 700000, 1800000, 7000000, 2, false, 'Vest linen màu be cho tiệc cưới ngoài trời, bãi biển.'],
            ['BM001', 'Đầm phù dâu Blush Petal', 'vay-phu-dau', 'phu-dau-hong', 'Free', 'Hồng pastel', 'Chiffon', 'Rosé Bridal', 350000, 500000, 2500000, 6, false, 'Đầm phù dâu cúp ngực xòe nhẹ, đồng bộ cho cả nhóm.'],
            ['BM002', 'Đầm phù dâu Sage Garden', 'vay-phu-dau', 'phu-dau-sage', 'Free', 'Xanh sage', 'Chiffon', 'Rosé Bridal', 350000, 500000, 2500000, 6, false, 'Tông xanh sage thanh mát, hợp concept tiệc vườn.'],
            ['MO001', 'Áo dài mẹ cô dâu Tím Than', 'trang-phuc-me', 'me-co-dau', 'L', 'Tím than', 'Gấm', 'Áo Dài Việt', 600000, 1500000, 8000000, 3, false, 'Áo dài gấm tím than trang nhã cho mẹ cô dâu/chú rể.'],
            ['SH001', 'Giày cưới Pearl Heels', 'giay-cuoi', 'giay-cuoi', '37', 'Trắng ngà', 'Satin', 'Maison Blanche', 200000, 500000, 2000000, 4, false, 'Giày cao gót 7cm đính ngọc trai, êm chân suốt buổi tiệc.'],
            ['AC001', 'Khăn voan & vương miện Royal', 'phu-kien-cuoi', 'khan-voan', 'Free', 'Trắng', 'Tulle, pha lê', 'Maison Blanche', 250000, 800000, 3500000, 5, false, 'Bộ khăn voan dài 3m kèm vương miện pha lê.'],
            ['AC002', 'Hoa cầm tay Peony Lụa', 'hoa-cuoi', 'hoa-cam-tay', 'Free', 'Hồng', 'Hoa lụa cao cấp', 'Rosé Bridal', 150000, 300000, 1200000, 4, false, 'Bó hoa mẫu đơn lụa giữ form đẹp, dùng chụp ảnh và làm lễ.'],
        ];
        $products = [];
        foreach ($rows as [$code, $name, $cat, $img, $size, $color, $material, $brand, $price, $deposit, $asset, $units, $featured, $desc]) {
            $catId = $cat === 'hoa-cuoi' ? $flower->id : $c[$cat]->id;
            $path = "images/products/$img.svg";
            $p = Product::create([
                'code' => $code, 'sku' => 'SKU-' . $code . '-' . $size, 'name' => $name, 'slug' => Str::slug($name), 'category_id' => $catId,
                'description' => $desc, 'brand' => $brand, 'size' => $size, 'color' => $color, 'material' => $material,
                'rental_price' => $price, 'deposit_amount' => $deposit, 'asset_value' => $asset,
                'late_fee_per_day' => (int) round($price * 0.3 / 10000) * 10000, 'image' => $path, 'is_featured' => $featured, 'status' => 'active',
            ]);
            $p->images()->create(['path' => $path, 'is_primary' => true]);
            $received = now()->subDays(240);
            InventoryReceipt::forceCreate([
                'code' => 'NK' . $received->format('ymd') . str_pad((string) (count($products) + 1), 4, '0', STR_PAD_LEFT),
                'product_id' => $p->id, 'received_at' => $received, 'supplier' => $brand, 'quantity' => $units,
                'unit_value' => $asset, 'user_id' => $this->staff['inventory_staff']->id, 'note' => 'Nhập kho ban đầu',
                'created_at' => $received, 'updated_at' => $received,
            ]);
            for ($i = 1; $i <= $units; $i++) {
                $item = InventoryItem::create(['product_id' => $p->id, 'code' => $code . '-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'status' => 'available', 'acquired_at' => $received]);
                $item->statusLogs()->forceCreate(['inventory_item_id' => $item->id, 'to_status' => 'available', 'reason' => 'Nhập kho ban đầu', 'user_id' => $this->staff['inventory_staff']->id, 'created_at' => $received, 'updated_at' => $received]);
                $this->schedule[$item->id] = [];
            }
            $products[] = $p->load('items');
        }
        // Một sản phẩm đã ngừng kinh doanh (FR-019)
        $old = Product::create(['code' => 'WD000', 'sku' => 'SKU-WD000-M', 'name' => 'Váy cưới Vintage 2022 (ngừng)', 'slug' => 'vay-cuoi-vintage-2022', 'category_id' => $c['vay-cuoi']->id, 'rental_price' => 1500000, 'deposit_amount' => 3000000, 'image' => 'images/products/vay-aline-pearl.svg', 'status' => 'discontinued', 'size' => 'M', 'color' => 'Trắng']);
        InventoryItem::create(['product_id' => $old->id, 'code' => 'WD000-01', 'status' => 'retired', 'condition_note' => 'Đã ngừng sử dụng']);

        return $products;
    }

    private function promotions(): void
    {
        $ao = Category::where('slug', 'ao-dai-cuoi')->value('id');
        Promotion::create(['code' => 'CUOI2027', 'name' => 'Ưu đãi mùa cưới 2027', 'type' => 'percent', 'value' => 10, 'max_discount' => 2000000, 'min_order' => 3000000, 'usage_limit' => 100, 'used_count' => 0, 'starts_at' => now()->subMonth(), 'ends_at' => now()->addMonths(6), 'is_active' => true]);
        Promotion::create(['code' => 'WELCOME500', 'name' => 'Chào mừng khách hàng mới', 'type' => 'fixed', 'value' => 500000, 'min_order' => 2000000, 'usage_limit' => 50, 'used_count' => 0, 'starts_at' => now()->subMonths(3), 'ends_at' => now()->addMonths(3), 'is_active' => true]);
        Promotion::create(['code' => 'AODAI15', 'name' => 'Giảm 15% áo dài lễ gia tiên', 'type' => 'percent', 'value' => 15, 'min_order' => 0, 'category_id' => $ao, 'starts_at' => now()->subMonths(2), 'ends_at' => now()->addMonths(2), 'is_active' => true]);
        Promotion::create(['code' => 'SUMMER26', 'name' => 'Khuyến mãi hè 2026', 'type' => 'percent', 'value' => 20, 'min_order' => 0, 'usage_limit' => 30, 'used_count' => 12, 'starts_at' => '2026-06-01', 'ends_at' => '2026-08-31', 'is_active' => true]);

        $year = now()->year;
        PriceRule::create(['name' => 'Mùa cưới cuối năm', 'start_date' => "$year-10-01", 'end_date' => "$year-12-31", 'adjust_percent' => 15, 'min_days' => 1, 'is_active' => true]);
        PriceRule::create(['name' => 'Cao điểm trước Tết', 'start_date' => ($year + 1) . '-01-10', 'end_date' => ($year + 1) . '-02-10', 'adjust_percent' => 25, 'min_days' => 1, 'is_active' => true]);
        PriceRule::create(['name' => 'Áo dài lễ hỏi mùa xuân', 'category_id' => $ao, 'start_date' => ($year + 1) . '-02-11', 'end_date' => ($year + 1) . '-04-30', 'adjust_percent' => -10, 'min_days' => 2, 'is_active' => true]);
    }

    // ------------------------------------------------------------------
    // Lịch sử giao dịch
    // ------------------------------------------------------------------

    private function code(string $prefix, Carbon $date): string
    {
        $key = $prefix . $date->format('ymd');
        $this->codeSeq[$key] = ($this->codeSeq[$key] ?? 0) + 1;

        return $key . str_pad((string) $this->codeSeq[$key], 4, '0', STR_PAD_LEFT);
    }

    private function freeItem(Product $product, Carbon $start, Carbon $end): ?InventoryItem
    {
        foreach ($product->items as $item) {
            $ok = true;
            foreach ($this->schedule[$item->id] as [$s, $e]) {
                if ($start->lte($e->copy()->addDays(1)) && $end->gte($s->copy()->subDays(1))) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return $item;
            }
        }

        return null;
    }

    private function history(array $customers, array $products): void
    {
        $byCode = collect($products)->keyBy('code');
        $main = ['WD001', 'WD002', 'WD003', 'WD004', 'WD005', 'WD006', 'AD001', 'AD002', 'AD003', 'AD004'];
        $extras = ['VS001', 'VS002', 'VS003', 'BM001', 'BM002', 'MO001', 'SH001', 'AC001', 'AC002'];

        // Hoàn tất trong quá khứ: ~4-7 đơn / tháng trong 6 tháng
        for ($m = 6; $m >= 1; $m--) {
            $count = mt_rand(4, 7);
            for ($i = 0; $i < $count; $i++) {
                $pickup = now()->startOfMonth()->subMonths($m)->addDays(mt_rand(0, 26));
                $codes = [$main[array_rand($main)]];
                if (mt_rand(0, 1)) {
                    $codes[] = $extras[array_rand($extras)];
                }
                $stage = mt_rand(1, 10) === 1 ? 'cancelled' : 'completed';
                $this->makeRental($customers[mt_rand(0, 12)], array_map(fn ($c) => $byCode[$c], $codes), $pickup, mt_rand(2, 4), $stage);
            }
        }
        // Tháng hiện tại & tương lai
        $this->makeRental($customers[1], [$byCode['WD003'], $byCode['VS001']], now()->subDays(12), 3, 'completed', true);
        $this->makeRental($customers[2], [$byCode['AD001']], now()->subDays(8), 3, 'returned_fee');
        $this->makeRental($customers[4], [$byCode['WD001'], $byCode['AC001']], now()->subDays(2), 3, 'active');
        $this->makeRental($customers[7], [$byCode['WD005'], $byCode['SH001']], now()->subDays(4), 2, 'active'); // quá hạn
        $this->makeRental($customers[3], [$byCode['VS002']], now()->subDay(), 3, 'active');
        $this->makeRental($customers[0], [$byCode['WD002'], $byCode['AD003']], now()->addDays(3), 3, 'contract_pending');
        $this->makeRental($customers[5], [$byCode['BM001'], $byCode['BM001'], $byCode['BM001']], now()->addDays(5), 2, 'contract_active');
        $this->makeRental($customers[8], [$byCode['WD006']], now()->addDays(9), 2, 'confirmed');
        $this->makeRental($customers[0], [$byCode['WD003']], now()->addDays(20), 3, 'pending');
        $this->makeRental($customers[9], [$byCode['AD002'], $byCode['MO001']], now()->addDays(14), 2, 'pending');
        $this->makeRental($customers[10], [$byCode['VS003']], now()->addDays(25), 2, 'pending');
        $this->makeRental($customers[11], [$byCode['WD004']], now()->addDays(6), 3, 'cancelled');
    }

    /** @param Product[] $products */
    private function makeRental(Customer $customer, array $products, Carbon $pickup, int $days, string $stage, bool $damaged = false): void
    {
        $pickup = $pickup->copy()->startOfDay();
        $return = $pickup->copy()->addDays($days);
        $lines = [];
        foreach ($products as $p) {
            $item = $this->freeItem($p, $pickup, $return);
            if (! $item) {
                return; // hết tài sản – bỏ qua đơn này
            }
            $this->schedule[$item->id][] = [$pickup, $return];
            $lines[] = [$p, $item];
        }

        $created = $pickup->copy()->subDays(mt_rand(5, 20))->setTime(mt_rand(9, 20), mt_rand(0, 59));
        if ($created->isFuture()) {
            $created = now()->subHours(mt_rand(2, 30));
        }
        $subtotal = array_sum(array_map(fn ($l) => $l[0]->rental_price * $days, $lines));
        $discount = $subtotal >= 6000000 && mt_rand(0, 2) === 0 ? min(2000000, (int) round($subtotal * 0.1)) : 0;
        $deposit = array_sum(array_map(fn ($l) => $l[0]->deposit_amount, $lines));
        $online = (bool) $customer->user_id && mt_rand(0, 1);
        $rental = $this->staff['rental_staff'];
        $cashier = $this->staff['cashier'];

        $bookingStatus = match ($stage) {
            'pending' => 'pending', 'confirmed' => 'confirmed', 'contract_pending' => 'confirmed',
            'cancelled' => 'cancelled', 'completed' => 'completed', default => 'contracted',
        };
        $booking = Booking::forceCreate([
            'code' => $this->code('BK', $created), 'customer_id' => $customer->id,
            'pickup_date' => $pickup, 'return_date' => $return, 'rental_days' => $days,
            'subtotal' => $subtotal, 'discount' => $discount, 'total' => $subtotal - $discount, 'deposit' => $deposit,
            'contact_name' => $customer->name, 'contact_phone' => $customer->phone,
            'status' => $bookingStatus, 'source' => $online ? 'online' : 'store',
            'created_by' => $online ? null : $this->staff['staff']->id,
            'confirmed_by' => $bookingStatus !== 'pending' ? $rental->id : null,
            'confirmed_at' => $bookingStatus !== 'pending' ? $created->copy()->addHours(3) : null,
            'cancel_reason' => $stage === 'cancelled' ? 'Khách đổi ngày cưới' : null,
            'cancelled_at' => $stage === 'cancelled' ? $created->copy()->addDays(2) : null,
            'created_at' => $created, 'updated_at' => $created,
        ]);
        foreach ($lines as [$p, $item]) {
            $booking->items()->create(['product_id' => $p->id, 'inventory_item_id' => $item->id, 'unit_price' => $p->rental_price, 'days' => $days, 'deposit' => $p->deposit_amount, 'line_total' => $p->rental_price * $days]);
        }
        if ($stage === 'cancelled') {
            foreach ($lines as [, $item]) {
                array_pop($this->schedule[$item->id]);
            }
        }
        if (in_array($stage, ['pending', 'confirmed', 'cancelled'], true)) {
            if ($stage === 'confirmed') {
                foreach ($lines as [, $item]) {
                    $item->update(['status' => 'reserved']);
                }
            }
            if ($stage === 'pending' && $customer->user_id) {
                SystemNotification::create(['user_id' => $this->staff['rental_staff']->id, 'type' => 'booking', 'title' => 'Booking mới cần xác nhận', 'message' => "{$booking->code} – {$customer->name}", 'link' => route('admin.bookings.show', $booking, false)]);
            }

            return;
        }

        // ---- Hợp đồng
        $cCreated = $created->copy()->addHours(5);
        $contractStatus = match ($stage) { 'contract_pending' => 'pending_confirmation', 'completed' => 'completed', default => 'active' };
        $contract = Contract::forceCreate([
            'code' => $this->code('HD', $cCreated), 'booking_id' => $booking->id, 'customer_id' => $customer->id,
            'start_date' => $pickup, 'end_date' => $return, 'rental_total' => $booking->total, 'discount' => $discount, 'deposit' => $deposit,
            'lessor_info' => ['name' => Setting::get('store_name'), 'address' => Setting::get('store_address'), 'phone' => Setting::get('store_phone'), 'email' => Setting::get('store_email')],
            'customer_info' => ['name' => $customer->name, 'phone' => $customer->phone, 'email' => $customer->email, 'address' => $customer->address, 'code' => $customer->code],
            'terms' => Setting::get('contract_terms'), 'late_policy' => Setting::get('late_policy'), 'damage_policy' => Setting::get('damage_policy'),
            'status' => $contractStatus,
            'customer_accepted_at' => $stage === 'contract_pending' ? null : $cCreated->copy()->addHour(),
            'created_by' => $rental->id,
            'confirmed_by' => $stage === 'contract_pending' ? null : $rental->id,
            'confirmed_at' => $stage === 'contract_pending' ? null : $cCreated->copy()->addHours(2),
            'created_at' => $cCreated, 'updated_at' => $cCreated,
        ]);
        foreach ($lines as [$p, $item]) {
            $contract->items()->create(['product_id' => $p->id, 'inventory_item_id' => $item->id, 'product_name' => $p->name, 'unit_price' => $p->rental_price, 'days' => $days, 'deposit' => $p->deposit_amount, 'late_fee_per_day' => $p->late_fee_per_day, 'line_total' => $p->rental_price * $days]);
        }

        $pay = function (string $type, int $amount, Carbon $at, string $status = 'success') use ($contract, $customer, $cashier) {
            if ($amount <= 0) {
                return;
            }
            $method = ['cash', 'transfer', 'transfer', 'online'][mt_rand(0, 3)];
            Payment::forceCreate([
                'code' => $this->code('PT', $at), 'contract_id' => $contract->id, 'customer_id' => $customer->id, 'type' => $type,
                'amount' => $amount, 'method' => $method, 'reference' => $method === 'cash' ? null : 'FT' . mt_rand(10000000, 99999999),
                'status' => $status, 'paid_at' => $at, 'user_id' => $cashier->id, 'created_at' => $at, 'updated_at' => $at,
            ]);
        };

        if ($stage === 'contract_pending') {
            $pay('deposit', (int) round($deposit / 2), $cCreated->copy()->addHour());
            foreach ($lines as [, $item]) {
                $item->update(['status' => 'reserved']);
            }

            return;
        }
        $pay('deposit', $deposit, $cCreated->copy()->addHour());
        if ($stage === 'contract_active') {
            foreach ($lines as [, $item]) {
                $item->update(['status' => 'reserved']);
            }

            return;
        }

        // ---- Giao đồ
        $handedAt = $pickup->copy()->setTime(mt_rand(8, 11), mt_rand(0, 59));
        $pay('rental', $booking->total, $handedAt->copy()->subMinutes(20));
        Handover::forceCreate([
            'code' => $this->code('GN', $handedAt), 'contract_id' => $contract->id, 'handed_at' => $handedAt, 'staff_id' => $rental->id,
            'receiver_name' => $customer->name, 'receiver_phone' => $customer->phone,
            'condition_note' => 'Trang phục sạch, nguyên vẹn, đủ phụ kiện.', 'accessories' => 'Túi bảo quản, móc treo',
            'customer_confirmed' => true, 'created_at' => $handedAt, 'updated_at' => $handedAt,
        ]);
        if ($stage === 'active') {
            foreach ($lines as [, $item]) {
                $item->update(['status' => 'rented']);
            }

            return;
        }

        // ---- Trả đồ
        $late = mt_rand(1, 8) === 1 ? 1 : 0;
        $returnedAt = $return->copy()->addDays($late)->setTime(mt_rand(14, 19), mt_rand(0, 59));
        $lateFee = $late * array_sum(array_map(fn ($l) => $l[0]->late_fee_per_day, $lines));
        $damageFee = $damaged || $stage === 'returned_fee' ? 800000 : 0;
        $record = ReturnRecord::forceCreate([
            'code' => $this->code('TR', $returnedAt), 'contract_id' => $contract->id, 'returned_at' => $returnedAt, 'staff_id' => $rental->id,
            'returned_by' => $customer->name, 'late_days' => $late, 'late_fee' => $lateFee, 'damage_fee' => $damageFee,
            'fee_status' => $damageFee ? ($stage === 'returned_fee' ? 'pending' : 'approved') : 'none',
            'approved_by' => $damageFee && $stage !== 'returned_fee' ? $this->staff['manager']->id : null,
            'approved_at' => $damageFee && $stage !== 'returned_fee' ? $returnedAt->copy()->addHours(2) : null,
            'note' => $damageFee ? 'Gấu váy bị rách khoảng 5cm, có vết ố rượu vang.' : null,
            'created_at' => $returnedAt, 'updated_at' => $returnedAt,
        ]);
        foreach ($lines as $idx => [$p, $item]) {
            $hasDamage = $damageFee && $idx === 0;
            $record->items()->create([
                'inventory_item_id' => $item->id, 'condition' => $hasDamage ? 'minor_damage' : (mt_rand(0, 1) ? 'normal' : 'dirty'),
                'damage_type' => $hasDamage ? 'Rách gấu, vết ố' : null, 'proposed_fee' => $hasDamage ? $damageFee : 0,
                'approved_fee' => $hasDamage && $stage !== 'returned_fee' ? $damageFee : null,
            ]);
            $taskDone = $stage === 'completed' && $returnedAt->lt(now()->subDays(3));
            MaintenanceTask::forceCreate([
                'code' => $this->code('MT', $returnedAt), 'inventory_item_id' => $item->id, 'return_record_id' => $record->id,
                'type' => $hasDamage ? 'repair' : 'cleaning', 'description' => $hasDamage ? 'Sửa gấu váy, tẩy vết ố' : 'Giặt hấp tiêu chuẩn sau thuê',
                'estimated_cost' => $hasDamage ? 500000 : 150000, 'actual_cost' => $taskDone ? ($hasDamage ? 450000 : 150000) : 0,
                'assigned_to' => $this->staff['inventory_staff']->id, 'start_date' => $returnedAt, 'completed_date' => $taskDone ? $returnedAt->copy()->addDays(2) : null,
                'progress' => $taskDone ? 100 : 30, 'status' => $taskDone ? 'completed' : 'in_progress', 'created_by' => $rental->id,
                'inspected_by' => $taskDone ? $this->staff['inventory_staff']->id : null, 'result_note' => $taskDone ? 'Đạt' : null,
                'created_at' => $returnedAt, 'updated_at' => $returnedAt,
            ]);
            if (! $taskDone) {
                $item->update(['status' => $hasDamage ? 'repairing' : 'cleaning']);
            }
            $item->statusLogs()->forceCreate(['inventory_item_id' => $item->id, 'from_status' => 'rented', 'to_status' => 'returned', 'reason' => "Nhận trả từ {$contract->code}", 'user_id' => $rental->id, 'created_at' => $returnedAt, 'updated_at' => $returnedAt]);
        }

        $contract->update(['late_fee' => $lateFee, 'damage_fee' => $stage === 'returned_fee' ? 0 : $damageFee]);
        if ($stage === 'returned_fee') {
            SystemNotification::create(['user_id' => $this->staff['manager']->id, 'type' => 'warning', 'title' => 'Phí hư hỏng chờ phê duyệt', 'message' => "{$contract->code}: " . money($damageFee), 'link' => route('admin.returns.show', $record, false)]);

            return;
        }

        // ---- Quyết toán: phí phát sinh khấu trừ vào cọc, hoàn phần còn lại
        $fees = $lateFee + $damageFee;
        $contract->update(['deposit_deduction' => min($fees, $deposit), 'completed_at' => $returnedAt->copy()->addHours(3)]);
        $refundAt = $returnedAt->copy()->addHours(4);
        if ($deposit - $fees > 0) {
            Refund::forceCreate([
                'code' => $this->code('RF', $refundAt), 'contract_id' => $contract->id, 'customer_id' => $customer->id, 'type' => 'deposit',
                'amount' => $deposit - min($fees, $deposit), 'method' => 'transfer', 'reason' => 'Hoàn cọc sau quyết toán' . ($fees ? ' (đã khấu trừ phí ' . money($fees) . ')' : ''),
                'status' => 'approved', 'requested_by' => $cashier->id, 'approved_by' => $this->staff['manager']->id, 'approved_at' => $refundAt,
                'created_at' => $refundAt, 'updated_at' => $refundAt,
            ]);
        }
    }

    private function finishInventoryStates(): void
    {
        // Một chiếc thất lạc & một chiếc hư hỏng chờ thanh lý để báo cáo có dữ liệu
        InventoryItem::where('code', 'AC002-04')->where('status', 'available')
            ->update(['status' => 'lost', 'condition_note' => 'Khách làm thất lạc, đã bồi thường']);
        InventoryItem::where('code', 'SH001-04')->where('status', 'available')
            ->update(['status' => 'damaged', 'condition_note' => 'Gãy gót, chờ đánh giá sửa chữa']);

        AuditLog::create(['user_id' => $this->staff['admin']->id, 'action' => 'system.seed', 'description' => 'Khởi tạo dữ liệu mẫu WDRMS', 'result' => 'success', 'ip_address' => '127.0.0.1']);
        Cache::forget('wdrms_settings');
    }
}
