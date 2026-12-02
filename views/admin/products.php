<?php
$pageTitle = 'Quản lý sản phẩm — FASHIONSHOP';
$activeAdmin = 'products';
include __DIR__ . '/../layouts/headadmin.php';
$catalogMap = $catalogMap ?? [
    'Giày'        => ['Giày tây', 'Giày thể thao', 'Giày nữ'],
    'Dép'         => ['Dép quai ngang', 'Dép sandal'],
    'Sticker'     => ['Sticker hoạt hình', 'Sticker meme'],
    'Nón'         => ['Nón lưỡi trai', 'Nón bucket'],
    'Ví/Túi xách' => ['Ví nam', 'Túi đeo chéo'],
];
$allSubCategories = [];
foreach ($catalogMap as $subs) {
    foreach ($subs as $subItem) {
        if (!in_array($subItem, $allSubCategories, true)) {
            $allSubCategories[] = $subItem;
        }
    }
}
?>
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text">Danh mục &amp; sản phẩm</div>
        <h1 class="h2 fw-bold mb-1">Quản lý sản phẩm</h1>
        <p class="text-secondary mb-0">Thêm mới, chỉnh sửa thông tin và quản lý danh mục sản phẩm.</p>
    </div>
    <button class="btn btn-danger brand-red-button btn-wine text-nowrap" type="button" data-bs-toggle="collapse" data-bs-target="#productEditor" aria-expanded="<?= !empty($editingProduct) ? 'true' : 'false' ?>">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= !empty($editingProduct) ? 'Đang sửa sản phẩm' : 'Thêm sản phẩm' ?>
    </button>
</div>

<?php render_flash_alert($flashMessage ?? null, $flashType ?? 'success'); ?>

<div class="collapse <?= !empty($editingProduct) ? 'show' : '' ?> mb-4" id="productEditor">
    <section class="card shadow-sm border-0 admin-card rounded-4 p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">
                <?= !empty($editingProduct) ? 'Cập nhật sản phẩm #' . (int)$editingProduct['id'] : 'Thông tin sản phẩm mới' ?>
            </h2>
            <?php if (!empty($editingProduct)): ?>
            <a class="btn btn-sm btn-outline-secondary" href="?action=admin_products">Tạo mới thay vì sửa</a>
            <?php endif; ?>
        </div>
        <form action="?action=admin_products_save" method="post" enctype="multipart/form-data" id="product-form">
            <?= !empty($csrfToken) ? '<input type="hidden" name="csrf_token" value="'.view_escape($csrfToken).'">' : '' ?>
            <input type="hidden" name="id" value="<?= (int)($editingProduct['id'] ?? 0) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="product-name" class="form-label fw-semibold small">Tên sản phẩm *</label>
                    <input id="product-name" name="name" class="form-control" value="<?= view_escape($editingProduct['name'] ?? '') ?>" placeholder="Nhập tên sản phẩm..." required>
                </div>
                <div class="col-md-3">
                    <label for="category" class="form-label fw-semibold small">Danh mục *</label>
                    <select id="category" name="category" class="form-select" required>
                        <option value="">Chọn danh mục</option>
                        <?php foreach (($categoryOptions ?? array_keys($catalogMap)) as $option): ?>
                        <option value="<?= view_escape($option) ?>" <?= (($editingProduct['category'] ?? '') === $option) ? 'selected' : '' ?>>
                            <?= view_escape($option) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="sub_category" class="form-label fw-semibold small">Phân loại *</label>
                    <input id="sub_category" name="sub_category" list="sub-category-suggestions" class="form-control" value="<?= view_escape($editingProduct['sub_category'] ?? '') ?>" placeholder="Ví dụ: Giày tây" required>
                    <datalist id="sub-category-suggestions">
                        <?php foreach ($allSubCategories as $subOpt): ?>
                        <option value="<?= view_escape($subOpt) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-md-4">
                    <label for="price" class="form-label fw-semibold small">Giá bán (₫) *</label>
                    <input id="price" name="price" class="form-control" type="number" min="0" step="1000" value="<?= view_escape($editingProduct['price'] ?? '') ?>" required>
                </div>
                <div class="col-md-8">
                    <label for="image" class="form-label fw-semibold small">Ảnh sản phẩm</label>
                    <input id="image" name="image" class="form-control" type="file" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">Hỗ trợ JPG, PNG hoặc WebP (tối đa 2MB). Để trống nếu giữ nguyên ảnh hiện tại.</div>
                    <?php if (!empty($editingProduct['image'])): ?>
                    <div class="d-flex align-items-center gap-2 mt-2">
                        <img src="<?= view_escape($editingProduct['image']) ?>" alt="" width="44" height="44" class="rounded object-fit-cover border bg-light">
                        <span class="small text-secondary">Ảnh hiện tại</span>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label for="description" class="form-label fw-semibold small">Mô tả chất liệu &amp; phong cách</label>
                    <textarea id="description" name="description" class="form-control" rows="3"><?= view_escape($editingProduct['description'] ?? '') ?></textarea>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-danger brand-red-button btn-wine" type="submit">
                        <i class="bi bi-save me-1" aria-hidden="true"></i>Lưu sản phẩm
                    </button>
                    <a class="btn btn-outline-secondary" href="?action=admin_products">Hủy</a>
                </div>
            </div>
        </form>
    </section>
