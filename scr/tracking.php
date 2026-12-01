
<?php
require_once 'config.php';

$c = db();

// ========================================
// 1. NHẬN DỮ LIỆU TRA CỨU
// ========================================

$q = trim($_GET['q'] ?? '');
$token = trim($_GET['token'] ?? '');

$o = null;
$events = [];


// ========================================
// 2. TRA CỨU ĐƠN HÀNG
// ========================================

if ($q !== '' || $token !== '') {

    $sql = "
        SELECT
            o.order_id,
            o.order_code,

            o.sender_name,
            o.sender_phone,
            o.sender_address,

            o.recipient_name,
            o.recipient_phone,
            o.recipient_address,

            it.type_name AS item_type,

            o.quantity,
            o.weight,

            os.status_name AS status,
            os.status_code,

            o.expected_delivery_at,
            o.note,
            o.created_at,

            l.location_name AS current_location,

            u.full_name AS shipper_name

        FROM orders o

        LEFT JOIN item_types it
            ON o.item_type_id = it.item_type_id

        LEFT JOIN order_statuses os
            ON o.status_id = os.status_id

        LEFT JOIN locations l
            ON o.current_location_id = l.location_id

        LEFT JOIN users u
            ON o.current_shipper_id = u.user_id

        WHERE
            o.order_code = ?

            OR EXISTS (
                SELECT 1
                FROM qr_codes qr
                WHERE qr.order_id = o.order_id
                    AND qr.qr_token = ?
                    AND qr.status = 'active'
                    AND (
                        qr.expires_at IS NULL
                        OR qr.expires_at >= NOW()
                    )
            )

        LIMIT 1
    ";

    $s = $c->prepare($sql);

    if (!$s) {
        die('Không thể thực hiện truy vấn đơn hàng.');
    }

    $s->bind_param('ss', $q, $token);

    $s->execute();

    $o = $s->get_result()->fetch_assoc();

    $s->close();


    // ========================================
    // 3. LẤY LỊCH SỬ VẬN CHUYỂN
    // ========================================

    if ($o) {

        $historySql = "
            SELECT
                t.event_id,
                t.event_type,
                t.event_time,
                t.note,

                old_status.status_name AS from_status,
                new_status.status_name AS to_status,

                u.full_name AS actor_name,

                l.location_name

            FROM tracking_events t

            LEFT JOIN order_statuses old_status
                ON t.from_status_id = old_status.status_id

            LEFT JOIN order_statuses new_status
                ON t.to_status_id = new_status.status_id

            LEFT JOIN users u
                ON t.actor_id = u.user_id

            LEFT JOIN locations l
                ON t.location_id = l.location_id

            WHERE t.order_id = ?

            ORDER BY t.event_time ASC, t.event_id ASC
        ";

        $h = $c->prepare($historySql);

        if (!$h) {
            die('Không thể lấy lịch sử đơn hàng.');
        }

        $h->bind_param('i', $o['order_id']);

        $h->execute();

        $events = $h->get_result()->fetch_all(MYSQLI_ASSOC);

        $h->close();
    }
}


// ========================================
// 4. HÀM ẨN BỚT SỐ ĐIỆN THOẠI
// ========================================

function tracking_mask_phone($phone) {

    if (!$phone) {
        return '—';
    }

    $phone = trim($phone);

    if (strlen($phone) <= 4) {
        return '****';
    }

    return str_repeat('*', max(0, strlen($phone) - 4))
        . substr($phone, -4);
}


$page_title = 'Tra cứu đơn hàng';

require 'partials/header.php';
?>


<!-- ================================== -->
<!-- TIÊU ĐỀ -->
<!-- ================================== -->

<div class="page-heading">

    <div>

        <h1>Tra cứu đơn hàng</h1>

        <div class="muted mt-1">
            Nhập mã đơn hàng hoặc sử dụng mã QR để theo dõi quá trình giao nhận.
        </div>

    </div>

</div>


<!-- ================================== -->
<!-- FORM TRA CỨU -->
<!-- ================================== -->

<div class="card p-3 p-md-4 mb-4 tracking-search">

    <form method="GET" action="tracking.php" class="row g-2">

        <div class="col-md-9">

            <input
                type="text"
                class="form-control"
                name="q"
                value="<?= e($q) ?>"
                placeholder="Nhập mã đơn hàng, ví dụ: DH261123ABC123"
                required
            >

        </div>

        <div class="col-md-3 d-grid">

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search"></i>
                Tra cứu
            </button>

        </div>

    </form>

</div>


<!-- ================================== -->
<!-- KHÔNG TÌM THẤY ĐƠN HÀNG -->
<!-- ================================== -->

