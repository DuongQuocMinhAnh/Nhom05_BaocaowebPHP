<?php
$pageTitle = 'Đơn hàng của tôi — FASHIONSHOP';
$activePage = 'orders';
include __DIR__ . '/../layouts/header.php';
$statusLabels = [
    'Chờ duyệt' => 'Chờ duyệt',
    'Đang giao' => 'Đang giao',
    'Đã giao'   => 'Đã giao',
    'Đã hủy'    => 'Đã hủy',
];
$selectedOrderId = (int)($selectedOrderId ?? ($_GET['id'] ?? 0));
$selectedOrder = null;
foreach (($orders ?? []) as $o) {
    if ((int)$o['id'] === $selectedOrderId) {
        $selectedOrder = $o;
        break;
    }
}
?>
<main class="section-space py-5">
    <div class="container">
        <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text mb-2">Tài khoản của bạn</div>
        <h1 class="display-5 mb-4">ĐƠN HÀNG CỦA TÔI</h1>
        <?php if (!empty($flashMessage)): ?>
        <div class="alert alert-success" role="status">
            <i class="bi bi-check-circle me-2" aria-hidden="true"></i><?= view_escape($flashMessage) ?>
        </div>
        <?php endif; ?>

        <?php if ($selectedOrder): ?>
        <section class="card shadow-sm border-0 admin-card rounded-4 p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h2 class="h5 mb-0">Chi tiết đơn hàng #<?= (int)$selectedOrder['id'] ?></h2>
                        <span class="badge rounded-pill <?= order_status_badge_class((string)($selectedOrder['status'] ?? '')) ?>">
                            <?= view_escape($statusLabels[$selectedOrder['status'] ?? ''] ?? ($selectedOrder['status'] ?? '')) ?>
                        </span>
                    </div>
                    <div class="small text-secondary">Đặt lúc <?= view_escape($selectedOrder['created_at']) ?> · Thanh toán: <?= view_escape($selectedOrder['payment_method'] ?? 'COD') ?> (<?= view_escape($selectedOrder['payment_status'] ?? 'Chưa thanh toán') ?>)</div>
                </div>
                <a href="?action=my_orders" class="btn btn-sm btn-outline-secondary">Đóng chi tiết</a>
            </div>
            <div class="small text-secondary mb-3">
                <strong>Người nhận:</strong> <?= view_escape($selectedOrder['customer_name']) ?> · <?= view_escape($selectedOrder['phone']) ?> · <?= view_escape($selectedOrder['address']) ?>
            </div>
            <?php if (!empty($selectedOrder['note'])): ?>
            <div class="alert alert-light border small mb-3">
                <strong>Ghi chú cho cửa hàng:</strong> <?= nl2br(view_escape($selectedOrder['note'])) ?>
            </div>
            <?php endif; ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Sản phẩm</th>
                            <th scope="col">Phân loại</th>
                            <th scope="col">Đơn giá</th>
                            <th scope="col">SL</th>
                            <th scope="col" class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (($selectedOrder['items'] ?? []) as $item): ?>
                        <tr>
                            <td class="fw-semibold"><?= view_escape($item['product_name']) ?></td>
                            <td class="small text-secondary">Màu: <?= view_escape($item['color'] ?? '-') ?> · Size: <?= view_escape($item['size'] ?? '-') ?></td>
                            <td><?= number_format((float)$item['price'], 0, ',', '.') ?>₫</td>
                            <td><?= (int)$item['quantity'] ?></td>
                            <td class="text-end fw-semibold"><?= number_format((float)$item['price'] * (int)$item['quantity'], 0, ',', '.') ?>₫</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4" class="text-end">Tổng cộng</th>
                            <th class="text-end text-danger brand-red-text"><?= number_format((float)$selectedOrder['total_amount'], 0, ',', '.') ?>₫</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
        <?php endif; ?>

        <?php if (!empty($orders)): ?>
        <section class="card shadow-sm border-0 admin-card rounded-4 p-3 p-lg-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Mã đơn</th>
                            <th scope="col">Ngày đặt</th>
                            <th scope="col">Người nhận</th>
                            <th scope="col">Ghi chú</th>
                            <th scope="col">Tổng tiền</th>
                            <th scope="col">Thanh toán</th>
                            <th scope="col">Giao hàng</th>
                            <th scope="col" class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                        <tr class="<?= ((int)$order['id'] === $selectedOrderId) ? 'table-active' : '' ?>">
                            <td class="fw-bold">#<?= (int)$order['id'] ?></td>
                            <td class="text-nowrap small text-secondary text-muted-soft"><?= view_escape($order['created_at']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= view_escape($order['customer_name']) ?></div>
                                <div class="small text-secondary text-muted-soft"><?= view_escape($order['phone']) ?></div>
                            </td>
                            <td class="small text-secondary text-muted-soft"><?= !empty($order['note']) ? view_escape($order['note']) : '—' ?></td>
                            <td class="fw-bold text-danger brand-red-text text-nowrap"><?= number_format((float)$order['total_amount'], 0, ',', '.') ?>₫</td>
                            <td>
                                <span class="badge rounded-pill <?= ($order['payment_status'] ?? '') === 'Đã thanh toán' ? 'text-bg-success' : 'text-bg-warning' ?>">
                                    <?= view_escape($order['payment_status'] ?? 'Chưa thanh toán') ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= order_status_badge_class((string)($order['status'] ?? '')) ?>">
                                    <?= view_escape($statusLabels[$order['status'] ?? ''] ?? $order['status']) ?>
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-outline-danger brand-outline-button btn-outline-wine btn-sm" href="?action=my_orders&id=<?= (int)$order['id'] ?>">Xem chi tiết</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php else: ?>
        <div class="text-center py-5 bg-white border rounded-4 shadow-sm">
            <i class="bi bi-bag-x fs-1 text-muted" aria-hidden="true"></i>
            <h2 class="h4 mt-3">Bạn chưa có đơn hàng</h2>
            <p class="text-secondary small">Khám phá các bộ sưu tập mới nhất tại Fashion Shop.</p>
            <a href="?action=collection" class="btn btn-danger brand-red-button btn-wine mt-2 rounded-pill px-4">Bắt đầu mua sắm</a>
        </div>
        <?php endif; ?>
    </div>
</main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
