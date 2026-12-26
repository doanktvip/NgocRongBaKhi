(function () {
    'use strict';

    const cfgEl = document.getElementById('topup-page-config');
    const cfg = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};

    function showToast(msg) {
        if (typeof window.showToast === 'function') {
            window.showToast(msg, 2400);
        }
    }

    function formatNumber(n) {
        return Number(n || 0).toLocaleString('vi-VN');
    }

    function formatDateTime(raw) {
        if (!raw) return '';
        const normalized = String(raw).replace(' ', 'T');
        const dt = new Date(normalized);
        if (Number.isNaN(dt.getTime())) {
            return String(raw);
        }
        const pad = function (v) { return String(v).padStart(2, '0'); };
        return pad(dt.getDate()) + '/' + pad(dt.getMonth() + 1) + '/' + dt.getFullYear()
            + ' ' + pad(dt.getHours()) + ':' + pad(dt.getMinutes());
    }

    function activateTab(target) {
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
    }

    // Chuyển tab Nạp VNĐ / Đổi Hồng Ngọc
    document.querySelectorAll('[data-topup-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateTab(btn.getAttribute('data-topup-tab'));
        });
    });

    // Nút phụ "Nạp thêm VNĐ" ở tab Quy đổi
    document.addEventListener('click', function (e) {
        const btn = e.target instanceof Element ? e.target.closest('[data-switch-topup-tab]') : null;
        if (!btn) return;
        const target = btn.getAttribute('data-switch-topup-tab');
        if (!target) return;
        activateTab(target);
        window.scrollTo({ top: 0, behavior: 'smooth' });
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
                + '<td class="tabular">' + esc(formatDateTime(tx.created_at)) + '</td>'
                + '</tr>';
        }).join('');
    }

    let lastVnd = Number(cfg.initialVnd || 0);
    let pollTimer = null;
    let pollCount = 0;
    const MAX_POLLS = 12; // 12 * 10s = 2 phút

    async function fetchStatus(manual) {
        if (!cfg.statusUrl) return false;
        if (manual && checkBtn) checkBtn.disabled = true;
        if (manual && checkStatus) checkStatus.textContent = 'Đang kiểm tra...';
        try {
            const res = await fetch(cfg.statusUrl, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (data && data.ok) {
                const newVnd = Number(data.vnd || 0);
                if (vndEl) vndEl.textContent = formatNumber(newVnd) + ' đ';
                if (hnEl) hnEl.textContent = formatNumber(data.hong_ngoc);
                if (tnEl) tnEl.textContent = formatNumber(data.tongnap) + ' đ';
                renderTransfers(data.transfers);
                if (checkStatus) {
                    checkStatus.textContent = 'Đã cập nhật lúc ' + new Date().toLocaleTimeString('vi-VN');
                }
                if (newVnd > lastVnd) {
                    const diff = newVnd - lastVnd;
                    lastVnd = newVnd;
                    showToast('Đã nhận +' + formatNumber(diff) + ' đ vào tài khoản!');
                    if (pollTimer) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                    return true;
                }
                lastVnd = newVnd;
                if (manual) {
                    showToast('Đã cập nhật số dư và lịch sử nạp!');
                }
            } else if (manual && checkStatus) {
                checkStatus.textContent = 'Không thể cập nhật trạng thái.';
            }
        } catch (_) {
            if (manual && checkStatus) checkStatus.textContent = 'Lỗi kết nối, vui lòng thử lại.';
        } finally {
            if (manual && checkBtn) checkBtn.disabled = false;
        }
        return false;
    }

    if (checkBtn && cfg.statusUrl) {
        checkBtn.addEventListener('click', function () {
            fetchStatus(true);
        });
    }

    // Tự động kiểm tra giao dịch mỗi 10s (tối đa 2 phút) khi đang ở tab Nạp VNĐ
    if (!cfg.isGuest && cfg.statusUrl) {
        pollTimer = setInterval(function () {
            if (pollCount >= MAX_POLLS) {
                clearInterval(pollTimer);
                pollTimer = null;
                return;
            }
            const bankPane = document.querySelector('[data-topup-pane="bank"]');
            if (!bankPane || bankPane.hidden || document.visibilityState !== 'visible') {
                return;
            }
            pollCount += 1;
            fetchStatus(false);
        }, 10000);
    }
})();