<?php if (($q !== '' || $token !== '') && !$o): ?>

    <div class="alert alert-warning">

        <strong>Không tìm thấy đơn hàng!</strong>

        <div class="mt-1">
            Mã đơn hàng hoặc mã QR không hợp lệ, đã hết hiệu lực
            hoặc không tồn tại trong hệ thống.
        </div>

    </div>

<?php endif; ?>


<!-- ================================== -->
<!-- KẾT QUẢ TRA CỨU -->
<!-- ================================== -->

<?php if ($o): ?>

<div class="card p-3 p-md-4 tracking-result">

    <!-- THÔNG TIN TRẠNG THÁI -->

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">

        <div>

            <h4 class="mb-2">
                <?= e($o['order_code']) ?>
            </h4>

            <div class="muted small">
                Ngày tạo đơn:
                <?= e($o['created_at']) ?>
            </div>

        </div>

        <div>
            <?= status_badge($o['status']) ?>
        </div>

    </div>


    <hr>


    <!-- THÔNG TIN ĐƠN HÀNG -->

    <h5 class="mb-3">
        <i class="bi bi-box-seam"></i>
        Thông tin đơn hàng
    </h5>


    <div class="row g-3">

        <div class="col-md-6">

            <div class="muted small">
                Người gửi
            </div>

            <div>
                <?= e($o['sender_name'] ?: '—') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Người nhận
            </div>

            <div>
                <?= e($o['recipient_name'] ?: '—') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Địa chỉ gửi
            </div>

            <div>
                <?= e($o['sender_address'] ?: '—') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Địa chỉ nhận
            </div>

            <div>
                <?= e($o['recipient_address'] ?: '—') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Số điện thoại người nhận
            </div>

            <div>
                <?= e(tracking_mask_phone($o['recipient_phone'])) ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Loại hàng
            </div>

            <div>
                <?= e($o['item_type'] ?: '—') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Số lượng
            </div>

            <div>
                <?= e($o['quantity'] ?? '—') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Khối lượng
            </div>

            <div>
                <?= $o['weight'] !== null
                    ? e($o['weight']) . ' kg'
                    : '—' ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Điểm/trạm hiện tại
            </div>

            <div>
                <?= e($o['current_location'] ?: '—') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Nhân viên vận chuyển
            </div>

            <div>
                <?= e($o['shipper_name'] ?: 'Chưa phân công') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Hạn giao dự kiến
            </div>

            <div>
                <?= e($o['expected_delivery_at'] ?: 'Chưa cập nhật') ?>
            </div>

        </div>


        <div class="col-md-6">

            <div class="muted small">
                Ghi chú
            </div>

            <div>
                <?= e($o['note'] ?: '—') ?>
            </div>

        </div>

    </div>


    <hr>


    <!-- LỊCH SỬ VẬN CHUYỂN -->

    <h5 class="mb-4">

        <i class="bi bi-clock-history"></i>

        Tiến trình giao hàng

    </h5>


    <?php if (empty($events)): ?>

        <p class="muted">
            Đơn hàng chưa có cập nhật trạng thái.
        </p>

    <?php else: ?>

        <div class="timeline">

            <?php foreach ($events as $ev): ?>

                <div class="timeline-item">

                    <div class="fw-semibold">
                        <?= e($ev['event_type']) ?>
                    </div>


                    <?php if (!empty($ev['to_status'])): ?>

                        <div class="mt-1">
                            <?= status_badge($ev['to_status']) ?>
                        </div>

                    <?php endif; ?>


                    <?php if (!empty($ev['from_status'])): ?>

                        <div class="small muted mt-1">
                            Trạng thái trước:
                            <?= e($ev['from_status']) ?>
                        </div>

                    <?php endif; ?>


                    <div class="small muted mt-1">

                        <i class="bi bi-calendar3"></i>

                        <?= e($ev['event_time']) ?>

                    </div>


                    <?php if (!empty($ev['actor_name'])): ?>

                        <div class="small mt-1">

                            Người thực hiện:
                            <?= e($ev['actor_name']) ?>

                        </div>

                    <?php endif; ?>


                    <?php if (!empty($ev['location_name'])): ?>

                        <div class="small mt-1">

                            Địa điểm:
                            <?= e($ev['location_name']) ?>

                        </div>

                    <?php endif; ?>


                    <?php if (!empty($ev['note'])): ?>

                        <div class="mt-2">
                            <?= e($ev['note']) ?>
                        </div>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- NÚT IN -->

    <button
        type="button"
        class="btn btn-outline-primary mt-3 print-button"
        onclick="window.print()"
    >

        <i class="bi bi-printer"></i>

        In thông tin đơn hàng

    </button>

</div>

<?php endif; ?>


<?php require 'partials/footer.php'; ?>
