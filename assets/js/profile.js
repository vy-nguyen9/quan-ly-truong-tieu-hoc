document.addEventListener("DOMContentLoaded", function() {
    // =========================================================
    // 1. HÀM DÙNG CHUNG CẮT & CĂN CHỈNH ẢNH (AVATAR + CHỮ KÝ)
    // =========================================================
    function initImageCropper(options) {
        const inputEl = document.getElementById(options.inputId);
        const hiddenInputEl = document.getElementById(options.hiddenInputId);
        const previewBox = document.querySelector(options.previewBoxSelector);
        if (!inputEl || !previewBox) return;

        const modalId = options.modalId;
        const isCircle = options.isCircle === true;

        const modalHTML = `
            <div class="modal fade" id="${modalId}" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header border-bottom">
                            <h6 class="modal-title fw-bold">
                                <i class="fa-solid fa-crop-simple me-2 text-primary"></i>${options.title}
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng" data-crop-cancel></button>
                        </div>
                        <div class="modal-body p-3">
                            <div class="rounded overflow-hidden bg-dark d-flex align-items-center justify-content-center" style="height: 320px;">
                                <img data-crop-img src="" alt="Crop preview" style="max-width: 100%; display: block;">
                            </div>
                            <div class="mt-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="small fw-semibold mb-0">
                                        <i class="fa-solid fa-magnifying-glass-plus me-1"></i>Phóng to / Thu nhỏ
                                    </label>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-crop-rotate title="Xoay ảnh 90°">
                                        <i class="fa-solid fa-rotate-right me-1"></i>Xoay
                                    </button>
                                </div>
                                <input type="range" class="form-range" data-crop-zoom min="0.1" max="3" step="0.05" value="1">
                                <div class="text-muted small text-center mt-1">${options.hint}</div>
                            </div>
                        </div>
                        <div class="modal-footer border-top">
                            <button type="button" class="btn btn-outline-secondary fw-semibold" data-bs-dismiss="modal" data-crop-cancel>Hủy</button>
                            <button type="button" class="btn btn-navy-bright fw-bold" data-crop-confirm>
                                <i class="fa-solid fa-check me-1"></i>${options.confirmText}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            ${isCircle ? `
            <style>
                #${modalId} .cropper-view-box,
                #${modalId} .cropper-face { border-radius: 50%; }
                #${modalId} .cropper-view-box { outline: 2px solid rgba(59, 130, 246, 0.85); }
            </style>` : `
            <style>
                #${modalId} .cropper-view-box { outline: 2px solid rgba(59, 130, 246, 0.85); }
            </style>`}
        `;
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        const modalEl = document.getElementById(modalId);
        const imgEl = modalEl.querySelector('[data-crop-img]');
        const zoomEl = modalEl.querySelector('[data-crop-zoom]');
        const rotateBtn = modalEl.querySelector('[data-crop-rotate]');
        const confirmBtn = modalEl.querySelector('[data-crop-confirm]');
        const cancelBtns = modalEl.querySelectorAll('[data-crop-cancel]');

        let cropper = null;
        let isCroppedConfirmed = false;
        let originalFileName = options.defaultFileName;
        let outputMime = options.outputMime;

        const bsModal = (typeof bootstrap !== 'undefined') ? new bootstrap.Modal(modalEl) : null;

        function updatePreview(dataUrl) {
            const existingImg = document.getElementById(options.previewImgId);
            const placeholder = document.getElementById(options.placeholderId);

            if (existingImg && existingImg.tagName === 'IMG') {
                existingImg.src = dataUrl;
                existingImg.classList.remove('d-none');
                if (placeholder) placeholder.classList.add('d-none');
            } else {
                previewBox.innerHTML = `<img src="${dataUrl}" alt="Preview" class="${options.previewImgClass}" id="${options.previewImgId}">`;
            }
        }

        inputEl.addEventListener('change', function(e) {
            if (isCroppedConfirmed) {
                isCroppedConfirmed = false;
                return;
            }

            const file = e.target.files[0];
            if (!file) return;

            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                alert("Chỉ hỗ trợ file hình ảnh (JPG, PNG, WEBP).");
                this.value = "";
                if (hiddenInputEl) hiddenInputEl.value = "";
                return;
            }

            if (options.preservePng && file.type === 'image/png') {
                outputMime = 'image/png';
                originalFileName = file.name.replace(/\.[^/.]+$/, "") + ".png";
            } else {
                outputMime = options.outputMime;
                const ext = outputMime === 'image/png' ? '.png' : '.jpg';
                originalFileName = file.name.replace(/\.[^/.]+$/, "") + ext;
            }

            const reader = new FileReader();
            reader.onload = function(event) {
                if (typeof Cropper !== 'undefined' && bsModal) {
                    imgEl.src = event.target.result;
                    bsModal.show();
                } else {
                    updatePreview(event.target.result);
                }
            };
            reader.readAsDataURL(file);
        });

        modalEl.addEventListener('shown.bs.modal', function() {
            if (cropper) cropper.destroy();
            zoomEl.value = 1;

            cropper = new Cropper(imgEl, {
                aspectRatio: options.aspectRatio,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.85,
                restore: false,
                guides: !isCircle,
                center: true,
                highlight: false,
                cropBoxMovable: !isCircle,
                cropBoxResizable: !isCircle,
                toggleDragModeOnDblclick: false,
                ready: function() {
                    const imageData = cropper.getImageData();
                    const baseRatio = imageData.width / imageData.naturalWidth;
                    zoomEl.min = (baseRatio * 0.4).toFixed(2);
                    zoomEl.max = (baseRatio * 3).toFixed(2);
                    zoomEl.value = baseRatio.toFixed(2);
                },
                zoom: function(e) {
                    if (e.detail.ratio) {
                        zoomEl.value = e.detail.ratio.toFixed(2);
                    }
                }
            });
        });

        zoomEl.addEventListener('input', function() {
            if (cropper) cropper.zoomTo(parseFloat(this.value));
        });

        rotateBtn.addEventListener('click', function() {
            if (cropper) cropper.rotate(90);
        });

        cancelBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                inputEl.value = "";
                if (hiddenInputEl) hiddenInputEl.value = "";
                if (cropper) {
                    cropper.destroy();
                    cropper = null;
                }
            });
        });

        confirmBtn.addEventListener('click', function() {
            if (!cropper) return;

            const canvas = cropper.getCroppedCanvas({
                width: options.outputWidth,
                height: options.outputHeight,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high'
            });

            const croppedDataUrl = canvas.toDataURL(outputMime, 0.92);
            updatePreview(croppedDataUrl);

            // Ghi vào ô hidden Base64 để PHP luôn nhận được 100%
            if (hiddenInputEl) {
                hiddenInputEl.value = croppedDataUrl;
            }

            canvas.toBlob(function(blob) {
                if (blob) {
                    const croppedFile = new File([blob], originalFileName, {
                        type: outputMime,
                        lastModified: Date.now()
                    });
                    const dt = new DataTransfer();
                    dt.items.add(croppedFile);

                    isCroppedConfirmed = true;
                    inputEl.files = dt.files;
                }

                bsModal.hide();
                cropper.destroy();
                cropper = null;
            }, outputMime, 0.92);
        });
    }

    // Khởi tạo Cropper cho Ảnh đại diện (Khung tròn 1:1)
    initImageCropper({
        inputId: 'avatarInput',
        hiddenInputId: 'croppedAvatarBase64',
        previewBoxSelector: '.avatar-preview-box',
        previewImgId: 'avatarPreviewImg',
        placeholderId: 'avatarPlaceholder',
        previewImgClass: 'avatar-img',
        modalId: 'avatarCropModal',
        title: 'Căn chỉnh ảnh đại diện',
        hint: 'Kéo thả ảnh để căn chỉnh khuôn mặt vào giữa vòng tròn',
        confirmText: 'Chốt ảnh đại diện',
        isCircle: true,
        aspectRatio: 1,
        outputWidth: 400,
        outputHeight: 400,
        outputMime: 'image/jpeg',
        preservePng: false,
        defaultFileName: 'avatar.jpg'
    });

    // Khởi tạo Cropper cho Chữ ký điện tử (Khung ngang 5:2)
    initImageCropper({
        inputId: 'sigInput',
        hiddenInputId: 'croppedSigBase64',
        previewBoxSelector: '.signature-preview-box',
        previewImgId: 'sigPreviewImg',
        placeholderId: 'sigPlaceholder',
        previewImgClass: 'signature-img',
        modalId: 'sigCropModal',
        title: 'Căn chỉnh chữ ký điện tử',
        hint: 'Kéo thả, phóng to hoặc thu nhỏ để nét ký nằm gọn trong khung',
        confirmText: 'Chốt chữ ký',
        isCircle: false,
        aspectRatio: 5 / 2,
        outputWidth: 500,
        outputHeight: 200,
        outputMime: 'image/png',
        preservePng: true,
        defaultFileName: 'signature.png'
    });

    // =========================================================
    // 2. TOMSELECT TÌM KIẾM & LỌC XÃ/PHƯỜNG THEO TỈNH/THÀNH PHỐ
    // =========================================================
    if (typeof TomSelect !== 'undefined') {
        const searchConfig = {
            create: false,
            render: {
                no_results: function(data, escape) {
                    return `<div class="no-results p-2 text-muted small">Không tìm thấy "${escape(data.input)}"</div>`;
                }
            }
        };

        document.querySelectorAll('.searchable-select:not(.addr-tinh-select):not(.addr-xa-select)').forEach(el => {
            if (!el.tomselect) {
                new TomSelect(el, searchConfig);
            }
        });

        const config = window.PROFILE_CONFIG || {};
        const xaList = config.xaList || [];

        let tinhKey = 'ma_tinh_thanh';
        if (xaList.length > 0) {
            const keys = Object.keys(xaList[0]);
            tinhKey = keys.find(k => k.includes('tinh')) || keys[2] || 'ma_tinh_thanh';
        }

        document.querySelectorAll('.addr-tinh-select').forEach(elTinh => {
            const targetId = elTinh.dataset.target;
            const elXa = document.getElementById(targetId);
            if (!elXa) return;

            const tsTinh = elTinh.tomselect || new TomSelect(elTinh, searchConfig);
            const tsXa = elXa.tomselect || new TomSelect(elXa, {
                ...searchConfig,
                valueField: 'ma_xa_phuong',
                labelField: 'ten_xa_phuong',
                searchField: ['ten_xa_phuong']
            });

            tsXa.on('change', function(val) {
                elXa.disabled = false;
                elXa.value = val || '';
            });

            function filterXaByTinh(maTinh, defaultXa = '') {
                tsXa.clear(true);
                tsXa.clearOptions();
                elXa.value = '';

                if (!maTinh) {
                    tsXa.disable();
                    return;
                }

                const filtered = xaList.filter(
                    item => String(item[tinhKey] ?? '').trim() === String(maTinh).trim()
                );

                const listToUse = filtered.length > 0 ? filtered : xaList;

                tsXa.addOptions(listToUse);
                tsXa.enable();
                elXa.disabled = false;

                if (defaultXa) {
                    const cleanXa = String(defaultXa).trim();
                    tsXa.setValue(cleanXa, true);
                    elXa.value = cleanXa;
                }
            }

            tsTinh.on('change', function(val) {
                filterXaByTinh(val, '');
            });

            const initTinh = elTinh.value;
            const initXa = elXa.dataset.selected || '';
            if (initTinh) {
                filterXaByTinh(initTinh, initXa);
            } else {
                tsXa.disable();
            }
        });

        const profileForm = document.getElementById('profileForm');
        if (profileForm) {
            profileForm.addEventListener('submit', function() {
                document.querySelectorAll('.addr-xa-select').forEach(elXa => {
                    if (elXa.tomselect) {
                        const val = elXa.tomselect.getValue();
                        if (val) {
                            elXa.disabled = false;
                            if (!Array.from(elXa.options).some(opt => opt.value === String(val))) {
                                const opt = new Option(val, val, true, true);
                                elXa.add(opt);
                            }
                            elXa.value = val;
                        }
                    }
                });
            });
        }
    }
});