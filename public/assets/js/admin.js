/* CinéGest — interactions du back-office (vanilla JS) */
(() => {
    'use strict';
    const root = document.documentElement;
    const body = document.body;
    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
    const store = {
        get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) { /* indisponible */ } },
    };
    const isDesktop = () => matchMedia('(min-width: 992px)').matches;
    const isDark = () => (root.dataset.theme || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark';

    /* ---- Sidebar : off-canvas mobile / repliable desktop ---- */
    $$('[data-sidebar-toggle]').forEach((btn) => btn.addEventListener('click', () => {
        if (isDesktop()) {
            const collapsed = root.dataset.sidebar === 'collapsed';
            if (collapsed) delete root.dataset.sidebar; else root.dataset.sidebar = 'collapsed';
            store.set('cg-sidebar', collapsed ? 'open' : 'collapsed');
            setTimeout(() => window.dispatchEvent(new Event('resize')), 320);
        } else {
            body.classList.toggle('sidebar-open');
        }
    }));
    $('.sidebar-overlay')?.addEventListener('click', () => body.classList.remove('sidebar-open'));

    /* ---- Thème ---- */
    $$('[data-theme-toggle]').forEach((btn) => btn.addEventListener('click', () => {
        const next = isDark() ? 'light' : 'dark';
        root.dataset.theme = next;
        store.set('cg-theme', next);
        document.dispatchEvent(new CustomEvent('themechange'));
    }));

    /* ---- Plein écran ---- */
    $('[data-fullscreen]')?.addEventListener('click', () => {
        if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
        else document.exitFullscreen?.();
    });

    /* ---- Impression ---- */
    $$('[data-print]').forEach((btn) => btn.addEventListener('click', () => window.print()));

    /* ---- Dropdowns ---- */
    $$('[data-dropdown]').forEach((dd) => {
        $('[data-dropdown-toggle]', dd)?.addEventListener('click', (e) => {
            e.stopPropagation();
            $$('[data-dropdown].open').forEach((o) => o !== dd && o.classList.remove('open'));
            dd.classList.toggle('open');
        });
    });
    document.addEventListener('click', (e) => {
        $$('[data-dropdown].open').forEach((dd) => { if (!dd.contains(e.target)) dd.classList.remove('open'); });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            $$('[data-dropdown].open').forEach((dd) => dd.classList.remove('open'));
            body.classList.remove('sidebar-open');
            closeModal();
        }
    });

    /* ---- Onglets (synchronisés avec ?tab=) ---- */
    $$('[data-tabs]').forEach((tabs) => {
        const buttons = $$('[data-tab]', tabs);
        const panes = $$('[data-pane]', tabs.closest('.card') || document);
        const activate = (name, push) => {
            if (!buttons.some((b) => b.dataset.tab === name)) name = buttons[0]?.dataset.tab;
            buttons.forEach((b) => b.classList.toggle('active', b.dataset.tab === name));
            panes.forEach((p) => p.classList.toggle('active', p.dataset.pane === name));
            if (push) {
                const url = new URL(location.href);
                url.searchParams.set('tab', name);
                history.replaceState(null, '', url);
            }
        };
        buttons.forEach((b) => b.addEventListener('click', () => activate(b.dataset.tab, true)));
        activate(new URLSearchParams(location.search).get('tab') || buttons[0]?.dataset.tab, false);
    });

    /* ---- Modal de confirmation (suppression…) ---- */
    const modal = $('#confirm-modal');
    let pendingForm = null;
    function closeModal() { modal?.classList.remove('open'); pendingForm = null; }
    $$('form[data-confirm]').forEach((form) => form.addEventListener('submit', (e) => {
        if (form.dataset.confirmed) return;
        e.preventDefault();
        if (!modal) { if (confirm(form.dataset.confirm)) { form.dataset.confirmed = '1'; form.submit(); } return; }
        pendingForm = form;
        $('[data-confirm-text]', modal).textContent = form.dataset.confirm;
        modal.classList.add('open');
        $('[data-confirm-ok]', modal).focus();
    }));
    modal?.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
    $('[data-confirm-cancel]', modal || document)?.addEventListener('click', closeModal);
    $('[data-confirm-ok]', modal || document)?.addEventListener('click', () => {
        if (pendingForm) { pendingForm.dataset.confirmed = '1'; pendingForm.submit(); }
        closeModal();
    });

    /* ---- Notifications : rafraîchissement périodique du compteur et alertes ---- */
    const notif = $('[data-notif]');
    if (notif && window.fetch) {
        const countEl = $('[data-notif-count]', notif);
        const listEl = $('[data-notif-list]', notif);
        const summary = $('[data-notif-summary]', notif);
        const readAllBtn = $('[data-notif-readall] button', notif);
        const sideBadge = $('[data-notif-side]');
        const baseTitle = document.title.replace(/^\(\d+\+?\)\s*/, '');
        let lastId = parseInt(notif.dataset.last || '0', 10);
        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const sprite = (document.querySelector('svg.icon use')?.getAttribute('href') || '').split('#')[0];
        const ico = (name) => `<svg class="icon" aria-hidden="true"><use href="${sprite}#i-${esc(name)}"></use></svg>`;

        const setCount = (n, animate) => {
            if (countEl) {
                countEl.hidden = n === 0;
                countEl.textContent = n > 99 ? '99+' : String(n);
                if (animate) { countEl.classList.remove('bump'); void countEl.offsetWidth; countEl.classList.add('bump'); }
            }
            if (sideBadge) { sideBadge.textContent = n; sideBadge.hidden = n === 0; }
            if (summary) summary.textContent = n ? `${n} non lue${n > 1 ? 's' : ''}` : 'Tout est lu';
            if (readAllBtn) readAllBtn.disabled = n === 0;
            document.title = (n ? `(${n > 99 ? '99+' : n}) ` : '') + baseTitle;
        };

        const toastStack = () => $('.toast-stack') || document.body.appendChild(Object.assign(document.createElement('div'), { className: 'toast-stack' }));
        const showToast = (n) => {
            const t = document.createElement('div');
            t.className = 'toast';
            t.innerHTML = `<a class="toast-link" href="${esc(n.url)}"><span class="avatar avatar-icon solid ${esc(n.color)}">${ico(n.icon)}</span>`
                + `<span class="toast-body"><strong>${esc(n.title)}</strong>${n.body ? `<span>${esc(n.body)}</span>` : ''}</span></a>`
                + `<button type="button" aria-label="Fermer">${ico('x')}</button>`;
            toastStack().appendChild(t);
            const close = () => { t.classList.add('hide'); setTimeout(() => t.remove(), 300); };
            t.querySelector('button').addEventListener('click', close);
            setTimeout(close, 8000);
        };

        const prepend = (n) => {
            if (!listEl) return;
            $('.notif-empty', listEl)?.remove();
            const a = document.createElement('a');
            a.className = 'notif-item unread is-new';
            a.href = n.url;
            a.innerHTML = `<span class="avatar avatar-sm avatar-rounded avatar-icon ${esc(n.color)}">${ico(n.icon)}</span>`
                + `<span class="notif-text"><strong>${esc(n.title)}</strong>${n.body ? `<span>${esc(n.body)}</span>` : ''}<small>${esc(n.time)}</small></span>`;
            listEl.prepend(a);
            $$('.notif-item', listEl).slice(10).forEach((el) => el.remove());
        };

        const poll = async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(`${notif.dataset.poll}?after=${lastId}`, { headers: { Accept: 'application/json', 'X-Background': '1' }, credentials: 'same-origin' });
                if (res.status === 401) { window.dispatchEvent(new Event('cg:session-expired')); return; }
                if (!res.ok) return;
                const data = await res.json();
                const fresh = (data.items || []).slice().reverse();
                fresh.forEach((n) => { prepend(n); lastId = Math.max(lastId, n.id); });
                if (fresh.length) {
                    showToast(fresh[fresh.length - 1]);
                    const btn = $('[data-dropdown-toggle]', notif);
                    btn.classList.remove('ring'); void btn.offsetWidth; btn.classList.add('ring');
                }
                setCount(data.unread || 0, fresh.length > 0);
            } catch (e) { /* réseau indisponible : nouvel essai au prochain cycle */ }
        };

        // « Tout lire » sans recharger la page
        $('[data-notif-readall]', notif)?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.currentTarget;
            try {
                const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (res.ok) { $$('.notif-item.unread', notif).forEach((el) => el.classList.remove('unread')); setCount(0, false); }
            } catch (err) { form.submit(); }
        });

        setCount(parseInt(countEl?.hidden ? '0' : (countEl?.textContent || '0'), 10) || 0, false);
        setInterval(poll, 45000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    }

    /* ---- Toasts ---- */
    $$('.toast').forEach((t) => {
        const close = () => { t.classList.add('hide'); setTimeout(() => t.remove(), 300); };
        $('button', t)?.addEventListener('click', close);
        setTimeout(close, 6000);
    });

    /* ---- Aperçu d'image avant téléversement ---- */
    $$('[data-file-input]').forEach((wrap) => {
        const input = $('input[type="file"]', wrap);
        const name = $('[data-file-name]', wrap);
        const show = () => {
            const file = input.files?.[0];
            if (!file) return;
            if (name) name.textContent = file.name;
            wrap.classList.add('has-file');
            if (!file.type.startsWith('image/')) return;
            let img = $('img.file-preview', wrap);
            if (!img) {
                img = document.createElement('img');
                img.className = 'file-preview';
                $('.file-preview', wrap)?.replaceWith(img);
            }
            img.src = URL.createObjectURL(file);
        };
        input?.addEventListener('change', show);
        // Glisser-déposer
        ['dragenter', 'dragover'].forEach((t) => wrap.addEventListener(t, (e) => { e.preventDefault(); wrap.classList.add('is-drag'); }));
        ['dragleave', 'dragend'].forEach((t) => wrap.addEventListener(t, () => wrap.classList.remove('is-drag')));
        wrap.addEventListener('drop', (e) => {
            e.preventDefault();
            wrap.classList.remove('is-drag');
            if (e.dataTransfer?.files?.length && input) { input.files = e.dataTransfer.files; show(); }
        });
    });

    /* ---- Filtres : soumission automatique ---- */
    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));

    /* ---- Contrat : signataire acteur / technicien ---- */
    const sig = $('[data-signataire]');
    if (sig) {
        const sync = () => {
            const type = $('input[name="signataire_type"]:checked')?.value || 'acteur';
            $$('[data-signataire-pane]').forEach((p) => { p.hidden = p.dataset.signatairePane !== type; });
        };
        $$('input[name="signataire_type"]').forEach((r) => r.addEventListener('change', sync));
        sync();
    }

    /* ---- Matrice de permissions : tout cocher par ligne / colonne ---- */
    $$('[data-check-row]').forEach((btn) => btn.addEventListener('click', () => {
        const boxes = $$('input[type="checkbox"]', btn.closest('tr'));
        const all = boxes.every((b) => b.checked);
        boxes.forEach((b) => { b.checked = !all; });
    }));
    $$('[data-check-col]').forEach((btn) => btn.addEventListener('click', () => {
        const boxes = $$(`input[data-action="${btn.dataset.checkCol}"]`);
        const all = boxes.every((b) => b.checked);
        boxes.forEach((b) => { b.checked = !all; });
    }));
    $('[data-check-all]')?.addEventListener('click', () => {
        const boxes = $$('.perm-table input[type="checkbox"]');
        const all = boxes.every((b) => b.checked);
        boxes.forEach((b) => { b.checked = !all; });
    });

    /* ---- Copier dans le presse-papiers ---- */
    $$('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
        const text = btn.dataset.copy || $(btn.dataset.copyTarget)?.innerText || '';
        try {
            await navigator.clipboard.writeText(text);
            const old = btn.innerHTML;
            btn.textContent = 'Copié ✓';
            setTimeout(() => { btn.innerHTML = old; }, 1600);
        } catch (e) { /* presse-papiers indisponible */ }
    }));

    /* ---- QR code 2FA ---- */
    const qr = $('[data-qr]');
    if (qr && window.qrcode) {
        const code = window.qrcode(0, 'M');
        code.addData(qr.dataset.qr);
        code.make();
        qr.innerHTML = code.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
    }

    /* ---- Code 2FA : chiffres uniquement ---- */
    $$('[data-otp]').forEach((input) => input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/g, '').slice(0, 6);
    }));

    /* ---- Tableaux de bord : graphiques ApexCharts ---- */
    const dataEl = $('#dashboard-data');
    if (dataEl && window.ApexCharts) {
        const d = JSON.parse(dataEl.textContent);
        const charts = [];
        const palette = ['#845adf', '#23b7e5', '#26bf94', '#f5b849', '#49b6f5', '#e6533c', '#9c7ae8'];
        const money = (v) => new Intl.NumberFormat('fr-FR', { notation: 'compact', maximumFractionDigits: 1 }).format(v) + ' ' + d.currency;
        const base = () => ({
            chart: { fontFamily: 'Poppins, sans-serif', toolbar: { show: false }, background: 'transparent', foreColor: isDark() ? '#8f949d' : '#8c9097' },
            theme: { mode: isDark() ? 'dark' : 'light' },
            grid: { borderColor: isDark() ? 'rgba(255,255,255,.07)' : '#f1f1f6', strokeDashArray: 3 },
            dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left', fontSize: '12px', markers: { radius: 12 } },
            tooltip: { theme: isDark() ? 'dark' : 'light' },
        });
        const defs = [
            ['#chart-contrats', () => ({
                ...base(),
                chart: { ...base().chart, type: 'area', height: 300 },
                series: [{ name: 'Acteurs', data: d.months.acteurs }, { name: 'Techniciens', data: d.months.techniciens }],
                colors: ['#845adf', '#23b7e5'],
                stroke: { curve: 'smooth', width: 2.5 },
                fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.02 } },
                xaxis: { categories: d.months.labels, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { formatter: (v) => Math.round(v) } },
            })],
            ['#chart-genres', () => ({
                ...base(),
                chart: { ...base().chart, type: 'donut', height: 290 },
                series: d.genres.series, labels: d.genres.labels, colors: palette,
                legend: { position: 'bottom', fontSize: '12px' },
                stroke: { width: 0 },
                plotOptions: { pie: { donut: { size: '78%', labels: { show: true, total: { show: true, label: 'Films', fontSize: '13px' }, value: { fontSize: '22px', fontWeight: 700 } } } } },
            })],
            ['#chart-budgets', () => ({
                ...base(),
                chart: { ...base().chart, type: 'bar', height: 300 },
                series: [{ name: 'Budget', data: d.budgets.series }],
                colors: palette,
                plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '55%', distributed: true } },
                legend: { show: false },
                xaxis: { categories: d.budgets.labels, labels: { formatter: (v) => money(v) } },
                tooltip: { y: { formatter: (v) => money(v) } },
            })],
            ['#chart-statuts', () => ({
                ...base(),
                chart: { ...base().chart, type: 'polarArea', height: 290 },
                series: d.statuts.series, labels: d.statuts.labels, colors: palette,
                legend: { position: 'bottom' }, stroke: { colors: [isDark() ? '#232528' : '#fff'] }, fill: { opacity: 0.85 },
                yaxis: { show: false },
            })],
        ];
        const render = () => {
            charts.splice(0).forEach((c) => c.destroy());
            defs.forEach(([sel, opts]) => {
                const el = $(sel);
                if (el) { const c = new ApexCharts(el, opts()); c.render(); charts.push(c); }
            });
        };
        render();
        document.addEventListener('themechange', render);
    }
})();
