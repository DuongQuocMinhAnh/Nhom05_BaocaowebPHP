<?php
$pageTitle = 'Chi tiết đơn hàng — FASHIONSHOP';
$activeAdmin = 'orders';
include __DIR__ . '/../layouts/headadmin.php';
$order = $order ?? [];
$statusLabels = [
    'Chờ duyệt' => 'Chờ duyệt',
    'Đang giao' => 'Đang giao',
    'Đã giao'   => 'Đã giao',
    'Đã hủy'    => 'Đã hủy',
];
$paymentStatusLabels = [
    'Chưa thanh toán' => 'Chưa thanh toán',
    'Đã thanh toán'   => 'Đã thanh toán',
];
?>
<a class="small text-secondary text-decoration-none d-inline-flex align-items-center gap-1" href="?action=admin_orders">
    <i class="bi bi-arrow-left" aria-hidden="true"></i>Quay lại danh sách đơn hàng
</a>

<?php if (empty($order)): ?>
<div class="alert alert-warning mt-3">Không tìm thấy đơn hàng yêu cầu.</div>
<?php else: ?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mt-3 mb-4 gap-2">
    <div>
        <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text">Thông tin đơn hàng</div>
        <h1 class="h2 fw-bold mb-1">Đơn hàng #<?= (int)($order['id'] ?? 0) ?></h1>
        <p class="text-secondary mb-0">Đặt lúc <?= view_escape($order['created_at'] ?? '') ?></p>
    </div>
    <span class="badge rounded-pill fs-6 px-3 py-2 <?= order_status_badge_class((string)($order['status'] ?? '')) ?>">
        <?= view_escape($statusLabels[$order['status'] ?? ''] ?? ($order['status'] ?? '')) ?>
    </span>
</div>

<?php render_flash_alert($flashMessage ?? null, $flashType ?? 'success'); ?>

