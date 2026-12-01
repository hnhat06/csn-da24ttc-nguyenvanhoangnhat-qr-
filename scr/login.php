
<?php
require_once 'config.php';

/*
|--------------------------------------------------------------------------
| 1. CHUYỂN TRANG THEO VAI TRÒ
|--------------------------------------------------------------------------
*/

function redirect_by_role(): void {
    $currentUser = user();
    $role = $currentUser['role'] ?? '';

    if ($role === 'shipper') {
        header('Location: orders.php');
        exit;
    }

    if (in_array($role, ['admin', 'warehouse'], true)) {
        header('Location: index.php');
        exit;
    }

    exit('Vai trò tài khoản không hợp lệ.');
}


/*
|--------------------------------------------------------------------------
| 2. NẾU ĐÃ ĐĂNG NHẬP
|--------------------------------------------------------------------------
*/

if (user()) {
    redirect_by_role();
}


/*
|--------------------------------------------------------------------------
| 3. KHỞI TẠO BIẾN
|--------------------------------------------------------------------------
*/

$error = '';

$username = '';


/*
|--------------------------------------------------------------------------
| 4. XỬ LÝ ĐĂNG NHẬP
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Kiểm tra CSRF
    check_csrf();

    // Nhận dữ liệu từ biểu mẫu
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';

    } else {

        try {

            $sql = "
                SELECT
                    u.user_id,
                    u.username,
                    u.password_hash,
                    u.full_name,
                    u.role_id,
                    u.location_id,
                    u.status,
                    r.role_name AS role

                FROM users u

                INNER JOIN roles r
                    ON u.role_id = r.role_id

                WHERE u.username = ?

                LIMIT 1
            ";

            $stmt = db()->prepare($sql);

            $stmt->bind_param('s', $username);

            $stmt->execute();

            $account = $stmt->get_result()->fetch_assoc();

            $stmt->close();


            /*
            |--------------------------------------------------------------------------
            | KIỂM TRA TÀI KHOẢN
            |--------------------------------------------------------------------------
            */

            $validAccount = false;

            if ($account) {

                $role = strtolower(
                    trim($account['role'] ?? '')
                );

                $status = strtolower(
                    trim($account['status'] ?? '')
                );

                $validRoles = [
                    'admin',
                    'warehouse',
                    'shipper'
                ];

                $validPassword = (
                    !empty($account['password_hash']) &&
                    password_verify(
                        $password,
                        $account['password_hash']
                    )
                );

                $validAccount = (
                    $status === 'active' &&
                    in_array($role, $validRoles, true) &&
                    $validPassword
                );
            }


            /*
            |--------------------------------------------------------------------------
            | ĐĂNG NHẬP THÀNH CÔNG
            |--------------------------------------------------------------------------
            */

            if ($validAccount) {

                // Tạo Session ID mới
                session_regenerate_id(true);

                // Chuẩn hóa vai trò
                $account['role'] = strtolower(
                    trim($account['role'])
                );

                // Không lưu mật khẩu vào Session
                unset($account['password_hash']);

                // Lưu thông tin tài khoản
                $_SESSION['user'] = $account;

                // Tạo lại mã CSRF
                regenerate_csrf();

                // Chuyển trang theo vai trò
                redirect_by_role();

            } else {

                $error = 'Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
            }

        } catch (Throwable $e) {

            // Ghi lỗi kỹ thuật vào nhật ký máy chủ
            error_log('Login error: ' . $e->getMessage());

            $error = 'Không thể xử lý đăng nhập. Vui lòng thử lại.';
        }
    }
}


/*
|--------------------------------------------------------------------------
| 5. HIỂN THỊ GIAO DIỆN
|--------------------------------------------------------------------------
*/

$page_title = 'Đăng nhập';

require 'partials/header.php';
?>

<div class="login-wrap">

    <div class="card p-4 p-md-5">

        <div class="brand">
            ▦ QR Giao Nhận
        </div>

        <p class="muted mb-4">
            Hệ thống quản lý đơn hàng giao nhận bằng mã QR.
        </p>


        <!-- THÔNG BÁO LỖI -->

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger" role="alert">
                <?= e($error) ?>
            </div>

        <?php endif; ?>


        <!-- BIỂU MẪU ĐĂNG NHẬP -->

        <form method="post" action="login.php">

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf()) ?>"
            >


            <!-- TÊN ĐĂNG NHẬP -->

            <div class="mb-3">

                <label class="form-label">
                    Tên đăng nhập
                </label>

                <input
                    type="text"
                    class="form-control"
                    name="username"
                    value="<?= e($username) ?>"
                    placeholder="Nhập tên đăng nhập"
                    required
                    autofocus
                    autocomplete="username"
                >

            </div>


            <!-- MẬT KHẨU -->

            <div class="mb-4">

                <label class="form-label">
                    Mật khẩu
                </label>

                <input
                    type="password"
                    class="form-control"
                    name="password"
                    placeholder="Nhập mật khẩu"
                    required
                    autocomplete="current-password"
                >

            </div>


            <!-- NÚT ĐĂNG NHẬP -->

            <button
                type="submit"
                class="btn btn-primary w-100"
            >
                Đăng nhập
            </button>

        </form>


        <hr>


        <!-- THÔNG TIN VAI TRÒ -->

        <div class="small muted">

            <div class="mb-2">
                <strong>Hệ thống hỗ trợ:</strong>
            </div>

            <div>
                <i class="bi bi-person-gear"></i>
                Admin – Quản trị hệ thống
            </div>

            <div>
                <i class="bi bi-box-seam"></i>
                Nhân viên kho – Quản lý đơn hàng
            </div>

            <div>
                <i class="bi bi-truck"></i>
                Shipper – Nhận và giao đơn hàng được phân công
            </div>

        </div>

    </div>

</div>

<?php require 'partials/footer.php'; ?>
