
<?php
require_once __DIR__ . '/../config.php';

$currentUser = user();
$role = $currentUser['role'] ?? '';

$roleName = [
    'admin' => 'Quản trị viên',
    'warehouse' => 'Nhân viên kho',
    'shipper' => 'Nhân viên giao hàng'
];

// Trang chủ phù hợp với từng vai trò
$homeUrl = ($role === 'shipper') ? 'orders.php' : 'index.php';
?>

<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($page_title ?? 'QR Giao Nhận') ?></title>

    <!-- Bootstrap -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- CSS giao diện -->
    <link href="assets/style.css" rel="stylesheet">
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark app-nav">
    <div class="container">

        <!-- TÊN HỆ THỐNG -->
        <a class="navbar-brand fw-bold" href="<?= e($homeUrl) ?>">
            ▦ QR Giao Nhận
        </a>

        <!-- NÚT MENU TRÊN ĐIỆN THOẠI -->
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#nav"
            aria-controls="nav"
            aria-expanded="false"
            aria-label="Mở menu"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="nav">

            <ul class="navbar-nav me-auto">

                <?php if ($currentUser): ?>

                    <!-- ADMIN -->
                    <?php if ($role === 'admin'): ?>

                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                Tổng quan
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                Quản lý đơn hàng
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="order_form.php">
                                Tạo đơn hàng
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="scan.php">
                                Quét QR
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="tracking.php">
                                Tra cứu
                            </a>
                        </li>

                    <?php endif; ?>


                    <!-- NHÂN VIÊN KHO -->
                    <?php if ($role === 'warehouse'): ?>

                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                Tổng quan
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                Quản lý đơn hàng
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="order_form.php">
                                Tạo đơn hàng
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="scan.php">
                                Quét QR
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="tracking.php">
                                Tra cứu
                            </a>
                        </li>

                    <?php endif; ?>


                    <!-- SHIPPER -->
                    <?php if ($role === 'shipper'): ?>

                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                Đơn hàng được phân công
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link" href="scan.php">
                                Quét QR
                            </a>
                        </li>

                    <?php endif; ?>

                <?php endif; ?>

            </ul>


            <!-- THÔNG TIN TÀI KHOẢN -->
            <div class="d-flex gap-3 align-items-center text-white small">

                <?php if ($currentUser): ?>

                    <span>
                        <?= e($currentUser['full_name'] ?? '') ?>
                        ·
                        <?= e($roleName[$role] ?? $role) ?>
                    </span>

                    <a
                        class="btn btn-sm btn-outline-light"
                        href="logout.php"
                    >
                        Đăng xuất
                    </a>

                <?php else: ?>

                    <a
                        class="btn btn-sm btn-outline-light"
                        href="login.php"
                    >
                        Đăng nhập
                    </a>

                <?php endif; ?>

            </div>

        </div>
    </div>
</nav>

<main class="container py-4">

<?php show_flash(); ?>
