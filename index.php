<?php
/**
 * ĐỒ ÁN LẬP TRÌNH WEB PHP - NHÓM 05
 * Thành viên phụ trách: Minh Anh
 * File: index.php (Front Controller điều hướng toàn bộ website)
 */

// 1. Khởi động session để lưu đăng nhập và giỏ hàng
session_start();

// 2. Bật báo lỗi để tiện sửa code khi lập trình
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 3. Khai báo đường dẫn gốc
define('BASE_URL', str_replace('\\', '/', $_SERVER['SCRIPT_NAME']));

// 4. Nạp file kết nối database và 4 Controller của Phương Quỳnh
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/HomeController.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/CartController.php';
require_once __DIR__ . '/controllers/AdminController.php';

// 5. Lấy hành động (action) từ thanh địa chỉ URL, mặc định là 'login'
$action = $_GET['action'] ?? 'login';

// Hỗ trợ thêm trường hợp dùng ?route=/... từ giao diện cũ
if (isset($_GET['route'])) {
    $route = trim($_GET['route'], '/');
    $action = ($route === '') ? 'login' : str_replace('/', '_', $route);
    if ($action === 'product') $action = 'detail';
    if ($action === 'my-orders') $action = 'my_orders';
    if ($action === 'cart_add') $action = 'add_to_cart';
    if ($action === 'cart_update') $action = 'update_cart';
    if ($action === 'cart_remove') $action = 'remove_cart';
    if ($action === 'checkout_place-order') $action = 'place_order';
}

// 6. Điều hướng đến đúng Controller và Action bằng switch-case
switch ($action) {

    // --- KHU VỰC KHÁCH HÀNG (HomeController) ---
    case 'home':
        $controller = new HomeController();
        $controller->home();
        break;

    case 'collection':
        $controller = new HomeController();
        $controller->collection();
        break;

    case 'detail':
        $controller = new HomeController();
        $controller->detail();
        break;

    case 'subscribe':
        $controller = new HomeController();
        $controller->subscribe();
        break;

    // --- TÀI KHOẢN (AuthController) ---
    case 'login':
        $controller = new AuthController();
        $controller->login();
        break;

    case 'register':
        $controller = new AuthController();
        $controller->register();
        break;

    case 'forgot_password':
    case 'forgot-password':
        $controller = new AuthController();
        $controller->forgot_password();
        break;

    case 'logout':
        $controller = new AuthController();
        $controller->logout();
        break;

    // --- GIỎ HÀNG & ĐẶT HÀNG (CartController) ---
    case 'cart':
        $controller = new CartController();
        $controller->cart();
        break;

    case 'add_to_cart':
    case 'cart_add':
        $controller = new CartController();
        $controller->add_to_cart();
        break;

    case 'update_cart':
    case 'cart_update':
        $controller = new CartController();
        $controller->update_cart();
        break;

    case 'remove_cart':
    case 'cart_remove':
        $controller = new CartController();
        $controller->remove_cart();
        break;

    case 'checkout':
        $controller = new CartController();
        $controller->checkout();
        break;

    case 'place_order':
    case 'checkout_place-order':
        $controller = new CartController();
        $controller->place_order();
        break;

    case 'my_orders':
    case 'my-orders':
        $controller = new CartController();
        $controller->my_orders();
        break;

    // --- QUẢN TRỊ ADMIN (AdminController) ---
    case 'admin_dashboard':
        $admin = new AdminController();
        $admin->admin_dashboard();
        break;

    case 'admin_products':
        $admin = new AdminController();
        $admin->admin_products();
        break;

    case 'admin_products_save':
        $admin = new AdminController();
        $admin->admin_product_save();
        break;

    case 'admin_products_delete':
        $admin = new AdminController();
        $admin->admin_product_delete();
        break;

    case 'admin_variants':
        $admin = new AdminController();
        $admin->admin_variants();
        break;

    case 'admin_variants_save':
        $admin = new AdminController();
        $admin->admin_variant_save();
        break;

    case 'admin_variants_update-stock':
        $admin = new AdminController();
        $admin->admin_variant_update_stock();
        break;

    case 'admin_variants_delete':
        $admin = new AdminController();
        $admin->admin_variant_delete();
        break;

    case 'admin_orders':
        $admin = new AdminController();
        $admin->admin_orders();
        break;

    case 'admin_order_detail':
        $admin = new AdminController();
        $admin->admin_order_detail();
        break;

    // --- TRƯỜNG HỢP NHẬP SAI LINK -> TỰ ĐỘNG VỀ TRANG CHỦ ---
    default:
        $controller = new HomeController();
        $controller->home();
        break;
}
