# HỆ THỐNG QUẢN LÝ VÀ THEO DÕI GIAO – NHẬN HÀNG BẰNG MÃ QR

## 1. Giới thiệu đề tài

Đề tài xây dựng hệ thống quản lý và theo dõi giao – nhận hàng hóa bằng mã QR nhằm hỗ trợ quản lý đơn hàng, phân công nhân viên vận chuyển, cập nhật trạng thái giao hàng và tra cứu thông tin đơn hàng.

Hệ thống được xây dựng bằng PHP và MySQL, sử dụng XAMPP làm môi trường phát triển và chạy thử nghiệm.

## 2. Công nghệ sử dụng

- **Ngôn ngữ lập trình:** PHP 8+
- **Cơ sở dữ liệu:** MySQL
- **Kết nối cơ sở dữ liệu:** MySQLi
- **Giao diện:** HTML, CSS, Bootstrap 5
- **JavaScript:** Xử lý tương tác giao diện
- **Mã QR:** QRCode.js
- **Quét mã QR:** html5-qrcode
- **Môi trường chạy:** XAMPP
- **Công cụ phát triển:** Visual Studio Code, phpMyAdmin

## 3. Các chức năng chính

### 3.1. Quản trị viên (Admin)

- Quản lý tài khoản người dùng.
- Quản lý đơn hàng.
- Theo dõi tình trạng hoạt động của hệ thống.
- Xem thống kê đơn hàng theo trạng thái.

### 3.2. Nhân viên kho (Warehouse)

- Tạo và quản lý đơn hàng.
- Cập nhật thông tin đơn hàng.
- Phân công nhân viên vận chuyển.
- Theo dõi quá trình giao nhận hàng hóa.

### 3.3. Nhân viên vận chuyển (Shipper)

- Xem danh sách đơn hàng được phân công.
- Xem thông tin chi tiết đơn hàng.
- Cập nhật trạng thái giao hàng.
- Ghi nhận kết quả giao nhận.

### 3.4. Chức năng chung

- Đăng nhập và phân quyền theo vai trò.
- Tạo mã đơn hàng và mã QR riêng cho từng đơn.
- Hiển thị mã QR trong trang chi tiết đơn hàng.
- Quét mã QR bằng camera.
- Tìm kiếm và lọc đơn hàng.
- Lưu lịch sử cập nhật trạng thái.
- Tra cứu thông tin và trạng thái đơn hàng.

## 4. Cấu trúc thư mục repository

```text
qr-giao-nhan/
│
├── README.md
│
├── setup/
│   ├── database/
│   │   ├── qr_giao_nhan.sql
│   │   └── sample-data.sql
│   └── INSTALL.md
│
├── scr/
│   ├── config.php
│   ├── login.php
│   ├── logout.php
│   ├── index.php
│   ├── orders.php
│   ├── order_form.php
│   ├── order_view.php
│   ├── scan.php
│   ├── tracking.php
│   ├── partials/
│   └── assets/
│
├── progress-report/
│
├── thesis/
│   ├── doc/
│   ├── pdf/
│   ├── html/
│   ├── abs/
│   └── refs/
│
├── soft/
│
└── docker/
```

**Chức năng các thư mục:**

| Thư mục | Nội dung |
|---|---|
| `setup/` | Tài liệu cài đặt và dữ liệu cơ sở dữ liệu |
| `scr/` | Mã nguồn chương trình |
| `progress-report/` | Báo cáo tiến độ thực hiện đề tài |
| `thesis/doc/` | Báo cáo dạng Word |
| `thesis/pdf/` | Báo cáo dạng PDF |
| `thesis/html/` | Tài liệu dạng HTML |
| `thesis/abs/` | Slide thuyết trình và video |
| `thesis/refs/` | Tài liệu tham khảo |
| `soft/` | Phần mềm liên quan |
| `docker/` | Các tệp cấu hình Docker nếu có |

