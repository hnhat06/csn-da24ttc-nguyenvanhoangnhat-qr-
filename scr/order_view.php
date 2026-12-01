
<?php
require_once 'config.php';

login_required();

$c = db();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    http_response_code(404);
    exit('Mã đơn hàng không hợp lệ.');
}

// ========================================
// 1. LẤY THÔNG TIN ĐƠN HÀNG
// ========================================

$sql = "
    SELECT
        o.*,
        os.status_code,
        os.status_name AS status,
        it.type_name AS item_type,
        l.location_name,
        u.full_name AS shipper_name
    FROM orders o

    LEFT JOIN order_statuses os
        ON o.status_id = os.status_id

    LEFT JOIN item_types it
        ON o.item_type_id = it.item_type_id

    LEFT JOIN locations l
        ON o.current_location_id = l.location_id

    LEFT JOIN users u
        ON o.current_shipper_id = u.user_id

    WHERE o.order_id = ?
    LIMIT 1
";

$s = $c->prepare($sql);
$s->bind_param('i', $id);
$s->execute();

$o = $s->get_result()->fetch_assoc();

if (!$o) {
    http_response_code(404);
    exit('Không tìm thấy đơn hàng.');
}


// ========================================
// 2. LẤY MÃ QR ĐANG HOẠT ĐỘNG
// ========================================

