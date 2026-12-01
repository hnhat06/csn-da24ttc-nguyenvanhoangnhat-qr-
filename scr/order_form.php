
<?php
require_once 'config.php';

login_required();

$currentUser = user();
$role = $currentUser['role'] ?? '';

// ========================================
// 1. KIỂM TRA QUYỀN
// ========================================

if (!in_array($role, ['admin', 'warehouse'], true)) {
    http_response_code(403);
    exit('Bạn không có quyền thực hiện chức năng này.');
}

$c = db();

$orderId = (int)($_GET['id'] ?? 0);
$isEdit = $orderId > 0;

$page_title = $isEdit ? 'Cập nhật đơn hàng' : 'Tạo đơn hàng';
$error = '';


// ========================================
// 2. DANH SÁCH XÃ, PHƯỜNG
// ========================================

$communes = [
    // Địa bàn Vĩnh Long cũ
    'Xã Cái Nhum',
    'Xã Tân Long Hội',
    'Xã Nhơn Phú',
    'Xã Bình Phước',
    'Xã An Bình',
    'Xã Long Hồ',
    'Xã Phú Quới',
    'Xã Quới Thiện',
    'Xã Trung Thành',
    'Xã Trung Ngãi',
    'Xã Quới An',
    'Xã Trung Hiệp',
    'Xã Hiếu Phụng',
    'Xã Hiếu Thành',
    'Xã Lục Sĩ Thành',
    'Xã Trà Ôn',
    'Xã Trà Côn',
    'Xã Vĩnh Xuân',
    'Xã Hòa Bình',
    'Xã Hòa Hiệp',
    'Xã Tam Bình',
    'Xã Ngãi Tứ',
    'Xã Song Phú',
    'Xã Cái Ngang',
    'Xã Tân Quới',
    'Xã Tân Lược',
    'Xã Mỹ Thuận',

    // Địa bàn Trà Vinh cũ
    'Xã Long Hữu',
    'Xã Càng Long',
    'Xã An Trường',
    'Xã Tân An',
    'Xã Nhị Long',
    'Xã Bình Phú',
    'Xã Châu Thành',
    'Xã Song Lộc',
    'Xã Hưng Mỹ',
    'Xã Cầu Kè',
    'Xã Phong Thạnh',
    'Xã An Phú Tân',
    'Xã Tam Ngãi',
    'Xã Tiểu Cần',
    'Xã Tân Hòa',
    'Xã Hùng Hòa',
    'Xã Tập Ngãi',
    'Xã Cầu Ngang',
    'Xã Mỹ Long',
    'Xã Vinh Kim',
    'Xã Nhị Trường',
    'Xã Hiệp Mỹ',
    'Xã Trà Cú',
    'Xã Đại An',
    'Xã Lưu Nghiệp Anh',
    'Xã Hàm Giang',
    'Xã Long Hiệp',
    'Xã Tập Sơn',
    'Xã Long Thành',
    'Xã Đôn Châu',
    'Xã Ngũ Lạc',

    // Địa bàn Bến Tre cũ
    'Xã Phú Túc',
    'Xã Giao Long',
    'Xã Tiên Thủy',
    'Xã Tân Phú',
    'Xã Phú Phụng',
    'Xã Chợ Lách',
    'Xã Vĩnh Thành',
    'Xã Hưng Khánh Trung',
    'Xã Phước Mỹ Trung',
    'Xã Tân Thành Bình',
    'Xã Nhuận Phú Tân',
    'Xã Đồng Khởi',
    'Xã Mỏ Cày',
    'Xã Thành Thới',
    'Xã An Định',
    'Xã Hương Mỹ',
    'Xã Đại Điền',
    'Xã Quới Điền',
    'Xã Thạnh Phú',
    'Xã An Qui',
    'Xã Thạnh Hải',
    'Xã Thạnh Phong',
    'Xã Tân Thủy',
    'Xã Bảo Thạnh',
    'Xã Ba Tri',
    'Xã Tân Xuân',
    'Xã Mỹ Chánh Hòa',
    'Xã An Ngãi Trung',
    'Xã An Hiệp',
    'Xã Hưng Nhượng',
    'Xã Giồng Trôm',
    'Xã Tân Hào',
    'Xã Phước Long',
    'Xã Lương Phú',
    'Xã Châu Hòa',
    'Xã Lương Hòa',
    'Xã Thới Thuận',
    'Xã Thạnh Phước',
    'Xã Bình Đại',
    'Xã Thạnh Trị',
    'Xã Lộc Thuận',
    'Xã Châu Hưng',
    'Xã Phú Thuận',

    // Bốn xã không thực hiện sắp xếp
    'Xã Long Hòa',
    'Xã Đông Hải',
    'Xã Long Vĩnh',
    'Xã Hòa Minh',

    // Các phường
    'Phường Thanh Đức',
    'Phường Long Châu',
    'Phường Phước Hậu',
    'Phường Tân Hạnh',
    'Phường Tân Ngãi',
    'Phường Bình Minh',
    'Phường Cái Vồn',
    'Phường Đông Thành',
    'Phường Trà Vinh',
    'Phường Long Đức',
    'Phường Nguyệt Hóa',
    'Phường Hòa Thuận',
    'Phường Duyên Hải',
    'Phường Trường Long Hòa',
    'Phường An Hội',
    'Phường Phú Khương',
    'Phường Bến Tre',
    'Phường Sơn Đông',
    'Phường Phú Tân'
];


