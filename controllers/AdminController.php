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
    private ProductModel $productModel;
    private VariantModel $variantModel;
    private OrderModel $orderModel;
    private ?array $currentUser = null;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->variantModel = new VariantModel();
        $this->orderModel = new OrderModel();
        $this->currentUser = $_SESSION['user'] ?? null;
    }

    // --- Getter & Setter ---
    public function getProductModel(): ProductModel
    {
        return $this->productModel;
    }

    public function setProductModel(ProductModel $productModel): self
    {
        $this->productModel = $productModel;
        return $this;
    }

    public function getVariantModel(): VariantModel
    {
        return $this->variantModel;
    }

    public function setVariantModel(VariantModel $variantModel): self
    {
        $this->variantModel = $variantModel;
        return $this;
    }

    public function getOrderModel(): OrderModel
    {
        return $this->orderModel;
    }

    public function setOrderModel(OrderModel $orderModel): self
    {
        $this->orderModel = $orderModel;
        return $this;
    }

    public function getCurrentUser(): ?array
    {
        return $this->currentUser;
    }

    public function setCurrentUser(?array $currentUser): self
    {
        $this->currentUser = $currentUser;
        return $this;
    }

    // Chặn người lạ hoặc khách thường vào trang quản trị
    private function checkAdmin(): void
    {
        if ($this->currentUser === null || ($this->currentUser['role'] ?? '') !== 'admin') {
            header('Location: ' . BASE_URL . '?action=login');
            exit;
        }
    }

    private function setFlash(string $message, string $type = 'success'): void
    {
        $_SESSION['admin_flash'] = $message;
        $_SESSION['admin_flash_type'] = $type;
    }

    private function pullFlash(): ?string
    {
        $msg = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);
        return $msg;
    }

    private function pullFlashType(): string
    {
        $type = (string)($_SESSION['admin_flash_type'] ?? 'success');
        unset($_SESSION['admin_flash_type']);
        return $type;
    }

    private function buildVariantsRedirect(int $productId, string $stock = ''): string
    {
        $query = ['action' => 'admin_variants'];
        if ($productId > 0) {
            $query['product_id'] = $productId;
        }
        if ($stock !== '') {
            $query['stock'] = $stock;
        }
        return BASE_URL . '?' . http_build_query($query);
    }

    // 1. Dashboard thống kê
    public function admin_dashboard(): void
    {
        $this->checkAdmin();
        $flashMessage = $this->pullFlash();
        $flashType = $this->pullFlashType();

        $selectedMonth = trim((string)($_GET['month'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            $selectedMonth = date('Y-m');
        }
        [$yearStr, $monthStr] = explode('-', $selectedMonth);
        $selectedYear = (int)$yearStr;
        $selectedMonthNum = (int)$monthStr;

        $orders = $this->orderModel->getAllOrders();
        $products = $this->productModel->getAllProducts();
        $monthlyRevenue = $this->orderModel->getMonthlyRevenue($selectedYear);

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
        $flashType = $this->pullFlashType();

        $editId = (int)($_GET['edit'] ?? 0);
        $editingProduct = $editId > 0 ? $this->productModel->getById($editId) : null;

        $filters = [
            'q'        => trim((string)($_GET['q'] ?? '')),
            'category' => trim((string)($_GET['category'] ?? '')),
        ];

        $catalogMap = $this->productModel->getCatalogMap();
        $categoryOptions = array_keys($catalogMap);
        $products = $this->productModel->getAdminProducts(
            $filters['q'] !== '' ? $filters['q'] : null,
            $filters['category'] !== '' ? $filters['category'] : null
        );

        include __DIR__ . '/../views/admin/products.php';
    }

    private function redirectProductEditor(int $id, string $message, string $type = 'danger'): never
    {
        $this->setFlash($message, $type);
        $redirect = BASE_URL . '?action=admin_products' . ($id > 0 ? '&edit=' . $id : '');
        header('Location: ' . $redirect);
        exit;
    }

    private function handleProductImageUpload(int $productId): ?string
    {
        $fileError = $_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($fileError === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($fileError === UPLOAD_ERR_INI_SIZE || $fileError === UPLOAD_ERR_FORM_SIZE) {
            $this->redirectProductEditor($productId, 'Dung lượng ảnh vượt quá giới hạn cho phép (tối đa 2MB).');
        }
        if ($fileError !== UPLOAD_ERR_OK) {
            $this->redirectProductEditor($productId, 'Tải ảnh lên thất bại (mã lỗi ' . (int)$fileError . ').');
        }

        $tmpName = (string)($_FILES['image']['tmp_name'] ?? '');
        $fileSize = (int)($_FILES['image']['size'] ?? 0);
        $maxBytes = 2 * 1024 * 1024; // 2MB

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            $this->redirectProductEditor($productId, 'Tệp ảnh tải lên không hợp lệ.');
        }
        if ($fileSize <= 0 || $fileSize > $maxBytes) {
            $this->redirectProductEditor($productId, 'Dung lượng ảnh phải lớn hơn 0 và không vượt quá 2MB.');
        }

        $allowedMimeToExt = [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png'  => ['png'],
            'image/webp' => ['webp'],
        ];
        $ext = strtolower(pathinfo((string)($_FILES['image']['name'] ?? ''), PATHINFO_EXTENSION));

        // Kiểm tra nội dung ảnh thực sự bằng getimagesize và finfo thay vì chỉ tin đuôi file
        $imageInfo = @getimagesize($tmpName);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            $this->redirectProductEditor($productId, 'Tệp tải lên không phải là hình ảnh hợp lệ (JPG, PNG hoặc WebP).');
        }

        $detectedMime = $imageInfo['mime'] ?? '';
        if (class_exists('finfo')) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $finfoMime = $finfo->file($tmpName);
            if ($finfoMime !== false) {
                $detectedMime = $finfoMime;
            }
        }

        if (!isset($allowedMimeToExt[$detectedMime]) || !in_array($ext, $allowedMimeToExt[$detectedMime], true)) {
            $this->redirectProductEditor($productId, 'Định dạng ảnh không hợp lệ hoặc không khớp nội dung (chỉ hỗ trợ JPG, PNG, WebP).');
        }

        $uploadDir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $canonicalExt = $allowedMimeToExt[$detectedMime][0];
        $fileName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $canonicalExt;
        $targetFile = $uploadDir . $fileName;

        if (!move_uploaded_file($tmpName, $targetFile)) {
            $this->redirectProductEditor($productId, 'Không thể lưu file ảnh tải lên.');
        }

        return 'assets/uploads/' . $fileName;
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
            $priceRaw    = $_POST['price'] ?? '';
            $price       = is_numeric($priceRaw) ? (float)$priceRaw : -1;
            $description = trim($_POST['description'] ?? '');

            if ($name === '' || $category === '' || $subCategory === '' || $price < 0) {
                $this->redirectProductEditor($id, 'Vui lòng nhập đầy đủ tên, danh mục, phân loại và giá bán hợp lệ.');
            }

            $imagePath = $this->handleProductImageUpload($id);

            if ($id > 0) {
                if ($imagePath === null) {
                    $old = $this->productModel->getById($id);
                    $imagePath = $old['image'] ?? null;
                }
                $this->productModel->updateProduct($id, $name, $category, $subCategory, $price, $imagePath, $description);
                $this->setFlash('Đã cập nhật sản phẩm "' . $name . '".');
            } else {
                $this->productModel->createProduct($name, $category, $subCategory, $price, $imagePath, $description);
                $this->setFlash('Đã thêm sản phẩm mới "' . $name . '".');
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
            $this->productModel->deleteProduct($id);
            $this->setFlash('Đã xóa sản phẩm #' . $id . '.');
        }

        header('Location: ' . BASE_URL . '?action=admin_products');
        exit;
    }

    // 3. Quản lý biến thể size & màu
    public function admin_variants(): void
    {
        $this->checkAdmin();
        $flashMessage = $this->pullFlash();
        $flashType = $this->pullFlashType();

        $productId = (int)($_GET['product_id'] ?? 0);
        $stock = trim((string)($_GET['stock'] ?? ''));

        $productOptions = $this->productModel->getAllProducts();
        $variants = $this->variantModel->getAllVariants(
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

            if ($productId <= 0 || $size === '' || $color === '') {
                $this->setFlash('Vui lòng chọn sản phẩm, nhập size và màu sắc hợp lệ.', 'danger');
            } else {
                if ($this->variantModel->existsVariant($productId, $size, $color)) {
                    $this->setFlash('Biến thể (' . $color . ' / ' . $size . ') đã tồn tại cho sản phẩm này.', 'warning');
                } else {
                    $this->variantModel->createVariant($productId, $size, $color, $stockQuantity);
                    $this->setFlash('Đã thêm biến thể (' . $color . ' / ' . $size . ').');
                }
            }
        }

        header('Location: ' . $this->buildVariantsRedirect($productId));
        exit;
    }

    // Cập nhật tồn kho nhanh của biến thể
    public function admin_variant_update_stock(): void
    {
        $this->checkAdmin();
        $filterProductId = (int)($_POST['filter_product_id'] ?? 0);
        $filterStock = trim((string)($_POST['filter_stock'] ?? ''));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id            = (int)($_POST['id'] ?? 0);
            $stockQuantity = max(0, (int)($_POST['stock_quantity'] ?? 0));

            if ($id > 0) {
                $v = $this->variantModel->getVariantById($id);
                if ($v) {
                    $this->variantModel->updateVariant($id, (int)$v['product_id'], $v['size'], $v['color'], $stockQuantity);
                    $this->setFlash('Đã cập nhật tồn kho biến thể #' . $id . ' thành ' . $stockQuantity . '.');
                }
            }
        }

        header('Location: ' . $this->buildVariantsRedirect($filterProductId, $filterStock));
        exit;
    }

    // Xóa biến thể
    public function admin_variant_delete(): void
    {
        $this->checkAdmin();
        $filterProductId = (int)($_POST['filter_product_id'] ?? 0);
        $filterStock = trim((string)($_POST['filter_stock'] ?? ''));

        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
        if ($id > 0) {
            $this->variantModel->deleteVariant($id);
            $this->setFlash('Đã xóa biến thể #' . $id . '.');
        }

        header('Location: ' . $this->buildVariantsRedirect($filterProductId, $filterStock));
        exit;
    }

    // 4. Quản lý đơn hàng
    public function admin_orders(): void
    {
        $this->checkAdmin();
        $flashMessage = $this->pullFlash();
        $flashType = $this->pullFlashType();

        $filters = [
            'status'         => trim((string)($_GET['status'] ?? '')),
            'payment_status' => trim((string)($_GET['payment_status'] ?? '')),
            'date_from'      => trim((string)($_GET['date_from'] ?? '')),
            'date_to'        => trim((string)($_GET['date_to'] ?? '')),
        ];

        $orders = $this->orderModel->getAllOrders(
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
        $flashType = $this->pullFlashType();

        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

        // Khi admin bấm cập nhật trạng thái
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
            $allowedStatuses = ['Chờ duyệt', 'Đang giao', 'Đã giao', 'Đã hủy'];
            $allowedPaymentStatuses = ['Chưa thanh toán', 'Đã thanh toán'];
            $status = trim((string)($_POST['status'] ?? 'Chờ duyệt'));
            $paymentStatus = isset($_POST['payment_status']) && $_POST['payment_status'] !== ''
                ? trim((string)$_POST['payment_status'])
                : null;

            if (!in_array($status, $allowedStatuses, true)
                || ($paymentStatus !== null && !in_array($paymentStatus, $allowedPaymentStatuses, true))) {
                $this->setFlash('Trạng thái đơn hàng hoặc thanh toán không hợp lệ.', 'danger');
            } else {
                try {
                    $this->orderModel->updateOrderStatus($id, $status, $paymentStatus);
                    $this->setFlash('Đã cập nhật trạng thái đơn hàng #' . $id . '.');
                } catch (Throwable $e) {
                    $this->setFlash($e->getMessage(), 'danger');
                }
            }

            if (($_POST['redirect'] ?? '') === 'orders') {
                header('Location: ' . BASE_URL . '?action=admin_orders');
            } else {
                header('Location: ' . BASE_URL . '?action=admin_order_detail&id=' . $id);
            }
            exit;
        }

        $order = $this->orderModel->getOrderById($id);
        $orderItems = $order ? $this->orderModel->getOrderItems($id) : [];

        include __DIR__ . '/../views/admin/order_detail.php';
    }
}
