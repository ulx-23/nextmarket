/**
 * NEXTMARKET Frontend Core v2.0
 * ES6 Fetch + Live Search Skeleton + Toast + Cart/Wishlist Feedback + Voucher Copy + Gallery Zoom
 */
const NextMarket = (() => {
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const getBaseUrl = () => (document.querySelector('meta[name="base-url"]')?.getAttribute('content') || '/').replace(/\/$/, '');

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    };

    const showToast = (message, type = 'success') => {
        const container = document.getElementById('nmToastContainer');
        if (!container) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: type === 'danger' ? 'error' : type,
                    title: message,
                    showConfirmButton: false,
                    timer: 2800,
                });
            }
            return;
        }

        const isError = (type === 'error' || type === 'danger');
        const isWarn = (type === 'warning');
        const iconCls = isError
            ? 'bi-exclamation-octagon-fill text-danger'
            : (isWarn ? 'bi-exclamation-triangle-fill text-warning' : 'bi-check-circle-fill text-success');
        const borderCol = isError ? '#FECACA' : (isWarn ? '#FDE68A' : '#BBF7D0');

        const el = document.createElement('div');
        el.className = 'toast show border mb-2 bg-white text-dark shadow';
        el.style.borderRadius = '12px';
        el.style.borderColor = borderCol;
        el.setAttribute('role', 'alert');
        el.innerHTML = `
            <div class="d-flex align-items-center px-3 py-2 gap-2">
                <i class="bi ${iconCls} fs-5"></i>
                <div class="toast-body px-1 py-1 fw-medium small flex-grow-1">${escapeHtml(message)}</div>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>`;
        container.appendChild(el);
        el.querySelector('.btn-close')?.addEventListener('click', () => el.remove());
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.22s ease';
            setTimeout(() => el.remove(), 220);
        }, 3200);
    };

    const request = async (path, options = {}) => {
        const url = path.startsWith('http') ? path : `${getBaseUrl()}/${path.replace(/^\//, '')}`;
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': getCsrfToken(),
            ...(options.headers || {}),
        };
        if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }
        const res = await fetch(url, { ...options, headers });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) {
            window.location.href = `${getBaseUrl()}/login`;
            return { status: 'unauthorized' };
        }
        return data;
    };

    // Live Search Autocomplete with Skeleton Shimmer
    const initLiveSearch = () => {
        const input = document.getElementById('nmLiveSearchInput');
        const dropdown = document.getElementById('nmLiveSearchDropdown');
        if (!input || !dropdown) return;

        let timer = null;

        const renderSkeleton = () => {
            dropdown.innerHTML = `
                <div class="p-3 d-grid gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <div class="nm-skeleton" style="width:42px;height:42px;flex-shrink:0;"></div>
                        <div class="flex-grow-1"><div class="nm-skeleton mb-1" style="height:12px;width:75%;"></div><div class="nm-skeleton" style="height:11px;width:35%;"></div></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="nm-skeleton" style="width:42px;height:42px;flex-shrink:0;"></div>
                        <div class="flex-grow-1"><div class="nm-skeleton mb-1" style="height:12px;width:62%;"></div><div class="nm-skeleton" style="height:11px;width:30%;"></div></div>
                    </div>
                </div>`;
            dropdown.classList.add('show');
        };

        const renderResults = (data) => {
            let html = '';
            if (data.products && data.products.length > 0) {
                html += `<div class="px-3 pt-2 pb-1 text-muted fw-bold text-uppercase" style="font-size:0.7rem;letter-spacing:0.05em;">Produk Pilihan</div>`;
                data.products.forEach((p) => {
                    html += `
                        <a href="${getBaseUrl()}/product/${encodeURIComponent(p.slug)}" class="nm-search-item d-flex align-items-center gap-3 px-3 py-2 border-bottom text-decoration-none">
                            <img src="${escapeHtml(p.image_url)}" alt="" width="44" height="44" class="rounded-3 object-fit-cover border bg-light flex-shrink-0">
                            <div class="flex-grow-1 min-w-0">
                                <div class="text-truncate fw-medium small text-dark">${escapeHtml(p.name)}</div>
                                <div class="small text-nm-primary fw-bold">${escapeHtml(p.price_formatted)}</div>
                            </div>
                            <i class="bi bi-arrow-up-left text-muted small"></i>
                        </a>`;
                });
            }
            if (data.stores && data.stores.length > 0) {
                html += `<div class="px-3 pt-2 pb-1 text-muted fw-bold text-uppercase" style="font-size:0.7rem;letter-spacing:0.05em;">Official & Verified Store</div>`;
                data.stores.forEach((s) => {
                    html += `
                        <a href="${getBaseUrl()}/store/${encodeURIComponent(s.slug)}" class="nm-search-item d-flex align-items-center gap-2 px-3 py-2 border-bottom small text-dark">
                            <span class="badge bg-nm-primary-soft text-nm-primary rounded-2 p-1"><i class="bi bi-shop"></i></span>
                            <span class="fw-semibold">${escapeHtml(s.store_name)}</span>
                            <i class="bi bi-patch-check-fill text-success" style="font-size:0.75rem;"></i>
                            <span class="text-muted ms-auto" style="font-size:0.76rem;"><i class="bi bi-geo-alt"></i> ${escapeHtml(s.city)}</span>
                        </a>`;
                });
            }
            if (data.categories && data.categories.length > 0) {
                html += `<div class="px-3 pt-2 pb-1 text-muted fw-bold text-uppercase" style="font-size:0.7rem;letter-spacing:0.05em;">Kategori</div>`;
                data.categories.forEach((c) => {
                    html += `
                        <a href="${getBaseUrl()}/category/${encodeURIComponent(c.slug)}" class="nm-search-item d-flex align-items-center gap-2 px-3 py-2 small text-dark">
                            <i class="bi ${escapeHtml(c.icon || 'bi-tag')} text-nm-primary"></i>
                            <span>Kategori <strong>${escapeHtml(c.name)}</strong></span>
                        </a>`;
                });
            }
            if (data.recommendations && data.recommendations.length > 0 && !input.value.trim()) {
                html += `<div class="px-3 pt-3 pb-1 text-muted fw-bold text-uppercase" style="font-size:0.7rem;letter-spacing:0.05em;"><i class="bi bi-fire text-nm-primary me-1"></i>Pencarian Populer & Riwayat</div><div class="px-3 pb-3 pt-1 d-flex flex-wrap gap-2">`;
                data.recommendations.forEach((kw) => {
                    html += `<a href="${getBaseUrl()}/products?q=${encodeURIComponent(kw)}" class="btn btn-light border btn-sm rounded-pill px-3 py-1 fw-normal" style="font-size:0.78rem;">${escapeHtml(kw)}</a>`;
                });
                html += `</div>`;
            }
            if (!html) {
                const qVal = input.value.trim();
                html = `
                    <div class="p-4 text-center text-muted small">
                        <i class="bi bi-search d-block fs-4 mb-1 text-nm-primary"></i>
                        Tidak ada pratinjau cepat untuk "<strong>${escapeHtml(qVal)}</strong>".<br>
                        <a href="${getBaseUrl()}/products?q=${encodeURIComponent(qVal)}" class="text-nm-primary fw-semibold">Lihat hasil pencarian lengkap &rarr;</a>
                    </div>`;
            }
            dropdown.innerHTML = html;
            dropdown.classList.add('show');
        };

        const fetchSuggestions = async (q, showLoader = false) => {
            if (showLoader) renderSkeleton();
            const data = await request(`/api/search/live?q=${encodeURIComponent(q)}`);
            if (data && data.status === 'ok') {
                renderResults(data);
            }
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => fetchSuggestions(input.value.trim(), true), 200);
        });

        input.addEventListener('focus', () => {
            fetchSuggestions(input.value.trim(), false);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                dropdown.classList.remove('show');
            }
        });

        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('show');
            }
        });
    };

    // Quick Add to Cart & Cart Counter Bump Feedback
    const addToCart = async (productId, quantity = 1, variantId = null, redirectCheckout = false) => {
        const res = await request('/cart/add', {
            method: 'POST',
            body: JSON.stringify({ product_id: productId, quantity, variant_id: variantId }),
        });
        if (res.status === 'ok') {
            ['nmNavCartBadge', 'nmMobileCartBadge'].forEach((id) => {
                const badge = document.getElementById(id);
                if (badge) {
                    badge.textContent = res.cart_count;
                    badge.classList.remove('d-none', 'nm-badge-bump');
                    void badge.offsetWidth;
                    badge.classList.add('nm-badge-bump');
                }
            });
            if (redirectCheckout) {
                window.location.href = `${getBaseUrl()}/checkout`;
                return;
            }
            showToast(res.message || 'Produk ditambahkan ke keranjang!', 'success');
        } else if (res.message) {
            showToast(res.message, 'danger');
        }
    };

    // Wishlist Toggle with Instant Visual Sync
    const toggleWishlist = async (productId, btnEl) => {
        const res = await request('/buyer/wishlist/toggle', {
            method: 'POST',
            body: JSON.stringify({ product_id: productId }),
        });
        if (res.status === 'ok') {
            const targets = document.querySelectorAll(`[data-wishlist-product="${productId}"]`);
            const list = targets.length > 0 ? targets : (btnEl ? [btnEl] : []);
            list.forEach((el) => {
                el.classList.toggle('active', !!res.in_wishlist);
                const icon = el.querySelector('i');
                if (icon) {
                    const hasMargin = icon.classList.contains('me-1');
                    icon.className = (res.in_wishlist ? 'bi bi-heart-fill text-danger' : 'bi bi-heart') + (hasMargin ? ' me-1' : '');
                }
            });
            showToast(res.message, 'success');
        } else if (res.message) {
            showToast(res.message, 'danger');
        }
    };

    // Copy Voucher Code with Button Feedback
    const copyVoucher = (code, btnEl = null) => {
        const finalize = () => {
            showToast(`Kode voucher ${code} berhasil disalin!`, 'success');
            if (btnEl) {
                const origHtml = btnEl.dataset.origHtml || btnEl.innerHTML;
                btnEl.dataset.origHtml = origHtml;
                btnEl.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin';
                btnEl.classList.add('btn-success');
                btnEl.classList.remove('btn-nm-primary', 'btn-nm-outline');
                setTimeout(() => {
                    btnEl.innerHTML = origHtml;
                    btnEl.classList.remove('btn-success');
                    btnEl.classList.add('btn-nm-primary');
                }, 2000);
            }
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(finalize).catch(finalize);
        } else {
            const ta = document.createElement('textarea');
            ta.value = code;
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
            finalize();
        }
    };

    // Flash Sale Countdown
    const initFlashCountdown = () => {
        const el = document.getElementById('nmFlashCountdown');
        if (!el) return;
        const endTs = new Date(el.dataset.endtime).getTime();
        if (Number.isNaN(endTs)) return;

        const tick = () => {
            const diff = Math.max(0, Math.floor((endTs - Date.now()) / 1000));
            const h = String(Math.floor(diff / 3600)).padStart(2, '0');
            const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
            const s = String(diff % 60).padStart(2, '0');
            el.innerHTML = `
                <span class="nm-countdown-group">
                    <span class="nm-countdown-box">${h}</span>
                    <span class="fw-bold text-nm-primary">:</span>
                    <span class="nm-countdown-box">${m}</span>
                    <span class="fw-bold text-nm-primary">:</span>
                    <span class="nm-countdown-box">${s}</span>
                </span>`;
        };
        tick();
        setInterval(tick, 1000);
    };

    // Product Gallery Zoom & Thumbnail Switcher
    const initGalleryZoom = () => {
        const stage = document.getElementById('nmGalleryStage');
        const mainImg = document.getElementById('nmMainProductImg');
        if (!stage || !mainImg) return;

        stage.addEventListener('mousemove', (e) => {
            if (window.innerWidth < 992) return;
            const rect = stage.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            mainImg.style.transformOrigin = `${x}% ${y}%`;
            stage.classList.add('is-zooming');
        });

        stage.addEventListener('mouseleave', () => {
            stage.classList.remove('is-zooming');
            mainImg.style.transformOrigin = 'center center';
        });
    };

    const switchGalleryImage = (url, thumbBtn = null) => {
        const mainImg = document.getElementById('nmMainProductImg');
        const modalImg = document.getElementById('nmLightboxImg');
        if (mainImg) mainImg.src = url;
        if (modalImg) modalImg.src = url;
        if (thumbBtn) {
            document.querySelectorAll('.nm-gallery-thumb').forEach((b) => b.classList.remove('active'));
            thumbBtn.classList.add('active');
        }
    };

    // Password Toggle Helper
    const togglePassword = (btnEl) => {
        const group = btnEl.closest('.input-group');
        const inp = group?.querySelector('input');
        const icon = btnEl.querySelector('i');
        if (!inp) return;
        const isPwd = inp.type === 'password';
        inp.type = isPwd ? 'text' : 'password';
        if (icon) icon.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
    };

    // Confirm Delete / Action via SweetAlert2
    const initConfirmForms = () => {
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (form.dataset.confirmed === '1') return;
                e.preventDefault();
                const msg = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Konfirmasi Tindakan',
                        text: msg,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#F4511E',
                        cancelButtonColor: '#6B7280',
                        confirmButtonText: 'Ya, Lanjutkan',
                        cancelButtonText: 'Batal',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.dataset.confirmed = '1';
                            form.submit();
                        }
                    });
                } else if (window.confirm(msg)) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });
    };

    // Dashboard Sidebar & Mobile Backdrop
    const initSidebarToggle = () => {
        const btn = document.getElementById('nmSidebarToggle');
        const sidebar = document.getElementById('nmDashboardSidebar');
        const backdrop = document.getElementById('nmSidebarBackdrop');
        if (!btn || !sidebar) return;

        const close = () => {
            sidebar.classList.remove('show');
            backdrop?.classList.remove('show');
        };

        btn.addEventListener('click', () => {
            const willOpen = !sidebar.classList.contains('show');
            sidebar.classList.toggle('show', willOpen);
            backdrop?.classList.toggle('show', willOpen);
        });

        backdrop?.addEventListener('click', close);
    };

    // Sticky Navbar Elevation on Scroll
    const initStickyHeader = () => {
        const navbar = document.querySelector('.nm-navbar');
        if (!navbar) return;
        const onScroll = () => navbar.classList.toggle('is-scrolled', window.scrollY > 8);
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    };

    document.addEventListener('DOMContentLoaded', () => {
        initLiveSearch();
        initFlashCountdown();
        initGalleryZoom();
        initConfirmForms();
        initSidebarToggle();
        initStickyHeader();
    });

    return {
        request,
        showToast,
        addToCart,
        toggleWishlist,
        copyVoucher,
        switchGalleryImage,
        togglePassword,
    };
})();
