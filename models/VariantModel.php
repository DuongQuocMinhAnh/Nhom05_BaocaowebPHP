<?php

require_once __DIR__ . '/../config/database.php';

class VariantModel
{
    private PDO $db;

    // Các thuộc tính cơ bản của thực thể ProductVariant
    private ?int $id = null;
    private ?int $product_id = null;
    private ?string $size = null;
    private ?string $color = null;
    private int $stock_quantity = 0;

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

    public function getProductId(): ?int
    {
        return $this->product_id;
    }

    public function setProductId(?int $product_id): self
    {
        $this->product_id = $product_id;
        return $this;
    }

    public function getSize(): ?string
    {
        return $this->size;
    }

    public function setSize(?string $size): self
    {
        $this->size = $size;
        return $this;
    }

    public function getColor(): ?string
    {
        return $this->color;
    }

    public function setColor(?string $color): self
    {
        $this->color = $color;
        return $this;
    }

    public function getStockQuantity(): int
    {
        return $this->stock_quantity;
    }

    public function setStockQuantity(int $stock_quantity): self
    {
        $this->stock_quantity = $stock_quantity;
        return $this;
    }

    // --- Các phương thức xử lý cơ sở dữ liệu ---

    public function getVariantsByProductId(int $productId): array
    {
        // Lấy toàn bộ biến thể Size/Màu và tồn kho của sản phẩm để xuất JSON ra #product-variants-data
        $sql = "SELECT id, product_id, size, color, stock_quantity
                FROM product_variants
                WHERE product_id = ?
                ORDER BY id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$productId]);

        return $stmt->fetchAll();
    }

    public function getAllVariants(?int $productId = null, ?string $stockFilter = null): array
    {
        // Lấy danh sách biến thể kèm tên sản phẩm cho trang quản trị (variants.php)
        $sql = "SELECT pv.id, pv.product_id, pv.size, pv.color, pv.stock_quantity,
                       p.name AS product_name
                FROM product_variants pv
                INNER JOIN products p ON p.id = pv.product_id";
        $where = [];
        $params = [];

        if ($productId !== null && $productId > 0) {
            $where[] = "pv.product_id = ?";
            $params[] = $productId;
        }

        if ($stockFilter === 'low') {
            $where[] = "pv.stock_quantity > 0 AND pv.stock_quantity < 5";
        } elseif ($stockFilter === 'out') {
            $where[] = "pv.stock_quantity = 0";
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " ORDER BY p.id DESC, pv.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getVariantById(int $variantId): array|false
    {
        // JOIN product_variants với products để lấy đủ thông tin sản phẩm, giá, ảnh, size, màu và tồn kho
        $sql = "SELECT pv.id, pv.product_id, pv.size, pv.color, pv.stock_quantity,
                       p.name, p.price, p.image, p.category, p.sub_category
                FROM product_variants pv
                INNER JOIN products p ON pv.product_id = p.id
                WHERE pv.id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$variantId]);

        return $stmt->fetch();
    }

    public function checkStock(int $variantId, int $quantity): bool
    {
        // Số lượng kiểm tra phải lớn hơn 0
        if ($quantity <= 0) {
            return false;
        }

        // Truy vấn tồn kho thực tế của biến thể
        $sql = "SELECT stock_quantity
                FROM product_variants
                WHERE id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$variantId]);
        $row = $stmt->fetch();

        if (!$row) {
            return false;
        }

        // Trả về true nếu tồn kho khả dụng đủ đáp ứng số lượng yêu cầu
        return (int)$row['stock_quantity'] >= $quantity;
    }

    public function existsVariant(int $productId, string $size, string $color): bool
    {
        $sql = "SELECT id
                FROM product_variants
                WHERE product_id = ? AND size = ? AND color = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$productId, $size, $color]);

        return (bool)$stmt->fetch();
    }

    public function createVariant(
        int $productId,
        string $size,
        string $color,
        int $stockQuantity
    ): int|false {
        // Thêm biến thể mới cho trang quản trị (variants.php)
        $sql = "INSERT INTO product_variants (product_id, size, color, stock_quantity)
                VALUES (?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute([
            $productId,
            $size,
            $color,
            $stockQuantity,
        ]);

        if (!$success) {
            return false;
        }

        return (int)$this->db->lastInsertId();
    }

    public function updateVariant(
        int $id,
        int $productId,
        string $size,
        string $color,
        int $stockQuantity
    ): bool {
        // Cập nhật thông tin biến thể và tồn kho theo id
        $sql = "UPDATE product_variants
                SET product_id = ?, size = ?, color = ?, stock_quantity = ?
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $productId,
            $size,
            $color,
            $stockQuantity,
            $id,
        ]);
    }

    public function deleteVariant(int $id): bool
    {
        // Xóa biến thể theo id cho trang quản trị
        $sql = "DELETE FROM product_variants
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([$id]);
    }
}
