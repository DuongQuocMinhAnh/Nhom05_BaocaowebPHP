/**
 * ĐỒ ÁN LẬP TRÌNH WEB PHP - NHÓM 05
 * Thành viên phụ trách JS: Hoàng Phúc
 * File: assets/js/main.js
 */

document.addEventListener('DOMContentLoaded', function () {

    // 1. Hiệu ứng thanh điều hướng khi cuộn trang
    const navBar = document.querySelector('.site-nav');
    if (navBar) {
        window.addEventListener('scroll', function () {
            if (window.scrollY > 40) {
                navBar.classList.add('scrolled');
            } else {
                navBar.classList.remove('scrolled');
            }
        });
    }

    // 2. Đồng bộ Danh mục -> Phân loại trong thanh lọc sản phẩm (views/client/collection.php)
    const filterForm = document.getElementById('collection-filter-form');
    if (filterForm) {
        const categorySelect = document.getElementById('filter-category');
        const subCategorySelect = document.getElementById('filter-subcategory');
        let catalogMap = {};

        try {
            catalogMap = JSON.parse(filterForm.getAttribute('data-catalog-map') || '{}');
        } catch (err) {
            catalogMap = {};
        }

        function updateSubCategoryOptions(selectedCategory, preferredSub) {
            if (!subCategorySelect) return;

            let options = [];
            if (selectedCategory && Array.isArray(catalogMap[selectedCategory])) {
                options = catalogMap[selectedCategory];
            } else {
                Object.values(catalogMap).forEach(function (list) {
                    if (Array.isArray(list)) {
                        list.forEach(function (item) {
                            if (options.indexOf(item) === -1) {
                                options.push(item);
                            }
                        });
                    }
                });
            }

            subCategorySelect.innerHTML = '';
            const defaultOpt = document.createElement('option');
            defaultOpt.value = '';
            defaultOpt.textContent = 'Tất cả phân loại';
            subCategorySelect.appendChild(defaultOpt);

            options.forEach(function (subName) {
                const opt = document.createElement('option');
                opt.value = subName;
                opt.textContent = subName;
                if (preferredSub && preferredSub === subName) {
                    opt.selected = true;
                }
                subCategorySelect.appendChild(opt);
            });
        }

        if (categorySelect && subCategorySelect) {
            const initialSub = subCategorySelect.getAttribute('data-selected-sub') || subCategorySelect.value;
            updateSubCategoryOptions(categorySelect.value, initialSub);

            categorySelect.addEventListener('change', function () {
                updateSubCategoryOptions(categorySelect.value, '');
            });
        }
    }

    // 3. Xử lý form đăng ký nhận tin khuyến mãi ở Footer bằng AJAX (không chuyển trang về Home)
    const newsletterForm = document.getElementById('newsletter-form');
    const newsletterFeedback = document.getElementById('newsletter-feedback');
    if (newsletterForm && newsletterFeedback) {
        newsletterForm.addEventListener('submit', function (event) {
            event.preventDefault();

            const submitBtn = newsletterForm.querySelector('button[type="submit"]');
            const emailInput = newsletterForm.querySelector('input[name="email"]');
            if (submitBtn) submitBtn.disabled = true;

            fetch(newsletterForm.getAttribute('action') || '?action=subscribe', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(newsletterForm)
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    const type = (data && data.type) ? data.type : 'success';
                    const message = (data && data.message) ? data.message : 'Đăng ký nhận tin thành công!';
                    newsletterFeedback.innerHTML = '';
                    const alertBox = document.createElement('div');
                    alertBox.className = 'alert alert-' + type + ' py-2 px-3 mb-0 small';
                    alertBox.textContent = message;
                    newsletterFeedback.appendChild(alertBox);

                    if (data && data.ok && emailInput) {
                        emailInput.value = '';
                    }
                })
                .catch(function () {
                    newsletterForm.submit();
                })
                .finally(function () {
                    if (submitBtn) submitBtn.disabled = false;
                });
        });
    }

    // 4. Xử lý chọn biến thể màu & size ở trang chi tiết sản phẩm
    const variantForm = document.getElementById('product-variant-form');
    if (variantForm) {
        let variantsList = [];
        const jsonTag = document.getElementById('product-variants-data');
        if (jsonTag) {
            try {
                variantsList = JSON.parse(jsonTag.textContent);
            } catch (err) {
                console.log('Lỗi đọc dữ liệu biến thể:', err);
            }
        }

        const colorButtons = document.querySelectorAll('.variant-color-option');
        const sizeButtons = document.querySelectorAll('.variant-size-option');
        const inputVariantId = document.getElementById('selected-variant-id');
        const stockMessage = document.getElementById('variant-stock-message');
        const btnAddToCart = document.getElementById('add-to-cart');
        const lblSelectedColor = document.getElementById('selected-color-label');
        const inputQuantity = document.getElementById('quantity');

        let currentColor = '';
        let currentSize = '';

        function checkStockAndVariants() {
            if (currentColor !== '') {
                sizeButtons.forEach(function (btnSize) {
                    const sizeValue = btnSize.getAttribute('data-variant-size') || btnSize.getAttribute('data-variant-size-choice');
                    const item = variantsList.find(function (v) {
                        return v.color === currentColor && v.size === sizeValue;
                    });

                    if (!item || parseInt(item.stock_quantity, 10) <= 0) {
                        btnSize.classList.add('disabled');
                        if (currentSize === sizeValue) {
                            currentSize = '';
                            btnSize.classList.remove('active');
                        }
                    } else {
                        btnSize.classList.remove('disabled');
                    }
                });
            }

            if (currentColor === '' || currentSize === '') {
                inputVariantId.value = '';
                btnAddToCart.disabled = true;
                if (stockMessage) {
                    stockMessage.className = 'small mt-2 text-muted';
                    stockMessage.innerText = currentColor !== ''
                        ? ('Đã chọn màu ' + currentColor + '. Vui lòng chọn kích cỡ.')
                        : 'Vui lòng chọn màu sắc và kích cỡ.';
                }
                return;
            }

            const foundVariant = variantsList.find(function (v) {
                return v.color === currentColor && v.size === currentSize;
            });

            if (foundVariant) {
                const stockQty = parseInt(foundVariant.stock_quantity, 10);
                if (stockQty > 0) {
                    inputVariantId.value = foundVariant.id;
                    btnAddToCart.disabled = false;
                    if (inputQuantity) {
                        inputQuantity.max = stockQty;
                    }
                    if (stockMessage) {
                        stockMessage.className = 'small mt-2 in-stock';
                        stockMessage.innerText = 'Còn ' + stockQty + ' sản phẩm trong kho.';
                    }
                } else {
                    inputVariantId.value = '';
                    btnAddToCart.disabled = true;
                    if (stockMessage) {
                        stockMessage.className = 'small mt-2 out-of-stock';
                        stockMessage.innerText = 'Mẫu này tạm thời hết hàng.';
                    }
                }
            } else {
                inputVariantId.value = '';
                btnAddToCart.disabled = true;
                if (stockMessage) {
                    stockMessage.className = 'small mt-2 out-of-stock';
                    stockMessage.innerText = 'Không có mẫu này.';
                }
            }
        }

        colorButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                colorButtons.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                currentColor = btn.getAttribute('data-variant-color');
                if (lblSelectedColor) {
                    lblSelectedColor.innerText = currentColor;
                }
                checkStockAndVariants();
            });
        });

        sizeButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.classList.contains('disabled')) {
                    return;
                }
                sizeButtons.forEach(function (b) { b.classList.remove('active'); });
                btn.classList.add('active');
                currentSize = btn.getAttribute('data-variant-size') || btn.getAttribute('data-variant-size-choice');
                checkStockAndVariants();
            });
        });

        if (colorButtons.length > 0) {
            colorButtons[0].click();
            const enabledSizes = Array.from(sizeButtons).filter(function (btn) {
                return !btn.classList.contains('disabled');
            });
            if (enabledSizes.length === 1) {
                enabledSizes[0].click();
            }
        }
    }

    // 5. Biểu đồ doanh thu Admin Dashboard (views/admin/dashboard.php)
    const canvasChart = document.getElementById('revenueChart');
    if (canvasChart && typeof Chart !== 'undefined') {
        let chartLabels = ['T1', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'T8', 'T9', 'T10', 'T11', 'T12'];
        let chartValues = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];

        const chartJson = document.getElementById('revenue-chart-data');
        if (chartJson) {
            try {
                const dataFromPhp = JSON.parse(chartJson.textContent);
                if (Array.isArray(dataFromPhp.labels) && Array.isArray(dataFromPhp.values)) {
                    chartLabels = dataFromPhp.labels;
                    chartValues = dataFromPhp.values.map(function (v) { return Number(v) || 0; });
                }
            } catch (err) {
                console.log('Lỗi đọc dữ liệu biểu đồ:', err);
            }
        }

        const maxRevenue = Math.max.apply(null, chartValues.concat([0]));

        new Chart(canvasChart, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Doanh thu (VNĐ)',
                    data: chartValues,
                    borderColor: '#d32f2f',
                    backgroundColor: 'rgba(211, 47, 47, 0.12)',
                    pointBackgroundColor: '#d32f2f',
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ' Doanh thu: ' + Number(ctx.parsed.y || 0).toLocaleString('vi-VN') + '₫';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: maxRevenue > 0 ? undefined : 1000000,
                        ticks: {
                            callback: function (value) {
                                return Number(value).toLocaleString('vi-VN') + '₫';
                            }
                        }
                    }
                }
            }
        });
    }

    // 6. Xác nhận trước khi xóa trên các form có data-confirm
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const msg = form.getAttribute('data-confirm') || 'Bạn chắc chắn muốn thực hiện thao tác này?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // 7. Kiểm tra form Đăng ký (views/auth/register.php)
    const formRegister = document.querySelector('form#register-form');
    if (formRegister) {
        formRegister.addEventListener('submit', function (event) {
            const inputPass = formRegister.querySelector('input[name="password"]');
            const inputConfirm = formRegister.querySelector('input[name="confirm_password"]');
            const inputPhone = formRegister.querySelector('input[name="phone"]');

            if (inputPass && inputPass.value.length < 8) {
                alert('Mật khẩu phải có ít nhất 8 ký tự!');
                inputPass.focus();
                event.preventDefault();
                return;
            }

            if (inputConfirm && inputPass && inputConfirm.value !== inputPass.value) {
                alert('Mật khẩu nhập lại không khớp!');
                inputConfirm.focus();
                event.preventDefault();
                return;
            }

            const phoneRegex = /^[0-9]{10}$/;
            if (inputPhone && inputPhone.value.trim() !== '' && !phoneRegex.test(inputPhone.value.trim())) {
                alert('Số điện thoại phải gồm đúng 10 chữ số!');
                inputPhone.focus();
                event.preventDefault();
                return;
            }
        });
    }

    // 8. Kiểm tra form Đặt lại mật khẩu (views/auth/forgot_password.php)
    const formResetPassword = document.querySelector('form#reset-password-form');
    if (formResetPassword) {
        formResetPassword.addEventListener('submit', function (event) {
            const inputPass = formResetPassword.querySelector('input[name="password"]');
            const inputConfirm = formResetPassword.querySelector('input[name="confirm_password"]');

            if (inputPass && inputPass.value.length < 8) {
                alert('Mật khẩu mới phải có ít nhất 8 ký tự!');
                inputPass.focus();
                event.preventDefault();
                return;
            }

            if (inputConfirm && inputPass && inputConfirm.value !== inputPass.value) {
                alert('Mật khẩu xác nhận không khớp!');
                inputConfirm.focus();
                event.preventDefault();
            }
        });
    }

    // 9. Kiểm tra form Thanh toán (views/client/checkout.php)
    const formCheckout = document.querySelector('form#checkout-form');
    if (formCheckout) {
        formCheckout.addEventListener('submit', function (event) {
            const inputName = formCheckout.querySelector('input[name="customer_name"]');
            const inputPhone = formCheckout.querySelector('input[name="phone"]');
            const inputAddress = formCheckout.querySelector('input[name="address"]');

            if (inputName && inputName.value.trim() === '') {
                alert('Vui lòng nhập họ tên người nhận hàng!');
                inputName.focus();
                event.preventDefault();
                return;
            }

            const phoneRegex = /^[0-9]{10}$/;
            if (inputPhone && !phoneRegex.test(inputPhone.value.trim())) {
                alert('Số điện thoại nhận hàng không đúng định dạng (10 số)!');
                inputPhone.focus();
                event.preventDefault();
                return;
            }

            if (inputAddress && inputAddress.value.trim() === '') {
                alert('Vui lòng nhập địa chỉ nhận hàng!');
                inputAddress.focus();
                event.preventDefault();
            }
        });
    }

    // 10. Bật/tắt hiển thị mật khẩu qua checkbox
    document.querySelectorAll('input[data-toggle-password]').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            const selector = checkbox.getAttribute('data-toggle-password');
            if (!selector) return;
            document.querySelectorAll(selector).forEach(function (input) {
                input.type = checkbox.checked ? 'text' : 'password';
            });
        });
    });

});
