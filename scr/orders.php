
<?php
require_once 'config.php';

login_required();

$c = db();
$currentUser = user();

$userId = (int)($currentUser['user_id'] ?? 0);
$role = strtolower(trim($currentUser['role'] ?? ''));

$isAdmin = ($role === 'admin');
$isWarehouse = ($role === 'warehouse');
$isShipper = ($role === 'shipper');

if (!$isAdmin && !$isWarehouse && !$isShipper) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập trang này.');
}

if ($userId <= 0) {
    http_response_code(403);
    exit('Không xác định được tài khoản đăng nhập.');
}

$page_title = 'Quản lý đơn hàng';

/*
|--------------------------------------------------------------------------
| 1. XỬ LÝ XÓA ĐƠN HÀNG
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {

    role_required(['admin', 'warehouse']);
    check_csrf();

    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($orderId <= 0) {
        flash('Mã đơn hàng không hợp lệ.');
        header('Location: orders.php');
        exit;
    }

    $transactionStarted = false;

    try {
        $c->begin_transaction();
        $transactionStarted = true;

        // Kiểm tra đơn hàng và trạng thái hiện tại
        $stmt = $c->prepare("
            SELECT o.order_id, os.status_code
            FROM orders o
            INNER JOIN order_statuses os
                ON o.status_id = os.status_id
            WHERE o.order_id = ?
            FOR UPDATE
        ");

        $stmt->bind_param('i', $orderId);
        $stmt->execute();

        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) {
            throw new Exception('Không tìm thấy đơn hàng.');
        }

        // Chỉ được xóa đơn hàng mới tạo
        if ($order['status_code'] !== 'NEW') {
            throw new Exception(
                'Chỉ được xóa đơn hàng ở trạng thái Mới tạo.'
            );
        }

        // Xóa dữ liệu liên quan trước khi xóa đơn hàng
        $childTables = [
            'delivery_attempts',
            'handovers',
            'assignments',
            'qr_codes',
            'tracking_events'
        ];

        foreach ($childTables as $table) {
            $stmt = $c->prepare(
                "DELETE FROM `$table` WHERE order_id = ?"
            );

            $stmt->bind_param('i', $orderId);
            $stmt->execute();
            $stmt->close();
        }

        // Xóa đơn hàng
        $stmt = $c->prepare("
            DELETE FROM orders
            WHERE order_id = ?
        ");

        $stmt->bind_param('i', $orderId);
        $stmt->execute();
        $stmt->close();

        $c->commit();
        $transactionStarted = false;

        flash('Đã xóa đơn hàng thành công.');

    } catch (Throwable $e) {

        if ($transactionStarted) {
            try {
                $c->rollback();
            } catch (Throwable $rollbackError) {
                error_log($rollbackError->getMessage());
            }
        }

        error_log('Lỗi xóa đơn hàng: ' . $e->getMessage());

        flash('Không thể xóa đơn hàng. Vui lòng kiểm tra dữ liệu liên quan.');
    }

    header('Location: orders.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| 2. LẤY DỮ LIỆU TÌM KIẾM VÀ LỌC
|--------------------------------------------------------------------------
*/

$q = trim($_GET['q'] ?? '');
$st = trim($_GET['status'] ?? '');

/*
|--------------------------------------------------------------------------
| 3. LẤY DANH SÁCH TRẠNG THÁI
|--------------------------------------------------------------------------
*/

