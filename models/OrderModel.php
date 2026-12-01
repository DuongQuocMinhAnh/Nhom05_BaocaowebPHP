<?php

require_once __DIR__ . '/../config/database.php';

class OrderModel
{
    private PDO $db;

    // Các thuộc tính cơ bản của thực thể Order
    private ?int $id = null;
    private ?int $user_id = null;
    private ?string $customer_name = null;
    private ?string $email = null;
    private ?string $phone = null;
    private ?string $address = null;
    private float $total_amount = 0.0;
    private string $payment_method = 'COD';
    private string $payment_status = 'Chưa thanh toán';
    private string $status = 'Chờ duyệt';
    private ?string $created_at = null;

    public function __construct()
    {
        // Lấy kết nối PDO dùng chung qua Database::getConnection()
        $this->db = Database::getConnection();
    }

    // --- Getter & Setter ---
    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getUserId(): ?int
    {
        return $this->user_id;
    }

    public function setUserId(?int $user_id): self
    {
        $this->user_id = $user_id;
        return $this;
    }

    public function getCustomerName(): ?string
    {
        return $this->customer_name;
    }

    public function setCustomerName(?string $customer_name): self
    {
        $this->customer_name = $customer_name;
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): self
    {
        $this->phone = $phone;
        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): self
    {
        $this->address = $address;
        return $this;
    }

    public function getTotalAmount(): float
    {
        return $this->total_amount;
    }

    public function setTotalAmount(float $total_amount): self
    {
        $this->total_amount = $total_amount;
        return $this;
    }

    public function getPaymentMethod(): string
    {
        return $this->payment_method;
    }

    public function setPaymentMethod(string $payment_method): self
    {
        $this->payment_method = $payment_method;
        return $this;
    }

    public function getPaymentStatus(): string
    {
        return $this->payment_status;
    }

    public function setPaymentStatus(string $payment_status): self
    {
        $this->payment_status = $payment_status;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->created_at;
    }

    public function setCreatedAt(?string $created_at): self
    {
        $this->created_at = $created_at;
        return $this;
    }

    // --- Các phương thức xử lý cơ sở dữ liệu ---

    public function createOrderWithTransaction(array $orderData, array $cartItems): int
    {
        // Không cho phép tạo đơn nếu giỏ hàng rỗng
        if (empty($cartItems)) {
            throw new InvalidArgumentException("Giỏ hàng đang trống.");
        }

        try {
            // Bắt đầu giao dịch để đảm bảo tạo đơn, lưu chi tiết và trừ kho đều thành công cùng lúc
            $this->db->beginTransaction();

            // Chèn bản ghi đơn hàng với đầy đủ các trường nâng cấp trong bảng orders
            $sqlOrder = "INSERT INTO orders (
                            user_id, customer_name, email, phone, address,
                            total_amount, payment_method, payment_status, status
                         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmtOrder = $this->db->prepare($sqlOrder);
            $stmtOrder->execute([
                $orderData['user_id'] ?? null,
                $orderData['customer_name'],
                $orderData['email'],
                $orderData['phone'],
                $orderData['address'],
                $orderData['total_amount'],
                $orderData['payment_method'] ?? 'COD',
                $orderData['payment_status'] ?? 'Chưa thanh toán',
                $orderData['status'] ?? 'Chờ duyệt',
            ]);

            $orderId = (int)$this->db->lastInsertId();

            // Chuẩn bị câu lệnh chèn snapshot từng món vào order_items
            $sqlItem = "INSERT INTO order_items (
                           order_id, variant_id, product_name, size, color, quantity, price
                        ) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmtItem = $this->db->prepare($sqlItem);

            // Chuẩn bị câu lệnh trừ tồn kho an toàn chỉ khi đủ số lượng khả dụng
            $sqlStock = "UPDATE product_variants
                         SET stock_quantity = stock_quantity - ?
                         WHERE id = ? AND stock_quantity >= ?";
            $stmtStock = $this->db->prepare($sqlStock);

            foreach ($cartItems as $item) {
                $variantId = (int)$item['variant_id'];
                $quantity  = (int)$item['quantity'];

                if ($quantity <= 0) {
                    throw new RuntimeException("Số lượng sản phẩm không hợp lệ.");
                }

                // Trừ kho và kiểm tra rowCount() > 0 để phát hiện hết hàng giữa chừng
                $stmtStock->execute([$quantity, $variantId, $quantity]);
                if ($stmtStock->rowCount() === 0) {
                    throw new RuntimeException("Biến thể sản phẩm ID {$variantId} không đủ tồn kho.");
                }

                // Lưu vết snapshot tên sản phẩm, size, màu và giá tại thời điểm đặt hàng
                $stmtItem->execute([
                    $orderId,
                    $variantId,
                    $item['product_name'],
                    $item['size'] ?? null,
                    $item['color'] ?? null,
                    $quantity,
                    $item['price'],
                ]);
            }

            // Xác nhận toàn bộ giao dịch thành công và trả về mã đơn hàng mới
            $this->db->commit();

            return $orderId;
        } catch (Throwable $e) {
            // Hủy toàn bộ thay đổi nếu hết hàng hoặc xảy ra lỗi SQL
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getOrdersByUserId(int $userId): array
    {
        // Lấy lịch sử đơn hàng của một người dùng (my_orders.php)
        $sql = "SELECT id, user_id, customer_name, email, phone, address,
                       total_amount, payment_method, payment_status, status, created_at
                FROM orders
                WHERE user_id = ?
                ORDER BY created_at DESC, id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function getOrderItems(int $orderId): array
    {
        // Lấy danh sách chi tiết từng sản phẩm thuộc một đơn hàng
        $sql = "SELECT id, order_id, variant_id, product_name, size, color, quantity, price
                FROM order_items
                WHERE order_id = ?
                ORDER BY id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$orderId]);

        return $stmt->fetchAll();
    }