<div class="row g-4">
    <div class="col-xl-8">
        <section class="card shadow-sm border-0 admin-card rounded-4 p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Sản phẩm đã đặt</h2>
                <span class="small text-secondary"><?= count($orderItems ?? []) ?> dòng hàng</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Sản phẩm &amp; biến thể</th>
                            <th scope="col">Đơn giá</th>
                            <th scope="col">SL</th>
                            <th scope="col" class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($orderItems ?? []) as $item): ?>
                        <tr>
                            <td class="fw-semibold">
                                <?= view_escape($item['product_name']) ?>
                                <div class="small text-secondary fw-normal">
                                    Màu: <?= view_escape($item['color']) ?> · Size: <?= view_escape($item['size']) ?> · <?= !empty($item['variant_id']) ? ('Mã biến thể #' . (int)$item['variant_id']) : 'Biến thể đã xóa' ?>
                                </div>
                            </td>
                            <td class="text-nowrap"><?= number_format((float)$item['price'], 0, ',', '.') ?>₫</td>
                            <td><?= (int)$item['quantity'] ?></td>
                            <td class="fw-semibold text-nowrap text-end"><?= number_format((float)$item['price'] * (int)$item['quantity'], 0, ',', '.') ?>₫</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Tổng thanh toán</th>
                            <th class="text-danger brand-red-text text-end fs-5"><?= number_format((float)($order['total_amount'] ?? 0), 0, ',', '.') ?>₫</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <section class="card shadow-sm border-0 admin-card rounded-4 p-4">
            <h2 class="h5 fw-bold mb-3">Cập nhật trạng thái</h2>
            <?php
            $currentOrderStatus = (string)($order['status'] ?? 'Chờ duyệt');
            $currentPaymentStatus = (string)($order['payment_status'] ?? 'Chưa thanh toán');
            $allowedStatuses = OrderModel::getAllowedNextStatuses($currentOrderStatus);
            $allowedPayments = OrderModel::getAllowedNextPaymentStatuses($currentPaymentStatus, $currentOrderStatus);
            $isOrderLocked = (count($allowedStatuses) <= 1 && count($allowedPayments) <= 1);
            ?>
            <form action="?action=admin_order_detail" method="post" class="row g-3 align-items-end">
                <input type="hidden" name="id" value="<?= (int)($order['id'] ?? 0) ?>">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold" for="order-detail-status">Trạng thái giao hàng</label>
                    <select class="form-select" id="order-detail-status" name="status" <?= count($allowedStatuses) <= 1 ? 'disabled' : '' ?>>
                        <?php foreach ($statusLabels as $value => $label): ?>
                        <option value="<?= view_escape($value) ?>" <?= ($currentOrderStatus === $value) ? 'selected' : '' ?> <?= !in_array($value, $allowedStatuses, true) ? 'disabled' : '' ?>>
                            <?= view_escape($label) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (count($allowedStatuses) <= 1): ?>
                    <input type="hidden" name="status" value="<?= view_escape($currentOrderStatus) ?>">
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold" for="order-detail-payment-status">Trạng thái thanh toán</label>
                    <select class="form-select" id="order-detail-payment-status" name="payment_status" <?= count($allowedPayments) <= 1 ? 'disabled' : '' ?>>
                        <?php foreach ($paymentStatusLabels as $value => $label): ?>
                        <option value="<?= view_escape($value) ?>" <?= ($currentPaymentStatus === $value) ? 'selected' : '' ?> <?= !in_array($value, $allowedPayments, true) ? 'disabled' : '' ?>>
                            <?= view_escape($label) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (count($allowedPayments) <= 1): ?>
                    <input type="hidden" name="payment_status" value="<?= view_escape($currentPaymentStatus) ?>">
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-danger brand-red-button btn-wine w-100 text-nowrap" type="submit" <?= $isOrderLocked ? 'disabled' : '' ?>>
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Lưu trạng thái
                    </button>
                </div>
                <div class="col-12">
                    <div class="form-text">
                        <?= $isOrderLocked
                            ? 'Đơn hàng đã ở trạng thái kết thúc, không thể thay đổi ngược lại.'
                            : 'Luồng xử lý một chiều: Chờ duyệt → Đang giao → Đã giao (hoặc Đã hủy để hoàn tồn kho).' ?>
                    </div>
                </div>
            </form>
        </section>
    </div>

    <div class="col-xl-4">
        <section class="card shadow-sm border-0 admin-card rounded-4 p-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Khách hàng</h2>
            <div class="mb-3">
                <div class="small text-secondary">Họ tên</div>
                <div class="fw-semibold"><?= view_escape($order['customer_name'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <div class="small text-secondary">Email</div>
                <a href="mailto:<?= view_escape($order['email'] ?? '') ?>"><?= view_escape($order['email'] ?? '') ?></a>
            </div>
            <div class="mb-3">
                <div class="small text-secondary">Điện thoại</div>
                <a href="tel:<?= view_escape($order['phone'] ?? '') ?>"><?= view_escape($order['phone'] ?? '') ?></a>
            </div>
            <div class="mb-3">
                <div class="small text-secondary">Địa chỉ giao hàng</div>
                <div><?= nl2br(view_escape($order['address'] ?? '')) ?></div>
            </div>
            <div>
                <div class="small text-secondary">Ghi chú của khách</div>
                <div><?= !empty($order['note']) ? nl2br(view_escape($order['note'])) : '<span class="text-muted">Không có ghi chú</span>' ?></div>
            </div>
        </section>

        <section class="card shadow-sm border-0 admin-card rounded-4 p-4">
            <h2 class="h5 fw-bold mb-3">Thanh toán</h2>
            <div class="d-flex justify-content-between">
                <span class="text-secondary">Phương thức</span>
                <span class="fw-semibold"><?= view_escape($order['payment_method'] ?? 'COD') ?></span>
            </div>
            <div class="d-flex justify-content-between mt-2">
                <span class="text-secondary">Trạng thái</span>
                <span class="badge rounded-pill <?= ($order['payment_status'] ?? '') === 'Đã thanh toán' ? 'text-bg-success' : 'text-bg-warning' ?>">
                    <?= view_escape($order['payment_status'] ?? 'Chưa thanh toán') ?>
                </span>
            </div>
        </section>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../layouts/footeradmin.php'; ?>
