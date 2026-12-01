
<?php
require_once 'config.php';

login_required();

// Chỉ quản trị viên được xem trang thống kê tổng quan
role_required(['admin', 'warehouse']);
$c = db();
$page_title = 'Tổng quan hệ thống';

// ========================================
// 1. XÁC ĐỊNH KHOẢNG THỜI GIAN
// ========================================

// Tuần này: Thứ Hai đến trước Thứ Hai tuần sau
$weekStart = new DateTimeImmutable('monday this week');
$weekEnd = $weekStart->modify('+7 days');

// Tháng này: Ngày đầu tháng đến trước ngày đầu tháng sau
$monthStart = new DateTimeImmutable(date('Y-m-01'));
$monthEnd = $monthStart->modify('first day of next month');

$weekStartSql = $weekStart->format('Y-m-d H:i:s');
$weekEndSql = $weekEnd->format('Y-m-d H:i:s');

$monthStartSql = $monthStart->format('Y-m-d H:i:s');
$monthEndSql = $monthEnd->format('Y-m-d H:i:s');


// ========================================
// 2. HÀM THỐNG KÊ ĐƠN HÀNG
// ========================================

$getStats = function ($start, $end) use ($c) {

    $sql = "
        SELECT
            COUNT(o.order_id) AS total,

            SUM(
                CASE WHEN os.status_code = 'NEW'
                THEN 1 ELSE 0 END
            ) AS new_orders,

            SUM(
                CASE WHEN os.status_code = 'IN_TRANSIT'
                THEN 1 ELSE 0 END
            ) AS in_transit,

            SUM(
                CASE WHEN os.status_code = 'DELIVERED'
                THEN 1 ELSE 0 END
            ) AS delivered,

            SUM(
                CASE WHEN os.status_code = 'DELIVERY_FAILED'
                THEN 1 ELSE 0 END
            ) AS failed,

            SUM(
                CASE WHEN os.status_code = 'CANCELLED'
                THEN 1 ELSE 0 END
            ) AS cancelled

        FROM orders o

        LEFT JOIN order_statuses os
            ON o.status_id = os.status_id

        WHERE o.created_at >= ?
          AND o.created_at < ?
    ";

    $stmt = $c->prepare($sql);
    $stmt->bind_param('ss', $start, $end);
    $stmt->execute();

    $data = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $data;
};


// Thống kê tuần này
$weekStats = $getStats(
    $weekStartSql,
    $weekEndSql
);

// Thống kê tháng này
$monthStats = $getStats(
    $monthStartSql,
    $monthEndSql
);


// ========================================
// 3. THỐNG KÊ ĐƠN HÀNG THEO NGÀY
// ========================================

$getDailyStats = function ($start, $end) use ($c) {

    $sql = "
        SELECT
            DATE(created_at) AS order_date,
            COUNT(*) AS total

        FROM orders

        WHERE created_at >= ?
          AND created_at < ?

        GROUP BY DATE(created_at)

        ORDER BY order_date ASC
    ";

    $stmt = $c->prepare($sql);
    $stmt->bind_param('ss', $start, $end);
    $stmt->execute();

    $result = $stmt->get_result();

    $data = [];

    while ($row = $result->fetch_assoc()) {
        $data[$row['order_date']] = (int)$row['total'];
    }

    $stmt->close();

    return $data;
};


// Dữ liệu biểu đồ tuần
$weekDaily = $getDailyStats(
    $weekStartSql,
    $weekEndSql
);

// Dữ liệu biểu đồ tháng
$monthDaily = $getDailyStats(
    $monthStartSql,
    $monthEndSql
);


// Tạo đủ 7 ngày trong tuần, kể cả ngày chưa có đơn
$weekChart = [];

for ($i = 0; $i < 7; $i++) {

    $date = $weekStart->modify("+{$i} days");
    $key = $date->format('Y-m-d');

    $weekChart[] = [
        'label' => $date->format('d/m'),
        'date' => $key,
        'total' => $weekDaily[$key] ?? 0
    ];
}


// Tạo đủ số ngày trong tháng
$monthChart = [];

$daysInMonth = (int)$monthStart->format('t');

for ($i = 1; $i <= $daysInMonth; $i++) {

    $date = $monthStart->setDate(
        (int)$monthStart->format('Y'),
        (int)$monthStart->format('m'),
        $i
    );

    $key = $date->format('Y-m-d');

    $monthChart[] = [
        'label' => $date->format('d'),
        'date' => $key,
        'total' => $monthDaily[$key] ?? 0
    ];
}


// Tìm giá trị lớn nhất để tính chiều cao biểu đồ
$weekMax = max(
    1,
    max(array_column($weekChart, 'total'))
);

$monthMax = max(
    1,
    max(array_column($monthChart, 'total'))
);


