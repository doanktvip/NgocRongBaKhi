(function () {
    'use strict';

    const cfgEl = document.getElementById('topup-page-config');
    const cfg = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};

    const toastEl = document.getElementById('topup-toast');
    let toastTimer = null;

    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toastEl.hidden = true;
        }, 2200);
    }

    function formatNumber(n) {
        return Number(n || 0).toLocaleString('en-US');
    }

    // Chuyển tab Nạp VNĐ / Đổi Hồng Ngọc
    document.querySelectorAll('[data-topup-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = btn.getAttribute('data-topup-tab');
            document.querySelectorAll('[data-topup-tab]').forEach(function (b) {
                const active = b.getAttribute('data-topup-tab') === target;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('[data-topup-pane]').forEach(function (pane) {
                pane.hidden = pane.getAttribute('data-topup-pane') !== target;
            });
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', target);
                window.history.replaceState({}, '', url.toString());
            } catch (_) {
                // bỏ qua nếu trình duyệt không hỗ trợ replaceState
            }
        });
    });

    // Cập nhật mã VietQR khi đổi mệnh giá
    const qrImg = document.getElementById('vietqr-img');
    const amountInput = document.getElementById('topup-amount-input');

    function updateQr(rawAmount) {
        if (!qrImg || !cfg.bankAccount) return;
        const minAmt = Number(cfg.minAmount || 10000);
        const amount = Math.max(minAmt, Math.round(Number(rawAmount) || minAmt));
        const params = new URLSearchParams({
            amount: String(amount),
            addInfo: String(cfg.transferCode || ''),
        });
        if (cfg.bankOwner) {
            params.set('accountName', String(cfg.bankOwner));
        }
        const tpl = String(cfg.template || 'compact2');
        qrImg.src = 'https://img.vietqr.io/image/'
            + encodeURIComponent(String(cfg.bankCode || 'MB')) + '-'
            + encodeURIComponent(String(cfg.bankAccount)) + '-'
            + encodeURIComponent(tpl) + '.png?' + params.toString();

        document.querySelectorAll('.topup-amt-btn').forEach(function (b) {
            b.classList.toggle('is-active', Number(b.getAttribute('data-amount')) === amount);
        });
    }

    document.querySelectorAll('.topup-amt-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const amt = Number(btn.getAttribute('data-amount') || 0);
            if (amountInput) amountInput.value = String(amt);
            updateQr(amt);
        });
    });

    if (amountInput) {
        amountInput.addEventListener('change', function () {
            updateQr(amountInput.value);
        });
    }

    // Copy 1 chạm + toast
    document.addEventListener('click', function (e) {
        const btn = e.target instanceof Element ? e.target.closest('[data-copy-text]') : null;
        if (!btn) return;
        const text = btn.getAttribute('data-copy-text') || '';
        if (!text) return;

        const done = function () {
            showToast('Đã sao chép: ' + text);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done);
            return;
        }
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        done();
    });

    // Kiểm tra giao dịch & cập nhật số dư
    const checkBtn = document.getElementById('btn-check-topup');
    const checkStatus = document.getElementById('topup-check-status');
    const vndEl = document.getElementById('balance-vnd');
    const hnEl = document.getElementById('balance-hong-ngoc');
    const tnEl = document.getElementById('balance-tongnap');
    const tbody = document.getElementById('topup-transfers-tbody');

    function renderTransfers(list) {
        if (!tbody || !Array.isArray(list)) return;
        if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-muted text-center">Bạn chưa có giao dịch nạp nào.</td></tr>';
            return;
        }
        const esc = window.escapeHtml || function (v) { return String(v ?? ''); };
        tbody.innerHTML = list.map(function (tx) {
            const st = Number(tx.status || 0);
            const cls = st === 1 ? 'badge--green' : (st === -1 ? 'badge--red' : 'badge--orange');
            const label = st === 1 ? 'Đã cộng' : (st === -1 ? 'Từ chối' : 'Chờ duyệt');
            return '<tr>'
                + '<td class="tabular"><code>' + esc(tx.transaction_id || '') + '</code></td>'
                + '<td class="tabular"><strong>+' + formatNumber(tx.amount) + ' đ</strong></td>'
                + '<td>' + esc(tx.bank_name || '—') + '</td>'
                + '<td>' + esc(tx.description || '') + '</td>'
                + '<td><span class="badge ' + cls + '">' + label + '</span></td>'
                + '<td class="tabular">' + esc(tx.created_at || '') + '</td>'
                + '</tr>';
        }).join('');
    }

    if (checkBtn && cfg.statusUrl) {
        checkBtn.addEventListener('click', async function () {
            checkBtn.disabled = true;
            if (checkStatus) checkStatus.textContent = 'Đang kiểm tra...';
            try {
                const res = await fetch(cfg.statusUrl, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (data && data.ok) {
                    if (vndEl) vndEl.textContent = formatNumber(data.vnd) + ' đ';
                    if (hnEl) hnEl.textContent = formatNumber(data.hong_ngoc);
                    if (tnEl) tnEl.textContent = formatNumber(data.tongnap) + ' đ';
                    renderTransfers(data.transfers);
                    if (checkStatus) checkStatus.textContent = 'Đã cập nhật lúc ' + new Date().toLocaleTimeString('vi-VN');
                    showToast('Đã cập nhật số dư & lịch sử nạp!');
                } else if (checkStatus) {
                    checkStatus.textContent = 'Không thể cập nhật trạng thái.';
                }
            } catch (_) {
                if (checkStatus) checkStatus.textContent = 'Lỗi kết nối, vui lòng thử lại.';
            } finally {
                checkBtn.disabled = false;
            }
        });
    }
})();
