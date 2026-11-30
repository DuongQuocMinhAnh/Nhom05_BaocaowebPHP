<?php
/**
 * Lớp điều khiển Xác thực (AuthController)
 * Thành viên phụ trách: Phương Quỳnh
 */
require_once __DIR__ . '/../models/UserModel.php';

class AuthController
{
    // 1. Đăng nhập
    public function login(): void
    {
        $error = null;

        // Khi người dùng bấm nút Đăng nhập
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';

            $userModel = new UserModel();
            $user = $userModel->findByEmail($email);

            // Kiểm tra mật khẩu bằng password_verify chuẩn bảo mật (hỗ trợ cả mật khẩu thường nếu có)
            if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
                session_regenerate_id(true); // Làm mới session ID chống tấn công giả mạo
                $_SESSION['user'] = $user;  // Lưu người dùng vào session

                // Phân quyền: admin vào trang admin, khách về trang chủ
                if ($user['role'] === 'admin') {
                    header('Location: ' . BASE_URL . '?action=admin_dashboard');
                } else {
                    header('Location: ' . BASE_URL);
                }
                exit;
            } else {
                $error = 'Email hoặc mật khẩu không đúng!';
            }
        }

        include __DIR__ . '/../views/auth/login.php';
    }

    // 2. Đăng ký
    public function register(): void
    {
        $error = null;

        // Khi người dùng bấm nút Đăng ký
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fullname = $_POST['fullname'] ?? $_POST['name'] ?? '';
            $email    = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $phone    = $_POST['phone'] ?? '';
            $address  = $_POST['address'] ?? '';

            $userModel = new UserModel();

            if ($userModel->findByEmail($email)) {
                $error = 'Email này đã có người đăng ký!';
            } else {
                // Mã hóa mật khẩu rồi lưu vào CSDL
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $userModel->create($fullname, $email, $hashedPassword, $phone, $address);

                header('Location: ' . BASE_URL . '?action=login');
                exit;
            }
        }

        include __DIR__ . '/../views/auth/register.php';
    }

    // 3. Đăng xuất
    public function logout(): void
    {
        unset($_SESSION['user']);
        header('Location: ' . BASE_URL);
        exit;
    }
}
