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

        // Đếm đơn chờ duyệt
        $pendingOrders = 0;
        foreach ($orders as $o) {
            if (($o['status'] ?? '') === 'Chờ duyệt') {
                $pendingOrders++;
            }
        }

        include __DIR__ . '/../views/admin/dashboard.php';
    }

    // 2. Quản lý sản phẩm (danh sách + thêm / sửa / xóa)
    public function admin_products(): void
    {
        $this->checkAdmin();

        $productModel = new ProductModel();
        $editId = (int)($_GET['edit'] ?? 0);
        $editingProduct = $editId > 0 ? $productModel->getById($editId) : null;

        $products = $productModel->getAllProducts();

        include __DIR__ . '/../views/admin/products.php';
    }

    // Lưu sản phẩm (Thêm mới hoặc Cập nhật)
    public function admin_product_save(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id          = (int)($_POST['id'] ?? 0);
            $name        = trim($_POST['name'] ?? '');
            $category    = trim($_POST['category'] ?? '');
            $subCategory = trim($_POST['sub_category'] ?? '');
            $price       = (float)($_POST['price'] ?? 0);
            $description = trim($_POST['description'] ?? '');

            // Xử lý upload ảnh nếu có
            $imagePath = null;
            if (!empty($_FILES['image']['name'])) {
                $uploadDir = __DIR__ . '/../assets/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $fileName = time() . '_' . basename($_FILES['image']['name']);
                $targetFile = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                    $imagePath = 'assets/uploads/' . $fileName;
                }
            }

            $productModel = new ProductModel();
            if ($id > 0) {
                // Nếu không upload ảnh mới, giữ nguyên ảnh cũ
                if ($imagePath === null) {
                    $old = $productModel->getById($id);
                    $imagePath = $old['image'] ?? null;
                }
                $productModel->updateProduct($id, $name, $category, $subCategory, $price, $imagePath, $description);
            } else {
                $productModel->createProduct($name, $category, $subCategory, $price, $imagePath, $description);
            }
        }

        header('Location: ' . BASE_URL . '?action=admin_products');
        exit;
    }

    // Xóa sản phẩm
    public function admin_product_delete(): void
    {
        $this->checkAdmin();

        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id > 0) {
            $productModel = new ProductModel();
            $productModel->deleteProduct($id);
        }

        header('Location: ' . BASE_URL . '?action=admin_products');
        exit;
    }

    // 3. Quản lý biến thể size & màu
    public function admin_variants(): void
    {
        $this->checkAdmin();

        $productId = (int)($_GET['product_id'] ?? 0);
        $variantModel = new VariantModel();
        $productModel = new ProductModel();

        $productOptions = $productModel->getAllProducts();
        $variants = $variantModel->getVariantsByProductId($productId);

        include __DIR__ . '/../views/admin/variants.php';
    }

    // Thêm biến thể mới
    public function admin_variant_save(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $productId     = (int)($_POST['product_id'] ?? 0);
            $size          = trim($_POST['size'] ?? '');
            $color         = trim($_POST['color'] ?? '');
            $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);

            if ($productId > 0 && $size !== '' && $color !== '') {
                $variantModel = new VariantModel();
                $variantModel->createVariant($productId, $size, $color, $stockQuantity);
            }
        }

        $redirect = BASE_URL . '?action=admin_variants' . ($productId > 0 ? '&product_id=' . $productId : '');
        header('Location: ' . $redirect);
        exit;
    }

    // Cập nhật tồn kho nhanh của biến thể
    public function admin_variant_update_stock(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id            = (int)($_POST['id'] ?? 0);
            $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);

            if ($id > 0) {
                $variantModel = new VariantModel();
                $v = $variantModel->getVariantById($id);
                if ($v) {
                    $variantModel->updateVariant($id, (int)$v['product_id'], $v['size'], $v['color'], $stockQuantity);
                }
            }
        }

        header('Location: ' . BASE_URL . '?action=admin_variants');
        exit;
    }

    // Xóa biến thể
    public function admin_variant_delete(): void
    {
        $this->checkAdmin();

        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id > 0) {
            $variantModel = new VariantModel();
            $variantModel->deleteVariant($id);
        }

        header('Location: ' . BASE_URL . '?action=admin_variants');
        exit;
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
