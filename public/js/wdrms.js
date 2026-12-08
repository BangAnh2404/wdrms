/* WDRMS UI helpers: toast, confirm modal, sidebar, gallery, image preview */
(function () {
    'use strict';

    // ---------- Toast ----------
    window.wdrmsToast = function (message, type) {
        type = type || 'success';
        var wrap = document.getElementById('toastWrap');
        if (!wrap) return;
        var el = document.createElement('div');
        el.className = 'toast toast-lux toast-' + type;
        el.setAttribute('role', 'alert');
        el.innerHTML = '<div class="toast-body"><div class="ti"><i class="bi ' + (type === 'success' ? 'bi-check2' : 'bi-exclamation-lg') + '"></i></div>' +
            '<div class="flex-grow-1"><div class="fw-600 mb-1">' + (type === 'success' ? 'Thành công' : 'Có lỗi xảy ra') + '</div><div class="small text-muted"></div></div>' +
            '<button type="button" class="btn-close btn-sm" data-bs-dismiss="toast"></button></div><div class="bar"></div>';
        el.querySelector('.small').textContent = message;
        wrap.appendChild(el);
        var t = new bootstrap.Toast(el, { delay: 5000 });
        t.show();
        el.addEventListener('hidden.bs.toast', function () { el.remove(); });
    };
    document.querySelectorAll('[data-toast]').forEach(function (n) {
        window.wdrmsToast(n.dataset.toast, n.dataset.type);
    });

    // ---------- Confirm modal ----------
    var modalEl = document.getElementById('confirmModal');
    var pendingForm = null;
    if (modalEl) {
        var modal = new bootstrap.Modal(modalEl);
        var input = modalEl.querySelector('#confirmInput');
        var inputWrap = modalEl.querySelector('#confirmInputWrap');
        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (!f.matches('form[data-confirm]') || f.dataset.confirmed === '1') return;
            e.preventDefault();
            pendingForm = f;
            modalEl.querySelector('#confirmTitle').textContent = f.dataset.confirmTitle || 'Xác nhận thao tác';
            modalEl.querySelector('#confirmText').textContent = f.dataset.confirm;
            var btn = modalEl.querySelector('#confirmOk');
            btn.textContent = f.dataset.confirmButton || 'Xác nhận';
            btn.className = 'btn ' + (f.dataset.confirmDanger !== undefined ? 'btn-danger' : 'btn-lux');
            if (f.dataset.confirmInput) {
                inputWrap.classList.remove('d-none');
                input.value = '';
                input.placeholder = f.dataset.confirmPlaceholder || 'Nhập lý do...';
            } else {
                inputWrap.classList.add('d-none');
            }
            modal.show();
        }, true);
        modalEl.querySelector('#confirmOk').addEventListener('click', function () {
            if (!pendingForm) return;
            if (pendingForm.dataset.confirmInput) {
                if (!input.value.trim()) { input.classList.add('is-invalid'); input.focus(); return; }
                input.classList.remove('is-invalid');
                var h = pendingForm.querySelector('input[name="' + pendingForm.dataset.confirmInput + '"]');
                if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = pendingForm.dataset.confirmInput; pendingForm.appendChild(h); }
                h.value = input.value.trim();
            }
            pendingForm.dataset.confirmed = '1';
            modal.hide();
            pendingForm.submit();
        });
    }

    // ---------- Sidebar (mobile) ----------
    var sb = document.querySelector('.sidebar'), bd = document.querySelector('.sidebar-backdrop');
    document.querySelectorAll('[data-toggle-sidebar]').forEach(function (b) {
        b.addEventListener('click', function () { sb && sb.classList.toggle('show'); bd && bd.classList.toggle('show'); });
    });
    bd && bd.addEventListener('click', function () { sb.classList.remove('show'); bd.classList.remove('show'); });

    // ---------- Gallery ----------
    document.querySelectorAll('.gallery-thumbs img').forEach(function (img) {
        img.addEventListener('click', function () {
            var main = document.querySelector('.gallery-main img');
            if (main) main.src = img.src;
            document.querySelectorAll('.gallery-thumbs img').forEach(function (i) { i.classList.remove('active'); });
            img.classList.add('active');
        });
    });

    // ---------- Image preview ----------
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var box = document.querySelector(inp.dataset.preview);
            if (!box) return;
            box.innerHTML = '';
            Array.prototype.forEach.call(inp.files, function (f) {
                if (!f.type.startsWith('image/')) return;
                var im = document.createElement('img');
                im.className = 'img-preview';
                im.src = URL.createObjectURL(f);
                box.appendChild(im);
            });
        });
    });

    // ---------- Tooltips ----------
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { new bootstrap.Tooltip(el); });

    // ---------- Number formatting helper for money inputs ----------
    document.querySelectorAll('input[data-money]').forEach(function (inp) {
        var hint = document.createElement('div');
        hint.className = 'form-text';
        inp.parentNode.appendChild(hint);
        var upd = function () { hint.textContent = inp.value ? Number(inp.value).toLocaleString('vi-VN') + ' ₫' : ''; };
        inp.addEventListener('input', upd); upd();
    });
})();
