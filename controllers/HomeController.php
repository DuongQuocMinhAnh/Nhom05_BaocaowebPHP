<?php
/**
 * Lớp điều khiển Khách hàng (HomeController)
 * Thành viên phụ trách: Phương Quỳnh
 */
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/VariantModel.php';

class HomeController
{
    private ProductModel $productModel;
    private VariantModel $variantModel;

    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->variantModel = new VariantModel();
    }

    // --- Getter & Setter ---
    public function getProductModel(): ProductModel
    {
        return $this->productModel;
    }

    public function setProductModel(ProductModel $productModel): self
    {
        $this->productModel = $productModel;
        return $this;
    }

    public function getVariantModel(): VariantModel
    {
        return $this->variantModel;
    }

    public function setVariantModel(VariantModel $variantModel): self
    {
        $this->variantModel = $variantModel;
        return $this;
    }

    // 1. Trang chủ: lấy sản phẩm mới nhất
    public function home(): void
    {
        $featuredProducts = $this->productModel->getFeaturedProducts(8);

        include __DIR__ . '/../views/client/home.php';
    }

    // 2. Danh mục sản phẩm: lọc theo category, sub_category, từ khóa, khoảng giá và sắp xếp
    public function collection(): void
    {
        $cat         = trim((string)($_GET['category'] ?? $_GET['cat'] ?? ''));
        $sub         = trim((string)($_GET['sub_category'] ?? $_GET['sub'] ?? ''));
        $keyword     = trim((string)($_GET['keyword'] ?? $_GET['q'] ?? ''));
        $sort        = trim((string)($_GET['sort'] ?? 'newest'));
        $priceMinRaw = trim((string)($_GET['price_min'] ?? ''));
        $priceMaxRaw = trim((string)($_GET['price_max'] ?? ''));

        $priceMin = ($priceMinRaw !== '' && is_numeric($priceMinRaw)) ? max(0.0, (float)$priceMinRaw) : null;
        $priceMax = ($priceMaxRaw !== '' && is_numeric($priceMaxRaw)) ? max(0.0, (float)$priceMaxRaw) : null;

        // Nếu người dùng nhập giá tối thiểu lớn hơn giá tối đa thì tự hoán đổi hợp lý
        if ($priceMin !== null && $priceMax !== null && $priceMin > $priceMax) {
            [$priceMin, $priceMax] = [$priceMax, $priceMin];
        }

        $catalogMap = $this->productModel->getCatalogMap();
        $categoryOptions = array_keys($catalogMap);

        // Nếu đã chọn danh mục cha, chỉ hiển thị phân loại thuộc danh mục đó; nếu không thì gom tất cả
        if ($cat !== '' && isset($catalogMap[$cat])) {
            $subcategoryOptions = $catalogMap[$cat];
            if ($sub !== '' && !in_array($sub, $subcategoryOptions, true)) {
                $sub = '';
            }
        } else {
            $subcategoryOptions = [];
            foreach ($catalogMap as $subs) {
                foreach ($subs as $subItem) {
                    if (!in_array($subItem, $subcategoryOptions, true)) {
                        $subcategoryOptions[] = $subItem;
                    }
                }
            }
        }

        $products = $this->productModel->filterProducts(
            $cat !== '' ? $cat : null,
            $sub !== '' ? $sub : null,
            $keyword !== '' ? $keyword : null,
            $sort !== '' ? $sort : 'newest',
            $priceMin,
            $priceMax
        );

        $filters = [
            'q'            => $keyword,
            'category'     => $cat,
            'sub_category' => $sub,
            'price_min'    => $priceMin !== null ? (string)(int)$priceMin : '',
            'price_max'    => $priceMax !== null ? (string)(int)$priceMax : '',
            'sort'         => in_array($sort, ['newest', 'price_asc', 'price_desc', 'popular'], true) ? $sort : 'newest',
        ];

        // Tạo tiêu đề động dễ hiểu theo bộ lọc hiện tại
        if ($sub !== '') {
            $collectionTitle = mb_strtoupper($sub);
        } elseif ($cat !== '') {
            $collectionTitle = mb_strtoupper($cat);
        } elseif ($keyword !== '') {
            $collectionTitle = 'TÌM KIẾM: "' . $keyword . '"';
        } else {
            $collectionTitle = 'BỘ SƯU TẬP';
        }

        $totalProducts = count($products);

        include __DIR__ . '/../views/client/collection.php';
    }

    // 3. Chi tiết 1 sản phẩm
    public function detail(): void
    {
        $id = (int)($_GET['id'] ?? 0);

        $product = $this->productModel->getById($id) ?: [];
        $variants = $this->variantModel->getVariantsByProductId($id);

        include __DIR__ . '/../views/client/product_detail.php';
    }

    // 4. Đăng ký nhận tin khuyến mãi qua email ở footer (không đẩy về trang chủ)
    public function subscribe(): void
    {
        $isAjax = (
            (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        );

        $email = trim((string)($_POST['email'] ?? ''));
        $response = [
            'ok'      => false,
            'type'    => 'danger',
            'message' => 'Vui lòng nhập địa chỉ email hợp lệ.',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $subscribed = $_SESSION['newsletter_emails'] ?? [];
            $normalized = strtolower($email);

            if (in_array($normalized, $subscribed, true)) {
                $response = [
                    'ok'      => true,
                    'type'    => 'warning',
                    'message' => 'Email ' . $email . ' đã được đăng ký nhận tin khuyến mãi trước đó.',
                ];
            } else {
                $subscribed[] = $normalized;
                $_SESSION['newsletter_emails'] = $subscribed;
                $response = [
                    'ok'      => true,
                    'type'    => 'success',
                    'message' => 'Đăng ký thành công! Ưu đãi mới nhất sẽ được gửi tới ' . $email . '.',
                ];
            }
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }

        $_SESSION['newsletter_feedback'] = $response;
        $redirect = $_POST['redirect_url'] ?? ($_SERVER['HTTP_REFERER'] ?? (BASE_URL . '?action=home'));
        // Chỉ chuyển hướng về các đường dẫn nội bộ trong website
        if (!str_starts_with($redirect, BASE_URL) && !str_starts_with($redirect, '?') && !str_starts_with($redirect, '/')) {
            $redirect = BASE_URL . '?action=home';
        }
        $redirect = strtok($redirect, '#') . '#site-footer';
        header('Location: ' . $redirect);
        exit;
    }
}
