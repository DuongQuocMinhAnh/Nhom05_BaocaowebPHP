<?php
$pageTitle = 'Bộ sưu tập — FASHIONSHOP';
$activePage = 'collection';
include __DIR__ . '/../layouts/header.php';
$filters = $filters ?? [];
$catalogMap = $catalogMap ?? [
    'Giày'        => ['Giày tây', 'Giày thể thao', 'Giày nữ'],
    'Dép'         => ['Dép quai ngang', 'Dép sandal'],
    'Sticker'     => ['Sticker hoạt hình', 'Sticker meme'],
    'Nón'         => ['Nón lưỡi trai', 'Nón bucket'],
    'Ví/Túi xách' => ['Ví nam', 'Túi đeo chéo'],
];
$currentQ = $filters['q'] ?? ($_GET['q'] ?? '');
$currentCategory = $filters['category'] ?? ($_GET['category'] ?? '');
$currentSubCategory = $filters['sub_category'] ?? ($_GET['sub_category'] ?? '');
$currentPriceMin = $filters['price_min'] ?? ($_GET['price_min'] ?? '');
$currentPriceMax = $filters['price_max'] ?? ($_GET['price_max'] ?? '');
$currentSort = $filters['sort'] ?? ($_GET['sort'] ?? 'newest');
$hasActiveFilters = ($currentQ !== '' || $currentCategory !== '' || $currentSubCategory !== '' || $currentPriceMin !== '' || $currentPriceMax !== '' || $currentSort !== 'newest');
?>
<main>
    <section class="section-space py-4 py-lg-5 bg-white border-bottom">
        <div class="container">
            <div class="eyebrow small text-uppercase fw-bold text-danger brand-red-text mb-2">Khám phá Fashion Shop</div>
            <h1 class="display-5 mb-2">
                <?= view_escape($collectionTitle ?? 'BỘ SƯU TẬP') ?>
            </h1>
            <p class="text-secondary text-muted-soft mb-0">Những thiết kế hoàn thiện phong cách của bạn.</p>
        </div>
    </section>
    <section class="section-space py-4 py-lg-5">
        <div class="container">
            <div class="row g-4">
                <aside class="col-lg-3">
                    <form action="" method="get" id="collection-filter-form" class="card shadow-sm border-0 admin-card rounded-4 p-3 p-lg-4 sticky-lg-top" style="top: 90px;" data-catalog-map="<?= view_escape(json_encode($catalogMap, JSON_UNESCAPED_UNICODE)) ?>">
                        <input type="hidden" name="action" value="collection">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h6 mb-0 fw-bold text-uppercase"><i class="bi bi-funnel me-2 text-danger" aria-hidden="true"></i>Lọc sản phẩm</h2>
                            <?php if ($hasActiveFilters): ?>
                            <a class="small text-danger text-decoration-none" href="?action=collection">Đặt lại</a>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="filter-q" class="form-label small fw-semibold">Từ khóa</label>
                            <input id="filter-q" class="form-control" type="search" name="q" value="<?= view_escape($currentQ) ?>" placeholder="Nhập tên sản phẩm...">
                        </div>
                        <div class="mb-3">
                            <label for="filter-category" class="form-label small fw-semibold">Danh mục</label>
                            <select id="filter-category" class="form-select" name="category">
                                <option value="">Tất cả danh mục</option>
                                <?php foreach (($categoryOptions ?? array_keys($catalogMap)) as $option): ?>
                                <option value="<?= view_escape($option) ?>" <?= ($currentCategory === $option) ? 'selected' : '' ?>>
                                    <?= view_escape($option) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="filter-subcategory" class="form-label small fw-semibold">Phân loại</label>
                            <select id="filter-subcategory" class="form-select" name="sub_category" data-selected-sub="<?= view_escape($currentSubCategory) ?>">
                                <option value="">Tất cả phân loại</option>
                                <?php foreach (($subcategoryOptions ?? []) as $option): ?>
                                <option value="<?= view_escape($option) ?>" <?= ($currentSubCategory === $option) ? 'selected' : '' ?>>
                                    <?= view_escape($option) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="price-min" class="form-label small fw-semibold">Giá từ (₫)</label>
                                <input id="price-min" class="form-control" type="number" min="0" step="10000" name="price_min" value="<?= view_escape($currentPriceMin) ?>" placeholder="0">
                            </div>
                            <div class="col-6">
                                <label for="price-max" class="form-label small fw-semibold">Đến (₫)</label>
                                <input id="price-max" class="form-control" type="number" min="0" step="10000" name="price_max" value="<?= view_escape($currentPriceMax) ?>" placeholder="2.000.000">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="sort" class="form-label small fw-semibold">Sắp xếp</label>
                            <select id="sort" class="form-select" name="sort">
                                <option value="newest" <?= $currentSort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                                <option value="price_asc" <?= $currentSort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                                <option value="price_desc" <?= $currentSort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                                <option value="popular" <?= $currentSort === 'popular' ? 'selected' : '' ?>>Bán chạy</option>
                            </select>
                        </div>
                        <button class="btn btn-danger brand-red-button btn-wine w-100" type="submit">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Áp dụng bộ lọc
                        </button>
                        <?php if ($hasActiveFilters): ?>
                        <a class="btn btn-outline-secondary w-100 mt-2 btn-sm" href="?action=collection">Xóa bộ lọc</a>
                        <?php endif; ?>
                    </form>
                </aside>
                <div class="col-lg-9">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="small text-secondary text-muted-soft fw-semibold">
                                Tìm thấy <?= (int)($totalProducts ?? count($products ?? [])) ?> sản phẩm
                            </span>
                            <?php if ($currentCategory !== ''): ?>
                            <span class="badge rounded-pill text-bg-light border text-dark">Danh mục: <?= view_escape($currentCategory) ?></span>
                            <?php endif; ?>
                            <?php if ($currentSubCategory !== ''): ?>
                            <span class="badge rounded-pill text-bg-light border text-dark">Phân loại: <?= view_escape($currentSubCategory) ?></span>
                            <?php endif; ?>
                            <?php if ($currentPriceMin !== '' || $currentPriceMax !== ''): ?>
                            <span class="badge rounded-pill text-bg-light border text-dark">
                                Giá: <?= $currentPriceMin !== '' ? number_format((float)$currentPriceMin, 0, ',', '.') . '₫' : '0₫' ?> – <?= $currentPriceMax !== '' ? number_format((float)$currentPriceMax, 0, ',', '.') . '₫' : 'Không giới hạn' ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <form action="" method="get" class="d-flex gap-2 d-lg-none">
                            <input type="hidden" name="action" value="collection">
                            <?php if ($currentQ !== ''): ?>
                            <input type="hidden" name="q" value="<?= view_escape($currentQ) ?>">
                            <?php endif; ?>
                            <?php if ($currentCategory !== ''): ?>
                            <input type="hidden" name="category" value="<?= view_escape($currentCategory) ?>">
                            <?php endif; ?>
                            <?php if ($currentSubCategory !== ''): ?>
                            <input type="hidden" name="sub_category" value="<?= view_escape($currentSubCategory) ?>">
                            <?php endif; ?>
                            <?php if ($currentPriceMin !== ''): ?>
                            <input type="hidden" name="price_min" value="<?= view_escape($currentPriceMin) ?>">
                            <?php endif; ?>
                            <?php if ($currentPriceMax !== ''): ?>
                            <input type="hidden" name="price_max" value="<?= view_escape($currentPriceMax) ?>">
                            <?php endif; ?>
                            <label class="visually-hidden" for="mobile-sort">Sắp xếp</label>
                            <select id="mobile-sort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="newest" <?= $currentSort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                                <option value="price_asc" <?= $currentSort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
                                <option value="price_desc" <?= $currentSort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                                <option value="popular" <?= $currentSort === 'popular' ? 'selected' : '' ?>>Bán chạy</option>
                            </select>
                        </form>
                    </div>
                    <div class="row g-4">
                        <?php foreach (($products ?? []) as $product): ?>
                        <div class="col-6 col-md-4 col-xl-3">
                            <article class="product-card card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
                                <a class="text-decoration-none text-dark d-flex flex-column h-100" href="?action=detail&id=<?= (int)($product['id'] ?? 0) ?>">
                                    <div class="ratio ratio-1x1 bg-light overflow-hidden">
                                        <img class="card-img-top product-card-image object-fit-cover image-hover" data-image-hover src="<?= view_escape($product['image'] ?? '') ?>" alt="<?= view_escape($product['name'] ?? 'Sản phẩm') ?>" loading="lazy">
                                    </div>
                                    <div class="card-body d-flex flex-column">
                                        <div class="small text-secondary text-muted-soft">
                                            <?= view_escape($product['category'] ?? '') ?> · <?= view_escape($product['sub_category'] ?? '') ?>
                                        </div>
                                        <h3 class="h6 mt-2 mb-2">
                                            <?= view_escape($product['name'] ?? '') ?>
                                        </h3>
                                        <div class="fw-bold text-danger brand-red-text mt-auto">
                                            <?= number_format((float)($product['price'] ?? 0), 0, ',', '.') ?>₫
                                        </div>
                                    </div>
                                </a>
                            </article>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($products)): ?>
                        <div class="col-12">
                            <div class="text-center py-5 bg-white border rounded-4 shadow-sm">
                                <i class="bi bi-search fs-1 text-muted" aria-hidden="true"></i>
                                <h2 class="h5 mt-3">Chưa tìm thấy sản phẩm phù hợp</h2>
                                <p class="text-secondary text-muted-soft mb-3">Thử nới lỏng bộ lọc hoặc tìm kiếm với từ khóa khác.</p>
                                <a href="?action=collection" class="btn btn-outline-danger brand-outline-button btn-sm rounded-pill px-4">Xem tất cả sản phẩm</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($pagination)): ?>
                    <nav class="mt-5" aria-label="Phân trang">
                        <ul class="pagination justify-content-center">
                            <?php foreach ($pagination as $page): ?>
                            <li class="page-item <?= !empty($page['active']) ? 'active' : '' ?> <?= !empty($page['disabled']) ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= view_escape($page['url'] ?? '#') ?>">
                                    <?= view_escape($page['label']) ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