// ========================================
// 3. LẤY THÔNG TIN ĐƠN HÀNG CŨ
// ========================================

$existingOrder = null;

if ($isEdit) {

    $stmt = $c->prepare("
        SELECT *
        FROM orders
        WHERE order_id = ?
        LIMIT 1
    ");

    $stmt->bind_param('i', $orderId);
    $stmt->execute();

    $existingOrder = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$existingOrder) {
        http_response_code(404);
        exit('Không tìm thấy đơn hàng.');
    }

    // Không sửa đơn đã hủy
    $statusStmt = $c->prepare("
        SELECT os.status_code
        FROM orders o
        INNER JOIN order_statuses os
            ON o.status_id = os.status_id
        WHERE o.order_id = ?
    ");

    $statusStmt->bind_param('i', $orderId);
    $statusStmt->execute();

    $currentStatus = $statusStmt->get_result()->fetch_assoc();
    $statusStmt->close();

    if (($currentStatus['status_code'] ?? '') === 'CANCELLED') {
        exit('Không thể cập nhật đơn hàng đã hủy.');
    }
}


// ========================================
// 4. TÁCH ĐỊA CHỈ CŨ
// ========================================

function split_order_address(string $address): array {

    $parts = explode(' - ', $address, 2);

    $ward = trim($parts[0] ?? '');
    $detail = trim($parts[1] ?? '');

    $ward = str_replace(', tỉnh Vĩnh Long', '', $ward);

    return [$ward, $detail];
}

$senderAddressParts = split_order_address(
    $existingOrder['sender_address'] ?? ''
);

$recipientAddressParts = split_order_address(
    $existingOrder['recipient_address'] ?? ''
);


// ========================================
// 5. LẤY DANH SÁCH LOẠI HÀNG
// ========================================

$itemTypes = $c->query("
    SELECT item_type_id, type_name
    FROM item_types
    ORDER BY type_name ASC
");


// ========================================
// 6. LẤY DANH SÁCH SHIPPER ĐANG HOẠT ĐỘNG
// ========================================

$shippers = $c->query("
    SELECT
        u.user_id,
        u.full_name,
        u.phone
    FROM users u
    INNER JOIN roles r
        ON u.role_id = r.role_id
    WHERE LOWER(TRIM(r.role_name)) = 'shipper'
      AND u.status = 'active'
    ORDER BY u.full_name ASC
");


// ========================================
// 7. XỬ LÝ FORM
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    // Thông tin người gửi
    $sender = trim($_POST['sender'] ?? '');
    $senderPhone = trim($_POST['sender_phone'] ?? '');
    $senderWard = trim($_POST['sender_ward'] ?? '');
    $senderDetail = trim($_POST['sender_detail'] ?? '');

    // Thông tin người nhận
    $recipient = trim($_POST['recipient'] ?? '');
    $recipientPhone = trim($_POST['recipient_phone'] ?? '');
    $recipientWard = trim($_POST['recipient_ward'] ?? '');
    $recipientDetail = trim($_POST['recipient_detail'] ?? '');

    // Hàng hóa
    $type = (int)($_POST['item_type_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    $weight = (float)($_POST['weight'] ?? 0);

    // Shipper
    $shipperId = (int)($_POST['shipper_id'] ?? 0);

    // Thông tin bổ sung
    $note = trim($_POST['note'] ?? '');
    $expected = trim($_POST['expected_delivery_at'] ?? '');

    // ====================================
    // 7.1. KIỂM TRA ĐỊA CHỈ
    // ====================================

    if (
        !in_array($senderWard, $communes, true) ||
        !in_array($recipientWard, $communes, true)
    ) {
        $error = 'Địa chỉ xã/phường không hợp lệ.';
    }

    // Ghép địa chỉ người gửi
    $senderAddress = $senderWard . ', tỉnh Vĩnh Long';

    if ($senderDetail !== '') {
        $senderAddress .= ' - ' . $senderDetail;
    }

    // Ghép địa chỉ người nhận
    $address = $recipientWard . ', tỉnh Vĩnh Long';

    if ($recipientDetail !== '') {
        $address .= ' - ' . $recipientDetail;
    }

    // ====================================
    // 7.2. KIỂM TRA THÔNG TIN BẮT BUỘC
    // ====================================

    if ($error === '' && (
        $sender === '' ||
        $senderPhone === '' ||
        $senderWard === '' ||
        $senderDetail === '' ||
        $recipient === '' ||
        $recipientPhone === '' ||
        $recipientWard === '' ||
        $recipientDetail === ''
    )) {
        $error = 'Vui lòng nhập đầy đủ thông tin người gửi và người nhận.';
    }

    if ($error === '' && $type <= 0) {
        $error = 'Vui lòng chọn loại hàng.';
    }

    if ($error === '' && $quantity < 1) {
        $error = 'Số lượng phải lớn hơn hoặc bằng 1.';
    }

    if ($error === '' && $weight < 0) {
        $error = 'Khối lượng không được nhỏ hơn 0.';
    }

    if ($error === '' && $shipperId <= 0) {
        $error = 'Vui lòng chọn nhân viên giao hàng.';
    }

    // ====================================
    // 7.3. KIỂM TRA LOẠI HÀNG
    // ====================================

    if ($error === '') {

        $checkType = $c->prepare("
            SELECT item_type_id
            FROM item_types
            WHERE item_type_id = ?
            LIMIT 1
        ");

        $checkType->bind_param('i', $type);
        $checkType->execute();

        if (!$checkType->get_result()->fetch_assoc()) {
            $error = 'Loại hàng không tồn tại.';
        }

        $checkType->close();
    }

    // ====================================
    // 7.4. KIỂM TRA SHIPPER
    // ====================================

    if ($error === '') {

        $checkShipper = $c->prepare("
            SELECT u.user_id
            FROM users u
            INNER JOIN roles r
                ON u.role_id = r.role_id
            WHERE u.user_id = ?
              AND r.role_name = 'shipper'
              AND u.status = 'active'
            LIMIT 1
        ");

        $checkShipper->bind_param('i', $shipperId);
        $checkShipper->execute();

        $validShipper = $checkShipper->get_result()->fetch_assoc();
        $checkShipper->close();

        if (!$validShipper) {
            $error = 'Shipper không hợp lệ hoặc đã bị khóa.';
        }
    }

    // ====================================
// 7.5. KIỂM TRA HẠN GIAO
// ====================================

if ($error === '' && $expected !== '') {

    $date = DateTime::createFromFormat(
        'Y-m-d\TH:i',
        $expected
    );

    $dateErrors = DateTime::getLastErrors();

    $validDate = $date !== false &&
        $date->format('Y-m-d\TH:i') === $expected &&
        (
            $dateErrors === false ||
            (
                $dateErrors['warning_count'] === 0 &&
                $dateErrors['error_count'] === 0
            )
        );

    if (!$validDate) {
        $error = 'Ngày giao dự kiến không hợp lệ.';
    } else {

        // Lấy thời điểm hiện tại đến phút
        $nowMinute = strtotime(date('Y-m-d H:i'));

        if ($date->getTimestamp() < $nowMinute) {
            $error = 'Không được chọn ngày và giờ trong quá khứ.';
        }
    }
}
    // ========================================
    // 8. LƯU ĐƠN HÀNG
    // ========================================

    if ($error === '') {

        $transactionStarted = false;

        try {

            $c->begin_transaction();
            $transactionStarted = true;

            $createdBy = (int)$currentUser['user_id'];

            $locationId = !empty($currentUser['location_id'])
                ? (int)$currentUser['location_id']
                : null;

            $exp = $expected !== ''
                ? str_replace('T', ' ', $expected) . ':00'
                : null;

            // ====================================
            // 8.1. CẬP NHẬT ĐƠN HÀNG
            // ====================================

            if ($isEdit) {

                $lock = $c->prepare("
                    SELECT current_shipper_id, status_id
                    FROM orders
                    WHERE order_id = ?
                    FOR UPDATE
                ");

                $lock->bind_param('i', $orderId);
                $lock->execute();

                $lockedOrder = $lock->get_result()->fetch_assoc();
                $lock->close();

                if (!$lockedOrder) {
                    throw new Exception('Không tìm thấy đơn hàng.');
                }

                $oldShipperId = (int)(
                    $lockedOrder['current_shipper_id'] ?? 0
                );

                $oldStatusId = (int)$lockedOrder['status_id'];

                $update = $c->prepare("
                    UPDATE orders SET
                        sender_name = ?,
                        sender_phone = ?,
                        sender_address = ?,
                        recipient_name = ?,
                        recipient_phone = ?,
                        recipient_address = ?,
                        item_type_id = ?,
                        quantity = ?,
                        weight = ?,
                        current_shipper_id = ?,
                        expected_delivery_at = ?,
                        note = ?,
                        updated_at = NOW()
                    WHERE order_id = ?
                ");

                $update->bind_param(
                    'ssssssididssi',
                    $sender,
                    $senderPhone,
                    $senderAddress,
                    $recipient,
                    $recipientPhone,
                    $address,
                    $type,
                    $quantity,
                    $weight,
                    $shipperId,
                    $exp,
                    $note,
                    $orderId
                );

                $update->execute();
                $update->close();

                // Nếu thay đổi Shipper
                if ($oldShipperId !== $shipperId) {

                    // Kết thúc phân công cũ
                    $closeAssignment = $c->prepare("
                        UPDATE assignments
                        SET ended_at = NOW(),
                            status = 'completed'
                        WHERE order_id = ?
                          AND status = 'active'
                    ");

                    $closeAssignment->bind_param('i', $orderId);
                    $closeAssignment->execute();
                    $closeAssignment->close();

                    // Thêm phân công mới
                    $newAssignment = $c->prepare("
                        INSERT INTO assignments (
                            order_id,
                            shipper_id,
                            assigned_by,
                            assigned_at,
                            ended_at,
                            status
                        )
                        VALUES (?, ?, ?, NOW(), NULL, 'active')
                    ");

                    $newAssignment->bind_param(
                        'iii',
                        $orderId,
                        $shipperId,
                        $createdBy
                    );

                    $newAssignment->execute();
                    $newAssignment->close();

                    log_event(
                        $c,
                        $orderId,
                        'SHIPPER_REASSIGNED',
                        $oldStatusId,
                        $oldStatusId,
                        $locationId,
                        'Thay đổi nhân viên giao hàng.'
                    );
                }

                $c->commit();
                $transactionStarted = false;

                flash('Cập nhật đơn hàng thành công.');

                header('Location: order_view.php?id=' . $orderId);
                exit;
            }

            // ====================================
            // 8.2. TẠO ĐƠN HÀNG MỚI
            // ====================================

            $code = 'DH'
                . date('ymd')
                . strtoupper(bin2hex(random_bytes(3)));

            $token = bin2hex(random_bytes(32));

            $statusCode = 'NEW';

            // Lấy ID trạng thái NEW
            $statusQuery = $c->prepare("
                SELECT status_id
                FROM order_statuses
                WHERE status_code = 'NEW'
                LIMIT 1
            ");

            $statusQuery->execute();

            $statusData = $statusQuery->get_result()->fetch_assoc();
            $statusQuery->close();

            if (!$statusData) {
                throw new Exception('Không tìm thấy trạng thái NEW.');
            }

            $newStatusId = (int)$statusData['status_id'];

            // Thêm đơn hàng
            $insert = $c->prepare("
                INSERT INTO orders (
                    order_code,
                    sender_name,
                    sender_phone,
                    sender_address,
                    recipient_name,
                    recipient_phone,
                    recipient_address,
                    item_type_id,
                    quantity,
                    weight,
                    status_id,
                    current_location_id,
                    current_shipper_id,
                    created_by,
                    expected_delivery_at,
                    note
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $insert->bind_param(
                'sssssssiiiiiisss',
                $code,
                $sender,
                $senderPhone,
                $senderAddress,
                $recipient,
                $recipientPhone,
                $address,
                $type,
                $quantity,
                $weight,
                $newStatusId,
                $locationId,
                $shipperId,
                $createdBy,
                $exp,
                $note
            );

            $insert->execute();

            $orderId = $c->insert_id;

            $insert->close();

            // ====================================
            // 8.3. TẠO MÃ QR
            // ====================================

            $qr = $c->prepare("
                INSERT INTO qr_codes (
                    order_id,
                    qr_token,
                    created_at,
                    expires_at,
                    status
                )
                VALUES (?, ?, NOW(), NULL, 'active')
            ");

            $qr->bind_param('is', $orderId, $token);
            $qr->execute();
            $qr->close();

            // ====================================
            // 8.4. PHÂN CÔNG SHIPPER
            // ====================================

            $assignment = $c->prepare("
                INSERT INTO assignments (
                    order_id,
                    shipper_id,
                    assigned_by,
                    assigned_at,
                    ended_at,
                    status
                )
                VALUES (?, ?, ?, NOW(), NULL, 'active')
            ");

            $assignment->bind_param(
                'iii',
                $orderId,
                $shipperId,
                $createdBy
            );

            $assignment->execute();
            $assignment->close();

            // ====================================
            // 8.5. GHI LỊCH SỬ
            // ====================================

            log_event(
                $c,
                $orderId,
                'CREATE',
                null,
                $newStatusId,
                $locationId,
                'Đơn hàng được tạo mới trong hệ thống.'
            );

            $c->commit();
            $transactionStarted = false;

            flash('Tạo đơn hàng thành công.');

            header('Location: order_view.php?id=' . $orderId);
            exit;

        } catch (Throwable $e) {

            if ($transactionStarted) {
                $c->rollback();
            }

            error_log(
                'Lỗi lưu đơn hàng: ' . $e->getMessage()
            );

            $error = 'Không thể lưu đơn hàng. Vui lòng kiểm tra dữ liệu và thử lại.';
        }
    }
}

// ========================================
// 9. HÀM LẤY GIÁ TRỊ BIỂU MẪU
// ========================================

function form_value(
    string $postKey,
    string $dbKey,
    ?array $order,
    string $default = ''
): string {

    if (isset($_POST[$postKey])) {
        return (string)$_POST[$postKey];
    }

    return (string)($order[$dbKey] ?? $default);
}

$senderValue = form_value(
    'sender',
    'sender_name',
    $existingOrder
);

$senderPhoneValue = form_value(
    'sender_phone',
    'sender_phone',
    $existingOrder
);

$recipientValue = form_value(
    'recipient',
    'recipient_name',
    $existingOrder
);

$recipientPhoneValue = form_value(
    'recipient_phone',
    'recipient_phone',
    $existingOrder
);

$quantityValue = form_value(
    'quantity',
    'quantity',
    $existingOrder,
    '1'
);

$weightValue = form_value(
    'weight',
    'weight',
    $existingOrder,
    '0'
);

$noteValue = form_value(
    'note',
    'note',
    $existingOrder
);

$selectedType = (int)form_value(
    'item_type_id',
    'item_type_id',
    $existingOrder,
    '0'
);

$selectedShipper = (int)form_value(
    'shipper_id',
    'current_shipper_id',
    $existingOrder,
    '0'
);

$expectedValue = '';

if (isset($_POST['expected_delivery_at'])) {
    $expectedValue = $_POST['expected_delivery_at'];
} elseif (!empty($existingOrder['expected_delivery_at'])) {
    $expectedValue = date(
        'Y-m-d\TH:i',
        strtotime($existingOrder['expected_delivery_at'])
    );
}

$senderWardValue = $_POST['sender_ward'] ?? $senderAddressParts[0];
$senderDetailValue = $_POST['sender_detail'] ?? $senderAddressParts[1];

$recipientWardValue = $_POST['recipient_ward'] ?? $recipientAddressParts[0];
$recipientDetailValue = $_POST['recipient_detail'] ?? $recipientAddressParts[1];


// ========================================
// 10. HIỂN THỊ GIAO DIỆN
// ========================================

require 'partials/header.php';
?>

<div class="page-heading">

    <div>
        <h1>
            <?= $isEdit ? 'Cập nhật đơn hàng' : 'Tạo đơn hàng mới' ?>
        </h1>

        <div class="muted mt-1">
            <?= $isEdit
                ? 'Chỉnh sửa thông tin đơn hàng.'
                : 'Tạo đơn hàng và mã QR nhận diện riêng.' ?>
        </div>
    </div>

    <a class="btn btn-light" href="orders.php">
        ← Quay lại
    </a>

</div>

<div class="card p-3 p-md-4">

    <form method="POST">

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf()) ?>"
        >

        <?php if ($error !== ''): ?>

            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <div class="row g-3">

            <!-- NGƯỜI GỬI -->

            <div class="col-12">
                <h5>Thông tin người gửi</h5>
            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Người gửi *
                </label>

                <input
                    class="form-control"
                    name="sender"
                    value="<?= e($senderValue) ?>"
                    required
                >

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Số điện thoại người gửi *
                </label>

                <input
                    class="form-control"
                    type="tel"
                    name="sender_phone"
                    value="<?= e($senderPhoneValue) ?>"
                    required
                >

            </div>

            <div class="col-md-4">

                <label class="form-label">
                    Tỉnh/Thành phố
                </label>

                <select class="form-select" disabled>
                    <option selected>Vĩnh Long</option>
                </select>

            </div>

            <div class="col-md-8">

                <label class="form-label">
                    Xã/Phường người gửi *
                </label>

                <select
                    class="form-select"
                    name="sender_ward"
                    required
                >

                    <option value="">
                        -- Chọn xã/phường --
                    </option>

                    <?php foreach ($communes as $commune): ?>

                        <option
                            value="<?= e($commune) ?>"
                            <?= $senderWardValue === $commune
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($commune) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-12">

                <label class="form-label">
                    Địa chỉ chi tiết người gửi *
                </label>

                <input
                    class="form-control"
                    name="sender_detail"
                    value="<?= e($senderDetailValue) ?>"
                    placeholder="Số nhà, tên đường, ấp hoặc khóm..."
                    required
                >

            </div>

            <hr class="my-3">

            <!-- NGƯỜI NHẬN -->

            <div class="col-12">
                <h5>Thông tin người nhận</h5>
            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Người nhận *
                </label>

                <input
                    class="form-control"
                    name="recipient"
                    value="<?= e($recipientValue) ?>"
                    required
                >

            </div>

            <div class="col-md-6">

                <label class="form-label">
                    Số điện thoại người nhận *
                </label>

                <input
                    class="form-control"
                    type="tel"
                    name="recipient_phone"
                    value="<?= e($recipientPhoneValue) ?>"
                    required
                >

            </div>

            <div class="col-md-4">

                <label class="form-label">
                    Tỉnh/Thành phố
                </label>

                <select class="form-select" disabled>
                    <option selected>Vĩnh Long</option>
                </select>

            </div>

            <div class="col-md-8">

                <label class="form-label">
                    Xã/Phường người nhận *
                </label>

                <select
                    class="form-select"
                    name="recipient_ward"
                    required
                >

                    <option value="">
                        -- Chọn xã/phường --
                    </option>

                    <?php foreach ($communes as $commune): ?>

                        <option
                            value="<?= e($commune) ?>"
                            <?= $recipientWardValue === $commune
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($commune) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-12">

                <label class="form-label">
                    Địa chỉ chi tiết người nhận *
                </label>

                <input
                    class="form-control"
                    name="recipient_detail"
                    value="<?= e($recipientDetailValue) ?>"
                    placeholder="Số nhà, tên đường, ấp hoặc khóm..."
                    required
                >

            </div>

            <hr class="my-3">

            <!-- HÀNG HÓA -->

            <div class="col-12">
                <h5>Thông tin hàng hóa</h5>
            </div>

            <div class="col-md-4">

                <label class="form-label">
                    Loại hàng *
                </label>

                <select
                    class="form-select"
                    name="item_type_id"
                    required
                >

                    <option value="">
                        -- Chọn loại hàng --
                    </option>

                    <?php while ($item = $itemTypes->fetch_assoc()): ?>

                        <option
                            value="<?= (int)$item['item_type_id'] ?>"
                            <?= $selectedType === (int)$item['item_type_id']
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($item['type_name']) ?>
                        </option>

                    <?php endwhile; ?>

                </select>

            </div>

            <div class="col-md-4">

                <label class="form-label">
                    Số lượng *
                </label>

                <input
                    class="form-control"
                    type="number"
                    name="quantity"
                    min="1"
                    value="<?= e($quantityValue) ?>"
                    required
                >

            </div>

            <div class="col-md-4">

                <label class="form-label">
                    Khối lượng (kg)
                </label>

                <input
                    class="form-control"
                    type="number"
                    name="weight"
                    min="0"
                    step="0.01"
                    value="<?= e($weightValue) ?>"
                >

            </div>

            <!-- SHIPPER -->

            <div class="col-md-6">

                <label class="form-label">
                    Nhân viên giao hàng *
                </label>

                <select
                    class="form-select"
                    name="shipper_id"
                    required
                >

                    <option value="">
                        -- Chọn Shipper --
                    </option>

                    <?php while ($shipper = $shippers->fetch_assoc()): ?>

                        <option
                            value="<?= (int)$shipper['user_id'] ?>"
                            <?= $selectedShipper === (int)$shipper['user_id']
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($shipper['full_name']) ?>
                            - SH<?= (int)$shipper['user_id'] ?>
                            - <?= e($shipper['phone'] ?? '') ?>
                        </option>

                    <?php endwhile; ?>

                </select>

            </div>

            <!-- HẠN GIAO -->

            <div class="col-md-6">

                <label class="form-label">
                    Hạn giao dự kiến
                </label>

                <input
                    class="form-control"
                    type="datetime-local"
                    name="expected_delivery_at"
                    value="<?= e($expectedValue) ?>"
                    min="<?= date('Y-m-d\TH:i') ?>"
                >
            </div>

            <!-- GHI CHÚ -->

            <div class="col-12">

                <label class="form-label">
                    Ghi chú
                </label>

                <textarea
                    class="form-control"
                    name="note"
                    rows="3"
                ><?= e($noteValue) ?></textarea>

            </div>

        </div>

        <div class="d-flex gap-2 mt-4">

            <button
                type="submit"
                class="btn btn-primary"
            >
                <?= $isEdit ? 'Lưu thay đổi' : 'Tạo đơn hàng' ?>
            </button>

            <a
                href="orders.php"
                class="btn btn-light"
            >
                Hủy
            </a>

        </div>

    </form>

</div>

<?php require 'partials/footer.php'; ?>
