<?php
$pageTitle = 'Quản lý đơn hàng — FASHIONSHOP';
$activeAdmin = 'orders';
include __DIR__ . '/../layouts/headadmin.php';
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
$hasOrderFilters = !empty($filters['status']) || !empty($filters['payment_status']) || !empty($filters['date_from']) || !empty($filters['date_to']);
?>
<div class="mb-4">
    <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text">Đơn hàng &amp; giao nhận</div>
    <h1 class="h2 fw-bold mb-1">Quản lý đơn hàng</h1>
    <p class="text-secondary mb-0">Duyệt đơn hàng, theo dõi thanh toán và cập nhật trạng thái giao hàng.</p>
</div>

<?php render_flash_alert($flashMessage ?? null, $flashType ?? 'success'); ?>

<section class="card shadow-sm border-0 admin-card rounded-4 p-3 p-lg-4">
    <form action="" method="get" class="row g-2 mb-4">
        <input type="hidden" name="action" value="admin_orders">
        <div class="col-md-3">
            <label for="order-status" class="visually-hidden">Trạng thái giao hàng</label>
            <select class="form-select" id="order-status" name="status">
                <option value="">Tất cả trạng thái giao</option>
                <?php foreach ($statusLabels as $value => $label): ?>
                <option value="<?= view_escape($value) ?>" <?= (($filters['status'] ?? '') === $value) ? 'selected' : '' ?>>
                    <?= view_escape($label) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label for="order-payment-status" class="visually-hidden">Trạng thái thanh toán</label>
            <select class="form-select" id="order-payment-status" name="payment_status">
                <option value="">Tất cả thanh toán</option>
                <?php foreach ($paymentStatusLabels as $value => $label): ?>
                <option value="<?= view_escape($value) ?>" <?= (($filters['payment_status'] ?? '') === $value) ? 'selected' : '' ?>>
                    <?= view_escape($label) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="order-from" class="visually-hidden">Từ ngày</label>
            <input class="form-control" id="order-from" type="date" name="date_from" value="<?= view_escape($filters['date_from'] ?? '') ?>" title="Từ ngày">
        </div>
        <div class="col-md-2">
            <label for="order-to" class="visually-hidden">Đến ngày</label>
            <input class="form-control" id="order-to" type="date" name="date_to" value="<?= view_escape($filters['date_to'] ?? '') ?>" title="Đến ngày">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-danger brand-outline-button btn-outline-wine w-100 text-nowrap" type="submit">
                <i class="bi bi-funnel me-1" aria-hidden="true"></i>Lọc
            </button>
            <?php if ($hasOrderFilters): ?>
            <a class="btn btn-outline-secondary text-nowrap" href="?action=admin_orders" title="Xóa bộ lọc">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </a>
            <?php endif; ?>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Mã đơn</th>
                    <th scope="col">Khách hàng</th>
                    <th scope="col">Ngày đặt</th>
                    <th scope="col">Tổng tiền</th>
                    <th scope="col">Thanh toán</th>
                    <th scope="col">Giao hàng</th>
                    <th scope="col">Cập nhật nhanh</th>
                    <th scope="col" class="text-end">Chi tiết</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($orders ?? []) as $order): ?>
                <tr>
                    <td class="fw-bold">#<?= (int)$order['id'] ?></td>
                    <td>
                        <div class="fw-semibold"><?= view_escape($order['customer_name']) ?></div>
                        <div class="small text-secondary"><?= view_escape($order['phone']) ?></div>
                    </td>
                    <td class="text-nowrap small text-secondary"><?= view_escape($order['created_at']) ?></td>
                    <td class="fw-semibold text-nowrap text-danger brand-red-text"><?= number_format((float)$order['total_amount'], 0, ',', '.') ?>₫</td>
                    <td>
                        <span class="badge rounded-pill <?= ($order['payment_status'] ?? '') === 'Đã thanh toán' ? 'text-bg-success' : 'text-bg-warning' ?>">
                            <?= view_escape($paymentStatusLabels[$order['payment_status'] ?? ''] ?? ($order['payment_status'] ?? 'Chưa thanh toán')) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge rounded-pill <?= order_status_badge_class((string)($order['status'] ?? '')) ?>">
                            <?= view_escape($statusLabels[$order['status'] ?? ''] ?? $order['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        $currentOrderStatus = (string)($order['status'] ?? 'Chờ duyệt');
                        $currentPaymentStatus = (string)($order['payment_status'] ?? 'Chưa thanh toán');
                        $allowedStatusesForRow = OrderModel::getAllowedNextStatuses($currentOrderStatus);
                        $allowedPaymentsForRow = OrderModel::getAllowedNextPaymentStatuses($currentPaymentStatus, $currentOrderStatus);
                        $isRowLocked = (count($allowedStatusesForRow) <= 1 && count($allowedPaymentsForRow) <= 1);
                        ?>
                        <form action="?action=admin_order_detail" method="post" class="d-flex flex-wrap flex-xxl-nowrap gap-1">
                            <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
                            <input type="hidden" name="redirect" value="orders">
                            <label class="visually-hidden" for="status-<?= (int)$order['id'] ?>">Trạng thái giao hàng đơn #<?= (int)$order['id'] ?></label>
                            <select class="form-select form-select-sm" id="status-<?= (int)$order['id'] ?>" name="status" <?= count($allowedStatusesForRow) <= 1 ? 'disabled' : '' ?>>
                                <?php foreach ($statusLabels as $value => $label): ?>
                                <option value="<?= view_escape($value) ?>" <?= ($currentOrderStatus === $value) ? 'selected' : '' ?> <?= !in_array($value, $allowedStatusesForRow, true) ? 'disabled' : '' ?>>
                                    <?= view_escape($label) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($allowedStatusesForRow) <= 1): ?>
                            <input type="hidden" name="status" value="<?= view_escape($currentOrderStatus) ?>">
                            <?php endif; ?>
                            <label class="visually-hidden" for="payment-status-<?= (int)$order['id'] ?>">Trạng thái thanh toán đơn #<?= (int)$order['id'] ?></label>
                            <select class="form-select form-select-sm" id="payment-status-<?= (int)$order['id'] ?>" name="payment_status" <?= count($allowedPaymentsForRow) <= 1 ? 'disabled' : '' ?>>
                                <?php foreach ($paymentStatusLabels as $value => $label): ?>
                                <option value="<?= view_escape($value) ?>" <?= ($currentPaymentStatus === $value) ? 'selected' : '' ?> <?= !in_array($value, $allowedPaymentsForRow, true) ? 'disabled' : '' ?>>
                                    <?= view_escape($label) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($allowedPaymentsForRow) <= 1): ?>
                            <input type="hidden" name="payment_status" value="<?= view_escape($currentPaymentStatus) ?>">
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-secondary text-nowrap" type="submit" <?= $isRowLocked ? 'disabled' : '' ?>>Lưu</button>
                        </form>
                    </td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-danger brand-outline-button text-nowrap" href="?action=admin_order_detail&id=<?= (int)$order['id'] ?>">
                            <i class="bi bi-eye me-1" aria-hidden="true"></i>Xem
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">Chưa có đơn hàng phù hợp.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../layouts/footeradmin.php'; ?>
