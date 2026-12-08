<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)]);

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'store_name' => 'required|string|max:150',
            'store_address' => 'required|string|max:255',
            'store_phone' => 'required|string|max:30',
            'store_email' => 'required|email',
            'cleaning_buffer_days' => 'required|integer|min:0|max:14',
            'default_late_fee_per_day' => 'required|integer|min:0',
            'cancel_refund_percent' => 'required|integer|min:0|max:100',
            'min_booking_lead_days' => 'required|integer|min:0|max:60',
            'max_rental_days' => 'required|integer|min:1|max:90',
            'contract_terms' => 'required|string|max:10000',
            'late_policy' => 'required|string|max:5000',
            'damage_policy' => 'required|string|max:5000',
        ]);
        $old = [];
        foreach ($data as $key => $value) {
            if ((string) Setting::get($key) !== (string) $value) {
                $old[$key] = Setting::get($key);
            }
            Setting::put($key, $value);
        }
        if ($old) {
            AuditService::log('settings.update', null, 'Cập nhật cấu hình hệ thống', $old, array_intersect_key($data, $old));
        }

        return back()->with('success', 'Đã lưu cấu hình. Thay đổi chính sách chỉ áp dụng cho hợp đồng mới (BR-013).');
    }
}
