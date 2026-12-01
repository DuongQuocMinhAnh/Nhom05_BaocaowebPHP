<?php
$pageTitle = 'Tổng quan quản trị — FASHIONSHOP';
$activeAdmin = 'dashboard';
include __DIR__ . '/../layouts/headadmin.php';
$statusBadgeClass = [
    'Chờ duyệt' => 'text-bg-warning',
    'Đang giao' => 'text-bg-info',
    'Đã giao'   => 'text-bg-success',
    'Đã hủy'    => 'text-bg-secondary',
];
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
    <div>
        <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text">Không gian quản trị</div>
        <h1 class="h2 fw-bold mb-1">Tổng quan hoạt động</h1>
        <p class="text-secondary mb-0">Theo dõi doanh thu, đơn hàng và tình hình kinh doanh của cửa hàng.</p>
    </div>
    <form action="" method="get" class="d-flex align-items-center gap-2 flex-nowrap">
        <input type="hidden" name="action" value="admin_dashboard">
        <label for="report-month" class="visually-hidden">Tháng thống kê</label>
        <input id="report-month" class="form-control" type="month" name="month" value="<?= view_escape($selectedMonth ?? date('Y-m')) ?>">
        <button class="btn btn-danger brand-red-button btn-wine text-nowrap px-3" type="submit">
            <i class="bi bi-bar-chart-line me-1" aria-hidden="true"></i>Xem báo cáo
        </button>
    </form>
</div>

<?php if (!empty($flashMessage)): ?>
<div class="alert alert-success alert-dismissible fade show" role="status">
    <i class="bi bi-check-circle me-2" aria-hidden="true"></i><?= view_escape($flashMessage) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
</div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach (($stats ?? []) as $stat): ?>
    <?php $tone = $stat['tone'] ?? 'danger'; ?>
    <div class="col-sm-6 col-xl-3">
        <div class="card shadow-sm border-0 admin-card rounded-4 p-3 p-lg-4 h-100">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <span class="small fw-semibold text-secondary"><?= view_escape($stat['label'] ?? '') ?></span>
                <span class="admin-kpi-icon rounded-3 bg-<?= view_escape($tone) ?> bg-opacity-10 text-<?= view_escape($tone) ?>">
                    <i class="bi <?= view_escape($stat['icon'] ?? 'bi-graph-up') ?>" aria-hidden="true"></i>
                </span>
            </div>
            <div class="h3 fw-bold mt-3 mb-1"><?= view_escape($stat['value'] ?? '0') ?></div>
            <?php if (!empty($stat['sub'])): ?>
            <div class="small text-secondary"><?= view_escape($stat['sub']) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <section class="card shadow-sm border-0 admin-card rounded-4 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Doanh thu theo tháng</h2>
                    <p class="small text-secondary mb-0">Tổng hợp doanh thu các đơn đã giao trong năm <?= view_escape($selectedYear ?? date('Y')) ?></p>
                </div>
                <span class="badge rounded-pill text-bg-danger bg-opacity-10 text-danger px-3 py-2">
                    Năm <?= view_escape($selectedYear ?? date('Y')) ?>
                </span>
            </div>
            <div class="admin-chart-box">
                <canvas id="revenueChart" aria-label="Biểu đồ doanh thu theo tháng" role="img"></canvas>
            </div>
            <script type="application/json" id="revenue-chart-data">
                <?= json_encode($revenueChart ?? ['labels' => ['T1', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'T8', 'T9', 'T10', 'T11', 'T12'], 'values' => array_fill(0, 12, 0)], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
            </script>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="card shadow-sm border-0 admin-card rounded-4 p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Đơn hàng gần đây</h2>
                <a href="?action=admin_orders" class="small text-danger brand-red-text text-decoration-none fw-semibold">
                    Xem tất cả <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
            <?php if (!empty($recentOrders)): ?>
            <div class="list-group list-group-flush">
                <?php foreach ($recentOrders as $order): ?>
                <a href="?action=admin_order_detail&id=<?= (int)$order['id'] ?>" class="list-group-item list-group-item-action px-0 py-3 d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">#<?= (int)$order['id'] ?> · <?= view_escape($order['customer_name']) ?></div>
                        <div class="small text-secondary mt-1">
                            <span class="badge rounded-pill <?= $statusBadgeClass[$order['status'] ?? ''] ?? 'text-bg-secondary' ?> me-1">
                                <?= view_escape($order['status'] ?? '') ?>
                            </span>
                            <span><?= view_escape($order['created_at']) ?></span>
                        </div>
                    </div>
                    <span class="small fw-bold text-danger brand-red-text text-nowrap">
                        <?= number_format((float)$order['total_amount'], 0, ',', '.') ?>₫
                    </span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-secondary small border-top">
                <i class="bi bi-inbox fs-2 d-block mb-2 text-muted" aria-hidden="true"></i>
                Chưa có đơn hàng nào.
            </div>
            <?php endif; ?>
        </section>
    </div>
</div>
<?php include __DIR__ . '/../layouts/footeradmin.php'; ?>
