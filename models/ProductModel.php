<?php

require_once __DIR__ . '/../config/database.php';

class ProductModel
{
    private PDO $db;

    // Các thuộc tính cơ bản của thực thể Product
    private ?int $id = null;
    private ?string $name = null;
    private ?string $category = null;
    private ?string $sub_category = null;
    private float $price = 0.0;
    private ?string $image = null;
    private ?string $description = null;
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getSubCategory(): ?string
    {
        return $this->sub_category;
    }

    public function setSubCategory(?string $sub_category): self
    {
        $this->sub_category = $sub_category;
        return $this;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function setPrice(float $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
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

    public function getFeaturedProducts(int $limit = 8): array
    {
        // Lấy danh sách sản phẩm mới nhất/nổi bật hiển thị tại trang chủ (home.php)
        $sql = "SELECT id, name, category, sub_category, price, image, description, created_at
                FROM products
                ORDER BY created_at DESC, id DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        // Ép kiểu int và bind PARAM_INT vì PDO tắt emulate prepares
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getAllProducts(): array
    {
        // Lấy toàn bộ sản phẩm phục vụ hiển thị hoặc quản trị (kèm số lượng biến thể)
        $sql = "SELECT p.id, p.name, p.category, p.sub_category, p.price, p.image, p.description, p.created_at,
                       COUNT(pv.id) AS variant_count
                FROM products p
                LEFT JOIN product_variants pv ON pv.product_id = p.id
                GROUP BY p.id
                ORDER BY p.created_at DESC, p.id DESC";

        $stmt = $this->db->query($sql);

        return $stmt->fetchAll();
    }

    public function getAdminProducts(?string $keyword = null, ?string $category = null): array
    {
        $sql = "SELECT p.id, p.name, p.category, p.sub_category, p.price, p.image, p.description, p.created_at,
                       COUNT(pv.id) AS variant_count
                FROM products p
                LEFT JOIN product_variants pv ON pv.product_id = p.id";
        $where = [];
        $params = [];

        if ($keyword !== null && trim($keyword) !== '') {
            $where[] = "(p.name LIKE ? OR p.sub_category LIKE ?)";
            $like = '%' . trim($keyword) . '%';
            $params[] = $like;
            $params[] = $like;
        }

        if ($category !== null && trim($category) !== '') {
            $where[] = "p.category = ?";
            $params[] = trim($category);
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        $sql .= " GROUP BY p.id ORDER BY p.created_at DESC, p.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getCatalogMap(): array
    {
        $map = [
            'Giày'        => ['Giày tây', 'Giày thể thao', 'Giày nữ'],
            'Dép'         => ['Dép quai ngang', 'Dép sandal'],
            'Sticker'     => ['Sticker hoạt hình', 'Sticker meme'],
            'Nón'         => ['Nón lưỡi trai', 'Nón bucket'],
            'Ví/Túi xách' => ['Ví nam', 'Túi đeo chéo'],
        ];

        $sql = "SELECT DISTINCT category, sub_category FROM products ORDER BY category ASC, sub_category ASC";
        $rows = $this->db->query($sql)->fetchAll();
        foreach ($rows as $row) {
            $cat = trim((string)($row['category'] ?? ''));
            $sub = trim((string)($row['sub_category'] ?? ''));
            if ($cat === '') {
                continue;
            }
            if (!isset($map[$cat])) {
                $map[$cat] = [];
            }
            if ($sub !== '' && !in_array($sub, $map[$cat], true)) {
                $map[$cat][] = $sub;
            }
        }

        return $map;
    }

    public function filterProducts(
        ?string $category = null,
        ?string $subCategory = null,
        ?string $keyword = null,
        ?string $sort = null,
        ?float $priceMin = null,
        ?float $priceMax = null
    ): array {
        // Xây dựng câu truy vấn động an toàn với tham số ràng buộc cho collection.php
        $sql = "SELECT p.id, p.name, p.category, p.sub_category, p.price, p.image, p.description, p.created_at,
                       COALESCE(sales.sold_qty, 0) AS sold_qty
                FROM products p
                LEFT JOIN (
                    SELECT pv.product_id, SUM(oi.quantity) AS sold_qty
                    FROM order_items oi
                    INNER JOIN product_variants pv ON pv.id = oi.variant_id
                    GROUP BY pv.product_id
                ) AS sales ON sales.product_id = p.id";
        $where = [];
        $params = [];

        // Lọc theo danh mục cha (Giày, Dép, Sticker, Nón, Ví/Túi xách)
        if ($category !== null && trim($category) !== '') {
            $where[] = "p.category = ?";
            $params[] = trim($category);
        }

        // Lọc theo danh mục con (Giày tây, Giày thể thao, Giày nữ...)
        if ($subCategory !== null && trim($subCategory) !== '') {
            $where[] = "p.sub_category = ?";
            $params[] = trim($subCategory);
        }

        // Tìm kiếm theo tên hoặc mô tả sản phẩm bằng tham số LIKE ràng buộc
        if ($keyword !== null && trim($keyword) !== '') {
            $where[] = "(p.name LIKE ? OR p.sub_category LIKE ? OR p.category LIKE ?)";
            $like = '%' . trim($keyword) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        // Lọc theo khoảng giá
        if ($priceMin !== null && $priceMin >= 0) {
            $where[] = "p.price >= ?";
            $params[] = $priceMin;
        }

        if ($priceMax !== null && $priceMax >= 0) {
            $where[] = "p.price <= ?";
            $params[] = $priceMax;
        }

        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }

        // Chỉ cho phép các chiều sắp xếp nằm trong danh sách hợp lệ để chống SQL Injection
        $orderBy = match ($sort) {
            'price_asc'  => "p.price ASC, p.id ASC",
            'price_desc' => "p.price DESC, p.id DESC",
            'popular'    => "sold_qty DESC, p.created_at DESC, p.id DESC",
            default      => "p.created_at DESC, p.id DESC",
        };
        $sql .= " ORDER BY " . $orderBy;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getById(int $id): array|false
    {
        // Truy vấn chi tiết một sản phẩm cho trang product_detail.php
        $sql = "SELECT id, name, category, sub_category, price, image, description, created_at
                FROM products
                WHERE id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch();
    }

    public function createProduct(
        string $name,
        string $category,
        string $subCategory,
        float|int|string $price,
        ?string $image,
        ?string $description
    ): int|false {
        // Thêm sản phẩm mới cho trang quản trị (products.php)
        $sql = "INSERT INTO products (name, category, sub_category, price, image, description)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute([
            $name,
            $category,
            $subCategory,
            $price,
            $image,
            $description,
        ]);

        if (!$success) {
            return false;
        }

        return (int)$this->db->lastInsertId();
    }

    public function updateProduct(
        int $id,
        string $name,
        string $category,
        string $subCategory,
        float|int|string $price,
        ?string $image,
        ?string $description
    ): bool {
        // Cập nhật thông tin sản phẩm theo id cho trang quản trị
        $sql = "UPDATE products
                SET name = ?, category = ?, sub_category = ?, price = ?, image = ?, description = ?
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $name,
            $category,
            $subCategory,
            $price,
            $image,
            $description,
            $id,
        ]);
    }

    public function deleteProduct(int $id): bool
    {
        // Xóa sản phẩm theo id cho trang quản trị
        $sql = "DELETE FROM products WHERE id = ?";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([$id]);
    }
}
