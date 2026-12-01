<?php
// Admin layout header & sidebar.
// Expected optional variables: $pageTitle, $activeAdmin, $currentUser.
if (!function_exists('view_escape')) {
    function view_escape($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
$pageTitle = $pageTitle ?? 'Quản trị — FASHIONSHOP';
$activeAdmin = $activeAdmin ?? 'dashboard';
$currentUser = $currentUser ?? ($_SESSION['user'] ?? null);
$adminName = $currentUser['fullname'] ?? $currentUser['name'] ?? 'Quản Trị Viên';

$adminNavItems = [
    ['key' => 'dashboard', 'url' => '?action=admin_dashboard', 'label' => 'Tổng quan',         'icon' => 'bi-speedometer2'],
    ['key' => 'products',  'url' => '?action=admin_products',  'label' => 'Sản phẩm',          'icon' => 'bi-box-seam'],
    ['key' => 'variants',  'url' => '?action=admin_variants',  'label' => 'Biến thể & tồn kho', 'icon' => 'bi-layers'],
    ['key' => 'orders',    'url' => '?action=admin_orders',    'label' => 'Đơn hàng',          'icon' => 'bi-receipt-cutoff'],
];

$sectionTitles = [
    'dashboard' => 'Tổng quan hệ thống',
    'products'  => 'Quản lý sản phẩm',
    'variants'  => 'Biến thể & tồn kho',
    'orders'    => 'Quản lý đơn hàng',
];
$currentSectionLabel = $sectionTitles[$activeAdmin] ?? 'Bảng điều khiển';
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#16181d">
<title><?= view_escape($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Teko:wght@500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="admin-body bg-light">
    <header class="admin-topbar navbar navbar-dark sticky-top px-3 px-lg-4" aria-label="Thanh điều hướng quản trị">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-outline-light btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminMobileSidebar" aria-controls="adminMobileSidebar" aria-label="Mở menu quản trị">
                <i class="bi bi-list fs-5"></i>
            </button>
            <a class="d-flex align-items-center gap-2 text-decoration-none text-white" href="?action=admin_dashboard">
                <span class="display-font fw-bold fs-3 lh-1 mb-0">FASHIONSHOP</span>
                <span class="badge bg-danger text-uppercase admin-role-badge">Admin</span>
            </a>
            <span class="text-white-50 d-none d-md-inline">|</span>
            <span class="small text-white-50 d-none d-md-inline"><?= view_escape($currentSectionLabel) ?></span>
        </div>

        <div class="d-flex align-items-center gap-2 gap-md-3">
            <a href="?action=home" target="_blank" rel="noopener" class="btn btn-outline-light btn-sm d-inline-flex align-items-center gap-1 text-nowrap">
                <i class="bi bi-shop" aria-hidden="true"></i>
                <span class="d-none d-sm-inline">Xem cửa hàng</span>
            </a>
            <div class="d-flex align-items-center gap-2 text-light px-2 py-1 rounded-3 admin-user-chip">
                <i class="bi bi-person-circle fs-5 text-danger" aria-hidden="true"></i>
                <div class="d-none d-sm-block lh-sm">
                    <div class="small fw-semibold"><?= view_escape($adminName) ?></div>
                    <div class="admin-user-role text-white-50">Quản trị viên</div>
                </div>
            </div>
            <form action="?action=logout" method="post" class="m-0">
                <button class="btn btn-sm btn-danger brand-red-button d-inline-flex align-items-center gap-1 text-nowrap" type="submit" title="Đăng xuất">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                    <span class="d-none d-md-inline">Đăng xuất</span>
                </button>
            </form>
        </div>
    </header>

    <!-- Offcanvas Sidebar cho màn hình nhỏ -->
    <div class="offcanvas offcanvas-start text-bg-dark d-lg-none" tabindex="-1" id="adminMobileSidebar" aria-labelledby="adminMobileSidebarLabel">
        <div class="offcanvas-header border-bottom border-secondary">
            <h2 class="offcanvas-title h5 display-font mb-0" id="adminMobileSidebarLabel">FASHIONSHOP ADMIN</h2>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Đóng"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <nav class="nav flex-column gap-1" aria-label="Điều hướng quản trị di động">
                <?php foreach ($adminNavItems as $item): ?>
                <a class="nav-link admin-nav-link <?= $activeAdmin === $item['key'] ? 'active' : '' ?>" href="<?= view_escape($item['url']) ?>">
                    <i class="bi <?= view_escape($item['icon']) ?> me-2" aria-hidden="true"></i>
                    <?= view_escape($item['label']) ?>
                </a>
                <?php endforeach; ?>
            </nav>
            <div class="mt-auto pt-3 border-top border-secondary">
                <a class="btn btn-outline-light btn-sm w-100 mb-2" href="?action=home" target="_blank" rel="noopener">
                    <i class="bi bi-shop me-1" aria-hidden="true"></i>Xem cửa hàng
                </a>
                <form action="?action=logout" method="post">
                    <button class="btn btn-danger brand-red-button btn-sm w-100" type="submit">
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Đăng xuất
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="admin-workspace d-flex">
        <!-- Sidebar cố định trên Desktop -->
        <aside class="admin-sidebar-panel d-none d-lg-flex flex-column flex-shrink-0 p-3 text-white">
            <div class="small text-uppercase text-white-50 fw-semibold px-2 mb-2 mt-1">Quản lý cửa hàng</div>
            <nav class="nav flex-column gap-1" aria-label="Điều hướng quản trị">
                <?php foreach ($adminNavItems as $item): ?>
                <a class="nav-link admin-nav-link <?= $activeAdmin === $item['key'] ? 'active' : '' ?>" href="<?= view_escape($item['url']) ?>">
                    <i class="bi <?= view_escape($item['icon']) ?> me-2" aria-hidden="true"></i>
                    <span><?= view_escape($item['label']) ?></span>
                </a>
                <?php endforeach; ?>
            </nav>

            <div class="mt-auto pt-3 border-top border-light border-opacity-10">
                <div class="small text-white-50 px-2 mb-2">Lối tắt</div>
                <a class="nav-link admin-nav-link" href="?action=home" target="_blank" rel="noopener">
                    <i class="bi bi-box-arrow-up-right me-2" aria-hidden="true"></i>Mở trang khách hàng
                </a>
            </div>
        </aside>

        <div class="admin-content-wrapper flex-grow-1 d-flex flex-column min-w-0">
            <main class="admin-main flex-grow-1 p-3 p-md-4 p-xl-5">
