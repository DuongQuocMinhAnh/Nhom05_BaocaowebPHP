<?php $pageTitle = 'Quên mật khẩu — FASHIONSHOP'; $activePage = 'auth'; include __DIR__ . '/../layouts/header.php'; ?>
<main class="section-space py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="card shadow-sm border-0 admin-card rounded-4 p-4 p-lg-5">
                    <div class="text-center mb-4">
                        <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text">Khôi phục tài khoản</div>
                        <h1 class="h2 fw-bold mt-2">QUÊN MẬT KHẨU</h1>
                        <p class="small text-secondary text-muted-soft mb-0">
                            <?= ($step ?? 1) === 1
                                ? 'Nhập email đã đăng ký để nhận mã xác nhận đặt lại mật khẩu.'
                                : 'Nhập mã xác nhận và thiết lập mật khẩu mới cho tài khoản của bạn.' ?>
                        </p>
                    </div>

                    <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>
                        <?= view_escape($error) ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($info)): ?>
                    <div class="alert alert-success" role="status">
                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                        <?= view_escape($info) ?>
                    </div>
                    <?php endif; ?>

                    <?php if (($step ?? 1) === 1): ?>
                    <form action="?action=forgot_password" method="post" id="forgot-password-form">
                        <input type="hidden" name="step" value="1">
                        <div class="mb-4">
                            <label for="forgot-email" class="form-label">Email tài khoản *</label>
                            <input class="form-control" id="forgot-email" name="email" type="email" value="<?= view_escape($old['email'] ?? '') ?>" placeholder="example@gmail.com" autocomplete="email" required>
                        </div>
                        <button class="btn btn-danger brand-red-button btn-wine btn-lg w-100" type="submit">
                            Tiếp tục <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </button>
                    </form>
                    <?php else: ?>
                    <?php if (!empty($demoCode)): ?>
                    <div class="alert alert-info small" role="status">
                        <div class="fw-semibold mb-1"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Mã xác nhận (môi trường nội bộ)</div>
                        <div>Email: <strong><?= view_escape($resetEmail ?? '') ?></strong></div>
                        <div>Mã xác nhận của bạn là: <span class="badge text-bg-dark fs-6 ms-1"><?= view_escape($demoCode) ?></span></div>
                    </div>
                    <?php endif; ?>
                    <form action="?action=forgot_password" method="post" id="reset-password-form">
                        <input type="hidden" name="step" value="2">
                        <div class="mb-3">
                            <label for="reset-code" class="form-label">Mã xác nhận (6 chữ số) *</label>
                            <input class="form-control" id="reset-code" name="code" type="text" inputmode="numeric" maxlength="6" placeholder="Nhập mã 6 số" required>
                        </div>
                        <div class="mb-3">
                            <label for="new-password" class="form-label">Mật khẩu mới *</label>
                            <input class="form-control" id="new-password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                            <div class="form-text">Tối thiểu 8 ký tự.</div>
                        </div>
                        <div class="mb-3">
                            <label for="confirm-new-password" class="form-label">Nhập lại mật khẩu mới *</label>
                            <input class="form-control" id="confirm-new-password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="show-reset-passwords" data-toggle-password="#new-password,#confirm-new-password">
                            <label class="form-check-label small" for="show-reset-passwords">Hiện mật khẩu</label>
                        </div>
                        <button class="btn btn-danger brand-red-button btn-wine btn-lg w-100" type="submit">Đặt lại mật khẩu</button>
                        <div class="text-center mt-3">
                            <a href="?action=forgot_password&reset=1" class="small text-secondary">Dùng email khác</a>
                        </div>
                    </form>
                    <?php endif; ?>

                    <p class="text-center small mt-4 mb-0">
                        Đã nhớ mật khẩu? <a href="?action=login" class="fw-bold text-danger brand-red-text">Quay lại đăng nhập</a>
                    </p>
                </div>
                <p class="text-center small text-secondary text-muted-soft mt-3">
                    <a href="?action=home" class="text-secondary text-muted-soft text-decoration-none">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Quay về cửa hàng
                    </a>
                </p>
            </div>
        </div>
    </div>
</main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
