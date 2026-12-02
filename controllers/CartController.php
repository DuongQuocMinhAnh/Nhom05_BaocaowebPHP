<?php
/**
 * Lớp điều khiển Giỏ hàng & Đặt hàng (CartController)
 * Thành viên phụ trách: Phương Quỳnh
 */
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/VariantModel.php';
require_once __DIR__ . '/../models/OrderModel.php';

class CartController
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

    // Chỉ cho phép tài khoản khách hàng (role = 'user') đã đăng nhập thực hiện giỏ hàng & đặt hàng
    private function requireCustomerUser(): void
    {
        if ($this->currentUser === null) {
            $_SESSION['auth_register_notice'] = 'Vui lòng đăng ký tài khoản khách hàng (hoặc đăng nhập) để thêm sản phẩm và mua hàng.';
            header('Location: ' . BASE_URL . '?action=register');
            exit;
        }

        if (($this->currentUser['role'] ?? '') !== 'user') {
            unset($_SESSION['cart']);
            $_SESSION['admin_flash'] = 'Tài khoản quản trị viên không thể thực hiện mua hàng. Vui lòng sử dụng tài khoản khách hàng.';
            $_SESSION['admin_flash_type'] = 'warning';
            header('Location: ' . BASE_URL . '?action=admin_dashboard');
            exit;
        }
    }

    // 1. Xem giỏ hàng
    public function cart(): void
    {
        $this->requireCustomerUser();
        $cartItems = $_SESSION['cart'] ?? [];
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += (float)$item['price'] * (int)$item['quantity'];
        }
        $cartFlash = $_SESSION['cart_flash'] ?? null;
        unset($_SESSION['cart_flash']);

        include __DIR__ . '/../views/client/cart.php';
    }

    // 2. Thêm vào giỏ hàng
    public function add_to_cart(): void
    {
        $this->requireCustomerUser();
        $variantId = (int)($_POST['variant_id'] ?? 0);
        $quantity  = (int)($_POST['quantity'] ?? 1);

        if ($variantId > 0 && $quantity > 0) {
            $variant = $this->variantModel->getVariantById($variantId);

            if ($variant) {
                // Kiểm tra tồn kho
                $currentQtyInCart = $_SESSION['cart'][$variantId]['quantity'] ?? 0;
                $newQty = $currentQtyInCart + $quantity;

                if ($this->variantModel->checkStock($variantId, $newQty)) {
                    $_SESSION['cart'][$variantId] = [
                        'variant_id'     => (int)$variant['id'],
                        'product_id'     => (int)$variant['product_id'],
                        'name'           => $variant['name'],
                        'product_name'   => $variant['name'], // đồng bộ cho OrderModel
                        'price'          => (float)$variant['price'],
                        'image'          => $variant['image'],
                        'size'           => $variant['size'],
                        'color'          => $variant['color'],
                        'stock_quantity' => (int)$variant['stock_quantity'],
                        'quantity'       => $newQty,
                    ];
                    $_SESSION['cart_flash'] = [
                        'type'    => 'success',
                        'message' => 'Đã thêm "' . $variant['name'] . '" vào giỏ hàng.',
                    ];
                } else {
                    $_SESSION['cart_flash'] = [
                        'type'    => 'warning',
                        'message' => 'Số lượng "' . $variant['name'] . '" vượt quá tồn kho hiện có (còn ' . (int)$variant['stock_quantity'] . ' sản phẩm).',
                    ];
                }
            } else {
                $_SESSION['cart_flash'] = [
                    'type'    => 'danger',
                    'message' => 'Không tìm thấy phân loại sản phẩm hợp lệ.',
                ];
            }
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 3. Cập nhật số lượng
    public function update_cart(): void
    {
        $this->requireCustomerUser();
        $variantId = (int)($_POST['variant_id'] ?? $_POST['key'] ?? 0);
        $quantity  = (int)($_POST['quantity'] ?? 1);

        if ($variantId > 0 && isset($_SESSION['cart'][$variantId])) {
            if ($quantity <= 0) {
                // Nhập <= 0 thì tự động xóa khỏi giỏ
                unset($_SESSION['cart'][$variantId]);
                $_SESSION['cart_flash'] = [
                    'type'    => 'info',
                    'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
                ];
            } else {
                $variant = $this->variantModel->getVariantById($variantId);
                if ($variant && $this->variantModel->checkStock($variantId, $quantity)) {
                    $_SESSION['cart'][$variantId]['quantity'] = $quantity;
                    $_SESSION['cart'][$variantId]['stock_quantity'] = (int)$variant['stock_quantity'];
                    $_SESSION['cart_flash'] = [
                        'type'    => 'success',
                        'message' => 'Đã cập nhật số lượng sản phẩm trong giỏ.',
                    ];
                } else {
                    $available = (int)($variant['stock_quantity'] ?? 0);
                    $_SESSION['cart_flash'] = [
                        'type'    => 'warning',
                        'message' => 'Không đủ tồn kho (hiện còn ' . $available . ' sản phẩm).',
                    ];
                }
            }
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 4. Xóa 1 món khỏi giỏ
    public function remove_cart(): void
    {
        $this->requireCustomerUser();
        $variantId = (int)($_POST['variant_id'] ?? $_GET['variant_id'] ?? $_GET['key'] ?? 0);
        if ($variantId > 0 && isset($_SESSION['cart'][$variantId])) {
            unset($_SESSION['cart'][$variantId]);
            $_SESSION['cart_flash'] = [
                'type'    => 'info',
                'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
            ];
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 5. Trang thanh toán
    public function checkout(): void
    {
        $this->requireCustomerUser();
        $cartItems = $_SESSION['cart'] ?? [];
        if (empty($cartItems)) {
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        $errors = $_SESSION['checkout_errors'] ?? [];
        unset($_SESSION['checkout_errors']);
        if (!empty($_SESSION['checkout_error'])) {
            $errors[] = $_SESSION['checkout_error'];
            unset($_SESSION['checkout_error']);
        }
        $old = $_SESSION['checkout_old'] ?? [];
        unset($_SESSION['checkout_old']);

        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += (float)$item['price'] * (int)$item['quantity'];
        }

        include __DIR__ . '/../views/client/checkout.php';
    }

    // 6. Lưu đơn hàng
    public function place_order(): void
    {
        $this->requireCustomerUser();
        $cartItems = $_SESSION['cart'] ?? [];

        // Kiểm tra giỏ hàng rỗng
        if (empty($cartItems)) {
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        $customerName  = trim((string)($_POST['customer_name'] ?? ''));
        $email         = trim((string)($_POST['email'] ?? ''));
        $phone         = trim((string)($_POST['phone'] ?? ''));
        $address       = trim((string)($_POST['address'] ?? ''));
        $note          = trim((string)($_POST['note'] ?? ''));
        $paymentMethod = trim((string)($_POST['payment_method'] ?? 'COD'));

        $allowedMethods = ['COD', 'Banking', 'Momo', 'VNPAY'];
        $errors = [];
        if ($customerName === '') {
            $errors[] = 'Vui lòng nhập họ tên người nhận hàng.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Vui lòng nhập địa chỉ email hợp lệ.';
        }
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            $errors[] = 'Số điện thoại nhận hàng phải gồm đúng 10 chữ số.';
        }
        if ($address === '') {
            $errors[] = 'Vui lòng nhập địa chỉ nhận hàng.';
        }
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $errors[] = 'Phương thức thanh toán không hợp lệ.';
        }

        $oldForm = [
            'customer_name'  => $customerName,
            'email'          => $email,
            'phone'          => $phone,
            'address'        => $address,
            'note'           => $note,
            'payment_method' => $paymentMethod,
        ];

        if (!empty($errors)) {
            $_SESSION['checkout_errors'] = $errors;
            $_SESSION['checkout_old'] = $oldForm;
            header('Location: ' . BASE_URL . '?action=checkout');
            exit;
        }

        // Tính tổng tiền
        $total = 0;
        foreach ($cartItems as $item) {
            $total += (float)$item['price'] * (int)$item['quantity'];
        }

        $paymentStatus = ($paymentMethod === 'COD') ? 'Chưa thanh toán' : 'Đã thanh toán';

        // Gom dữ liệu đơn hàng
        $orderData = [
            'user_id'        => $this->currentUser['id'] ?? null,
            'customer_name'  => $customerName,
            'email'          => $email,
            'phone'          => $phone,
            'address'        => $address,
            'note'           => $note !== '' ? $note : null,
            'total_amount'   => $total,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'status'         => 'Chờ duyệt',
        ];

        try {
            $orderId = $this->orderModel->createOrderWithTransaction($orderData, $cartItems);

            // Xóa giỏ hàng sau khi đặt thành công
            unset($_SESSION['cart']);
            $_SESSION['order_flash'] = 'Đặt hàng thành công (Mã đơn #' . $orderId . ')! Cảm ơn bạn đã mua sắm tại FASHIONSHOP.';

            header('Location: ' . BASE_URL . '?action=my_orders&id=' . $orderId);
            exit;
        } catch (Throwable $e) {
            // Nếu có lỗi hết hàng hoặc lỗi dữ liệu
            $_SESSION['checkout_error'] = $e->getMessage();
            $_SESSION['checkout_old'] = $oldForm;
            header('Location: ' . BASE_URL . '?action=checkout');
            exit;
        }
    }

    // 7. Lịch sử đơn hàng của khách
    public function my_orders(): void
    {
        if ($this->currentUser === null) {
            header('Location: ' . BASE_URL . '?action=login');
            exit;
        }

        if (($this->currentUser['role'] ?? '') !== 'user') {
            header('Location: ' . BASE_URL . '?action=admin_orders');
            exit;
        }

        $flashMessage = $_SESSION['order_flash'] ?? null;
        unset($_SESSION['order_flash']);

        $orders = $this->orderModel->getOrdersByUserId((int)$this->currentUser['id']);

        // Nạp chi tiết sản phẩm cho từng đơn hàng để hiển thị đầy đủ
        foreach ($orders as &$order) {
            $order['items'] = $this->orderModel->getOrderItems((int)$order['id']);
        }
        unset($order);

        $selectedOrderId = (int)($_GET['id'] ?? 0);

        include __DIR__ . '/../views/client/my_orders.php';
    }
}
