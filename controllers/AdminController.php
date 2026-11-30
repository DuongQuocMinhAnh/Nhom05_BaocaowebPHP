<?php

/**
 * Lớp điều khiển Khu vực Quản trị (AdminController)
 * Thành viên phụ trách: Phương Quỳnh
 */
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/VariantModel.php';
require_once __DIR__ . '/../models/OrderModel.php';

class AdminController
{
    // Chặn người lạ hoặc khách thường vào trang quản trị
    private function checkAdmin(): void
    {
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . '?action=login');
            exit;
        }
    }

    // 1. Dashboard thống kê
    public function admin_dashboard(): void
    {
        $this->checkAdmin();

        $orderModel = new OrderModel();
        $productModel = new ProductModel();

        $orders = $orderModel->getAllOrders();
        $products = $productModel->getAllProducts();
        $monthlyRevenue = $orderModel->getMonthlyRevenue((int)date('Y'));

        include __DIR__ . '/../views/admin/dashboard.php';
    }

    // 2. Quản lý sản phẩm
    public function admin_products(): void
    {
        $this->checkAdmin();

        $productModel = new ProductModel();
        $products = $productModel->getAllProducts();

        include __DIR__ . '/../views/admin/products.php';
    }

    // 3. Quản lý biến thể size
    public function admin_variants(): void
    {
        $this->checkAdmin();

        $productId = (int)($_GET['product_id'] ?? 0);
        $variantModel = new VariantModel();
        $variants = $variantModel->getVariantsByProductId($productId);

        include __DIR__ . '/../views/admin/variants.php';
    }

    // 4. Quản lý đơn hàng
    public function admin_orders(): void
    {
        $this->checkAdmin();

        $status = $_GET['status'] ?? null;
        $orderModel = new OrderModel();
        $orders = $orderModel->getAllOrders($status);

        include __DIR__ . '/../views/admin/orders.php';
    }

    // 5. Chi tiết và cập nhật trạng thái đơn hàng
    public function admin_order_detail(): void
    {
        $this->checkAdmin();

        $id = (int)($_GET['id'] ?? 0);
        $orderModel = new OrderModel();

        // Khi admin bấm cập nhật trạng thái
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $status = $_POST['status'] ?? 'Chờ duyệt';
            $orderModel->updateOrderStatus($id, $status);
            header('Location: ' . BASE_URL . '?action=admin_order_detail&id=' . $id);
            exit;
        }

        $order = $orderModel->getOrderById($id);
        $orderItems = $orderModel->getOrderItems($id);

        include __DIR__ . '/../views/admin/order_detail.php';
    }
}
