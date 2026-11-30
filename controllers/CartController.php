<?php
/**
 * Lớp điều khiển Giỏ hàng & Đặt hàng (CartController)
 * Thành viên phụ trách: Phương Quỳnh
 */
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';

class CartController
{
    // 1. Xem giỏ hàng
    public function cart(): void
    {
        $cart = $_SESSION['cart'] ?? [];
        include __DIR__ . '/../views/client/cart.php';
    }

    // 2. Thêm vào giỏ hàng
    public function add_to_cart(): void
    {
        $productId = (int)($_POST['product_id'] ?? 0);
        $size      = $_POST['size'] ?? 'FreeSize';
        $quantity  = (int)($_POST['quantity'] ?? 1);

        $productModel = new ProductModel();
        $product = $productModel->getById($productId);

        if ($product) {
            $key = $productId . '_' . $size;

            if (isset($_SESSION['cart'][$key])) {
                $_SESSION['cart'][$key]['quantity'] += $quantity;
            } else {
                $_SESSION['cart'][$key] = [
                    'product_id' => $product['id'],
                    'name'       => $product['name'],
                    'price'      => (float)$product['price'],
                    'image'      => $product['image'],
                    'size'       => $size,
                    'quantity'   => $quantity
                ];
            }
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 3. Cập nhật số lượng
    public function update_cart(): void
    {
        $key      = $_POST['key'] ?? '';
        $quantity = (int)($_POST['quantity'] ?? 1);

        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key]['quantity'] = $quantity;
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 4. Xóa 1 món khỏi giỏ
    public function remove_cart(): void
    {
        $key = $_GET['key'] ?? '';
        if (isset($_SESSION['cart'][$key])) {
            unset($_SESSION['cart'][$key]);
        }

        header('Location: ' . BASE_URL . '?action=cart');
        exit;
    }

    // 5. Trang thanh toán
    public function checkout(): void
    {
        $cart = $_SESSION['cart'] ?? [];
        include __DIR__ . '/../views/client/checkout.php';
    }

    // 6. Lưu đơn hàng
    public function place_order(): void
    {
        $cart = $_SESSION['cart'] ?? [];

        // Tính tổng tiền
        $total = 0;
        foreach ($cart as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        // Gom dữ liệu đơn hàng
        $orderData = [
            'user_id'        => $_SESSION['user']['id'] ?? null,
            'customer_name'  => $_POST['customer_name'] ?? $_SESSION['user']['fullname'] ?? 'Khách',
            'email'          => $_POST['email'] ?? $_SESSION['user']['email'] ?? '',
            'phone'          => $_POST['phone'] ?? $_SESSION['user']['phone'] ?? '',
            'address'        => $_POST['address'] ?? $_SESSION['user']['address'] ?? '',
            'total_amount'   => $total,
            'payment_method' => $_POST['payment_method'] ?? 'COD',
            'payment_status' => 'Chưa thanh toán',
            'status'         => 'Chờ duyệt',
        ];

        $orderModel = new OrderModel();
        $orderModel->createOrderWithTransaction($orderData, $cart);

        // Xóa giỏ hàng sau khi đặt thành công
        unset($_SESSION['cart']);

        header('Location: ' . BASE_URL . '?action=my_orders');
        exit;
    }

    // 7. Lịch sử đơn hàng của khách
    public function my_orders(): void
    {
        if (!isset($_SESSION['user'])) {
            header('Location: ' . BASE_URL . '?action=login');
            exit;
        }

        $orderModel = new OrderModel();
        $orders = $orderModel->getOrdersByUserId($_SESSION['user']['id']);

        include __DIR__ . '/../views/client/my_orders.php';
    }
}
