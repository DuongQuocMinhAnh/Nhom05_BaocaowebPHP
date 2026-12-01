<?php
$newsletterFeedback = $_SESSION['newsletter_feedback'] ?? null;
unset($_SESSION['newsletter_feedback']);
$currentRequestUri = $_SERVER['REQUEST_URI'] ?? (defined('BASE_URL') ? BASE_URL . '?action=home' : '?action=home');
?>
<footer id="site-footer" class="site-footer bg-dark text-light pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row g-4 pb-4">
            <div class="col-lg-4">
                <a class="brand-mint-text text-light text-decoration-none fw-bold display-font fs-3" href="?action=home">FASHIONSHOP<small class="d-block text-white-50 fs-6 fw-normal">ACCESSORIES &amp; FOOTWEAR</small></a>
                <p class="small text-white-50 mt-3 mb-0">Những món đồ nhỏ tạo nên dấu ấn lớn. Chọn phụ kiện dành riêng cho nhịp sống của bạn.</p>
            </div>
            <div class="col-6 col-lg-2">
                <div class="eyebrow small text-uppercase fw-bold text-white-50 mb-3">Khám phá</div>
                <a class="link-light text-decoration-none d-block small mb-2" href="?action=collection&category=Gi%C3%A0y">Giày dép</a>
                <a class="link-light text-decoration-none d-block small mb-2" href="?action=collection&category=N%C3%B3n">Nón &amp; phụ kiện</a>
                <a class="link-light text-decoration-none d-block small mb-2" href="?action=collection">Bộ sưu tập</a>
            </div>
            <div class="col-6 col-lg-2">
                <div class="eyebrow small text-uppercase fw-bold text-white-50 mb-3">Hỗ trợ</div>
                <a class="link-light text-decoration-none d-block small mb-2" href="?action=my_orders">Tra cứu đơn hàng</a>
                <a class="link-light text-decoration-none d-block small mb-2" href="#" data-bs-toggle="modal" data-bs-target="#policyModal">Chính sách đổi trả</a>
                <a class="link-light text-decoration-none d-block small mb-2" href="#" data-bs-toggle="modal" data-bs-target="#contactModal">Liên hệ</a>
            </div>
            <div class="col-lg-4">
                <div class="eyebrow small text-uppercase fw-bold text-white-50 mb-3">Đăng ký nhận tin ưu đãi</div>
                <p class="small text-white-50 mb-3">Nhập email để nhận thông báo sản phẩm mới và mã giảm giá dành riêng cho khách hàng.</p>
                <form action="?action=subscribe" method="post" id="newsletter-form" class="d-flex gap-2">
                    <input type="hidden" name="redirect_url" value="<?= view_escape($currentRequestUri) ?>">
                    <label class="visually-hidden" for="newsletter-email">Email nhận tin ưu đãi</label>
                    <input class="form-control" id="newsletter-email" type="email" name="email" placeholder="Nhập email nhận ưu đãi..." required>
                    <button class="btn btn-danger brand-red-button text-nowrap px-3" type="submit">Đăng ký</button>
                </form>
                <div id="newsletter-feedback" class="mt-2 small" aria-live="polite">
                    <?php if (!empty($newsletterFeedback)): ?>
                    <div class="alert alert-<?= view_escape($newsletterFeedback['type'] ?? 'success') ?> py-2 px-3 mb-0 small">
                        <?= view_escape($newsletterFeedback['message'] ?? '') ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="border-top border-light border-opacity-25 pt-3 d-flex flex-column flex-md-row justify-content-between small text-white-50">
            <span>© <?= date('Y') ?> FASHIONSHOP. Fashion accessories &amp; footwear.</span>
            <span>Thanh toán an toàn · Giao hàng toàn quốc</span>
        </div>
    </div>
</footer>

<div class="modal fade" id="policyModal" tabindex="-1" aria-labelledby="policyModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="policyModalTitle">Chính sách đổi trả</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body small text-secondary">
                <ul class="mb-0 ps-3">
                    <li class="mb-2">Hỗ trợ đổi size / đổi mẫu trong vòng <strong>7 ngày</strong> kể từ ngày nhận hàng.</li>
                    <li class="mb-2">Sản phẩm còn nguyên tem mác, chưa qua sử dụng và còn đầy đủ hộp/phụ kiện đi kèm.</li>
                    <li>Miễn phí đổi hàng nếu lỗi từ nhà sản xuất hoặc giao nhầm mẫu.</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger brand-red-button btn-sm" data-bs-dismiss="modal">Đã hiểu</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="contactModalTitle">Liên hệ FASHIONSHOP</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body small text-secondary">
                <p class="mb-2"><i class="bi bi-geo-alt me-2 text-danger"></i><strong>Địa chỉ:</strong> TP. Cao Lãnh, Đồng Tháp</p>
                <p class="mb-2"><i class="bi bi-telephone me-2 text-danger"></i><strong>Hotline:</strong> 0901 234 567 (8:00 – 21:00)</p>
                <p class="mb-0"><i class="bi bi-envelope me-2 text-danger"></i><strong>Email:</strong> support@fashionstore.com</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger brand-red-button btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
