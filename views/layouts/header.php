<?php
// Expected optional variables: $pageTitle, $activePage, $cartCount, $currentUser.
require_once __DIR__ . '/helpers.php';
$pageTitle = $pageTitle ?? 'FASHIONSHOP — Phụ kiện & giày dép';
$activePage = $activePage ?? '';
if (!isset($cartCount)) {
    $cartCount = 0;
    foreach (($_SESSION['cart'] ?? []) as $cartItem) {
        $cartCount += (int) ($cartItem['quantity'] ?? 0);
    }
}
$currentUser = $currentUser ?? ($_SESSION['user'] ?? null);
$catalogGroups = [
    'Giày'        => ['Giày tây', 'Giày thể thao', 'Giày nữ'],
    'Dép'         => ['Dép quai ngang', 'Dép sandal'],
    'Sticker'     => ['Sticker hoạt hình', 'Sticker meme'],
    'Nón'         => ['Nón lưỡi trai', 'Nón bucket'],
    'Ví/Túi xách' => ['Ví nam', 'Túi đeo chéo'],
];
?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#171717">
<title><?= view_escape($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="brand-theme d-flex flex-column min-vh-100">
    <nav class="site-nav navbar navbar-expand-xl navbar-dark py-3 <?= $activePage === 'home' ? 'fixed-top bg-transparent border-0' : 'sticky-top bg-dark border-bottom border-secondary' ?>" aria-label="Điều hướng chính">
        <div class="container-fluid px-3 px-xl-5">
            <a class="brand brand-mark brand-mint-text display-font text-light text-decoration-none fw-bold me-xl-5 text-nowrap" href="?action=home">FASHIONSHOP</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto gap-lg-2">
                    <li class="nav-item">
                        <a class="nav-link text-nowrap <?= $activePage === 'home' ? 'active brand-mint-text' : '' ?>" href="?action=home">TRANG CHỦ</a>
                    </li>
                    <?php foreach ($catalogGroups as $group => $children): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-nowrap <?= ($activePage === 'collection' && (($_GET['category'] ?? '') === $group)) ? 'active' : '' ?>" href="?action=collection&category=<?= rawurlencode($group) ?>" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <?= view_escape(mb_strtoupper($group)) ?>
                        </a>
                        <ul class="dropdown-menu mega-menu">
                            <li>
                                <a class="dropdown-item fw-bold text-uppercase" href="?action=collection&category=<?= rawurlencode($group) ?>">Tất cả <?= view_escape($group) ?></a>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <?php foreach ($children as $child): ?>
                            <li>
                                <a class="dropdown-item" href="?action=collection&category=<?= rawurlencode($group) ?>&sub_category=<?= rawurlencode($child) ?>">
                                    <?= view_escape($child) ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <div class="nav-tools d-flex align-items-center gap-2 gap-xl-3 mt-3 mt-xl-0 ms-xl-auto flex-wrap flex-xl-nowrap">
                    <form action="" method="get" class="d-flex" role="search">
                        <input type="hidden" name="action" value="collection">
                        <label class="visually-hidden" for="nav-search">Tìm sản phẩm</label>
                        <div class="input-group input-group-sm">
                            <input class="form-control" id="nav-search" name="q" value="<?= view_escape($_GET['q'] ?? '') ?>" placeholder="Tìm sản phẩm...">
                            <button class="btn btn-outline-light" type="submit" aria-label="Tìm kiếm">
                                <i class="bi bi-search" aria-hidden="true"></i>
                            </button>
                        </div>
                    </form>

                    <?php if ($currentUser): ?>
                    <div class="dropdown">
                        <a href="#" class="nav-link dropdown-toggle text-light d-flex align-items-center gap-2 py-0 text-nowrap" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle fs-5" aria-hidden="true"></i>
                            <span class="small"><?= view_escape($currentUser['fullname'] ?? $currentUser['name'] ?? 'Tài khoản') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if (($currentUser['role'] ?? '') !== 'admin'): ?>
                            <li>
                                <a class="dropdown-item" href="?action=my_orders">
                                    <i class="bi bi-receipt me-2" aria-hidden="true"></i>Đơn hàng của tôi
                                </a>
                            </li>
                            <?php endif; ?>
                            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                            <li>
                                <a class="dropdown-item" href="?action=admin_dashboard">
                                    <i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Trang quản trị
                                </a>
                            </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="?action=logout">
                                    <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Đăng xuất
                                </a>
                            </li>
                        </ul>
                    </div>
                    <?php else: ?>
                    <div class="d-flex align-items-center gap-2 text-nowrap">
                        <a class="nav-link text-light p-0" href="?action=login">Đăng nhập</a>
                        <span class="text-white-50" aria-hidden="true">/</span>
                        <a class="nav-link text-light p-0" href="?action=register">Đăng ký</a>
                    </div>
                    <?php endif; ?>

                    <?php if (!$currentUser || ($currentUser['role'] ?? '') !== 'admin'): ?>
                    <a href="?action=cart" class="link-light text-decoration-none position-relative px-1" aria-label="Giỏ hàng">
                        <i class="bi bi-bag fs-5" aria-hidden="true"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger brand-badge">
                            <?= (int) $cartCount ?>
                        </span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