// ========================================
// 4. THỐNG KÊ THEO TRẠNG THÁI TRONG THÁNG
// ========================================

$sqlStatus = "
    SELECT
        os.status_name,
        os.status_code,
        COUNT(o.order_id) AS total

    FROM order_statuses os

    LEFT JOIN orders o
        ON o.status_id = os.status_id
        AND o.created_at >= ?
        AND o.created_at < ?

    GROUP BY
        os.status_id,
        os.status_name,
        os.status_code

    ORDER BY os.status_id ASC
";

$stmtStatus = $c->prepare($sqlStatus);

$stmtStatus->bind_param(
    'ss',
    $monthStartSql,
    $monthEndSql
);

$stmtStatus->execute();

$statusResult = $stmtStatus->get_result();


// ========================================
// 5. LẤY 8 ĐƠN HÀNG GẦN ĐÂY
// ========================================

$sqlRecent = "
    SELECT
        o.order_id,
        o.order_code,
        o.recipient_name,
        os.status_name AS status,
        o.created_at

    FROM orders o

    LEFT JOIN order_statuses os
        ON o.status_id = os.status_id

    ORDER BY o.created_at DESC, o.order_id DESC

    LIMIT 8
";

$recent = $c->query($sqlRecent);


// ========================================
// 6. HIỂN THỊ GIAO DIỆN
// ========================================

require 'partials/header.php';
?>

<style>
.dashboard-stat {
    border: none;
    border-left: 4px solid #2166c5;
    border-radius: 14px;
    min-height: 125px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.04);
}

.dashboard-stat .stat-number {
    font-size: 32px;
    font-weight: 700;
    color: #17365d;
}

.dashboard-panel {
    border: none;
    border-radius: 14px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.04);
}

.chart-area {
    height: 190px;
    display: flex;
    align-items: flex-end;
    gap: 8px;
    padding: 15px 5px 0;
    border-bottom: 1px solid #dee2e6;
}

.chart-column {
    flex: 1;
    min-width: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    gap: 5px;
}

.chart-bar {
    width: 75%;
    max-width: 35px;
    min-height: 3px;
    background: #2875d0;
    border-radius: 5px 5px 0 0;
    transition: opacity .2s;
}

.chart-bar:hover {
    opacity: .7;
}

.chart-label {
    font-size: 11px;
    color: #6c757d;
    white-space: nowrap;
}

.chart-value {
    font-size: 10px;
    color: #495057;
}

.month-chart {
    gap: 3px;
}

.month-chart .chart-bar {
    width: 85%;
}

.month-chart .chart-label {
    font-size: 9px;
}

.status-table td,
.status-table th {
    vertical-align: middle;
}

.dashboard-heading {
    color: #17365d;
    font-weight: 700;
}

@media (max-width: 576px) {
    .chart-area {
        gap: 3px;
    }

    .chart-label {
        font-size: 9px;
    }

    .month-chart .chart-label {
        font-size: 8px;
    }
}
</style>


<!-- TIÊU ĐỀ -->

<div class="page-heading">

    <div>
        <h1 class="dashboard-heading">
            Tổng quan hệ thống
        </h1>

        <div class="muted mt-1">
            Thống kê tình hình giao nhận hàng theo tuần và tháng.
        </div>
    </div>

    <a class="btn btn-primary" href="order_form.php">
        ＋ Tạo đơn hàng
    </a>

</div>


<!-- ========================================
     7. CÁC THẺ THỐNG KÊ
======================================== -->

<div class="row g-3 mb-4">

    <?php
    $cards = [
        [
            'Tổng đơn tháng này',
            $monthStats['total'],
            'biên trái xanh'
        ],
        [
            'Tổng đơn tuần này',
            $weekStats['total'],
            'biên trái xanh'
        ],
        [
            'Đã giao trong tháng',
            $monthStats['delivered'],
            'biên trái xanh'
        ],
        [
            'Giao thất bại trong tháng',
            $monthStats['failed'],
            'biên trái xanh'
        ]
    ];
    ?>

    <?php foreach ($cards as $card): ?>

        <div class="col-6 col-xl-3">

            <div class="card dashboard-stat h-100">

                <div class="card-body">

                    <div class="muted mb-2">
                        <?= e($card[0]) ?>
                    </div>

                    <div class="stat-number">
                        <?= number_format((int)$card[1]) ?>
                    </div>

                </div>

            </div>

        </div>

    <?php endforeach; ?>

</div>


<!-- ========================================
     8. BIỂU ĐỒ THỐNG KÊ TUẦN VÀ THÁNG
======================================== -->

