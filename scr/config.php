
<?php

/*
|--------------------------------------------------------------------------
| 1. CẤU HÌNH HỆ THỐNG
|--------------------------------------------------------------------------
*/

// Thiết lập múi giờ Việt Nam
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Cấu hình báo lỗi MySQLi
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// ========================================
// KHỞI TẠO SESSION
// ========================================

if (session_status() === PHP_SESSION_NONE) {

    $isHttps = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}


/*
|--------------------------------------------------------------------------
| 2. KẾT NỐI CƠ SỞ DỮ LIỆU
|--------------------------------------------------------------------------
*/

function db(): mysqli {

    static $conn = null;

    if ($conn === null) {

        $conn = new mysqli(
            'localhost',
            'root',
            '',
            'qr_giao_nhan'
        );

        $conn->set_charset('utf8mb4');

        // Đồng bộ thời gian MySQL với Việt Nam
        $conn->query("SET time_zone = '+07:00'");
    }

    return $conn;
}


/*
|--------------------------------------------------------------------------
| 3. HÀM HỖ TRỢ
|--------------------------------------------------------------------------
*/


// ========================================
// CHỐNG LỖI HIỂN THỊ HTML
// ========================================

function e($s): string {

    return htmlspecialchars(
        (string)$s,
        ENT_QUOTES,
        'UTF-8'
    );
}


// ========================================
// LẤY THÔNG TIN NGƯỜI DÙNG
// ========================================

function user(): ?array {

    return (
        isset($_SESSION['user']) &&
        is_array($_SESSION['user'])
    )
        ? $_SESSION['user']
        : null;
}


// ========================================
// LẤY ID NGƯỜI DÙNG ĐANG ĐĂNG NHẬP
// ========================================

function current_user_id(): int {

    return (int)(user()['user_id'] ?? 0);
}


// ========================================
// LẤY VAI TRÒ NGƯỜI DÙNG
// ========================================

function current_role(): string {

    return strtolower(
        trim(user()['role'] ?? '')
    );
}


// ========================================
// KIỂM TRA ĐĂNG NHẬP
// ========================================

function login_required(): void {

    if (!user() || current_user_id() <= 0) {

        header('Location: login.php');
        exit;
    }
}


// ========================================
// KIỂM TRA QUYỀN TRUY CẬP
// ========================================

function role_required(array $roles): void {

    login_required();

    $allowedRoles = array_map(
        fn($role) => strtolower(trim($role)),
        $roles
    );

    if (!in_array(current_role(), $allowedRoles, true)) {

        http_response_code(403);

        exit(
            'Bạn không có quyền truy cập chức năng này.'
        );
    }
}


// ========================================
// CHỈ CHO PHÉP ADMIN
// ========================================

function admin_required(): void {

    role_required(['admin']);
}


// ========================================
// ADMIN VÀ NHÂN VIÊN KHO
// ========================================

function warehouse_required(): void {

    role_required(['admin', 'warehouse']);
}


// ========================================
// CHỈ CHO PHÉP SHIPPER
// ========================================

function shipper_required(): void {

    role_required(['shipper']);
}


/*
|--------------------------------------------------------------------------
| 4. KIỂM TRA QUYỀN TRUY CẬP ĐƠN HÀNG
|--------------------------------------------------------------------------
*/


// ========================================
// KIỂM TRA SHIPPER ĐƯỢC PHÂN CÔNG ĐƠN HÀNG
// ========================================

