/**
 * ============================================================
 *  PLANTERA SAGELY — JS Import Excel/CSV (Preview & Konfirmasi)
 * ============================================================ */
(function () {
    'use strict';

    document.querySelectorAll('[data-import-modal]').forEach(function (modal) {
        const formPreview = modal.querySelector('[data-import-preview-form]');
        const boxPreview  = modal.querySelector('[data-import-preview-box]');
        const summaryEl   = modal.querySelector('[data-import-summary]');
        const tbodyEl     = modal.querySelector('[data-import-tbody]');
        const btnConfirm  = modal.querySelector('[data-import-confirm-btn]');
        const tokenInput  = modal.querySelector('[data-import-token]');
        const errBox      = modal.querySelector('[data-import-error]');
        const fileInput   = modal.querySelector('input[type="file"]');

        if (!formPreview || !boxPreview || !tbodyEl || !btnConfirm) return;

        function resetPreview() {
            boxPreview.hidden = true;
            tbodyEl.innerHTML = '';
            if (summaryEl) summaryEl.innerHTML = '';
            if (errBox) { errBox.hidden = true; errBox.textContent = ''; }
            btnConfirm.disabled = true;
            if (tokenInput) tokenInput.value = '';
        }

        if (fileInput) {
            fileInput.addEventListener('change', resetPreview);
        }

        formPreview.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                if (typeof showToast === 'function') showToast('Pilih file .xlsx atau .csv dulu', 'warning');
                return;
            }

            const btnSub = formPreview.querySelector('[type="submit"]');
            const origHtml = btnSub ? btnSub.innerHTML : '';
            if (btnSub) {
                btnSub.classList.add('loading');
                btnSub.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Membaca file…';
            }

            const fd = new FormData(formPreview);
            fetch(window.location.href, { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    if (btnSub) {
                        btnSub.classList.remove('loading');
                        btnSub.innerHTML = origHtml;
                    }

                    if (!data || !data.ok) {
                        resetPreview();
                        if (errBox) {
                            errBox.hidden = false;
                            errBox.textContent = (data && data.error) ? data.error : 'Gagal membaca file.';
                        }
                        if (typeof showToast === 'function') {
                            showToast((data && data.error) ? data.error : 'Gagal memproses file', 'warning');
                        }
                        return;
                    }

                    if (errBox) { errBox.hidden = true; errBox.textContent = ''; }

                    const s = data.summary || { total: 0, valid: 0, invalid: 0 };
                    if (summaryEl) {
                        summaryEl.innerHTML =
                            '<span class="badge badge-cream">Total: ' + s.total + '</span> ' +
                            '<span class="badge badge-sage">Valid: ' + s.valid + '</span> ' +
                            (s.invalid > 0 ? '<span class="badge badge-clay">Error: ' + s.invalid + '</span>' : '');
                    }

                    const cols = data.columns || [];
                    tbodyEl.innerHTML = '';
                    (data.rows || []).forEach(function (r) {
                        const tr = document.createElement('tr');

                        const tdRow = document.createElement('td');
                        tdRow.textContent = String(r.row_num || '');
                        tr.appendChild(tdRow);

                        cols.forEach(function (colKey) {
                            const td = document.createElement('td');
                            td.textContent = (r.data && r.data[colKey]) ? String(r.data[colKey]) : '—';
                            tr.appendChild(td);
                        });

                        const tdStatus = document.createElement('td');
                        if (r.valid) {
                            tdStatus.innerHTML = '<span class="badge badge-sage"><i class="fa-solid fa-check"></i> Valid</span>';
                        } else {
                            const span = document.createElement('span');
                            span.className = 'badge badge-clay';
                            span.textContent = (r.errors || ['Tidak valid']).join('; ');
                            tdStatus.appendChild(span);
                        }
                        tr.appendChild(tdStatus);
                        tbodyEl.appendChild(tr);
                    });

                    if (tokenInput) tokenInput.value = data.token || '';
                    btnConfirm.disabled = !(s.valid > 0);
                    btnConfirm.innerHTML = '<i class="fa-solid fa-check"></i> Konfirmasi Import (' + s.valid + ' data valid)';
                    boxPreview.hidden = false;
                })
                .catch(() => {
                    if (btnSub) {
                        btnSub.classList.remove('loading');
                        btnSub.innerHTML = origHtml;
                    }
                    if (typeof showToast === 'function') showToast('Terjadi kesalahan saat membaca file', 'warning');
                });
        });
    });
})();