</div>

<section class="card shadow-sm border-0 admin-card rounded-4 p-3 p-lg-4">
    <form action="" method="get" class="row g-2 mb-4">
        <input type="hidden" name="action" value="admin_products">
        <div class="col-sm-6 col-lg-5">
            <label for="product-search" class="visually-hidden">Tìm sản phẩm</label>
            <input id="product-search" class="form-control" type="search" name="q" value="<?= view_escape($filters['q'] ?? '') ?>" placeholder="Tìm theo tên sản phẩm hoặc phân loại...">
        </div>
        <div class="col-sm-4 col-lg-3">
            <label for="product-category-filter" class="visually-hidden">Lọc danh mục</label>
            <select id="product-category-filter" name="category" class="form-select">
                <option value="">Tất cả danh mục</option>
                <?php foreach (($categoryOptions ?? array_keys($catalogMap)) as $option): ?>
                <option value="<?= view_escape($option) ?>" <?= (($filters['category'] ?? '') === $option) ? 'selected' : '' ?>>
                    <?= view_escape($option) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-2 col-lg-2">
            <button class="btn btn-outline-danger brand-outline-button btn-outline-wine w-100" type="submit">
                <i class="bi bi-funnel me-1" aria-hidden="true"></i>Lọc
            </button>
        </div>
        <?php if (!empty($filters['q']) || !empty($filters['category'])): ?>
        <div class="col-lg-2">
            <a class="btn btn-outline-secondary w-100" href="?action=admin_products">Xóa lọc</a>
        </div>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th scope="col">Sản phẩm</th>
                    <th scope="col">Danh mục</th>
                    <th scope="col">Giá bán</th>
                    <th scope="col">Biến thể</th>
                    <th scope="col">Ngày tạo</th>
                    <th scope="col" class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($products ?? []) as $product): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($product['image'])): ?>
                            <img src="<?= view_escape($product['image']) ?>" alt="" width="52" height="52" class="rounded-3 object-fit-cover bg-light border">
                            <?php else: ?>
                            <span class="product-thumb-fallback rounded-3 bg-light border text-secondary">
                                <i class="bi bi-image" aria-hidden="true"></i>
                            </span>
                            <?php endif; ?>
                            <div>
                                <div class="fw-semibold"><?= view_escape($product['name']) ?></div>
                                <div class="small text-secondary">#<?= (int)$product['id'] ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="badge text-bg-light border text-dark"><?= view_escape($product['category']) ?></span>
                        <div class="small text-secondary mt-1"><?= view_escape($product['sub_category'] ?? '') ?></div>
                    </td>
                    <td class="fw-semibold text-nowrap"><?= number_format((float)$product['price'], 0, ',', '.') ?>₫</td>
                    <td>
                        <a href="?action=admin_variants&product_id=<?= (int)$product['id'] ?>" class="badge rounded-pill text-bg-secondary text-decoration-none">
                            <?= (int)($product['variant_count'] ?? 0) ?> mẫu
                        </a>
                    </td>
                    <td class="text-nowrap small text-secondary"><?= view_escape($product['created_at'] ?? '') ?></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <a class="btn btn-sm btn-outline-secondary" href="?action=admin_products&edit=<?= (int)$product['id'] ?>" title="Chỉnh sửa sản phẩm" aria-label="Sửa <?= view_escape($product['name']) ?>">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                            </a>
                            <a class="btn btn-sm btn-outline-primary" href="?action=admin_variants&product_id=<?= (int)$product['id'] ?>" title="Quản lý biến thể & tồn kho" aria-label="Quản lý biến thể">
                                <i class="bi bi-layers" aria-hidden="true"></i>
                            </a>
                            <form action="?action=admin_products_delete" method="post" class="m-0" data-confirm="Bạn chắc chắn muốn xóa sản phẩm '<?= view_escape($product['name']) ?>'?">
                                <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger brand-outline-button" type="submit" title="Xóa sản phẩm" aria-label="Xóa <?= view_escape($product['name']) ?>">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted py-5">Chưa có sản phẩm phù hợp.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/../layouts/footeradmin.php'; ?>
