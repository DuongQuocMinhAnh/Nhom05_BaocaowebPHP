<?php

require_once __DIR__ . '/../config/database.php';

class UserModel
{
    private PDO $db;

    // Các thuộc tính cơ bản của thực thể User
    private ?int $id = null;
    private ?string $fullname = null;
    private ?string $email = null;
    private ?string $password = null;
    private ?string $phone = null;
    private ?string $address = null;
    private string $role = 'user';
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

    public function getFullname(): ?string
    {
        return $this->fullname;
    }

    public function setFullname(?string $fullname): self
    {
        $this->fullname = $fullname;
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

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): self
    {
        $this->password = $password;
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

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;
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

    public function findByEmail(string $email): array|false
    {
        // Tìm người dùng theo email phục vụ đăng nhập và kiểm tra trùng email
        $sql = "SELECT id, fullname, email, password, phone, address, role, created_at
                FROM users
                WHERE email = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$email]);

        // Trả về mảng thông tin user hoặc false nếu không tồn tại
        return $stmt->fetch();
    }

    public function create(
        string $fullname,
        string $email,
        string $hashedPassword,
        ?string $phone,
        ?string $address
    ): int|false {
        // Thêm người dùng mới với vai trò mặc định role = 'user'
        $sql = "INSERT INTO users (fullname, email, password, phone, address, role)
                VALUES (?, ?, ?, ?, ?, 'user')";

        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute([
            $fullname,
            $email,
            $hashedPassword,
            $phone,
            $address,
        ]);

        if (!$success) {
            return false;
        }

        // Trả về ID bản ghi người dùng vừa tạo
        return (int)$this->db->lastInsertId();
    }

    public function getById(int $id): array|false
    {
        // Lấy hồ sơ người dùng theo khóa chính id (không trả về cột password)
        $sql = "SELECT id, fullname, email, phone, address, role, created_at
                FROM users
                WHERE id = ?
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        return $stmt->fetch();
    }

    public function updatePasswordByEmail(string $email, string $hashedPassword): bool
    {
        // Cập nhật mật khẩu mới theo email cho chức năng Quên mật khẩu
        $sql = "UPDATE users
                SET password = ?
                WHERE email = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$hashedPassword, $email]);
    }
}
