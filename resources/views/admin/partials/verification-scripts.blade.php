<script>
window.initAdminVerificationPage = function (config) {
    'use strict';

    const endpoint = config.endpoint;
    const loginUrl = config.loginUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const searchInput = document.getElementById('filter-search');
    const statusSelect = document.getElementById('filter-status');
    const sortSelect = document.getElementById('filter-sort');
    const tbody = document.getElementById('verification-table-body');
    const paginationWrap = document.getElementById('verification-pagination');
    const historyList = document.getElementById('verification-history-list');
    const syncErrorBanner = document.getElementById('sync-error-banner');
    const loadingBanner = document.getElementById('table-loading-indicator');

    const drawer = document.getElementById('verification-drawer');
    const drawerClose = document.getElementById('drawer-close');
    const drawerCode = document.getElementById('drawer-code');
    const drawerTitle = document.getElementById('drawer-title');
    const drawerBadge = document.getElementById('drawer-status-badge');
    const drawerLoading = document.getElementById('drawer-loading');
    const drawerError = document.getElementById('drawer-error');
    const drawerContent = document.getElementById('drawer-content');
    const drawerFooter = document.getElementById('drawer-footer');

    const reasonBox = document.getElementById('decision-reason-box');
    const reasonInput = document.getElementById('decision-reason');
    const reasonError = document.getElementById('decision-reason-error');
    const confirmBox = document.getElementById('decision-confirm-box');
    const confirmText = document.getElementById('decision-confirm-text');
    const confirmSubmit = document.getElementById('decision-confirm-submit');
    const confirmCancel = document.getElementById('decision-confirm-cancel');
    const decisionApiError = document.getElementById('decision-api-error');
    const decisionButtons = document.getElementById('decision-buttons');

    let currentPage = Number(config.initialPage || 1);
    let currentDetail = null;
    let pendingDecision = null;
    let inFlightList = false;
    let searchTimer = null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function buildQueryUrl(pageOverride) {
        const url = new URL(endpoint, window.location.origin);
        const q = searchInput ? searchInput.value.trim() : '';
        const status = statusSelect ? statusSelect.value : 'all';
        const sort = sortSelect ? sortSelect.value : 'latest';
        const page = pageOverride || currentPage || 1;

        if (q) { url.searchParams.set('q', q); }
        if (status && status !== 'all') { url.searchParams.set('status', status); }
        if (sort && sort !== 'latest') { url.searchParams.set('sort', sort); }
        if (page > 1) { url.searchParams.set('page', String(page)); }

        return url;
    }

    function updateBrowserUrl(url) {
        window.history.replaceState({}, '', url.pathname + url.search);
    }

    function renderStats(stats) {
        if (!stats) { return; }
        document.querySelectorAll('[data-stat]').forEach(function (el) {
            const key = el.dataset.stat;
            if (!(key in stats)) { return; }
            const val = stats[key];
            el.textContent = typeof val === 'number' ? val.toLocaleString('id-ID') : String(val);
        });
    }

    function renderHistory(items) {
        if (!historyList) { return; }

        if (!Array.isArray(items) || items.length === 0) {
            historyList.innerHTML = '<div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 px-4 py-6 text-center text-xs text-slate-400">Belum ada riwayat keputusan verifikasi.</div>';
            return;
        }

        historyList.innerHTML = items.map(function (item) {
            let iconWrap = 'bg-orange-100 text-orange-600';
            let iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg>';

            if (item.action === 'approved') {
                iconWrap = 'bg-emerald-100 text-emerald-700';
                iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
            } else if (item.action === 'rejected') {
                iconWrap = 'bg-rose-100 text-rose-600';
                iconSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';
            }

            const reasonPart = item.reason ? `${escapeHtml(item.reason)} · ` : '';

            return `
                <article class="flex items-start gap-3.5 rounded-xl border border-slate-100 bg-slate-50/70 px-4 py-3.5">
                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full ${iconWrap}">${iconSvg}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-slate-900">${escapeHtml(item.target_name)} · ${escapeHtml(item.decision_label)}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">${reasonPart}oleh ${escapeHtml(item.admin_name)} · ${escapeHtml(item.decided_at_label)}</p>
                    </div>
                </article>
            `;
        }).join('');
    }

    function renderRows(rows) {
        if (!tbody) { return; }

        const hasActiveFilter = (searchInput && searchInput.value.trim() !== '') || (statusSelect && statusSelect.value !== 'all');

        if (!Array.isArray(rows) || rows.length === 0) {
            const msg = hasActiveFilter
                ? 'Tidak ditemukan pengajuan yang cocok dengan pencarian atau filter status.'
                : config.emptyText;
            tbody.innerHTML = `<tr><td colspan="6" class="px-4 py-12 text-center text-xs font-medium text-slate-400">${escapeHtml(msg)}</td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(function (row) {
            return config.renderRow(row, escapeHtml);
        }).join('');
    }

    function bindPaginationLinks() {
        if (!paginationWrap) { return; }
        paginationWrap.querySelectorAll('a[href]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                const linkUrl = new URL(link.href);
                const page = Number(linkUrl.searchParams.get('page') || 1);
                fetchList(page, true);
            });
        });
    }

    async function fetchList(pageOverride, showLoader) {
        if (inFlightList && !showLoader) { return; }
        inFlightList = true;

        if (showLoader && loadingBanner) {
            loadingBanner.classList.remove('hidden');
        }

        const url = buildQueryUrl(pageOverride);
        currentPage = Number(url.searchParams.get('page') || 1);

        if (showLoader) {
            updateBrowserUrl(url);
        }

        try {
            const fetchUrl = new URL(url.toString());
            fetchUrl.searchParams.set('partial', '1');

            const response = await fetch(fetchUrl.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                cache: 'no-store',
            });

            if (response.status === 401) {
                window.location.href = loginUrl;
                return;
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            renderStats(data.stats);
            window.admUpdateSidebarBadges(data.sidebar_counts);
            renderRows(data.rows);
            renderHistory(data.history);

            if (paginationWrap && data.pagination) {
                paginationWrap.innerHTML = data.pagination.links_html || '';
                bindPaginationLinks();
            }

            syncErrorBanner?.classList.add('hidden');
            window.admSetConnectionState(true, data.updated_at);
        } catch (error) {
            syncErrorBanner?.classList.remove('hidden');
            window.admSetConnectionState(false);
        } finally {
            inFlightList = false;
            loadingBanner?.classList.add('hidden');
        }
    }

    function resetDecisionUi(statusKey) {
        pendingDecision = null;
        reasonInput.value = '';
        reasonBox.classList.add('hidden');
        reasonError.classList.add('hidden');
        confirmBox.classList.add('hidden');
        decisionApiError.classList.add('hidden');
        decisionButtons.classList.remove('hidden');

        decisionButtons.querySelectorAll('[data-decision-btn]').forEach(function (btn) {
            const type = btn.dataset.decisionBtn;
            const disabled = (type === 'approve' && statusKey === 'verified')
                || (type === 'reject' && statusKey === 'rejected')
                || (type === 'revision' && statusKey === 'revision_required');
            btn.disabled = disabled;
            btn.classList.toggle('opacity-40', disabled);
            btn.classList.toggle('cursor-not-allowed', disabled);
        });
    }

    function openDrawer() {
        drawer.classList.remove('hidden');
        drawer.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeDrawer() {
        drawer.classList.add('hidden');
        drawer.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        currentDetail = null;
    }

    async function loadDetail(detailUrl, decideUrl) {
        openDrawer();
        drawerLoading.classList.remove('hidden');
        drawerError.classList.add('hidden');
        drawerContent.classList.add('hidden');
        drawerFooter.classList.add('hidden');
        drawerCode.textContent = 'MEMUAT...';
        drawerTitle.textContent = 'Detail Pengajuan';
        drawerBadge.textContent = '...';
        drawerBadge.className = 'rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-[11px] font-bold text-slate-500';

        try {
            const response = await fetch(detailUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                cache: 'no-store',
            });

            if (response.status === 401) {
                window.location.href = loginUrl;
                return;
            }

            if (!response.ok) {
                throw new Error('Gagal memuat detail pengajuan dari server.');
            }

            const data = await response.json();
            currentDetail = { data, detailUrl, decideUrl };

            drawerCode.textContent = data.code;
            drawerTitle.textContent = data.nama_usaha || data.nama || 'Detail Pengajuan';
            drawerBadge.textContent = data.status.label;
            drawerBadge.className = `rounded-full border px-3 py-1 text-[11px] font-bold ${data.status.badgeClass}`;

            drawerContent.innerHTML = config.renderDetail(data, escapeHtml);
            drawerLoading.classList.add('hidden');
            drawerContent.classList.remove('hidden');
            drawerFooter.classList.remove('hidden');

            resetDecisionUi(data.status.key);
        } catch (error) {
            drawerLoading.classList.add('hidden');
            drawerError.textContent = error.message || 'Gagal memuat detail pengajuan.';
            drawerError.classList.remove('hidden');
        }
    }

    function renderDocumentsSection(documents) {
        if (!Array.isArray(documents) || documents.length === 0) {
            return '<div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-4 text-center text-xs text-slate-400">Belum ada dokumen yang diunggah.</div>';
        }

        return documents.map(function (doc) {
            let previewBlock = '';
            if (!doc.exists) {
                previewBlock = '<p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-[11px] font-medium text-rose-700">Dokumen gagal dimuat atau file tidak ditemukan di penyimpanan.</p>';
            } else if (doc.is_image) {
                previewBlock = `
                    <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <img src="${escapeHtml(doc.preview_url)}" alt="${escapeHtml(doc.jenis_dokumen)}" class="max-h-64 w-full object-contain" onerror="this.parentElement.innerHTML='<p class=\\'p-3 text-xs font-medium text-rose-700 bg-rose-50\\'>Dokumen gagal dimuat.</p>';">
                    </div>
                `;
            } else if (doc.is_pdf) {
                previewBlock = `
                    <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <iframe src="${escapeHtml(doc.preview_url)}" title="${escapeHtml(doc.jenis_dokumen)}" class="h-64 w-full border-0"></iframe>
                    </div>
                `;
            } else {
                previewBlock = '<p class="mt-3 text-[11px] text-slate-500">Preview inline tidak tersedia untuk format file ini. Gunakan tombol Buka Dokumen.</p>';
            }

            const actionLink = doc.exists
                ? `<a href="${escapeHtml(doc.preview_url)}" target="_blank" rel="noopener" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-[#009e91] transition hover:border-[#009e91]">Buka Dokumen</a>`
                : '<span class="text-[11px] font-semibold text-rose-600">Tidak tersedia</span>';

            return `
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold text-slate-900">${escapeHtml(doc.jenis_dokumen)}</p>
                            <p class="text-[11px] text-slate-400">Diunggah ${escapeHtml(doc.tanggal_unggah)}</p>
                        </div>
                        ${actionLink}
                    </div>
                    ${previewBlock}
                </div>
            `;
        }).join('');
    }

    function renderDetailHistorySection(logs) {
        if (!Array.isArray(logs) || logs.length === 0) {
            return '<p class="text-xs text-slate-400">Belum ada riwayat keputusan pada pengajuan ini.</p>';
        }

        return logs.map(function (log) {
            const reasonHtml = log.reason
                ? `<p class="mt-1 rounded-lg bg-white px-2.5 py-1.5 text-[11px] text-slate-600">Alasan: ${escapeHtml(log.reason)}</p>`
                : '';

            return `
                <div class="rounded-xl border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-800">${escapeHtml(log.decision_label)}</span>
                        <span class="text-[11px] text-slate-400">${escapeHtml(log.decided_at_label)}</span>
                    </div>
                    <p class="mt-0.5 text-[11px] text-slate-500">Admin: ${escapeHtml(log.admin_name)} (${escapeHtml(log.previous_status)} → ${escapeHtml(log.new_status)})</p>
                    ${reasonHtml}
                </div>
            `;
        }).join('');
    }

    window.admVerificationRenderers = {
        documents: renderDocumentsSection,
        history: renderDetailHistorySection,
    };

    // Event bindings
    searchInput?.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchList(1, true), 300);
    });

    statusSelect?.addEventListener('change', () => fetchList(1, true));
    sortSelect?.addEventListener('change', () => fetchList(1, true));

    tbody?.addEventListener('click', function (event) {
        const btn = event.target.closest('[data-detail-url]');
        if (!btn) { return; }
        loadDetail(btn.dataset.detailUrl, btn.dataset.decideUrl);
    });

    drawerClose?.addEventListener('click', closeDrawer);
    drawer?.addEventListener('click', function (event) {
        if (event.target === drawer) { closeDrawer(); }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && drawer && !drawer.classList.contains('hidden')) {
            closeDrawer();
        }
    });

    decisionButtons?.addEventListener('click', function (event) {
        const btn = event.target.closest('[data-decision-btn]');
        if (!btn || btn.disabled || !currentDetail) { return; }

        pendingDecision = btn.dataset.decisionBtn;
        decisionApiError.classList.add('hidden');
        reasonError.classList.add('hidden');

        if (pendingDecision === 'reject' || pendingDecision === 'revision') {
            reasonBox.classList.remove('hidden');
            reasonInput.focus();
            confirmText.textContent = pendingDecision === 'reject'
                ? 'Konfirmasi penolakan pengajuan ini? Alasan akan disimpan dan dikirim ke pemohon.'
                : 'Konfirmasi permintaan perbaikan dokumen? Catatan akan disimpan dan dikirim ke pemohon.';
        } else {
            reasonBox.classList.add('hidden');
            confirmText.textContent = 'Konfirmasi persetujuan pengajuan ini? Status pemohon akan berubah menjadi Verified.';
        }

        confirmBox.classList.remove('hidden');
    });

    confirmCancel?.addEventListener('click', function () {
        confirmBox.classList.add('hidden');
        pendingDecision = null;
    });

    confirmSubmit?.addEventListener('click', async function () {
        if (!currentDetail || !pendingDecision) { return; }

        const reason = reasonInput.value.trim();
        reasonError.classList.add('hidden');
        decisionApiError.classList.add('hidden');

        if ((pendingDecision === 'reject' || pendingDecision === 'revision') && reason.length < 5) {
            reasonError.textContent = 'Alasan wajib diisi minimal 5 karakter.';
            reasonError.classList.remove('hidden');
            reasonInput.focus();
            return;
        }

        confirmSubmit.disabled = true;

        try {
            const response = await fetch(currentDetail.decideUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    decision: pendingDecision,
                    reason: reason || null,
                    expected_status: currentDetail.data.status_raw,
                }),
            });

            if (response.status === 401) {
                window.location.href = loginUrl;
                return;
            }

            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Gagal menyimpan keputusan verifikasi.');
            }

            window.admShowToast(payload.message || 'Keputusan verifikasi berhasil disimpan.');
            await fetchList(currentPage, false);
            await loadDetail(currentDetail.detailUrl, currentDetail.decideUrl);
        } catch (error) {
            decisionApiError.textContent = error.message || 'Gagal menyimpan keputusan.';
            decisionApiError.classList.remove('hidden');
        } finally {
            confirmSubmit.disabled = false;
        }
    });

    bindPaginationLinks();

    // Real-time background polling (5 seconds)
    setInterval(function () {
        if (!document.hidden) {
            fetchList(currentPage, false);
        }
    }, 5000);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            fetchList(currentPage, false);
        }
    });
};
</script>