## 5. Hướng dẫn cài đặt bằng XAMPP

### Bước 1. Chuẩn bị môi trường

Cài đặt XAMPP và khởi động hai dịch vụ:

- Apache
- MySQL

### Bước 2. Đưa mã nguồn vào XAMPP

Sao chép nội dung thư mục `scr/` vào:

```text
C:\xampp\htdocs\qr-giao-nhan\
```

### Bước 3. Tạo cơ sở dữ liệu

1. Mở trình duyệt và truy cập `http://localhost/phpmyadmin`.
2. Tạo database có tên `qr_giao_nhan`.
3. Chọn database vừa tạo.
4. Chọn tab **Import**.
5. Nhập file `setup/database/qr_giao_nhan.sql`.
6. Nếu muốn có dữ liệu thử nghiệm, tiếp tục Import file `setup/database/sample-data.sql`.

### Bước 4. Cấu hình kết nối MySQL

Kiểm tra file `config.php` và điều chỉnh thông tin kết nối theo máy tính đang sử dụng.

Thông tin mặc định của XAMPP thường là:

- Host: `localhost`
- Username: `root`
- Password: để trống
- Database: `qr_giao_nhan`

Không sử dụng mật khẩu hoặc thông tin kết nối nhạy cảm trong repository công khai.

### Bước 5. Truy cập hệ thống

Mở trình duyệt và truy cập:

```text
http://localhost/qr-giao-nhan/login.php
```

## 6. Tài khoản đăng nhập thử nghiệm

Tài khoản demo được cung cấp trong file dữ liệu mẫu nếu có:

| Vai trò       | Tên đăng nhập | Mật khẩu    |
|---------------|---------------|-------------|
| Quản trị viên | `admin01`     | Admin@123   |
| Nhân viên kho | `kho01`       | Kho@123     |
| Shipper1      | `shipper01`   | Shipper@123 |
| Shipper2      | `shipper02`   | Shipper@123 |
| Shipper3      | `shipper03`   | Shipper@123 |
| Shipper4      | `shipper04`   | Shipper@123 |
| Shipper5      | `shipper05`   | Shipper@123 |

Lưu ý:
Quản trị viên có quyền quản lý hệ thống.
Nhân viên kho có quyền quản lý đơn hàng và phân công nhân viên vận chuyển.
Mỗi Shipper chỉ xem và cập nhật các đơn hàng được phân công.
Mật khẩu được lưu dưới dạng mã băm trong cơ sở dữ liệu.

## 7. Lưu ý khi sử dụng

- Máy tính cần khởi động Apache và MySQL để chạy hệ thống trên XAMPP.
- Một số thư viện QR được tải từ CDN nên cần kết nối Internet.
- Chức năng sử dụng camera thường yêu cầu `localhost` hoặc website có HTTPS.
- Khi truy cập bằng địa chỉ IP LAN qua HTTP, trình duyệt có thể chặn quyền sử dụng camera.
- Không đưa mật khẩu thật, dữ liệu cá nhân hoặc thông tin tài khoản nhạy cảm lên GitHub công khai.
- Đây là sản phẩm phục vụ mục đích học tập và nghiên cứu. Cần tiếp tục kiểm thử, rà soát bảo mật và hoàn thiện các chức năng trước khi triển khai thực tế.

## 8. Thông tin nhóm thực hiện

- **Đề tài:** Hệ thống quản lý và theo dõi giao – nhận hàng bằng mã QR.
- **Trường:** Trường Đại học Trà Vinh.
- **Ngành:** Công nghệ thông tin.
- **Lớp:** DA24TTC.
- **Thành viên:** [Điền họ tên các thành viên].
- **Email liên hệ:** [Điền email nhóm].
- **Số điện thoại:** [Điền số điện thoại liên hệ].

---

© 2026 - Đồ án học tập ngành Công nghệ thông tin.