# WDRMS – Wedding Dress Rental Management System

Hệ thống quản lý cho thuê đồ cưới, xây dựng theo **SRS WDRMS v1.0**.
Laravel (MVC) · Blade · Bootstrap 5 · MySQL · Chart.js · Bootstrap Icons.

## 1. Cài đặt trên Laragon (khoảng 3 phút)

Yêu cầu: Laragon đã bật **Start All** (Apache/Nginx + MySQL), PHP **8.2 trở lên**, có Composer (Laragon có sẵn).

### Cách nhanh (khuyên dùng)
1. Giải nén file zip vào `C:\laragon\www` → bạn sẽ có `C:\laragon\www\CAI-DAT-WDRMS.bat` và thư mục `wdrms-source`.
2. Mở **Laragon → Terminal**, chạy:
   ```
   cd C:\laragon\www
   CAI-DAT-WDRMS.bat
   ```
   Script sẽ: tạo dự án Laravel `wdrms` → chép mã nguồn WDRMS đè lên → tạo database `wdrms` → migrate + seed dữ liệu mẫu.
3. Trong Laragon chọn **Menu → Apache → Reload** (hoặc Stop/Start All) để có tên miền ảo.
4. Mở **http://wdrms.test** (hoặc `http://localhost/wdrms/public`).

### Cách thủ công
```
cd C:\laragon\www
composer create-project "laravel/laravel:>=11.0" wdrms
xcopy /E /Y /I wdrms-source\* wdrms\
cd wdrms
php artisan wdrms:install
```
Tùy chọn: `php artisan wdrms:install --db=ten_db --user=root --password=matkhau --url=http://wdrms.test --no-seed`

## 2. Tài khoản demo (mật khẩu chung: `Password@123`)

| Vai trò | Email | Khu vực |
|---|---|---|
| Administrator | admin@wdrms.vn | Toàn quyền, phân quyền, cấu hình, audit log |
| Manager | manager@wdrms.vn | Sản phẩm, giá, nhân viên, phê duyệt, báo cáo |
| Staff | staff@wdrms.vn | Khách hàng, hỗ trợ booking, giao/trả |
| Rental Staff | rental@wdrms.vn | Xác nhận booking, hợp đồng, giao nhận, trả đồ |
| Cashier | cashier@wdrms.vn | Thanh toán, cọc, công nợ, yêu cầu hoàn tiền |
| Inventory Staff | inventory@wdrms.vn | Kho, tài sản, vệ sinh, sửa chữa |
| Customer | customer@wdrms.vn | Website khách hàng: đặt thuê, hợp đồng, thanh toán |

## 3. Quy trình nghiệp vụ để thử (SRS 1.2.2)
1. **Khách** (customer@wdrms.vn): Bộ sưu tập → chọn ngày nhận/trả → kiểm tra lịch → thêm giỏ → nhập mã `CUOI2027` → gửi đặt thuê.
2. **Rental Staff**: Booking → Xác nhận → Sinh hợp đồng.
3. **Khách**: Tài khoản → Hợp đồng → tích đồng ý điều khoản.
4. **Cashier**: Hợp đồng → Thu tiền (Tiền cọc).
5. **Rental Staff**: Kích hoạt hợp đồng → Giao đồ (ảnh hiện trạng, khách xác nhận) → Thu tiền thuê.
6. **Rental Staff**: Nhận trả đồ → chọn tình trạng từng món, phí hư hỏng + ảnh bằng chứng.
7. **Manager**: Duyệt phí hư hỏng → Quyết toán (khấu trừ cọc) → Duyệt yêu cầu hoàn cọc.
8. **Inventory Staff**: Vệ sinh & bảo trì → Nghiệm thu đạt → tài sản về *Sẵn sàng*.

## 4. Đối chiếu SRS chính
| Yêu cầu | Cách đáp ứng |
|---|---|
| RBAC, kiểm tra quyền ở backend (FR-006→008, NFR-006/007) | Bảng `roles`, `permissions`, `permission_role`; mọi route quản trị có middleware `can:<permission>`; ma trận phân quyền chỉnh được tại *Phân quyền* |
| Không đặt trùng tài sản (FR-022, FR-028, BR-005) | `AvailabilityService` + khóa `lockForUpdate` khi phân bổ, có tính thời gian vệ sinh giữa 2 lần thuê |
| Mẫu ↔ tài sản vật lý (FR-020) | `products` (mẫu) và `inventory_items` (từng chiếc, mã riêng, trạng thái riêng, lịch sử) |
| Lưu giá tại thời điểm xác nhận (BR-008/009) | Giá, điều khoản, thông tin khách được sao chép vào booking/hợp đồng |
| Tiền tệ chính xác (SRS 7.3) | Lưu số nguyên VND (`bigint`), không dùng số thực |
| Tài sản trả về không tự Available (BR-015, FR-054) | Trả đồ → Vệ sinh/Sửa chữa → chỉ nghiệm thu đạt mới về Sẵn sàng |
| Phí hư hỏng cần bằng chứng & phê duyệt (BR-014) | Bắt buộc ảnh khi có phí; trạng thái *Chờ duyệt phí* đến khi Manager duyệt |
| Hoàn tiền theo quyền (BR-017, FR-049) | Cashier tạo yêu cầu, Manager/Admin duyệt; lưu lý do & lịch sử |
| Audit log bất biến (FR-068→070) | Bảng `audit_logs`, model chặn sửa/xóa; lưu giá trị trước/sau, IP |
| Báo cáo (FR-063→067) | Doanh thu theo ngày/tháng/năm/sản phẩm/nhóm, đơn thuê, sản phẩm, khách hàng; xuất CSV (Excel) & In/PDF |
| Hợp đồng/biên bản PDF (FR-034, FR-040) | Trang in riêng – dùng *In → Lưu PDF* của trình duyệt |

## 5. Ghi chú
- Quên mật khẩu: với `MAIL_MAILER=log`, liên kết đặt lại nằm trong `storage/logs/laravel.log`. Cấu hình SMTP trong `.env` để gửi email thật.
- Ảnh sản phẩm mẫu là minh họa SVG; tải ảnh thật trong *Sản phẩm → Sửa → Hình ảnh*.
- Ngoài phạm vi bản cơ sở (SRS 10.3): app mobile native, AI thử đồ, chữ ký số chuyên dụng, hóa đơn điện tử chính thức, đa chi nhánh nâng cao.