    public function getAllOrders(
        ?string $status = null,
        ?string $paymentStatus = null,
        ?string $dateFrom = null,
        ?string $dateTo = null
    ): array {
        // Lấy danh sách đơn hàng cho Admin, hỗ trợ lọc theo trạng thái giao, thanh toán và khoảng ngày
        $sql = "SELECT id, user_id, customer_name, email, phone, address,
                       total_amount, payment_method, payment_status, status, created_at
                FROM orders";
        $where = [];
        $params = [];

        if ($status !== null && trim($status) !== '') {
            $where[] = "status = ?";
            $params[] = trim($status);
        }

        if ($paymentStatus !== null && trim($paymentStatus) !== '') {
            $where[] = "payment_status = ?";
            $params[] = trim($paymentStatus);
        }

        if ($dateFrom !== null && trim($dateFrom) !== '') {
            $where[] = "DATE(created_at) >= ?";
            $params[] = trim($dateFrom);
        }

        if ($dateTo !== null && trim($dateTo) !== '') {
            $where[] = "DATE(created_at) <= ?";
            $params[] = trim($dateTo);
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY created_at DESC, id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getOrderById(int $orderId): array|false
    {
        // Lấy thông tin chi tiết một đơn hàng theo id cho trang quản trị (order_detail.php)
        $sql = "SELECT id, user_id, customer_name, email, phone, address,
                       total_amount, payment_method, payment_status, status, created_at
                FROM orders
                WHERE id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$orderId]);

        return $stmt->fetch();
    }

    public function updateOrderStatus(int $orderId, string $newStatus, ?string $paymentStatus = null): bool
    {
        try {
            // Khóa bản ghi đơn hàng trong giao dịch để kiểm tra trạng thái cũ an toàn
            $this->db->beginTransaction();

            $sqlCurrent = "SELECT status FROM orders WHERE id = ? FOR UPDATE";
            $stmtCurrent = $this->db->prepare($sqlCurrent);
            $stmtCurrent->execute([$orderId]);
            $current = $stmtCurrent->fetch();

            if (!$current) {
                $this->db->rollBack();
                return false;
            }

            $oldStatus = $current['status'];

            // Chỉ hoàn lại tồn kho khi chuyển sang 'Đã hủy' từ trạng thái chưa bị hủy trước đó
            if ($newStatus === 'Đã hủy' && $oldStatus !== 'Đã hủy') {
                $items = $this->getOrderItems($orderId);
                $sqlRestore = "UPDATE product_variants
                               SET stock_quantity = stock_quantity + ?
                               WHERE id = ?";
                $stmtRestore = $this->db->prepare($sqlRestore);

                foreach ($items as $item) {
                    if (!empty($item['variant_id'])) {
                        $stmtRestore->execute([(int)$item['quantity'], (int)$item['variant_id']]);
                    }
                }
            } elseif ($oldStatus === 'Đã hủy' && $newStatus !== 'Đã hủy') {
                // Nếu khôi phục đơn từ 'Đã hủy' sang trạng thái hoạt động thì trừ lại tồn kho
                $items = $this->getOrderItems($orderId);
                $sqlDeduct = "UPDATE product_variants
                              SET stock_quantity = stock_quantity - ?
                              WHERE id = ? AND stock_quantity >= ?";
                $stmtDeduct = $this->db->prepare($sqlDeduct);

                foreach ($items as $item) {
                    if (empty($item['variant_id'])) {
                        throw new RuntimeException("Không thể khôi phục đơn #{$orderId} vì có biến thể sản phẩm đã bị xóa.");
                    }
                    $qty = (int)$item['quantity'];
                    $stmtDeduct->execute([$qty, (int)$item['variant_id'], $qty]);
                    if ($stmtDeduct->rowCount() === 0) {
                        throw new RuntimeException("Biến thể #{$item['variant_id']} không đủ tồn kho để khôi phục đơn #{$orderId}.");
                    }
                }
            }

            // Cập nhật trạng thái đơn hàng (và trạng thái thanh toán nếu có truyền)
            if ($paymentStatus !== null) {
                $sqlUpdate = "UPDATE orders
                              SET status = ?, payment_status = ?
                              WHERE id = ?";
                $stmtUpdate = $this->db->prepare($sqlUpdate);
                $stmtUpdate->execute([$newStatus, $paymentStatus, $orderId]);
            } else {
                $sqlUpdate = "UPDATE orders
                              SET status = ?
                              WHERE id = ?";
                $stmtUpdate = $this->db->prepare($sqlUpdate);
                $stmtUpdate->execute([$newStatus, $orderId]);
            }

            $this->db->commit();

            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getMonthlyRevenue(int $year): array
    {
        // Khởi tạo mảng đủ 12 tháng với giá trị mặc định 0.0
        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $months[$month] = 0.0;
        }

        // Thống kê tổng doanh thu theo từng tháng trong năm trên các đơn đã giao
        $sql = "SELECT MONTH(created_at) AS month_no, COALESCE(SUM(total_amount), 0) AS revenue
                FROM orders
                WHERE YEAR(created_at) = ? AND status = 'Đã giao'
                GROUP BY MONTH(created_at)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$year]);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $monthNo = (int)$row['month_no'];
            if ($monthNo >= 1 && $monthNo <= 12) {
                $months[$monthNo] = (float)$row['revenue'];
            }
        }

        // Trả về mảng tuần tự 12 phần tử [tháng 1 .. tháng 12] cho biểu đồ dashboard.php
        return array_values($months);
    }
}
