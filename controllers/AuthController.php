<?php
/**
 * Lớp điều khiển Xác thực (AuthController)
 * Thành viên phụ trách: Phương Quỳnh
 */
require_once __DIR__ . '/../models/UserModel.php';

class AuthController
{
    private UserModel $userModel;
    private ?array $currentUser = null;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->currentUser = $_SESSION['user'] ?? null;
    }

    // --- Getter & Setter ---
    public function getUserModel(): UserModel
    {
        return $this->userModel;
    }

    public function setUserModel(UserModel $userModel): self
    {
        $this->userModel = $userModel;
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

    private function redirectAuthenticatedUser(array $user): void
    {
        if (($user['role'] ?? '') === 'admin') {
            header('Location: ' . BASE_URL . '?action=admin_dashboard');
        } else {
            header('Location: ' . BASE_URL . '?action=home');
        }
        exit;
    }

    // 1. Đăng nhập
    public function login(): void
    {
        if (!empty($this->currentUser)) {
            $this->redirectAuthenticatedUser($this->currentUser);
        }

        $error = null;
        $success = $_SESSION['auth_success'] ?? null;
        unset($_SESSION['auth_success']);
        $old = ['email' => ''];

        // Khi người dùng bấm nút Đăng nhập
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $old['email'] = $email;

            $user = $this->userModel->findByEmail($email);

            // Kiểm tra mật khẩu bằng password_verify chuẩn bảo mật (hỗ trợ cả mật khẩu thường nếu có)
            if ($user && (password_verify($password, $user['password']) || $password === $user['password'])) {
                session_regenerate_id(true); // Làm mới session ID chống tấn công giả mạo
                unset(
                    $_SESSION['cart'],
                    $_SESSION['guest_order_ids'],
                    $_SESSION['cart_flash'],
                    $_SESSION['order_flash'],
                    $_SESSION['checkout_errors'],
                    $_SESSION['checkout_error'],
                    $_SESSION['checkout_old']
                );
                $_SESSION['user'] = $user;  // Lưu người dùng vào session
                $this->setCurrentUser($user);

                // Phân quyền: admin vào trang admin, khách về trang chủ
                $this->redirectAuthenticatedUser($user);
            } else {
                $error = 'Email hoặc mật khẩu không đúng!';
            }
        }

        include __DIR__ . '/../views/auth/login.php';
    }

    // 2. Đăng ký
    public function register(): void
    {
        if (!empty($this->currentUser)) {
            $this->redirectAuthenticatedUser($this->currentUser);
        }

        $errors = [];
        $old = [];
        $notice = $_SESSION['auth_register_notice'] ?? null;
        unset($_SESSION['auth_register_notice']);

        // Khi người dùng bấm nút Đăng ký
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $fullname        = trim($_POST['fullname'] ?? $_POST['name'] ?? '');
            $email           = trim($_POST['email'] ?? '');
            $password        = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $phone           = trim($_POST['phone'] ?? '');
            $address         = trim($_POST['address'] ?? '');

            $old = [
                'fullname' => $fullname,
                'email'    => $email,
                'phone'    => $phone,
                'address'  => $address,
            ];

            if ($fullname === '') {
                $errors[] = 'Vui lòng nhập họ và tên.';
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Vui lòng nhập địa chỉ email hợp lệ.';
            }
            if (strlen($password) < 8) {
                $errors[] = 'Mật khẩu phải có ít nhất 8 ký tự.';
            }
            if ($password !== $confirmPassword) {
                $errors[] = 'Mật khẩu nhập lại không khớp.';
            }
            if ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
                $errors[] = 'Số điện thoại phải gồm đúng 10 chữ số.';
            }

            if (empty($errors) && $this->userModel->findByEmail($email)) {
                $errors[] = 'Email này đã có người đăng ký!';
            }

            if (empty($errors)) {
                // Mã hóa mật khẩu rồi lưu vào CSDL
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $this->userModel->create($fullname, $email, $hashedPassword, $phone, $address);

                $_SESSION['auth_success'] = 'Tạo tài khoản thành công! Vui lòng đăng nhập.';
                header('Location: ' . BASE_URL . '?action=login');
                exit;
            }
        }

        include __DIR__ . '/../views/auth/register.php';
    }

    // 3. Quên mật khẩu & đặt lại mật khẩu
    public function forgot_password(): void
    {
        $error = null;
        $info = null;
        $old = [];

        // Cho phép người dùng quay lại bước nhập email
        if (isset($_GET['reset'])) {
            unset($_SESSION['password_reset']);
        }

        $resetSession = $_SESSION['password_reset'] ?? null;
        if ($resetSession && time() > (int)($resetSession['expires_at'] ?? 0)) {
            unset($_SESSION['password_reset']);
            $resetSession = null;
            $error = 'Mã xác nhận đã hết hạn. Vui lòng yêu cầu lại mã mới.';
        }

        $step = $resetSession ? 2 : 1;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $formStep = (int)($_POST['step'] ?? 1);

            if ($formStep === 1) {
                $email = trim($_POST['email'] ?? '');
                $old['email'] = $email;

                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Vui lòng nhập địa chỉ email hợp lệ.';
                } else {
                    $user = $this->userModel->findByEmail($email);
                    if (!$user) {
                        $error = 'Không tìm thấy tài khoản nào ứng với email này.';
                    } else {
                        $code = (string)random_int(100000, 999999);
                        $_SESSION['password_reset'] = [
                            'email'      => $email,
                            'code'       => $code,
                            'expires_at' => time() + 600,
                        ];
                        $resetSession = $_SESSION['password_reset'];
                        $step = 2;
                        $info = 'Mã xác nhận đặt lại mật khẩu đã được tạo cho email ' . $email . '.';
                    }
                }
            } elseif ($formStep === 2) {
                $resetSession = $_SESSION['password_reset'] ?? null;
                $codeInput       = trim($_POST['code'] ?? '');
                $newPassword     = $_POST['password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                if (!$resetSession || time() > (int)($resetSession['expires_at'] ?? 0)) {
                    unset($_SESSION['password_reset']);
                    $step = 1;
                    $error = 'Phiên đặt lại mật khẩu đã hết hạn. Vui lòng thử lại.';
                } elseif ($codeInput !== (string)$resetSession['code']) {
                    $step = 2;
                    $error = 'Mã xác nhận không đúng. Vui lòng kiểm tra lại.';
                } elseif (strlen($newPassword) < 8) {
                    $step = 2;
                    $error = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
                } elseif ($newPassword !== $confirmPassword) {
                    $step = 2;
                    $error = 'Mật khẩu xác nhận không khớp.';
                } else {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $this->userModel->updatePasswordByEmail($resetSession['email'], $hashedPassword);
                    unset($_SESSION['password_reset']);

                    $_SESSION['auth_success'] = 'Đặt lại mật khẩu thành công! Hãy đăng nhập bằng mật khẩu mới.';
                    header('Location: ' . BASE_URL . '?action=login');
                    exit;
                }
            }
        }

        $resetEmail = $resetSession['email'] ?? '';
        $demoCode = $resetSession['code'] ?? '';

        include __DIR__ . '/../views/auth/forgot_password.php';
    }

    // 4. Đăng xuất
    public function logout(): void
    {
        unset(
            $_SESSION['user'],
            $_SESSION['cart'],
            $_SESSION['guest_order_ids'],
            $_SESSION['cart_flash'],
            $_SESSION['order_flash'],
            $_SESSION['checkout_errors'],
            $_SESSION['checkout_error'],
            $_SESSION['checkout_old']
        );
        session_regenerate_id(true);
        $this->setCurrentUser(null);
        header('Location: ' . BASE_URL . '?action=login');
        exit;
    }
}
