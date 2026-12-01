# Hệ thống quản lý và theo dõi giao – nhận hàng bằng mã QR

## Công nghệ
PHP 8+, MySQL, MySQLi, Bootstrap 5, JavaScript, QRCode.js, html5-qrcode.

## Cài đặt bằng XAMPP
1. Giải nén thư mục `qr-giao-nhan` vào `C:\xampp\htdocs\`.
2. Mở XAMPP và bật Apache, MySQL.
3. Vào `http://localhost/phpmyadmin`, chọn Import và nhập file `database.sql`.
4. Kiểm tra `config.php`: mặc định MySQL `localhost`, user `root`, mật khẩu rỗng.
5. Mở `http://localhost/qr-giao-nhan/login.php`.

## Tài khoản demo
- Quản trị: `admin` / `password`
- Nhân viên kho: `kho` / `password`
- Nhân viên vận chuyển: `shipper` / `password`

Nếu đăng nhập không được, tạo hash mới bằng PHP:
`php -r "echo password_hash('password', PASSWORD_DEFAULT);"`
Thay hash tương ứng trong bảng `users`.

## Chức năng trong bản mẫu
- Đăng nhập và phân quyền theo vai trò.
- Dashboard thống kê trạng thái.
- Tạo đơn, mã đơn duy nhất, token QR ngẫu nhiên.
- Danh sách, tìm kiếm và lọc đơn.
- QR hiển thị trong chi tiết đơn; quét QR bằng camera.
- Cập nhật trạng thái theo thứ tự, ghi lịch sử sự kiện.
- Tra cứu trạng thái bằng mã đơn hoặc token QR.

## Lưu ý
- QR và CDN cần Internet khi tải thư viện ở phiên bản mẫu này.
- Camera thường hoạt động trên `localhost` hoặc website HTTPS.
- Đây là bản đồ án nền tảng để học tập; trước khi triển khai thật cần bổ sung kiểm thử, quản lý bàn giao chi tiết, giới hạn dữ liệu tra cứu công khai, và rà soát bảo mật.
