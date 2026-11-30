<?php
/**
 * Lớp điều khiển Khách hàng (HomeController)
 * Thành viên phụ trách: Phương Quỳnh
 */
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/VariantModel.php';

class HomeController
{
    // 1. Trang chủ: lấy sản phẩm mới nhất
    public function home(): void
    {
        $productModel = new ProductModel();
        $featuredProducts = $productModel->getFeaturedProducts(8);

        include __DIR__ . '/../views/client/home.php';
    }

    // 2. Danh mục sản phẩm: lọc theo category, sub_category, keyword (hoặc q) và sắp xếp sort
    public function collection(): void
    {
        $cat     = $_GET['category'] ?? $_GET['cat'] ?? null;
        $sub     = $_GET['sub_category'] ?? $_GET['sub'] ?? null;
        $keyword = $_GET['keyword'] ?? $_GET['q'] ?? null;
        $sort    = $_GET['sort'] ?? null;

        $productModel = new ProductModel();
        $products = $productModel->filterProducts($cat, $sub, $keyword, $sort);

        include __DIR__ . '/../views/client/collection.php';
    }

    // 3. Chi tiết 1 sản phẩm
    public function detail(): void
    {
        $id = (int)($_GET['id'] ?? 0);

        $productModel = new ProductModel();
        $variantModel = new VariantModel();

        $product = $productModel->getById($id);
        $variants = $variantModel->getVariantsByProductId($id);

        include __DIR__ . '/../views/client/product_detail.php';
    }
}
