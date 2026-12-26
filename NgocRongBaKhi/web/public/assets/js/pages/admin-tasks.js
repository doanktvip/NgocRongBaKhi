(function () {
    const cfgEl = document.getElementById('admin-tasks-config');
    const cfg   = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};

    const createMainUrl = cfg.createMainUrl || '/admin/tasks/main';
    const mainBaseUrl   = cfg.mainBaseUrl || '/admin/tasks/main/';
    const subBaseUrl    = cfg.subBaseUrl || '/admin/tasks/subs/';
    const rewardTypes   = Array.isArray(cfg.rewardTypes)
        ? cfg.rewardTypes
        : ['POWER', 'POTENTIAL', 'GOLD', 'GEM', 'RUBY'];

    const mainModal = document.getElementById('taskMainModal');
    const subModal  = document.getElementById('taskSubModal');
    const mainForm  = document.getElementById('taskMainForm');
    const subForm   = document.getElementById('taskSubForm');

    const tmTitle  = document.getElementById('taskMainModalTitle');
    const tmId     = document.getElementById('tm-id');
    const tmActive = document.getElementById('tm-active');
    const tmCode   = document.getElementById('tm-code');
    const tmName   = document.getElementById('tm-name');
    const tmDetail = document.getElementById('tm-detail');

    const tsTitle    = document.getElementById('taskSubModalTitle');
    const tsStep     = document.getElementById('ts-step');
    const tsMax      = document.getElementById('ts-max');
    const tsObj      = document.getElementById('ts-objective');
    const tsName     = document.getElementById('ts-name');
    const tsNotif    = document.getElementById('ts-notify');
    const tsByPlanet = document.getElementById('ts-by-planet');

    function setCardOpen(card, open) {
        const body = card.querySelector('.js-task-body');
        const btn  = card.querySelector('.js-task-toggle');
        if (!body || !btn) return;
        body.hidden = !open;
        card.classList.toggle('is-open', open);
        const count = btn.textContent.match(/\(\d+\)/)?.[0] || '';
        btn.textContent = open ? ('Thu gọn ' + count + ' ▴') : ('Xem các bước ' + count + ' ▾');
    }

    if (window.location.hash && window.location.hash.startsWith('#task-')) {
        const target = document.querySelector(window.location.hash);
        if (target && target.classList.contains('task-card')) {
            setCardOpen(target, true);
        }
    }

    function openModal(modal) {
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeAll() {
        [mainModal, subModal].forEach((m) => {
            if (!m) return;
            m.classList.remove('is-open');
            m.setAttribute('aria-hidden', 'true');
        });
        document.body.style.overflow = '';
    }

    function setRewardInputs(sourceBtn) {
        rewardTypes.forEach((type) => {
            const input = document.getElementById('tm-reward-' + type);
            if (!input) return;
            input.value = sourceBtn ? (sourceBtn.getAttribute('data-reward-' + type) || '0') : '0';
        });
    }

    function prettyJson(raw) {
        if (!raw) return '';
        try {
            return JSON.stringify(JSON.parse(raw), null, 2);
        } catch (err) {
            return raw;
        }
    }

    if (subForm && tsByPlanet) {
        subForm.addEventListener('submit', (e) => {
            const raw = tsByPlanet.value.trim();
            if (raw === '') return;
            try {
                JSON.parse(raw);
            } catch (err) {
                e.preventDefault();
                alert('JSON by_planet không hợp lệ: ' + err.message);
                tsByPlanet.focus();
            }
        });
    }

    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        if (e.target.closest('[data-task-close]')) {
            closeAll();
            return;
        }

        const toggleBtn = e.target.closest('.js-task-toggle');
        if (toggleBtn) {
            const card = toggleBtn.closest('.task-card');
            if (card) {
                const body = card.querySelector('.js-task-body');
                setCardOpen(card, body ? body.hidden : true);
            }
            return;
        }

        const createMainBtn = e.target.closest('.js-task-open-create-main');
        if (createMainBtn && mainForm) {
            const nextId = createMainBtn.getAttribute('data-next-id') || '0';
            mainForm.action = createMainUrl;
            tmTitle.textContent = 'Thêm nhiệm vụ lớn mới';
            tmId.value = nextId;
            tmId.readOnly = false;
            tmActive.value = '1';
            tmCode.value = 'MAIN_' + String(nextId).padStart(2, '0') + '_';
            tmName.value = '';
            tmDetail.value = '';
            setRewardInputs(null);
            openModal(mainModal);
            setTimeout(() => tmCode.focus(), 60);
            return;
        }

        const editMainBtn = e.target.closest('.js-task-open-edit-main');
        if (editMainBtn && mainForm) {
            const id = editMainBtn.getAttribute('data-id') || '0';
            mainForm.action = mainBaseUrl + encodeURIComponent(id) + '/update';
            tmTitle.textContent = 'Sửa nhiệm vụ #' + id;
            tmId.value = id;
            tmId.readOnly = true;
            tmActive.value = editMainBtn.getAttribute('data-active') === '0' ? '0' : '1';
            tmCode.value = editMainBtn.getAttribute('data-code') || '';
            tmName.value = editMainBtn.getAttribute('data-name') || '';
            tmDetail.value = editMainBtn.getAttribute('data-detail') || '';
            setRewardInputs(editMainBtn);
            openModal(mainModal);
            setTimeout(() => tmName.focus(), 60);
            return;
        }

        const createSubBtn = e.target.closest('.js-task-open-create-sub');
        if (createSubBtn && subForm) {
            const mainId = createSubBtn.getAttribute('data-main-id') || '0';
            subForm.action = mainBaseUrl + encodeURIComponent(mainId) + '/subs';
            tsTitle.textContent = 'Thêm bước cho nhiệm vụ #' + mainId;
            tsStep.value = createSubBtn.getAttribute('data-next-step') || '0';
            tsMax.value = '1';
            tsObj.value = 'TALK_NPC';
            tsName.value = '';
            tsNotif.value = '';
            tsByPlanet.value = '';
            openModal(subModal);
            setTimeout(() => tsName.focus(), 60);
            return;
        }

        const editSubBtn = e.target.closest('.js-task-open-edit-sub');
        if (editSubBtn && subForm) {
            const sid = editSubBtn.getAttribute('data-id') || '0';
            subForm.action = subBaseUrl + encodeURIComponent(sid) + '/update';
            tsTitle.textContent = 'Sửa bước nhiệm vụ #' + sid;
            tsStep.value = editSubBtn.getAttribute('data-step') || '0';
            tsMax.value = editSubBtn.getAttribute('data-max-count') || '1';
            tsObj.value = editSubBtn.getAttribute('data-objective-type') || '';
            tsName.value = editSubBtn.getAttribute('data-name') || '';
            tsNotif.value = editSubBtn.getAttribute('data-notify') || '';
            tsByPlanet.value = prettyJson(editSubBtn.getAttribute('data-by-planet') || '');
            openModal(subModal);
            setTimeout(() => tsName.focus(), 60);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAll();
        }
    });
})();
