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

    private function pullFlash(): ?string
    {
        $msg = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);
        return $msg;
    }

    // 1. Dashboard thống kê
    public function admin_dashboard(): void
    {
        $this->checkAdmin();
        $flashMessage = $this->pullFlash();

        $selectedMonth = trim((string)($_GET['month'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = date('Y-m');
        }
        [$yearStr, $monthStr] = explode('-', $selectedMonth);
        $selectedYear = (int)$yearStr;
        $selectedMonthNum = (int)$monthStr;

        $orderModel = new OrderModel();
        $productModel = new ProductModel();

        $orders = $orderModel->getAllOrders();
        $products = $productModel->getAllProducts();
        $monthlyRevenue = $orderModel->getMonthlyRevenue($selectedYear);

        // Thống kê theo tháng được chọn và đơn đang chờ duyệt
        $monthRevenueTotal = (float)($monthlyRevenue[$selectedMonthNum - 1] ?? 0);
        $monthOrdersCount = 0;
        $pendingOrders = 0;
        $deliveredTotal = 0;

        foreach ($orders as $o) {
            if (($o['status'] ?? '') === 'Chờ duyệt') {
                $pendingOrders++;
            }
            if (($o['status'] ?? '') === 'Đã giao') {
                $deliveredTotal++;
            }
            $createdMonth = substr((string)($o['created_at'] ?? ''), 0, 7);
            if ($createdMonth === $selectedMonth) {
                $monthOrdersCount++;
            }
        }

        $stats = [
            [
                'label' => 'Doanh thu tháng ' . $selectedMonthNum . '/' . $selectedYear,
                'value' => number_format($monthRevenueTotal, 0, ',', '.') . '₫',
                'sub'   => 'Tính trên các đơn đã giao',
                'icon'  => 'bi-cash-stack',
                'tone'  => 'danger',
            ],
            [
                'label' => 'Đơn hàng tháng ' . $selectedMonthNum . '/' . $selectedYear,
                'value' => (string)$monthOrdersCount,
                'sub'   => 'Tổng cộng ' . count($orders) . ' đơn toàn hệ thống',
                'icon'  => 'bi-receipt-cutoff',
                'tone'  => 'primary',
            ],
            [
                'label' => 'Đơn chờ duyệt',
                'value' => (string)$pendingOrders,
                'sub'   => $pendingOrders > 0 ? 'Cần kiểm tra & xác nhận' : 'Đã xử lý hết đơn chờ',
                'icon'  => 'bi-hourglass-split',
                'tone'  => 'warning',
            ],
            [
                'label' => 'Sản phẩm đang bán',
                'value' => (string)count($products),
                'sub'   => $deliveredTotal . ' đơn đã giao thành công',
                'icon'  => 'bi-box-seam',
                'tone'  => 'success',
            ],
        ];

        $revenueChart = [
            'labels' => ['T1', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'T8', 'T9', 'T10', 'T11', 'T12'],
            'values' => $monthlyRevenue,
        ];

        $recentOrders = array_slice($orders, 0, 6);

        include __DIR__ . '/../views/admin/dashboard.php';
    }

    // 2. Quản lý sản phẩm (danh sách + lọc + thêm / sửa / xóa)
    public function admin_products(): void
    {
        $this->checkAdmin();
        $flashMessage = $this->pullFlash();

        $productModel = new ProductModel();
        $editId = (int)($_GET['edit'] ?? 0);
        $editingProduct = $editId > 0 ? $productModel->getById($editId) : null;

        $filters = [
            'q'        => trim((string)($_GET['q'] ?? '')),
            'category' => trim((string)($_GET['category'] ?? '')),
        ];

        $catalogMap = $productModel->getCatalogMap();
        $categoryOptions = array_keys($catalogMap);
        $products = $productModel->getAdminProducts(
            $filters['q'] !== '' ? $filters['q'] : null,
            $filters['category'] !== '' ? $filters['category'] : null
        );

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
            if (!empty($_FILES['image']['name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, $allowedExt, true)) {
                    $uploadDir = __DIR__ . '/../assets/uploads/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($_FILES['image']['name']));
                    $fileName = time() . '_' . $safeName;
                    $targetFile = $uploadDir . $fileName;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                        $imagePath = 'assets/uploads/' . $fileName;
                    }
                }
            }

            $productModel = new ProductModel();
            if ($id > 0) {
                if ($imagePath === null) {
                    $old = $productModel->getById($id);
                    $imagePath = $old['image'] ?? null;
                }
                $productModel->updateProduct($id, $name, $category, $subCategory, $price, $imagePath, $description);
                $_SESSION['admin_flash'] = 'Đã cập nhật sản phẩm "' . $name . '".';
            } else {
                $productModel->createProduct($name, $category, $subCategory, $price, $imagePath, $description);
                $_SESSION['admin_flash'] = 'Đã thêm sản phẩm mới "' . $name . '".';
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
            $_SESSION['admin_flash'] = 'Đã xóa sản phẩm #' . $id . '.';
        }

        header('Location: ' . BASE_URL . '?action=admin_products');
        exit;
    }

    // 3. Quản lý biến thể size & màu
    public function admin_variants(): void
    {
        $this->checkAdmin();
        $flashMessage = $this->pullFlash();

        $productId = (int)($_GET['product_id'] ?? 0);
        $stock = trim((string)($_GET['stock'] ?? ''));

        $variantModel = new VariantModel();
        $productModel = new ProductModel();

        $productOptions = $productModel->getAllProducts();
        $variants = $variantModel->getAllVariants(
            $productId > 0 ? $productId : null,
            $stock !== '' ? $stock : null
        );
        $filters = [
            'product_id' => $productId,
            'stock'      => $stock,
        ];

        include __DIR__ . '/../views/admin/variants.php';
    }

    // Thêm biến thể mới
    public function admin_variant_save(): void
    {
        $this->checkAdmin();
        $productId = 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $productId     = (int)($_POST['product_id'] ?? 0);
            $size          = trim($_POST['size'] ?? '');
            $color         = trim($_POST['color'] ?? '');
            $stockQuantity = max(0, (int)($_POST['stock_quantity'] ?? 0));

            if ($productId > 0 && $size !== '' && $color !== '') {
                $variantModel = new VariantModel();
                $variantModel->createVariant($productId, $size, $color, $stockQuantity);
                $_SESSION['admin_flash'] = 'Đã thêm biến thể (' . $color . ' / ' . $size . ').';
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
        $filterProductId = (int)($_POST['filter_product_id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id            = (int)($_POST['id'] ?? 0);
            $stockQuantity = max(0, (int)($_POST['stock_quantity'] ?? 0));

            if ($id > 0) {
                $variantModel = new VariantModel();
                $v = $variantModel->getVariantById($id);
                if ($v) {
                    $variantModel->updateVariant($id, (int)$v['product_id'], $v['size'], $v['color'], $stockQuantity);
                    $_SESSION['admin_flash'] = 'Đã cập nhật tồn kho biến thể #' . $id . ' thành ' . $stockQuantity . '.';
                }
            }
        }

        $redirect = BASE_URL . '?action=admin_variants' . ($filterProductId > 0 ? '&product_id=' . $filterProductId : '');
        header('Location: ' . $redirect);
        exit;
    }

    // Xóa biến thể
    public function admin_variant_delete(): void
    {
        $this->checkAdmin();
        $filterProductId = (int)($_POST['filter_product_id'] ?? 0);

        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id > 0) {
            $variantModel = new VariantModel();
            $variantModel->deleteVariant($id);
            $_SESSION['admin_flash'] = 'Đã xóa biến thể #' . $id . '.';
        }

        $redirect = BASE_URL . '?action=admin_variants' . ($filterProductId > 0 ? '&product_id=' . $filterProductId : '');
        header('Location: ' . $redirect);
        exit;
    }

    // 4. Quản lý đơn hàng
    public function admin_orders(): void
    {
        $this->checkAdmin();
        $flashMessage = $this->pullFlash();

        $filters = [
            'status'         => trim((string)($_GET['status'] ?? '')),
            'payment_status' => trim((string)($_GET['payment_status'] ?? '')),
            'date_from'      => trim((string)($_GET['date_from'] ?? '')),
            'date_to'        => trim((string)($_GET['date_to'] ?? '')),
        ];

        $orderModel = new OrderModel();
        $orders = $orderModel->getAllOrders(
            $filters['status'] !== '' ? $filters['status'] : null,
            $filters['payment_status'] !== '' ? $filters['payment_status'] : null,
            $filters['date_from'] !== '' ? $filters['date_from'] : null,
            $filters['date_to'] !== '' ? $filters['date_to'] : null
        );

        include __DIR__ . '/../views/admin/orders.php';
    }

    // 5. Chi tiết và cập nhật trạng thái đơn hàng
    public function admin_order_detail(): void
    {
        $this->checkAdmin();
        $flashMessage = $this->pullFlash();

        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        $orderModel = new OrderModel();

        // Khi admin bấm cập nhật trạng thái
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
            $status = $_POST['status'] ?? 'Chờ duyệt';
            $paymentStatus = isset($_POST['payment_status']) && $_POST['payment_status'] !== ''
                ? (string)$_POST['payment_status']
                : null;

            $orderModel->updateOrderStatus($id, $status, $paymentStatus);
            $_SESSION['admin_flash'] = 'Đã cập nhật trạng thái đơn hàng #' . $id . '.';

            if (($_POST['redirect'] ?? '') === 'orders') {
                header('Location: ' . BASE_URL . '?action=admin_orders');
            } else {
                header('Location: ' . BASE_URL . '?action=admin_order_detail&id=' . $id);
            }
            exit;
        }

        $order = $orderModel->getOrderById($id);
        $orderItems = $order ? $orderModel->getOrderItems($id) : [];

        include __DIR__ . '/../views/admin/order_detail.php';
    }
}
