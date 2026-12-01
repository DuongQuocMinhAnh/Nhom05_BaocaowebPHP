<?php
$pageTitle = 'Biến thể & tồn kho — FASHIONSHOP';
$activeAdmin = 'variants';
include __DIR__ . '/../layouts/headadmin.php';
$currentProductId = (int)($filters['product_id'] ?? ($_GET['product_id'] ?? 0));
$currentStock = $filters['stock'] ?? ($_GET['stock'] ?? '');
?>
<div class="mb-4">
    <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text">Size · Màu sắc · Tồn kho</div>
    <h1 class="h2 fw-bold mb-1">Biến thể &amp; tồn kho</h1>
    <p class="text-secondary mb-0">Theo dõi và cập nhật tồn kho riêng cho từng cặp kích cỡ và màu sắc.</p>
</div>

<?php if (!empty($flashMessage)): ?>
<div class="alert alert-success alert-dismissible fade show" role="status">
    <i class="bi bi-check-circle me-2" aria-hidden="true"></i><?= view_escape($flashMessage) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
</div>
<?php endif; ?>

<section class="card shadow-sm border-0 admin-card rounded-4 p-4 mb-4">
    <h2 class="h5 fw-bold mb-3">Thêm biến thể mới</h2>
    <form action="?action=admin_variants_save" method="post" id="variant-form">
        <?= !empty($csrfToken) ? '<input type="hidden" name="csrf_token" value="'.view_escape($csrfToken).'">' : '' ?>
        <input type="hidden" name="id" value="0">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label for="variant-product" class="form-label fw-semibold small">Sản phẩm *</label>
                <select class="form-select" id="variant-product" name="product_id" required>
                    <option value="">Chọn sản phẩm</option>
                    <?php foreach (($productOptions ?? []) as $option): ?>
                    <option value="<?= (int)$option['id'] ?>" <?= ($currentProductId === (int)$option['id']) ? 'selected' : '' ?>>
                        <?= view_escape($option['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label for="variant-size" class="form-label fw-semibold small">Size *</label>
                <input class="form-control" id="variant-size" name="size" placeholder="39 / M / Freesize" required>
            </div>
            <div class="col-md-2">
                <label for="variant-color" class="form-label fw-semibold small">Màu sắc *</label>
                <input class="form-control" id="variant-color" name="color" placeholder="Đen / Trắng" required>
            </div>
            <div class="col-md-2">
                <label for="variant-stock" class="form-label fw-semibold small">Tồn kho *</label>
                <input class="form-control" id="variant-stock" name="stock_quantity" type="number" min="0" value="10" required>
            </div>
            <div class="col-md-2">
                <button class="btn btn-danger brand-red-button btn-wine w-100 text-nowrap" type="submit">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Thêm
                </button>
            </div>
        </div>
    </form>
</section>

<section class="card shadow-sm border-0 admin-card rounded-4 p-3 p-lg-4">
    <form action="" method="get" class="row g-2 mb-4">
        <input type="hidden" name="action" value="admin_variants">
        <div class="col-md-5">
            <label for="variant-filter-product" class="visually-hidden">Sản phẩm</label>
            <select class="form-select" id="variant-filter-product" name="product_id">
                <option value="">Tất cả sản phẩm</option>
                <?php foreach (($productOptions ?? []) as $option): ?>
                <option value="<?= (int)$option['id'] ?>" <?= ($currentProductId === (int)$option['id']) ? 'selected' : '' ?>>
                    <?= view_escape($option['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label for="stock-filter" class="visually-hidden">Tình trạng tồn kho</label>
            <select id="stock-filter" class="form-select" name="stock">
                <option value="" <?= $currentStock === '' ? 'selected' : '' ?>>Tất cả tồn kho</option>
                <option value="low" <?= $currentStock === 'low' ? 'selected' : '' ?>>Sắp hết (&lt; 5)</option>
                <option value="out" <?= $currentStock === 'out' ? 'selected' : '' ?>>Hết hàng (= 0)</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-danger brand-outline-button btn-outline-wine w-100" type="submit">
                <i class="bi bi-funnel me-1" aria-hidden="true"></i>Lọc
            </button>
        </div>
        <?php if ($currentProductId > 0 || $currentStock !== ''): ?>
        <div class="col-md-2">
            <a class="btn btn-outline-secondary w-100" href="?action=admin_variants">Xóa lọc</a>
        </div>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Sản phẩm</th>
                    <th scope="col">Size</th>
                    <th scope="col">Màu sắc</th>
                    <th scope="col">Tình trạng</th>
                    <th scope="col" style="width: 190px;">Cập nhật tồn kho</th>
                    <th scope="col" class="text-end">Xóa</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($variants ?? []) as $variant): ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= view_escape($variant['product_name'] ?? ('Sản phẩm #' . (int)$variant['product_id'])) ?></div>
                        <div class="small text-secondary">ID biến thể: #<?= (int)$variant['id'] ?></div>
                    </td>
                    <td><span class="badge text-bg-light border text-dark"><?= view_escape($variant['size']) ?></span></td>
                    <td><?= view_escape($variant['color']) ?></td>
                    <td>
                        <span class="badge rounded-pill <?= (int)$variant['stock_quantity'] === 0 ? 'text-bg-danger' : ((int)$variant['stock_quantity'] < 5 ? 'text-bg-warning' : 'text-bg-success') ?>">
                            <?= (int)$variant['stock_quantity'] === 0 ? 'Hết hàng' : ((int)$variant['stock_quantity'] . ' sản phẩm') ?>
                        </span>
                    </td>
                    <td>
                        <form action="?action=admin_variants_update-stock" method="post" class="d-flex gap-2">
                            <input type="hidden" name="id" value="<?= (int)$variant['id'] ?>">
                            <input type="hidden" name="filter_product_id" value="<?= $currentProductId ?>">
                            <label class="visually-hidden" for="stock-<?= (int)$variant['id'] ?>">Số lượng tồn</label>
                            <input class="form-control form-control-sm" id="stock-<?= (int)$variant['id'] ?>" name="stock_quantity" type="number" min="0" value="<?= (int)$variant['stock_quantity'] ?>">
                            <button class="btn btn-sm btn-outline-secondary text-nowrap" type="submit">Lưu</button>
                        </form>
                    </td>
                    <td class="text-end">
                        <form action="?action=admin_variants_delete" method="post" class="m-0" data-confirm="Bạn chắc chắn muốn xóa biến thể này?">
                            <input type="hidden" name="id" value="<?= (int)$variant['id'] ?>">
                            <input type="hidden" name="filter_product_id" value="<?= $currentProductId ?>">
                            <button class="btn btn-sm btn-outline-danger brand-outline-button" type="submit" title="Xóa biến thể" aria-label="Xóa biến thể">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($variants)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">Chưa có biến thể phù hợp.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../layouts/footeradmin.php'; ?>
