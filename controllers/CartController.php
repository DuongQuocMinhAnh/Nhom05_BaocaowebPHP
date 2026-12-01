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
    // 1. Xem giỏ hàng
    public function cart(): void
    {
        $cartItems = $_SESSION['cart'] ?? [];
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += (float)$item['price'] * (int)$item['quantity'];
        }

        include __DIR__ . '/../views/client/cart.php';
    }

    // 2. Thêm vào giỏ hàng
    public function add_to_cart(): void
    {
        $variantId = (int)($_POST['variant_id'] ?? 0);
        $quantity  = (int)($_POST['quantity'] ?? 1);

        if ($variantId > 0 && $quantity > 0) {
            $variantModel = new VariantModel();
            $variant = $variantModel->getVariantById($variantId);

            if ($variant) {
                // Kiểm tra tồn kho
                $currentQtyInCart = $_SESSION['cart'][$variantId]['quantity'] ?? 0;
                $newQty = $currentQtyInCart + $quantity;

                if ($variantModel->checkStock($variantId, $newQty)) {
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
                }
            }
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 3. Cập nhật số lượng
    public function update_cart(): void
    {
        $variantId = (int)($_POST['variant_id'] ?? $_POST['key'] ?? 0);
        $quantity  = (int)($_POST['quantity'] ?? 1);

        if ($variantId > 0 && isset($_SESSION['cart'][$variantId])) {
            if ($quantity <= 0) {
                // Nhập <= 0 thì tự động xóa khỏi giỏ
                unset($_SESSION['cart'][$variantId]);
            } else {
                $variantModel = new VariantModel();
                if ($variantModel->checkStock($variantId, $quantity)) {
                    $_SESSION['cart'][$variantId]['quantity'] = $quantity;
                }
            }
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 4. Xóa 1 món khỏi giỏ
    public function remove_cart(): void
    {
        $variantId = (int)($_POST['variant_id'] ?? $_GET['variant_id'] ?? $_GET['key'] ?? 0);
        if ($variantId > 0 && isset($_SESSION['cart'][$variantId])) {
            unset($_SESSION['cart'][$variantId]);
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 5. Trang thanh toán
    public function checkout(): void
    {
        $cartItems = $_SESSION['cart'] ?? [];
        if (empty($cartItems)) {
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        $errors = [];
        if (!empty($_SESSION['checkout_error'])) {
            $errors[] = $_SESSION['checkout_error'];
            unset($_SESSION['checkout_error']);
        }

        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += (float)$item['price'] * (int)$item['quantity'];
        }

        include __DIR__ . '/../views/client/checkout.php';
    }

    // 6. Lưu đơn hàng
    public function place_order(): void
    {
        $cartItems = $_SESSION['cart'] ?? [];

        // Kiểm tra giỏ hàng rỗng
        if (empty($cartItems)) {
            header('Location: ' . BASE_URL . '?action=cart');
            exit;
        }

        // Tính tổng tiền
        $total = 0;
        foreach ($cartItems as $item) {
            $total += (float)$item['price'] * (int)$item['quantity'];
        }

        $paymentMethod = $_POST['payment_method'] ?? 'COD';
        $paymentStatus = ($paymentMethod === 'COD') ? 'Chưa thanh toán' : 'Đã thanh toán';

        // Gom dữ liệu đơn hàng
        $orderData = [
            'user_id'        => $_SESSION['user']['id'] ?? null,
            'customer_name'  => $_POST['customer_name'] ?? $_SESSION['user']['fullname'] ?? 'Khách',
            'email'          => $_POST['email'] ?? $_SESSION['user']['email'] ?? '',
            'phone'          => $_POST['phone'] ?? $_SESSION['user']['phone'] ?? '',
            'address'        => $_POST['address'] ?? $_SESSION['user']['address'] ?? '',
            'total_amount'   => $total,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'status'         => 'Chờ duyệt',
        ];

        try {
            $orderModel = new OrderModel();
            $orderModel->createOrderWithTransaction($orderData, $cartItems);

            // Xóa giỏ hàng sau khi đặt thành công
            unset($_SESSION['cart']);
            $_SESSION['order_flash'] = 'Đặt hàng thành công! Cảm ơn bạn đã mua sắm tại FASHIONSHOP.';

            header('Location: ' . BASE_URL . '?action=my_orders');
            exit;
        } catch (Throwable $e) {
            // Nếu có lỗi hết hàng hoặc lỗi dữ liệu
            $_SESSION['checkout_error'] = $e->getMessage();
            header('Location: ' . BASE_URL . '?action=checkout');
            exit;
        }
    }

    // 7. Lịch sử đơn hàng của khách
    public function my_orders(): void
    {
        if (!isset($_SESSION['user'])) {
            header('Location: ' . BASE_URL . '?action=login');
            exit;
        }

        $flashMessage = $_SESSION['order_flash'] ?? null;
        unset($_SESSION['order_flash']);

        $orderModel = new OrderModel();
        $orders = $orderModel->getOrdersByUserId((int)$_SESSION['user']['id']);

        // Nạp chi tiết sản phẩm cho từng đơn hàng để hiển thị đầy đủ
        foreach ($orders as &$order) {
            $order['items'] = $orderModel->getOrderItems((int)$order['id']);
        }
        unset($order);

        $selectedOrderId = (int)($_GET['id'] ?? 0);

        include __DIR__ . '/../views/client/my_orders.php';
    }
}