$s = $c->prepare("
    SELECT qr_token
    FROM qr_codes
    WHERE order_id = ?
      AND status = 'active'
      AND (expires_at IS NULL OR expires_at > NOW())
    ORDER BY qr_id DESC
    LIMIT 1
");

$s->bind_param('i', $id);
$s->execute();

$qr = $s->get_result()->fetch_assoc();

$qrToken = $qr['qr_token'] ?? '';


// ========================================
// 3. TẠO ĐƯỜNG DẪN TRA CỨU QR
// ========================================

$scheme = (
    !empty($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== 'off'
) ? 'https' : 'http';

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$hostName = parse_url(
    'http://' . $host,
    PHP_URL_HOST
) ?: $host;

// Nếu chạy localhost, thử lấy địa chỉ IP LAN
if (in_array(
    strtolower($hostName),
    ['localhost', '127.0.0.1', '::1'],
    true
)) {

    $lanHost = gethostbyname(gethostname());

    if (
        filter_var(
            $lanHost,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4
        ) &&
        !str_starts_with($lanHost, '127.') &&
        !str_starts_with($lanHost, '169.254.')
    ) {

        $port = parse_url(
            'http://' . $host,
            PHP_URL_PORT
        ) ?? (int)($_SERVER['SERVER_PORT'] ?? 80);

        $defaultPort = $scheme === 'https' ? 443 : 80;

        $host = $lanHost .
            ($port !== $defaultPort ? ':' . $port : '');
    }
}

$basePath = rtrim(
    dirname($_SERVER['SCRIPT_NAME'] ?? '/'),
    '/\\'
);

$basePath = $basePath === '.' ? '' : $basePath;

$trackingUrl = '';

if ($qrToken !== '') {
    $trackingUrl =
        $scheme . '://' . $host .
        $basePath .
        '/tracking.php?token=' .
        rawurlencode($qrToken);
}


// ========================================
// 4. CẤU HÌNH CÁC NGHIỆP VỤ
// ========================================

$allowed = [

    'Tiếp nhận' => [
        'NEW',
        'RECEIVED',
        ['admin', 'warehouse'],
        'RECEIVE'
    ],

    'Xuất kho' => [
        'RECEIVED',
        'DISPATCHED',
        ['admin', 'warehouse'],
        'DISPATCH'
    ],

    'Vận chuyển' => [
        'DISPATCHED',
        'IN_TRANSIT',
        ['admin', 'shipper'],
        'IN_TRANSIT'
    ],

    'Đến điểm giao' => [
        'IN_TRANSIT',
        'AT_DELIVERY',
        ['admin', 'shipper'],
        'AT_DELIVERY'
    ],

    'Đã giao' => [
        'AT_DELIVERY',
        'DELIVERED',
        ['admin', 'shipper'],
        'DELIVERED'
    ],

    'Giao thất bại' => [
        'IN_TRANSIT',
        'DELIVERY_FAILED',
        ['admin', 'shipper'],
        'DELIVERY_FAILED'
    ],

    'Chờ giao lại' => [
        'DELIVERY_FAILED',
        'WAITING_REDELIVERY',
        ['admin', 'shipper'],
        'WAITING_REDELIVERY'
    ]
];



// ========================================
// 5. XỬ LÝ CẬP NHẬT TRẠNG THÁI
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    $action = $_POST['action'] ?? '';
    $note = trim($_POST['note'] ?? '');

    $currentUser = user();
    $actorId = (int)$currentUser['user_id'];
    $actorRole = $currentUser['role'] ?? '';

    if (!isset($allowed[$action])) {

        flash('Thao tác không hợp lệ.');

    } else {

        [
            $need,
            $next,
            $roles,
            $eventType
        ] = $allowed[$action];

        if (!in_array($actorRole, $roles, true)) {

            flash('Bạn không có quyền thực hiện thao tác này.');

        } elseif (
            $action === 'Giao thất bại' &&
            $note === ''
        ) {

            flash('Vui lòng ghi lý do giao hàng thất bại.');

        } else {

            try {

                $c->begin_transaction();

                // Khóa và kiểm tra đơn hàng
                $check = $c->prepare("
                    SELECT
                        o.status_id,
                        o.current_shipper_id,
                        os.status_code
                    FROM orders o
                    INNER JOIN order_statuses os
                        ON o.status_id = os.status_id
                    WHERE o.order_id = ?
                    FOR UPDATE
                ");

                $check->bind_param('i', $id);
                $check->execute();

                $currentOrder = $check->get_result()->fetch_assoc();
                $check->close();

                if (!$currentOrder) {
                    throw new Exception('Không tìm thấy đơn hàng.');
                }

                // Kiểm tra trạng thái hiện tại
                if ($currentOrder['status_code'] !== $need) {
                    throw new Exception(
                        'Trạng thái đơn hàng đã thay đổi hoặc không hợp lệ.'
                    );
                }

                // Shipper chỉ được xử lý đơn được phân công cho mình
                if (
                    $actorRole === 'shipper' &&
                    (int)$currentOrder['current_shipper_id'] !== $actorId
                ) {
                    throw new Exception(
                        'Bạn không được phân công xử lý đơn hàng này.'
                    );
                }

                // Kiểm tra đơn phải có Shipper khi vận chuyển
                if (
                    in_array($action, [
                        'Vận chuyển',
                        'Đến điểm giao',
                        'Đã giao',
                        'Giao thất bại',
                        'Chờ giao lại'
                    ], true) &&
                    empty($currentOrder['current_shipper_id'])
                ) {
                    throw new Exception(
                        'Đơn hàng chưa được phân công Shipper.'
                    );
                }

                // Lấy ID trạng thái mới
                $statusQuery = $c->prepare("
                    SELECT status_id
                    FROM order_statuses
                    WHERE status_code = ?
                    LIMIT 1
                ");

                $statusQuery->bind_param('s', $next);
                $statusQuery->execute();

                $nextStatus = $statusQuery->get_result()->fetch_assoc();
                $statusQuery->close();

                if (!$nextStatus) {
                    throw new Exception('Không tìm thấy trạng thái mới.');
                }

                $nextStatusId = (int)$nextStatus['status_id'];
                $fromStatusId = (int)$currentOrder['status_id'];

                // Cập nhật trạng thái đơn hàng
                $update = $c->prepare("
                    UPDATE orders
                    SET status_id = ?,
                        updated_at = NOW()
                    WHERE order_id = ?
                ");

                $update->bind_param(
                    'ii',
                    $nextStatusId,
                    $id
                );

                $update->execute();
                $update->close();

                // Lưu lịch sử xử lý
                $event = $c->prepare("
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
                ");

                $locationId = !empty($currentUser['location_id'])
                    ? (int)$currentUser['location_id']
                    : null;

                $event->bind_param(
                    'isiiiis',
                    $id,
                    $eventType,
                    $fromStatusId,
                    $nextStatusId,
                    $actorId,
                    $locationId,
                    $note
                );

                $event->execute();
                $event->close();

                // ====================================
                // LƯU KẾT QUẢ GIAO HÀNG
                // ====================================

                if (
                    $action === 'Đã giao' ||
                    $action === 'Giao thất bại'
                ) {

                    $shipperId = (int)$currentOrder['current_shipper_id'];

                    // Tính số lần giao tiếp theo
                    $attemptQuery = $c->prepare("
                        SELECT COALESCE(MAX(attempt_no), 0) + 1 AS next_attempt
                        FROM delivery_attempts
                        WHERE order_id = ?
                    ");

                    $attemptQuery->bind_param('i', $id);
                    $attemptQuery->execute();

                    $attemptNo = (int)$attemptQuery
                        ->get_result()
                        ->fetch_assoc()['next_attempt'];

                    $attemptQuery->close();

                    $result = $action === 'Đã giao'
                        ? 'success'
                        : 'failed';

                    $recipientName = $action === 'Đã giao'
                        ? $o['recipient_name']
                        : null;

                    $failureReason = $action === 'Giao thất bại'
                        ? $note
                        : null;

                    $attempt = $c->prepare("
                        INSERT INTO delivery_attempts (
                            order_id,
                            shipper_id,
                            attempt_no,
                            attempted_at,
                            recipient_name,
                            result,
                            failure_reason,
                            note
                        )
                        VALUES (?, ?, ?, NOW(), ?, ?, ?, ?)
                    ");

                    $attempt->bind_param(
                        'iiissss',
                        $id,
                        $shipperId,
                        $attemptNo,
                        $recipientName,
                        $result,
                        $failureReason,
                        $note
                    );

                    $attempt->execute();
                    $attempt->close();
                }

                // Hoàn tất giao dịch
                $c->commit();

                flash('Đã cập nhật trạng thái đơn hàng thành công.');

            } catch (Throwable $e) {

                $c->rollback();

                flash(
                    'Không thể cập nhật đơn hàng: ' .
                    $e->getMessage()
                );
            }
        }
    }

    header('Location: order_view.php?id=' . $id);
    exit;
}



// ========================================
// 6. LẤY LỊCH SỬ THEO DÕI
// ========================================

$sqlEvents = "
    SELECT
        t.*,
        u.full_name AS actor,
        s1.status_name AS from_status,
        s2.status_name AS to_status,
        l.location_name
    FROM tracking_events t

    LEFT JOIN users u
        ON t.actor_id = u.user_id

    LEFT JOIN order_statuses s1
        ON t.from_status_id = s1.status_id

    LEFT JOIN order_statuses s2
        ON t.to_status_id = s2.status_id

    LEFT JOIN locations l
        ON t.location_id = l.location_id

    WHERE t.order_id = ?

    ORDER BY t.event_time DESC, t.event_id DESC
";

$s = $c->prepare($sqlEvents);
$s->bind_param('i', $id);
$s->execute();

$events = $s->get_result();


// ========================================
// 7. HIỂN THỊ GIAO DIỆN
// ========================================

$page_title = $o['order_code'];

require 'partials/header.php';
?>

<div class="page-heading">

    <div>
        <h1><?= e($o['order_code']) ?></h1>

        <div class="muted mt-1">
            Chi tiết đơn hàng và lịch sử xử lý
        </div>
    </div>

    <a class="btn btn-light" href="orders.php">
        ← Danh sách
    </a>

</div>


<div class="row g-4">

    <!-- CỘT THÔNG TIN ĐƠN HÀNG -->

    <div class="col-lg-8">

        <div class="card p-3 p-md-4 mb-4">

            <div class="d-flex justify-content-between mb-3">

                <h5>
                    Thông tin đơn hàng
                    <span class="print-order-code">
                        <?= e($o['order_code']) ?>
                    </span>
                </h5>

                <?= status_badge($o['status'] ?? 'Chưa xác định') ?>

            </div>


            <div class="row g-3">

                <?php

                $fields = [
                    'sender_name' => 'Người gửi',
                    'sender_phone' => 'Số điện thoại người gửi',
                    'sender_address' => 'Địa chỉ gửi',
                    'recipient_name' => 'Người nhận',
                    'recipient_phone' => 'Số điện thoại người nhận',
                    'recipient_address' => 'Địa chỉ nhận',
                    'item_type' => 'Loại hàng',
                    'quantity' => 'Số lượng',
                    'weight' => 'Khối lượng (kg)',
                    'shipper_name' => 'Nhân viên giao hàng',
                    'location_name' => 'Địa điểm hiện tại',
                    'expected_delivery_at' => 'Hạn giao',
                    'note' => 'Ghi chú'
                ];

                foreach ($fields as $key => $label):
                ?>

                    <div class="col-md-6">

                        <div class="muted small">
                            <?= e($label) ?>
                        </div>

                        <div>
                            <?= e(
                                ($o[$key] !== null && $o[$key] !== '')
                                    ? $o[$key]
                                    : '—'
                            ) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- LỊCH SỬ ĐƠN HÀNG -->

        <div class="card p-3 p-md-4 order-history">

            <h5 class="mb-4">
                Lịch sử trạng thái
            </h5>

            <?php if (!$events->num_rows): ?>

                <p class="muted">
                    Chưa có lịch sử xử lý đơn hàng.
                </p>

            <?php else: ?>

                <div class="timeline">

                    <?php while ($ev = $events->fetch_assoc()): ?>

                        <div class="timeline-item">

                            <b>
                                <?= e($ev['event_type']) ?>
                            </b>

                            <?= status_badge(
                                $ev['to_status'] ?? 'Chưa xác định'
                            ) ?>

                            <div class="small muted">

                                <?= e($ev['event_time']) ?>

                                ·

                                <?= e($ev['actor'] ?? 'Hệ thống') ?>

                                <?php if (!empty($ev['location_name'])): ?>

                                    · <?= e($ev['location_name']) ?>

                                <?php endif; ?>

                            </div>

                            <?php if (!empty($ev['note'])): ?>

                                <div>
                                    <?= e($ev['note']) ?>
                                </div>

                            <?php endif; ?>

                        </div>

                    <?php endwhile; ?>

                </div>

            <?php endif; ?>

        </div>

    </div>


    <!-- CỘT CHỨC NĂNG QR VÀ NGHIỆP VỤ -->

    <div class="col-lg-4">


        <!-- MÃ QR -->

        <div class="card p-3 p-md-4 mb-4">

            <h5>Mã QR đơn hàng</h5>

            <p class="small muted">
                Quét QR để mở trang tra cứu của đơn hàng này.
            </p>

            <?php if ($qrToken !== ''): ?>

                <div class="qr-box mb-3">

                    <div id="qrcode"></div>

                </div>

                <div
                    id="qr-error"
                    class="small text-danger mb-3"
                    role="status"
                ></div>

                <div class="small text-break mb-3">

                    <b>Token:</b>

                    <?= e($qrToken) ?>

                </div>

                <button
                    class="btn btn-outline-primary w-100"
                    onclick="window.print()"
                    type="button"
                >
                    In thông tin đơn hàng
                </button>

            <?php else: ?>

                <div class="alert alert-warning mb-0">
                    Đơn hàng chưa có mã QR đang hoạt động.
                </div>

            <?php endif; ?>

        </div>


        <!-- CẬP NHẬT NGHIỆP VỤ -->

        <div class="card p-3 p-md-4">

            <h5>Cập nhật nghiệp vụ</h5>

            <p class="small muted">
                Hệ thống chỉ cho phép chuyển trạng thái
                theo đúng quy trình.
            </p>


            <?php

            $actions = [

                'Tiếp nhận' => 'NEW',

                'Xuất kho' => 'RECEIVED',

                'Vận chuyển' => 'DISPATCHED',

                'Đến điểm giao' => 'IN_TRANSIT',

                'Đã giao' => 'AT_DELIVERY',

                'Giao thất bại' => 'IN_TRANSIT',

                'Chờ giao lại' => 'DELIVERY_FAILED'

            ];

            $shown = false;

            foreach ($actions as $act => $need):

                $roles = $allowed[$act][2];

                if (
                    $o['status_code'] === $need &&
                    in_array(user()['role'], $roles, true)
                ):

                    $shown = true;

            ?>

                <form method="post" class="mb-3">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= e(csrf()) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?= e($act) ?>"
                    >


                    <?php if (
                        $act === 'Giao thất bại' ||
                        $act === 'Chờ giao lại'
                    ): ?>

                        <label class="form-label">
                            Ghi chú / lý do
                        </label>

                        <textarea
                            class="form-control mb-2"
                            name="note"
                            rows="2"
                            <?= $act === 'Giao thất bại' ? 'required' : '' ?>
                        ></textarea>

                    <?php else: ?>

                        <input
                            type="hidden"
                            name="note"
                            value="Cập nhật qua hệ thống"
                        >

                    <?php endif; ?>


                    <button
                        type="submit"
                        class="btn btn-primary w-100"
                    >
                        <?= e($act) ?>
                    </button>

                </form>

            <?php

                endif;

            endforeach;

            ?>


            <?php if (!$shown): ?>

                <div class="alert alert-light mb-0">

                    Không có thao tác phù hợp với trạng thái
                    hiện tại hoặc vai trò của bạn.

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>


<?php if ($qrToken !== ''): ?>

    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>

    <script>

        const qrTarget = <?= json_encode(
            $trackingUrl,
            JSON_HEX_TAG |
            JSON_HEX_AMP |
            JSON_HEX_APOS |
            JSON_HEX_QUOT
        ) ?>;

        if (typeof QRCode !== 'undefined') {

            new QRCode(
                document.getElementById('qrcode'),
                {
                    text: qrTarget,
                    width: 160,
                    height: 160
                }
            );

        } else {

            document.getElementById('qr-error').textContent =
                'Không tải được thư viện tạo QR. Vui lòng kiểm tra kết nối Internet.';

        }

    </script>

<?php endif; ?>


<?php require 'partials/footer.php'; ?>
