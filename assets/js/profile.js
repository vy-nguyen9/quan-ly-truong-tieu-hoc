document.addEventListener("DOMContentLoaded", function() {
    // 1. Preview Ảnh Đại Diện
    const avatarInput = document.getElementById('avatarInput');
    const avatarPreviewBox = document.querySelector('.avatar-preview-box');

    if (avatarInput && avatarPreviewBox) {
        avatarInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    alert("Chỉ hỗ trợ file hình ảnh (JPG, PNG, WEBP).");
                    this.value = ""; return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    avatarPreviewBox.innerHTML = `<img src="${e.target.result}" alt="Preview" class="avatar-img">`;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // 2. Preview Chữ Ký
    const sigInput = document.getElementById('sigInput');
    const sigPreviewBox = document.querySelector('.signature-preview-box');

    if (sigInput && sigPreviewBox) {
        sigInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                    alert("Chỉ hỗ trợ file hình ảnh (JPG, PNG, WEBP).");
                    this.value = ""; return;
                }
                const reader = new FileReader();
                reader.onload = function(e) {
                    sigPreviewBox.innerHTML = `<img src="${e.target.result}" alt="Preview" class="signature-img">`;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // 3. Khởi tạo tìm kiếm & lọc Xã/Phường theo Tỉnh/Thành phố
    if (typeof TomSelect !== 'undefined') {
        const searchConfig = {
            create: false,
            render: {
                no_results: function(data, escape) {
                    return `<div class="no-results p-2 text-muted small">Không tìm thấy "${escape(data.input)}"</div>`;
                }
            }
        };

        // Kích hoạt gõ tìm kiếm cho Dân tộc, Quốc tịch, Trường, Môn dạy
        document.querySelectorAll('.searchable-select').forEach(el => {
            new TomSelect(el, searchConfig);
        });

        // Xử lý Tỉnh/Thành phố & Xã/Phường phụ thuộc
        const elTinh = document.getElementById('selectTinhThanh');
        const elXa = document.getElementById('selectXaPhuong');
        const config = window.PROFILE_CONFIG || {};

        if (elTinh && elXa) {
            const tsTinh = new TomSelect(elTinh, searchConfig);
            const tsXa = new TomSelect(elXa, {
                ...searchConfig,
                valueField: 'ma_xa_phuong',
                labelField: 'ten_xa_phuong',
                searchField: ['ten_xa_phuong']
            });

            function filterXaByTinh(maTinh, defaultXa = '') {
                tsXa.clear();
                tsXa.clearOptions();

                if (!maTinh) {
                    tsXa.disable();
                    return;
                }

                const filtered = (config.xaList || []).filter(
                    item => String(item.ma_tinh_thanh) === String(maTinh)
                );

                tsXa.addOptions(filtered);
                tsXa.enable();

                if (defaultXa) {
                    tsXa.setValue(defaultXa);
                }
            }

            tsTinh.on('change', function(val) {
                filterXaByTinh(val);
            });

            // Nạp sẵn xã/phường theo tỉnh hiện tại của người dùng khi vừa mở trang
            if (config.selectedTinh) {
                filterXaByTinh(config.selectedTinh, config.selectedXa);
            } else {
                tsXa.disable();
            }
        }
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const avatarInput = document.getElementById('avatarInput');
    const previewImg = document.getElementById('avatarPreviewImg');
    const placeholder = document.getElementById('avatarPlaceholder');

    if (avatarInput && previewImg) {
        avatarInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (event) {
                previewImg.src = event.target.result;
                previewImg.classList.remove('d-none');
                if (placeholder) placeholder.classList.add('d-none');
            };
            reader.readAsDataURL(file);
        });
    }
});