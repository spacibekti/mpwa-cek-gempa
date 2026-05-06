/* global: routes, csrfToken defined in blade */

document.addEventListener('DOMContentLoaded', function () {

    // ─── Refresh earthquake data ──────────────────────────────────────────
    const btnRefresh   = document.getElementById('btn-refresh');
    const refreshIcon  = document.getElementById('refresh-icon');
    const gempaBody    = document.getElementById('gempa-body');

    if (btnRefresh) {
        btnRefresh.addEventListener('click', function () {
            btnRefresh.disabled = true;
            refreshIcon.classList.add('spin');

            fetch(routes.refresh, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                if (res.error) {
                    showToast(res.message, 'danger');
                    return;
                }
                renderGempa(res.data);
            })
            .catch(() => showToast('Network error', 'danger'))
            .finally(() => {
                btnRefresh.disabled = false;
                refreshIcon.classList.remove('spin');
            });
        });
    }

    function renderGempa(d) {
        if (!d) return;
        const shakemapHtml = d.shakemap
            ? `<div class="col-md-4 text-center">
                    <p class="text-muted small mb-1">Shakemap</p>
                    <a href="${d.shakemap}" target="_blank">
                        <img src="${d.shakemap}" alt="Shakemap" class="img-fluid rounded shadow-sm shakemap-img">
                    </a>
               </div>`
            : '';

        gempaBody.innerHTML = `
            <div class="row">
                <div class="col-md-8">
                    <table class="table table-borderless table-sm mb-0">
                        <tbody>
                            <tr><th class="text-muted" style="width:160px;"><i class="ti tabler-calendar me-1"></i>Waktu</th><td class="fw-semibold">${esc(d.datetime)}</td></tr>
                            <tr><th class="text-muted"><i class="ti tabler-wave-sine me-1"></i>Magnitudo</th><td><span class="badge bg-danger fs-6">M ${esc(d.magnitude)}</span></td></tr>
                            <tr><th class="text-muted"><i class="ti tabler-arrow-down me-1"></i>Kedalaman</th><td>${esc(d.kedalaman)}</td></tr>
                            <tr><th class="text-muted"><i class="ti tabler-map-pin me-1"></i>Koordinat</th><td>${esc(d.lintang)}, ${esc(d.bujur)}</td></tr>
                            <tr><th class="text-muted"><i class="ti tabler-map-2 me-1"></i>Wilayah</th><td>${esc(d.wilayah)}</td></tr>
                            ${d.potensi ? `<tr><th class="text-muted"><i class="ti tabler-alert-triangle me-1 text-warning"></i>Potensi</th><td class="text-warning fw-semibold">${esc(d.potensi)}</td></tr>` : ''}
                            ${d.dirasakan ? `<tr><th class="text-muted"><i class="ti tabler-hand-stop me-1"></i>Dirasakan</th><td>${esc(d.dirasakan)}</td></tr>` : ''}
                            ${d.maps_url ? `<tr><th class="text-muted"><i class="ti tabler-external-link me-1"></i>Maps</th><td><a href="${d.maps_url}" target="_blank" class="btn btn-sm btn-outline-primary"><i class="ti tabler-map me-1"></i>Lihat di Maps</a></td></tr>` : ''}
                        </tbody>
                    </table>
                </div>
                ${shakemapHtml}
            </div>`;
    }

    // ─── Save auto-send state ─────────────────────────────────────────────
    const formState = document.getElementById('form-state');
    if (formState) {
        formState.addEventListener('submit', function (e) {
            e.preventDefault();
            const fd = new FormData(formState);
            // Ensure auto_send is sent correctly (checkbox may not be in FormData when unchecked)
            const autoSendInput = document.getElementById('auto_send');
            const body = {
                _token:        csrfToken,
                auto_send:     autoSendInput.checked ? 1 : 0,
                poll_interval: fd.get('poll_interval'),
            };

            fetch(routes.state ?? '/cek-gempa/state', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(body),
            })
            .then(r => r.json())
            .then(res => showToast(res.message, res.error ? 'danger' : 'success'))
            .catch(() => showToast('Network error', 'danger'));
        });
    }

    // ─── Add target ───────────────────────────────────────────────────────
    const formTarget  = document.getElementById('form-add-target');
    const targetList  = document.getElementById('target-list');
    const targetType  = document.getElementById('target-type');
    const groupRow    = document.getElementById('group-picker-row');

    if (targetType) {
        targetType.addEventListener('change', function () {
            if (this.value === 'group') {
                groupRow.classList.remove('d-none');
            } else {
                groupRow.classList.add('d-none');
            }
        });
    }

    if (formTarget) {
        formTarget.addEventListener('submit', function (e) {
            e.preventDefault();
            const fd = new FormData(formTarget);
            fetch(routes.targets, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: fd,
            })
            .then(r => r.json())
            .then(res => {
                showToast(res.message, res.error ? 'danger' : 'success');
                if (!res.error) {
                    formTarget.reset();
                    groupRow.classList.add('d-none');
                    reloadTargets();
                }
            })
            .catch(() => showToast('Network error', 'danger'));
        });
    }

    // ─── Load groups ─────────────────────────────────────────────────────
    const btnLoadGroups = document.getElementById('btn-load-groups');
    const groupSelect   = document.getElementById('group-select');
    const targetInput   = document.getElementById('target-input');
    const groupsIcon    = document.getElementById('groups-icon');

    if (btnLoadGroups) {
        btnLoadGroups.addEventListener('click', function () {
            btnLoadGroups.disabled = true;
            groupsIcon.classList.add('spin');

            fetch(routes.groups, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(r => r.json())
            .then(res => {
                if (res.error) {
                    showToast(res.message, 'danger');
                    return;
                }
                groupSelect.innerHTML = '<option value="">-- Pilih Grup --</option>';
                (res.data || []).forEach(g => {
                    const opt = document.createElement('option');
                    opt.value = g.id;
                    opt.textContent = g.name || g.id;
                    groupSelect.appendChild(opt);
                });
            })
            .catch(() => showToast('Network error', 'danger'))
            .finally(() => {
                btnLoadGroups.disabled = false;
                groupsIcon.classList.remove('spin');
            });
        });
    }

    if (groupSelect) {
        groupSelect.addEventListener('change', function () {
            if (this.value && targetInput) {
                targetInput.value = this.value;
            }
        });
    }

    // ─── Toggle / Delete targets (delegated) ─────────────────────────────
    if (targetList) {
        targetList.addEventListener('click', function (e) {
            const toggleBtn = e.target.closest('.btn-toggle-status');
            const deleteBtn = e.target.closest('.btn-delete-target');

            if (toggleBtn) {
                const id = toggleBtn.dataset.id;
                fetch(routes.toggle(id), {
                    method: 'PATCH',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                .then(r => r.json())
                .then(res => {
                    showToast(res.message, res.error ? 'danger' : 'success');
                    if (!res.error) reloadTargets();
                })
                .catch(() => showToast('Network error', 'danger'));
            }

            if (deleteBtn) {
                const id = deleteBtn.dataset.id;
                const confirmMsg = (typeof i18n !== 'undefined' && i18n.confirm_delete)
                    ? i18n.confirm_delete
                    : 'Delete this target?';
                if (!confirm(confirmMsg)) return;

                fetch(routes.destroy(id), {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                .then(r => r.json())
                .then(res => {
                    showToast(res.message, res.error ? 'danger' : 'success');
                    if (!res.error) reloadTargets();
                })
                .catch(() => showToast('Network error', 'danger'));
            }
        });
    }

    function reloadTargets() {
        fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.text())
            .then(html => {
                const parser  = new DOMParser();
                const doc     = parser.parseFromString(html, 'text/html');
                const newList = doc.getElementById('target-list');
                if (newList && targetList) {
                    targetList.innerHTML = newList.innerHTML;
                }
            });
    }

    // ─── Helpers ─────────────────────────────────────────────────────────
    function esc(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function showToast(message, type = 'success') {
        // Use Bootstrap toast if available, else fallback to alert
        if (typeof bootstrap !== 'undefined' && bootstrap.Toast) {
            const container = document.getElementById('toast-container') || createToastContainer();
            const id        = 'toast-' + Date.now();
            const el        = document.createElement('div');
            el.id            = id;
            el.className     = `toast align-items-center text-bg-${type} border-0`;
            el.role          = 'alert';
            el.setAttribute('aria-live', 'assertive');
            el.innerHTML     = `
                <div class="d-flex">
                    <div class="toast-body">${esc(message)}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>`;
            container.appendChild(el);
            new bootstrap.Toast(el, { delay: 4000 }).show();
            el.addEventListener('hidden.bs.toast', () => el.remove());
        } else {
            alert(message);
        }
    }

    function createToastContainer() {
        const c       = document.createElement('div');
        c.id          = 'toast-container';
        c.className   = 'toast-container position-fixed bottom-0 end-0 p-3';
        c.style.zIndex = '9999';
        document.body.appendChild(c);
        return c;
    }

    // ─── CSS keyframe for spin (injected inline if not in stylesheet) ──────
    const style = document.createElement('style');
    style.textContent = '.spin { animation: spin 1s linear infinite; } @keyframes spin { from { transform:rotate(0deg); } to { transform:rotate(360deg); } }';
    document.head.appendChild(style);
});

// Expose stateRoute so form-state JS can use it
if (typeof routes !== 'undefined') {
    routes.state = '/cek-gempa/state';
}
