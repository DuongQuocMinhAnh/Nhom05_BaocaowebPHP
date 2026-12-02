<?php
$product = (isset($product) && is_array($product)) ? $product : [];
$variants = (isset($variants) && is_array($variants)) ? $variants : [];
$pageTitle = (!empty($product['name']) ? $product['name'] : 'Không tìm thấy sản phẩm') . ' — FASHIONSHOP';
$activePage = 'collection';
$sessionUser = $_SESSION['user'] ?? null;
$isAdminUser = ($sessionUser !== null && ($sessionUser['role'] ?? '') === 'admin');
include __DIR__ . '/../layouts/header.php';
?>
<main class="py-4 py-lg-5">
    <div class="container">
        <?php if (empty($product)): ?>
        <div class="text-center py-5 bg-white border rounded-4 shadow-sm">
            <i class="bi bi-box-seam fs-1 text-muted" aria-hidden="true"></i>
            <h1 class="h4 mt-3">Không tìm thấy sản phẩm</h1>
            <p class="text-secondary text-muted-soft mb-4">Sản phẩm có thể đã bị xóa hoặc đường dẫn không hợp lệ.</p>
            <a href="?action=collection" class="btn btn-danger brand-red-button btn-wine rounded-pill px-4">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Quay lại bộ sưu tập
            </a>
        </div>
        <?php else: ?>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item">
                    <a href="?action=home" class="text-secondary text-muted-soft">Trang chủ</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="?action=collection&category=<?= rawurlencode($product['category'] ?? '') ?>" class="text-secondary text-muted-soft">
                    <?= view_escape($product['category'] ?? 'Sản phẩm') ?>
                    </a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">
                    <?= view_escape($product['name'] ?? '') ?>
                </li>
            </ol>
        </nav>
        <div class="row g-5 mt-1">
            <div class="col-lg-7">
                <div class="rounded-4 overflow-hidden bg-light border">
                    <?php if (!empty($product['image'])): ?>
                    <img class="w-100 object-fit-cover" src="<?= view_escape($product['image']) ?>" alt="<?= view_escape($product['name'] ?? 'Sản phẩm') ?>">
                    <?php else: ?>
                    <div class="ratio ratio-1x1 d-flex align-items-center justify-content-center text-secondary">
                        <i class="bi bi-image fs-1" aria-hidden="true"></i>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text mb-2">
                    <?= view_escape($product['category'] ?? 'Bộ sưu tập Fashion Shop') ?>
                    <?php if (!empty($product['sub_category'])): ?>
                    · <?= view_escape($product['sub_category']) ?>
                    <?php endif; ?>
                </div>
                <h1 class="display-5 mb-2">
                    <?= view_escape($product['name'] ?? 'Tên sản phẩm') ?>
                </h1>
                <div class="h3 text-danger brand-red-text mb-4">
                <?= number_format((float)($product['price'] ?? 0), 0, ',', '.') ?>₫</div>
                <p class="text-secondary text-muted-soft">
                    <?= nl2br(view_escape($product['description'] ?? 'Mô tả chất liệu và phong cách sản phẩm.')) ?>
                </p>
                <hr class="my-4">
                <?php if (empty($variants)): ?>
                <div class="alert alert-warning mb-0" role="status">
                    <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>Sản phẩm hiện chưa có phân loại size/màu để đặt mua.
                </div>
                <?php else: ?>
                <form action="?action=add_to_cart" method="post" id="product-variant-form" data-variant-form data-variants="<?= view_escape(json_encode($variants, JSON_UNESCAPED_UNICODE)) ?>">
                    <?= !empty($csrfToken) ? '<input type="hidden" name="csrf_token" value="'.view_escape($csrfToken).'">' : '' ?>
                    <input type="hidden" name="product_id" value="<?= (int)($product['id'] ?? 0) ?>">
                    <input type="hidden" name="variant_id" id="selected-variant-id" value="">
                    <div class="mb-4">
                        <div class="d-flex justify-content-between">
                            <label class="form-label">Màu sắc <span class="text-danger brand-red-text">*</span>
                            </label>
                            <span id="selected-color-label" class="small text-secondary text-muted-soft">Chọn màu</span>
                        </div>
                        <div id="variant-colors" class="variant-options d-flex flex-wrap gap-2" role="group" aria-label="Chọn màu sắc">
                            <?php $colors = array_unique(array_column($variants, 'color')); foreach ($colors as $color): ?>
                            <button class="variant-color-option btn btn-outline-secondary btn-sm d-inline-flex align-items-center" type="button" data-variant-color="<?= view_escape($color) ?>">
                                <span class="color-swatch-dot d-inline-block rounded-circle border me-2" style="background-color: <?= view_escape(variant_color_hex((string)$color)) ?>;"></span>
                                <span><?= view_escape($color) ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between">
                            <label class="form-label">Kích cỡ <span class="text-danger brand-red-text">*</span>
                            </label>
                            <button class="btn btn-link btn-sm p-0 text-secondary text-muted-soft" type="button" data-bs-toggle="modal" data-bs-target="#sizeGuide">Hướng dẫn chọn size</button>
                        </div>
                        <div id="variant-sizes" class="variant-options d-flex flex-wrap gap-2" role="group" aria-label="Chọn kích cỡ">
                            <?php $sizes = array_unique(array_column($variants, 'size')); foreach ($sizes as $size): ?>
                            <button class="variant-size-option btn btn-outline-secondary btn-sm px-3" type="button" data-variant-size="<?= view_escape($size) ?>" data-variant-size-choice="<?= view_escape($size) ?>">
                            <?= view_escape($size) ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <div id="variant-stock-message" class="small mt-2 text-secondary text-muted-soft" aria-live="polite">Vui lòng chọn màu và kích cỡ để kiểm tra tồn kho.</div>
                    </div>
                    <script type="application/json" id="product-variants-data">
                        <?= json_encode($variants, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE) ?>
                    </script>
                    <div class="row align-items-end g-3">
                        <div class="col-4">
                            <label for="quantity" class="form-label">Số lượng</label>
                            <input class="form-control" id="quantity" name="quantity" type="number" min="1" value="1" max="99" <?= $isAdminUser ? 'disabled' : 'required' ?>>
                        </div>
                        <div class="col-8">
                            <?php if ($isAdminUser): ?>
                            <button class="btn btn-secondary btn-lg w-100" type="button" disabled>
                                Tài khoản Admin không thể mua hàng
                            </button>
                            <?php else: ?>
                            <button class="btn btn-danger brand-red-button btn-wine btn-lg w-100" id="add-to-cart" type="submit" disabled>
                            <span class="me-2" aria-hidden="true">＋</span>Thêm vào giỏ hàng</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($isAdminUser): ?>
                    <div class="alert alert-warning small mt-3 mb-0" role="status">
                        <i class="bi bi-shield-exclamation me-1" aria-hidden="true"></i>Bạn đang đăng nhập bằng tài khoản Quản trị viên. Vui lòng sử dụng tài khoản khách hàng để mua sắm.
                    </div>
                    <?php elseif ($sessionUser === null): ?>
                    <div class="small text-secondary text-muted-soft mt-2">
                        Cần có tài khoản khách hàng để mua hàng. Chưa có tài khoản? <a href="?action=register" class="text-danger brand-red-text fw-semibold">Đăng ký ngay</a>
                    </div>
                    <?php endif; ?>
                    <div class="small text-danger brand-red-text mt-2" id="variant-error" aria-live="polite">
                    </div>
                </form>
                <?php endif; ?>
                <div class="d-flex gap-4 border-top mt-4 pt-4 small">
                    <span>
                    <span class="me-2" aria-hidden="true">🚚</span>Giao hàng toàn quốc</span>
                    <span>
                    <span class="me-2" aria-hidden="true">↻</span>Hỗ trợ đổi size</span>
                </div>
            </div>
        </div>
        <section class="py-5 mt-4 border-top">
            <div class="row">
                <div class="col-lg-8">
                    <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text mb-2">Chi tiết sản phẩm</div>
                    <h2 class="h3 mb-3">Chất liệu & phong cách</h2>
                    <p class="text-secondary text-muted-soft">
                        <?= nl2br(view_escape($product['description'] ?? 'Thông tin chi tiết đang được cập nhật.')) ?>
                    </p>
                </div>
            </div>
        </section>
        <?php endif; ?>
    </div>
</main>
<div class="modal fade" id="sizeGuide" tabindex="-1" aria-labelledby="sizeGuideTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="sizeGuideTitle">Hướng dẫn chọn kích cỡ</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng">
                </button>
            </div>
            <div class="modal-body">Chọn kích cỡ bạn thường mang. Nếu ở giữa hai cỡ, hãy liên hệ đội ngũ Fashion Shop để được tư vấn.</div>
            <div class="modal-footer">
                <button class="btn btn-danger brand-red-button btn-wine" data-bs-dismiss="modal">Đã hiểu</button>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
