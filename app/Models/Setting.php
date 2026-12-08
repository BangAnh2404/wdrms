<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'store_name' => 'Maison Blanche Bridal',
        'store_address' => '68 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh',
        'store_phone' => '0909 123 456',
        'store_email' => 'hello@wdrms.vn',
        'cleaning_buffer_days' => '1',
        'default_late_fee_per_day' => '200000',
        'cancel_refund_percent' => '70',
        'min_booking_lead_days' => '1',
        'max_rental_days' => '14',
        'contract_terms' => "1. Bên thuê có trách nhiệm giữ gìn trang phục trong suốt thời gian thuê.\n2. Bên thuê không được tự ý sửa, cắt, nhuộm hoặc giặt trang phục.\n3. Tiền đặt cọc được hoàn lại sau khi trừ các khoản phí hợp lệ (nếu có).\n4. Hợp đồng có hiệu lực khi hai bên xác nhận và bên thuê đã thanh toán tiền cọc.",
        'late_policy' => 'Trả trễ sẽ tính phí theo số ngày trễ × đơn giá phạt/ngày của từng sản phẩm ghi trong hợp đồng.',
        'damage_policy' => 'Hư hỏng, thiếu phụ kiện hoặc thất lạc sẽ được ghi nhận kèm hình ảnh và tính phí sửa chữa/bồi thường theo giá trị tài sản, sau khi quản lý phê duyệt.',
    ];

    public static function get(string $key, $default = null)
    {
        $all = Cache::rememberForever('wdrms_settings', fn () => static::query()->pluck('value', 'key')->all());

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('wdrms_settings');
    }
}