function shipper_can_access_order(
    mysqli $c,
    int $orderId
): bool {

    if (current_role() !== 'shipper') {
        return false;
    }

    $shipperId = current_user_id();

    if ($shipperId <= 0 || $orderId <= 0) {
        return false;
    }

    $sql = "
        SELECT order_id

        FROM orders

        WHERE order_id = ?
          AND current_shipper_id = ?

        LIMIT 1
    ";

    $stmt = $c->prepare($sql);

    $stmt->bind_param(
        'ii',
        $orderId,
        $shipperId
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $allowed = $result->num_rows > 0;

    $stmt->close();

    return $allowed;
}


// ========================================
// KIỂM TRA QUYỀN XEM ĐƠN HÀNG
// ========================================

function order_access_required(
    mysqli $c,
    int $orderId
): void {

    login_required();

    $role = current_role();

    // Admin và nhân viên kho được xem tất cả đơn
    if (in_array($role, ['admin', 'warehouse'], true)) {
        return;
    }

    // Shipper chỉ được xem đơn được phân công
    if ($role === 'shipper') {

        if (shipper_can_access_order($c, $orderId)) {
            return;
        }
    }

    http_response_code(403);

    exit(
        'Bạn không có quyền truy cập đơn hàng này.'
    );
}


/*
|--------------------------------------------------------------------------
| 5. BẢO VỆ CSRF
|--------------------------------------------------------------------------
*/


// ========================================
// TẠO MÃ CSRF
// ========================================

function csrf(): string {

    if (empty($_SESSION['csrf'])) {

        $_SESSION['csrf'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf'];
}


// ========================================
// KIỂM TRA MÃ CSRF
// ========================================

function check_csrf(): void {

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

        http_response_code(405);

        exit('Phương thức yêu cầu không hợp lệ.');
    }

    $sessionToken = $_SESSION['csrf'] ?? '';
    $postToken = $_POST['csrf'] ?? '';

    if (
        !is_string($sessionToken) ||
        !is_string($postToken) ||
        $sessionToken === '' ||
        $postToken === '' ||
        !hash_equals($sessionToken, $postToken)
    ) {

        http_response_code(419);

        exit(
            'Phiên không hợp lệ. Hãy tải lại trang.'
        );
    }
}


// ========================================
// TẠO LẠI MÃ CSRF
// ========================================

function regenerate_csrf(): void {

    $_SESSION['csrf'] = bin2hex(
        random_bytes(32)
    );
}


/*
|--------------------------------------------------------------------------
| 6. ĐĂNG XUẤT
|--------------------------------------------------------------------------
*/

function logout_user(): void {

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}


/*
|--------------------------------------------------------------------------
| 7. THÔNG BÁO HỆ THỐNG
|--------------------------------------------------------------------------
*/


// ========================================
// LƯU THÔNG BÁO
// ========================================

function flash(
    string $m,
    string $type = 'info'
): void {

    $allowedTypes = [
        'success',
        'danger',
        'warning',
        'info'
    ];

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    $_SESSION['flash'] = [
        'message' => $m,
        'type' => $type
    ];
}


// ========================================
// HIỂN THỊ THÔNG BÁO
// ========================================

function show_flash(): void {

    if (!isset($_SESSION['flash'])) {
        return;
    }

    $flashData = $_SESSION['flash'];

    unset($_SESSION['flash']);

    // Tương thích thông báo dạng chuỗi cũ
    if (is_string($flashData)) {

        $message = $flashData;
        $type = 'info';

    } else {

        $message = $flashData['message'] ?? '';
        $type = $flashData['type'] ?? 'info';
    }

    $allowedTypes = [
        'success',
        'danger',
        'warning',
        'info'
    ];

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">';

    echo e($message);

    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>';

    echo '</div>';
}


/*
|--------------------------------------------------------------------------
| 8. GHI LỊCH SỬ XỬ LÝ ĐƠN HÀNG
|--------------------------------------------------------------------------
*/

function log_event(
    mysqli $c,
    int $orderId,
    string $event,
    ?int $fromStatusId,
    ?int $toStatusId,
    ?int $locationId = null,
    string $note = ''
): void {

    $actorId = current_user_id();

    if ($actorId <= 0) {

        throw new Exception(
            'Không xác định được người thực hiện.'
        );
    }

    $sql = "
        INSERT INTO tracking_events (
            order_id,
            event_type,
            from_status_id,
            to_status_id,
            actor_id,
            location_id,
            event_time,
            note
        )

        VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)
    ";

    $stmt = $c->prepare($sql);

    $stmt->bind_param(
        'isiiiis',
        $orderId,
        $event,
        $fromStatusId,
        $toStatusId,
        $actorId,
        $locationId,
        $note
    );

    $stmt->execute();

    $stmt->close();
}


/*
|--------------------------------------------------------------------------
| 9. HIỂN THỊ TRẠNG THÁI ĐƠN HÀNG
|--------------------------------------------------------------------------
*/

function status_badge(string $s): string {

    $colors = [

        'Mới tạo' => 'secondary',

        'Đã tiếp nhận' => 'info',

        'Đã xuất kho' => 'primary',

        'Đang vận chuyển' => 'warning',

        'Đến điểm giao' => 'warning',

        'Đã giao' => 'success',

        'Giao không thành công' => 'danger',

        'Chờ giao lại' => 'dark',

        'Đã hủy' => 'secondary'
    ];

    $color = $colors[$s] ?? 'secondary';

    return '<span class="badge text-bg-'
        . $color
        . '">'
        . e($s)
        . '</span>';
}

?>