$statusList = $c->query("
    SELECT status_code, status_name
    FROM order_statuses
    ORDER BY status_id ASC
");

/*
|--------------------------------------------------------------------------
| 4. THỐNG KÊ ĐƠN HÀNG
|--------------------------------------------------------------------------
| Admin và nhân viên kho: thống kê toàn bộ đơn hàng.
| Shipper: chỉ thống kê đơn được phân công cho mình.
|--------------------------------------------------------------------------
*/

$statsSql = "
    SELECT
        COUNT(o.order_id) AS total_orders,

        COALESCE(SUM(
            CASE WHEN os.status_code = 'NEW'
            THEN 1 ELSE 0 END
        ), 0) AS new_orders,

        COALESCE(SUM(
            CASE WHEN os.status_code IN ('IN_TRANSIT', 'AT_DELIVERY')
            THEN 1 ELSE 0 END
        ), 0) AS shipping_orders,

        COALESCE(SUM(
            CASE WHEN os.status_code = 'DELIVERED'
            THEN 1 ELSE 0 END
        ), 0) AS delivered_orders,

        COALESCE(SUM(
            CASE WHEN os.status_code = 'DELIVERY_FAILED'
            THEN 1 ELSE 0 END
        ), 0) AS failed_orders

    FROM orders o
    LEFT JOIN order_statuses os
        ON o.status_id = os.status_id
    WHERE 1 = 1
";

if ($isShipper) {
    $statsSql .= "
        AND o.current_shipper_id = ?
        AND EXISTS (
            SELECT 1
            FROM assignments a
            WHERE a.order_id = o.order_id
              AND a.shipper_id = ?
              AND a.status = 'active'
        )
    ";
}

$statsStmt = $c->prepare($statsSql);

if ($isShipper) {
    $statsStmt->bind_param('ii', $userId, $userId);
}

$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc();
$statsStmt->close();

/*
|--------------------------------------------------------------------------
| 5. TRUY VẤN DANH SÁCH ĐƠN HÀNG
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        o.order_id,
        o.order_code,
        o.sender_name,
        o.recipient_name,
        o.recipient_address,
        o.current_shipper_id,
        sh.full_name AS shipper_name,
        os.status_code,
        os.status_name AS status,
        o.created_at

    FROM orders o

    LEFT JOIN order_statuses os
        ON o.status_id = os.status_id

    LEFT JOIN users sh
        ON o.current_shipper_id = sh.user_id

    WHERE
        (
            ? = ''
            OR o.order_code LIKE CONCAT('%', ?, '%')
            OR o.sender_name LIKE CONCAT('%', ?, '%')
            OR o.recipient_name LIKE CONCAT('%', ?, '%')
        )

        AND (? = '' OR os.status_code = ?)
";

/*
|--------------------------------------------------------------------------
| 6. GIỚI HẠN ĐƠN HÀNG CỦA SHIPPER
|--------------------------------------------------------------------------
*/

if ($isShipper) {
    $sql .= "
        AND o.current_shipper_id = ?

        AND EXISTS (
            SELECT 1
            FROM assignments a
            WHERE a.order_id = o.order_id
              AND a.shipper_id = ?
              AND a.status = 'active'
        )
    ";
}

$sql .= " ORDER BY o.order_id DESC";

$stmt = $c->prepare($sql);

if ($isShipper) {
    $stmt->bind_param(
        'ssssssii',
        $q,
        $q,
        $q,
        $q,
        $st,
        $st,
        $userId,
        $userId
    );
} else {
    $stmt->bind_param(
        'ssssss',
        $q,
        $q,
        $q,
        $q,
        $st,
        $st
    );
}

$stmt->execute();
$rows = $stmt->get_result();

/*
|--------------------------------------------------------------------------
| 7. HIỂN THỊ GIAO DIỆN
|--------------------------------------------------------------------------
*/

require 'partials/header.php';

$showShipperColumn = !$isShipper;
$columnCount = $showShipperColumn ? 8 : 7;
?>

<div class="page-heading">
    <div>
        <h1>
            <?= $isShipper
                ? 'Đơn hàng được phân công'
                : 'Quản lý đơn hàng' ?>
        </h1>

        <div class="muted mt-1">
            <?= $isShipper
                ? 'Danh sách các đơn hàng được giao cho bạn.'
                : 'Tìm kiếm, theo dõi và quản lý tiến độ đơn hàng.' ?>
        </div>
    </div>

    <?php if ($isAdmin || $isWarehouse): ?>
        <a class="btn btn-primary" href="order_form.php">
            ＋ Tạo đơn hàng
        </a>
    <?php endif; ?>
</div>

<?php show_flash(); ?>

<!-- THỐNG KÊ ĐƠN HÀNG -->

<div class="row g-3 mb-4">

    <div class="col-6 col-lg">
        <div class="card p-3 h-100">
            <div class="muted small">Tổng đơn hàng</div>
            <div class="fs-3 fw-bold">
                <?= (int)$stats['total_orders'] ?>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg">
        <div class="card p-3 h-100">
            <div class="muted small">Mới tạo</div>
            <div class="fs-3 fw-bold text-secondary">
                <?= (int)$stats['new_orders'] ?>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg">
        <div class="card p-3 h-100">
            <div class="muted small">Đang vận chuyển</div>
            <div class="fs-3 fw-bold text-primary">
                <?= (int)$stats['shipping_orders'] ?>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg">
        <div class="card p-3 h-100">
            <div class="muted small">Đã giao</div>
            <div class="fs-3 fw-bold text-success">
                <?= (int)$stats['delivered_orders'] ?>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg">
        <div class="card p-3 h-100">
            <div class="muted small">Giao thất bại</div>
            <div class="fs-3 fw-bold text-danger">
                <?= (int)$stats['failed_orders'] ?>
            </div>
        </div>
    </div>

</div>

<div class="card p-3 p-md-4">

    <!-- FORM TÌM KIẾM VÀ LỌC -->

    <form method="GET" class="row g-2 mb-3">

        <div class="col-md-6">
            <input
                class="form-control"
                type="text"
                name="q"
                value="<?= e($q) ?>"
                placeholder="Tìm mã đơn, người gửi, người nhận"
            >
        </div>

        <div class="col-md-4">
            <select class="form-select" name="status">
                <option value="">Tất cả trạng thái</option>

                <?php while ($x = $statusList->fetch_assoc()): ?>
                    <option
                        value="<?= e($x['status_code']) ?>"
                        <?= ($st === $x['status_code']) ? 'selected' : '' ?>
                    >
                        <?= e($x['status_name']) ?>
                    </option>
                <?php endwhile; ?>

            </select>
        </div>

        <div class="col-md-2 d-grid">
            <button
                type="submit"
                class="btn btn-outline-primary"
            >
                Tìm kiếm
            </button>
        </div>

    </form>

    <?php if ($q !== '' || $st !== ''): ?>
        <div class="mb-3">
            <a href="orders.php" class="btn btn-sm btn-outline-secondary">
                Xóa bộ lọc
            </a>
        </div>
    <?php endif; ?>

    <!-- BẢNG DANH SÁCH ĐƠN HÀNG -->

    <div class="table-responsive">

        <table class="table table-hover align-middle">

            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Người gửi</th>
                    <th>Người nhận</th>
                    <th>Địa chỉ nhận</th>

                    <?php if ($showShipperColumn): ?>
                        <th>Shipper</th>
                    <?php endif; ?>

                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($rows->num_rows === 0): ?>

                    <tr>
                        <td
                            colspan="<?= $columnCount ?>"
                            class="text-center py-5 muted"
                        >
                            <?= $isShipper
                                ? 'Bạn chưa được phân công đơn hàng nào.'
                                : 'Không có đơn hàng phù hợp.' ?>
                        </td>
                    </tr>

                <?php else: ?>

                    <?php while ($o = $rows->fetch_assoc()): ?>

                        <tr>

                            <td class="fw-semibold">
                                <?= e($o['order_code']) ?>
                            </td>

                            <td>
                                <?= e($o['sender_name']) ?>
                            </td>

                            <td>
                                <?= e($o['recipient_name']) ?>
                            </td>

                            <td>
                                <?= e($o['recipient_address']) ?>
                            </td>

                            <?php if ($showShipperColumn): ?>
                                <td>
                                    <?php if (!empty($o['shipper_name'])): ?>
                                        <?= e($o['shipper_name']) ?>
                                    <?php else: ?>
                                        <span class="text-muted">
                                            Chưa phân công
                                        </span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>

                            <td>
                                <?= status_badge(
                                    $o['status'] ?? 'Chưa xác định'
                                ) ?>
                            </td>

                            <td>
                                <?= e($o['created_at']) ?>
                            </td>

                            <td>
                                <div class="d-flex gap-1 flex-wrap">

                                    <!-- XEM CHI TIẾT -->

                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="order_view.php?id=<?= (int)$o['order_id'] ?>"
                                    >
                                        Chi tiết
                                    </a>

                                    <?php if ($isAdmin || $isWarehouse): ?>

                                        <!-- SỬA ĐƠN HÀNG -->

                                        <a
                                            class="btn btn-sm btn-outline-warning"
                                            href="order_form.php?id=<?= (int)$o['order_id'] ?>"
                                        >
                                            Sửa
                                        </a>

                                        <!-- XÓA ĐƠN HÀNG MỚI TẠO -->

                                        <?php if ($o['status_code'] === 'NEW'): ?>

                                            <form
                                                method="POST"
                                                onsubmit="return confirm('Bạn có chắc chắn muốn xóa đơn hàng này không?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="csrf"
                                                    value="<?= e(csrf()) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="order_id"
                                                    value="<?= (int)$o['order_id'] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="delete_order"
                                                    value="1"
                                                    class="btn btn-sm btn-outline-danger"
                                                >
                                                    Xóa
                                                </button>

                                            </form>

                                        <?php endif; ?>

                                    <?php endif; ?>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php
$stmt->close();
require 'partials/footer.php';
?>
