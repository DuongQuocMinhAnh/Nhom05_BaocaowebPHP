<?php

if (!function_exists('view_escape')) {
    function view_escape($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('order_status_badge_class')) {
    function order_status_badge_class(string $status): string
    {
        return match ($status) {
            'Đã giao'   => 'text-bg-success',
            'Đang giao' => 'text-bg-info',
            'Đã hủy'    => 'text-bg-secondary',
            default     => 'text-bg-warning',
        };
    }
}

if (!function_exists('render_flash_alert')) {
    function render_flash_alert(?string $message, string $type = 'success'): void
    {
        if (empty($message)) {
            return;
        }
        $allowedTypes = ['success', 'danger', 'warning', 'info'];
        $safeType = in_array($type, $allowedTypes, true) ? $type : 'success';
        $icon = match ($safeType) {
            'danger'  => 'bi-exclamation-triangle',
            'warning' => 'bi-exclamation-circle',
            'info'    => 'bi-info-circle',
            default   => 'bi-check-circle',
        };
        echo '<div class="alert alert-' . $safeType . ' alert-dismissible fade show" role="status">'
            . '<i class="bi ' . $icon . ' me-2" aria-hidden="true"></i>'
            . view_escape($message)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>'
            . '</div>';
    }
}

if (!function_exists('variant_color_hex')) {
    function variant_color_hex(string $colorName): string
    {
        $normalized = mb_strtolower(trim($colorName));
        return match (true) {
            str_contains($normalized, 'đen')   => '#171717',
            str_contains($normalized, 'trắng') => '#ffffff',
            str_contains($normalized, 'nâu')   => '#6d4c41',
            str_contains($normalized, 'kem'),
            str_contains($normalized, 'be')    => '#e8dcc8',
            str_contains($normalized, 'đỏ')    => '#d32f2f',
            str_contains($normalized, 'xanh dương'),
            str_contains($normalized, 'xanh lam') => '#1976d2',
            str_contains($normalized, 'xanh')  => '#2e7d32',
            str_contains($normalized, 'vàng')  => '#fbc02d',
            str_contains($normalized, 'hồng')  => '#ec407a',
            str_contains($normalized, 'xám')   => '#757575',
            default                            => '#adb5bd',
        };
    }
}