<div class="row g-3 mb-4">


    <!-- BIỂU ĐỒ TUẦN -->

    <div class="col-12 col-xl-6">

        <div class="card dashboard-panel h-100">

            <div class="card-body p-3 p-md-4">

                <h5 class="mb-1">
                    Thống kê đơn hàng tuần này
                </h5>

                <div class="muted small mb-3">

                    <?= e($weekStart->format('d/m/Y')) ?>
                    -
                    <?= e($weekEnd->modify('-1 day')->format('d/m/Y')) ?>

                </div>

                <div class="chart-area">

                    <?php foreach ($weekChart as $day): ?>

                        <?php
                        $height = $day['total'] > 0
                            ? max(5, ($day['total'] / $weekMax) * 100)
                            : 2;
                        ?>

                        <div class="chart-column">

                            <span class="chart-value">
                                <?= $day['total'] > 0
                                    ? (int)$day['total']
                                    : '' ?>
                            </span>

                            <div
                                class="chart-bar"
                                style="height: <?= $height ?>%;"
                                title="<?= e($day['date']) ?>: <?= $day['total'] ?> đơn hàng"
                            ></div>

                            <span class="chart-label">
                                <?= e($day['label']) ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="text-center muted small mt-3">
                    Số lượng đơn hàng được tạo theo ngày
                </div>

            </div>

        </div>

    </div>


    <!-- BIỂU ĐỒ THÁNG -->

    <div class="col-12 col-xl-6">

        <div class="card dashboard-panel h-100">

            <div class="card-body p-3 p-md-4">

                <h5 class="mb-1">
                    Thống kê đơn hàng tháng này
                </h5>

                <div class="muted small mb-3">
                    Tháng <?= e($monthStart->format('m/Y')) ?>
                </div>

                <div class="chart-area month-chart">

                    <?php foreach ($monthChart as $day): ?>

                        <?php
                        $height = $day['total'] > 0
                            ? max(5, ($day['total'] / $monthMax) * 100)
                            : 2;

                        // Chỉ hiển thị nhãn mỗi 5 ngày và ngày cuối tháng
                        $showLabel = (
                            (int)$day['label'] % 5 === 0
                            || (int)$day['label'] === $daysInMonth
                        );
                        ?>

                        <div class="chart-column">

                            <span class="chart-value">
                                <?= $day['total'] > 0
                                    ? (int)$day['total']
                                    : '' ?>
                            </span>

                            <div
                                class="chart-bar"
                                style="height: <?= $height ?>%;"
                                title="<?= e($day['date']) ?>: <?= $day['total'] ?> đơn hàng"
                            ></div>

                            <span class="chart-label">
                                <?= $showLabel ? e($day['label']) : '' ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="text-center muted small mt-3">
                    Số lượng đơn hàng được tạo theo ngày
                </div>

            </div>

        </div>

    </div>

</div>


<!-- ========================================
     9. THỐNG KÊ TRẠNG THÁI ĐƠN HÀNG
======================================== -->

<div class="card dashboard-panel mb-4">

    <div class="card-body p-3 p-md-4">

        <h5 class="mb-1">
            Thống kê trạng thái đơn hàng
        </h5>

        <div class="muted small mb-3">
            Số lượng đơn hàng theo trạng thái trong tháng này
        </div>

        <div class="table-responsive">

            <table class="table status-table">

                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Số lượng đơn hàng</th>
                    </tr>
                </thead>

                <tbody>

                    <?php
                    $i = 1;
                    $statusTotal = 0;
                    ?>

                    <?php while ($row = $statusResult->fetch_assoc()): ?>

                        <?php
                        $statusTotal += (int)$row['total'];
                        ?>

                        <tr>

                            <td><?= $i++ ?></td>

                            <td>
                                <?= status_badge($row['status_name']) ?>
                            </td>

                            <td class="text-end fw-bold">
                                <?= number_format((int)$row['total']) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                    <tr class="fw-bold">
                        <td colspan="2">
                            Tổng cộng
                        </td>

                        <td class="text-end">
                            <?= number_format($statusTotal) ?>
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- ========================================
     10. ĐƠN HÀNG GẦN ĐÂY
======================================== -->

<div class="card dashboard-panel p-3 p-md-4">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <h5 class="mb-0">
            Đơn hàng gần đây
        </h5>

        <a href="orders.php">
            Xem tất cả →
        </a>

    </div>

    <div class="table-responsive">

        <table class="table">

            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Người nhận</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($recent->num_rows == 0): ?>

                    <tr>
                        <td colspan="4" class="text-center py-4 muted">
                            Chưa có đơn hàng.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php while ($o = $recent->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <a href="order_view.php?id=<?= (int)$o['order_id'] ?>">
                                    <?= e($o['order_code']) ?>
                                </a>
                            </td>

                            <td>
                                <?= e($o['recipient_name'] ?? '') ?>
                            </td>

                            <td>
                                <?= status_badge(
                                    $o['status'] ?? 'Chưa xác định'
                                ) ?>
                            </td>

                            <td>
                                <?= e($o['created_at']) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php
$stmtStatus->close();
require 'partials/footer.php';
?>
