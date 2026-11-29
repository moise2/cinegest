/* CinéGest — interactions du site public */
(() => {
    'use strict';
    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
    const body = document.body;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Défilement : en-tête compact, barre de progression, parallaxe du bandeau */
    const header = $('[data-header]');
    const progress = $('[data-progress]');
    const heroEl = $('.hero');
    let ticking = false;
    const onScroll = () => {
        const y = window.scrollY;
        header?.classList.toggle('is-solid', y > 24);
        if (progress) {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            progress.style.setProperty('--p', max > 0 ? Math.min(1, y / max).toFixed(4) : 0);
        }
        if (heroEl && !reduced && y < heroEl.offsetHeight * 1.2) heroEl.style.setProperty('--sy', y);
        ticking = false;
    };
    onScroll();
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });

    /* Tiroir mobile */
    const setDrawer = (open) => {
        body.classList.toggle('drawer-open', open);
        $$('[data-drawer-open]').forEach((b) => b.setAttribute('aria-expanded', String(open)));
        if (open) setTimeout(() => $('.side .side-link')?.focus({ preventScroll: true }), 300);
    };
    $$('[data-drawer-open]').forEach((b) => b.addEventListener('click', () => setDrawer(!body.classList.contains('drawer-open'))));
    $$('[data-drawer-close]').forEach((b) => b.addEventListener('click', () => setDrawer(false)));

    /* Actualités (cloche) : une actualité consultée disparaît de la liste, pour ce navigateur et pour le compte connecté */
    const news = $('[data-news]');
    if (news) {
        const badge = $('[data-news-count]', news);
        const summary = $('[data-news-summary]', news);
        const toggle = $('[data-news-toggle]', news);
        const readAll = $('[data-news-read]', news);
        const empty = $('.notif-empty', news);
        const endpoint = readAll?.dataset.endpoint;
        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const send = (keys) => {
            if (!endpoint || !keys.length) return;
            const body = new FormData();
            body.append('_token', token);
            keys.forEach((k) => body.append('keys[]', k));
            // sendBeacon survit à la navigation vers la fiche ; fetch en secours
            if (!(navigator.sendBeacon && navigator.sendBeacon(endpoint, body))) {
                fetch(endpoint, { method: 'POST', body, credentials: 'same-origin', keepalive: true }).catch(() => {});
            }
        };
        const update = () => {
            const n = $$('.notif-item[data-key]', news).length;
            badge.hidden = n === 0;
            badge.textContent = n > 9 ? '9+' : String(n);
            summary.textContent = n ? `${n} nouveauté${n > 1 ? 's' : ''} à découvrir` : 'Vous êtes à jour';
            if (empty) empty.hidden = n > 0;
            if (readAll) readAll.hidden = n === 0;
        };
        const remove = (item) => { item.classList.add('is-leaving'); setTimeout(() => { item.remove(); update(); }, 250); };
        if ($$('.notif-item[data-key]', news).length && !reduced) { toggle.classList.add('ring'); setTimeout(() => toggle.classList.remove('ring'), 1200); }
        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = news.classList.toggle('open');
            $('[data-lang]')?.classList.remove('open');
            $('[data-acct]')?.classList.remove('open');
            toggle.setAttribute('aria-expanded', String(open));
        });
        readAll?.addEventListener('click', () => {
            const items = $$('.notif-item[data-key]', news);
            send(items.map((i) => i.dataset.key));
            items.forEach(remove);
        });
        $$('.notif-item[data-key]', news).forEach((i) => i.addEventListener('click', () => send([i.dataset.key])));
        document.addEventListener('click', (e) => { if (!news.contains(e.target)) news.classList.remove('open'); });
    }

    /* Menu du compte */
    const acct = $('[data-acct]');
    if (acct) {
        const btn = $('[data-acct-toggle]', acct);
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = acct.classList.toggle('open');
            btn.setAttribute('aria-expanded', String(open));
            news?.classList.remove('open');
            $('[data-lang]')?.classList.remove('open');
        });
        document.addEventListener('click', (e) => { if (!acct.contains(e.target)) { acct.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); } });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && acct.classList.contains('open')) { acct.classList.remove('open'); btn.focus(); } });
    }
    /* Favoris : ajout / retrait sans rechargement de la page */
    $$('form[data-fav]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = $('button', form);
            btn.disabled = true;
            try {
                const res = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form) });
                if (!res.ok) throw new Error();
                const { favorite } = await res.json();
                btn.classList.toggle('is-on', favorite);
                btn.setAttribute('aria-pressed', String(favorite));
                btn.classList.remove('is-pop'); void btn.offsetWidth; btn.classList.add('is-pop');
                const use = btn.querySelector('.fav-ico use');
                if (use) use.setAttribute('href', use.getAttribute('href').replace(/#i-heart(-fill)?$/, favorite ? '#i-heart-fill' : '#i-heart'));
                const label = $('[data-fav-label]', btn);
                if (label) label.textContent = favorite ? 'Dans mes favoris' : 'Ajouter aux favoris';
                // Dans l'espace personnel, l'élément retiré disparaît de la liste
                const item = form.closest('.acc-item');
                if (item && !favorite) { item.style.transition = 'opacity .3s, transform .3s'; item.style.opacity = '0'; item.style.transform = 'scale(.96)'; setTimeout(() => item.remove(), 300); }
                toast(favorite ? 'Ajouté à vos favoris.' : 'Retiré de vos favoris.');
            } catch (err) {
                form.submit();
            } finally {
                btn.disabled = false;
            }
        });
    });

    /* Message éphémère dans la zone des notifications (mêmes styles que les messages du serveur) */
    function toast(message, type = 'success') {
        let box = $('.toasts');
        if (!box) { box = document.createElement('div'); box.className = 'toasts'; box.setAttribute('role', 'status'); document.body.appendChild(box); }
        const el = document.createElement('div');
        el.className = `toast ${type}`;
        el.textContent = message;
        box.appendChild(el);
        setTimeout(() => el.remove(), 5000);
    }

    /* Langue : traduction automatique de tout le site.
       Mode « api » : API officielle configurée (DeepL, Google Cloud, LibreTranslate), cache serveur + navigateur.
       Mode « google » (sans clé) : traducteur gratuit de Google, chargé uniquement si une autre langue est choisie. */
    const lang = $('[data-lang]');
    if (lang) {
        const toggle = $('[data-lang-toggle]', lang);
        const mode = lang.dataset.langMode || 'google';
        const readLang = () => {
            const m = document.cookie.match(/(?:^|;\s*)cg-lang=([^;]+)/);
            return m ? decodeURIComponent(m[1]) : 'fr';
        };
        const setCookie = (value, maxAge) => {
            document.cookie = `cg-lang=${encodeURIComponent(value)}; path=/; max-age=${maxAge}; SameSite=Lax`;
            // Cookie lu par le traducteur de Google (mode sans clé)
            const g = value ? `/fr/${value}` : '';
            document.cookie = `googtrans=${g}; path=/; max-age=${value ? maxAge : 0}`;
            const host = location.hostname;
            if (host.includes('.') && !/^[\d.]+$/.test(host)) document.cookie = `googtrans=${g}; path=/; domain=.${host}; max-age=${value ? maxAge : 0}`;
        };
        const current = readLang();
        if (current === 'fr') setCookie('', 0); // aucune trace d'une ancienne traduction
        $('[data-lang-current]', lang).textContent = current.slice(0, 2).toUpperCase();
        $$('[data-lang-set]', lang).forEach((b) => {
            const on = b.dataset.langSet === current;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-checked', String(on));
            b.addEventListener('click', () => {
                const code = b.dataset.langSet;
                if (code === current) { lang.classList.remove('open'); return; }
                if (code === 'fr') setCookie('', 0); else setCookie(code, 31536000);
                location.reload();
            });
        });
        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = lang.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
            news?.classList.remove('open');
        });
        document.addEventListener('click', (e) => { if (!lang.contains(e.target)) { lang.classList.remove('open'); toggle.setAttribute('aria-expanded', 'false'); } });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') lang.classList.remove('open'); });

        if (current !== 'fr') {
            if (mode === 'api') translatePage(current, lang.dataset.langUrl, lang);
            else googleTranslate(current, lang);
        }
    }

    /** Traducteur de Google (gratuit, sans clé) : traduit toute la page et les contenus ajoutés ensuite. */
    function googleTranslate(code, ui) {
        document.documentElement.classList.add('is-translated');
        ui?.classList.add('is-loading');
        window.cgTranslateInit = () => {
            /* global google */
            new google.translate.TranslateElement({ pageLanguage: 'fr', autoDisplay: false }, 'gt-host');
            // Déclenche la traduction via la liste interne du widget (en complément du cookie)
            let tries = 0;
            const apply = () => {
                const combo = document.querySelector('.goog-te-combo');
                if (combo && combo.options.length > 1) {
                    combo.value = code;
                    combo.dispatchEvent(new Event('change'));
                    ui?.classList.remove('is-loading');
                } else if (tries++ < 60) {
                    setTimeout(apply, 200);
                } else {
                    ui?.classList.remove('is-loading');
                }
            };
            apply();
        };
        const s = document.createElement('script');
        s.src = 'https://translate.google.com/translate_a/element.js?cb=cgTranslateInit';
        s.async = true;
        s.onerror = () => { ui?.classList.remove('is-loading'); toast('Le service de traduction est inaccessible (connexion internet ?).', 'error'); };
        document.body.appendChild(s);
    }

    /**
     * Traduit les textes visibles de la page : nœuds texte + attributs (placeholder, title, aria-label, alt).
     * Les traductions sont mémorisées dans le navigateur ; les nouveaux contenus (menus, notifications…) sont suivis.
     */
    function translatePage(code, endpoint, ui) {
        const KEY = `cg-tr-${code}`;
        let memo = {};
        try { memo = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) { memo = {}; }
        const save = () => { try { localStorage.setItem(KEY, JSON.stringify(memo)); } catch (e) { /* stockage plein ou indisponible */ } };
        const token = $('meta[name="csrf-token"]')?.content || '';
        const SKIP = 'script, style, noscript, textarea, code, pre, svg, .notranslate, [translate="no"]';
        const ATTRS = ['placeholder', 'title', 'aria-label', 'alt'];
        const worthy = (s) => /\p{L}{2,}/u.test(s);
        const done = new WeakSet();

        const collect = (root) => {
            const jobs = [];
            const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
                acceptNode: (n) => (done.has(n) || !n.parentElement || n.parentElement.closest(SKIP) || !worthy(n.nodeValue) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT),
            });
            for (let n = walker.nextNode(); n; n = walker.nextNode()) {
                const m = n.nodeValue.match(/^(\s*)([\s\S]*?)(\s*)$/);
                jobs.push({ text: m[2], apply: (t) => { n.nodeValue = m[1] + t + m[3]; done.add(n); } });
            }
            const scope = root.nodeType === 1 ? [root, ...root.querySelectorAll('*')] : [];
            scope.forEach((el) => {
                if (el.closest(SKIP)) return;
                ATTRS.forEach((a) => {
                    const v = el.getAttribute(a);
                    if (v && worthy(v) && !el.dataset[`tr${a.replace('-', '')}`]) {
                        jobs.push({ text: v.trim(), apply: (t) => { el.setAttribute(a, t); el.dataset[`tr${a.replace('-', '')}`] = '1'; } });
                    }
                });
            });
            return jobs;
        };

        const run = async (root) => {
            const jobs = collect(root);
            if (!jobs.length) return;
            const missing = [...new Set(jobs.map((j) => j.text).filter((t) => !(t in memo)))];
            for (let i = 0; i < missing.length; i += 60) {
                const batch = missing.slice(i, i + 60);
                const body = new URLSearchParams({ lang: code });
                batch.forEach((t) => body.append('texts[]', t));
                try {
                    const res = await fetch(endpoint, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body });
                    const data = await res.json();
                    if (!data.complete) throw new Error('incomplet');
                    batch.forEach((t, k) => { memo[t] = data.translations[k] ?? t; });
                } catch (e) {
                    ui?.classList.remove('is-loading');
                    toast('La traduction automatique est momentanément indisponible.', 'error');
                    return;
                }
            }
            save();
            jobs.forEach((j) => { if (j.text in memo) j.apply(memo[j.text]); });
        };

        document.documentElement.lang = code;
        ui?.classList.add('is-loading');
        run(document.body).finally(() => ui?.classList.remove('is-loading'));

        // Contenus ajoutés ensuite (pastilles, notifications, messages) : traduits à leur tour
        let pending = new Set();
        let timer = 0;
        new MutationObserver((list) => {
            list.forEach((m) => m.addedNodes.forEach((n) => { if (n.nodeType === 1 || n.nodeType === 3) pending.add(n.nodeType === 3 ? n.parentElement : n); }));
            clearTimeout(timer);
            timer = setTimeout(() => { const nodes = [...pending]; pending = new Set(); nodes.forEach((n) => n && document.body.contains(n) && run(n)); }, 250);
        }).observe(document.body, { childList: true, subtree: true });
    }

    /* Lieux : visuel automatique (Wikimédia) chargé en arrière-plan, un à la fois, sous le dégradé de couleur */
    const visuals = $$('[data-visual]');
    if (visuals.length && 'fetch' in window) {
        const queue = [];
        let busy = 0;
        const next = () => {
            if (busy >= 3 || !queue.length) return;
            busy++;
            const art = queue.shift();
            fetch(art.dataset.visual, { headers: { Accept: 'application/json' } })
                .then((r) => (r.ok ? r.json() : null))
                .then((data) => {
                    if (!data || !data.url) return;
                    const img = new Image();
                    img.alt = '';
                    img.decoding = 'async';
                    img.referrerPolicy = 'no-referrer';
                    img.onload = () => {
                        const tint = document.createElement('span');
                        tint.className = 'art-tint';
                        tint.setAttribute('aria-hidden', 'true');
                        art.prepend(img, tint);
                        if (data.page) {
                            const credit = document.createElement('span');
                            credit.className = 'art-credit';
                            credit.textContent = 'Wikimédia';
                            credit.title = `Photo : Wikimédia Commons — ${data.title}`;
                            art.appendChild(credit);
                        }
                        requestAnimationFrame(() => art.classList.add('has-img', 'img-in'));
                    };
                    img.src = data.url;
                })
                .catch(() => { /* pas de visuel : la carte garde son dégradé */ })
                .finally(() => { busy--; next(); });
        };
        const io = 'IntersectionObserver' in window ? new IntersectionObserver((entries) => entries.forEach((en) => {
            if (en.isIntersecting) { io.unobserve(en.target); queue.push(en.target); next(); }
        }), { rootMargin: '300px 0px' }) : null;
        visuals.forEach((art) => (io ? io.observe(art) : (queue.push(art), next())));
    }

    /* Menus à choix multiples (catégories, nationalités, types…) : recherche, pastilles, compteur */
    $$('[data-ms]').forEach((ms) => {
        const toggle = $('[data-ms-toggle]', ms);
        const search = $('[data-ms-search]', ms);
        const count = $('[data-ms-count]', ms);
        const none = $('[data-ms-none]', ms);
        const boxes = $$('input[type=checkbox]', ms);
        const chips = document.getElementById(ms.dataset.msChips);
        const empty = chips ? $('[data-ms-empty]', chips) : null;
        const fold = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
        const sprite = (toggle.querySelector('use')?.getAttribute('href') || '').replace(/#.*/, '');

        const open = (state) => {
            ms.classList.toggle('open', state);
            toggle.setAttribute('aria-expanded', String(state));
            if (state) setTimeout(() => search.focus({ preventScroll: true }), 60);
        };
        const render = () => {
            const picked = boxes.filter((b) => b.checked);
            if (chips) {
                $$('.catbar-chip', chips).forEach((c) => c.remove());
                picked.forEach((b) => {
                    const chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'catbar-chip';
                    chip.innerHTML = `<span></span><svg class="icon" aria-hidden="true"><use href="${sprite}#i-x"></use></svg>`;
                    chip.firstChild.textContent = b.dataset.label || b.value;
                    chip.setAttribute('aria-label', `Retirer ${b.dataset.label || b.value}`);
                    chip.addEventListener('click', (e) => { e.stopPropagation(); b.checked = false; render(); });
                    chips.insertBefore(chip, chips.querySelector('input') || null);
                });
                if (empty) empty.hidden = picked.length > 0;
                chips.classList.toggle('has-chips', picked.length > 0);
            }
            count.hidden = picked.length === 0;
            count.textContent = String(picked.length);
            const total = picked.reduce((s, b) => s + (parseInt(b.dataset.total, 10) || 0), 0);
            ms.dispatchEvent(new CustomEvent('ms:change', { bubbles: true, detail: { count: picked.length, total } }));
        };

        toggle.addEventListener('click', (e) => { e.stopPropagation(); open(!ms.classList.contains('open')); });
        document.addEventListener('click', (e) => { if (!ms.contains(e.target)) open(false); });
        ms.addEventListener('keydown', (e) => { if (e.key === 'Escape' && ms.classList.contains('open')) { e.stopPropagation(); open(false); toggle.focus(); } });
        boxes.forEach((b) => b.addEventListener('change', render));
        search.addEventListener('input', () => {
            const q = fold(search.value.trim());
            let shown = 0;
            $$('.catbar-opt', ms).forEach((opt) => {
                const ok = !q || fold(opt.dataset.name).includes(q);
                opt.hidden = !ok;
                if (ok) shown++;
            });
            none.hidden = shown > 0;
        });
        // Entrée dans la recherche des catégories : coche (ou décoche) le premier élément correspondant
        search.addEventListener('keydown', (e) => {
            if (e.key !== 'Enter') return;
            e.preventDefault();
            const first = $$('.catbar-opt', ms).find((o) => !o.hidden);
            if (first) { const b = $('input', first); b.checked = !b.checked; render(); search.select(); }
        });
        $('[data-ms-clear]', ms).addEventListener('click', () => { boxes.forEach((b) => { b.checked = false; }); render(); });
        render();
    });

    /* Barre des catégories de l'accueil : le bouton indique le nombre de films correspondants */
    $$('[data-catbar]').forEach((form) => {
        const go = $('[data-catbar-go]', form);
        if (!go) return;
        const base = go.innerHTML;
        form.addEventListener('ms:change', (e) => {
            const { count, total } = e.detail;
            go.innerHTML = count ? base.replace('Voir les films', `Voir ${total} film${total > 1 ? 's' : ''}`) : base;
        });
    });

    /* Icônes flottantes : légère profondeur qui suit la souris */
    $$('[data-floats]').forEach((wrap) => {
        if (reduced || !matchMedia('(hover: hover) and (pointer: fine)').matches) return;
        const section = wrap.parentElement;
        const items = $$('[data-depth]', wrap);
        let frame = 0;
        section.addEventListener('mousemove', (e) => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(() => {
                const r = section.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width - .5;
                const y = (e.clientY - r.top) / r.height - .5;
                items.forEach((el) => {
                    const d = parseFloat(el.dataset.depth) || 1;
                    el.style.setProperty('--mx', `${(-x * 22 * d).toFixed(1)}px`);
                    el.style.setProperty('--my', `${(-y * 18 * d).toFixed(1)}px`);
                });
            });
        });
        section.addEventListener('mouseleave', () => items.forEach((el) => { el.style.setProperty('--mx', '0px'); el.style.setProperty('--my', '0px'); }));
    });

    /* Voiles de soie : rubans de tissu qui ondulent et se vrillent, éclairés selon leur orientation */
    $$('canvas[data-silk]').forEach((canvas) => {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        // Couleurs : ombre, teinte, reflet (RVB) ; position et mouvement relatifs à la section
        const veils = [
            { dark: [30, 60, 170], mid: [72, 110, 236], lite: [214, 225, 255], y: .86, slope: -.50, amp: .07, wid: .34, twist: 1.5, speed: .55, ph: 0.0, alpha: .62 },
            { dark: [190, 40, 52], mid: [236, 98, 104], lite: [255, 226, 228], y: .74, slope: -.34, amp: .09, wid: .24, twist: 2.2, speed: .42, ph: 2.1, alpha: .5 },
            { dark: [168, 182, 220], mid: [232, 238, 252], lite: [255, 255, 255], y: .95, slope: -.46, amp: .06, wid: .30, twist: 1.2, speed: .62, ph: 4.2, alpha: .85 },
            { dark: [70, 100, 210], mid: [150, 175, 255], lite: [240, 244, 255], y: 1.02, slope: -.58, amp: .05, wid: .2, twist: 2.6, speed: .5, ph: 5.3, alpha: .45 },
        ];
        const STEP = 8;
        const STRANDS = 16;
        let w = 0, h = 0, raf = 0, last = 0, visible = true;
        const mix = (a, b, k) => a.map((v, i) => Math.round(v + (b[i] - v) * k));
        const rgba = (c, a) => `rgba(${c[0]},${c[1]},${c[2]},${a.toFixed(3)})`;

        const resize = () => {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            w = canvas.clientWidth; h = canvas.clientHeight;
            canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        };

        const drawVeil = (v, t) => {
            const T = t * v.speed;
            const n = Math.ceil(w / STEP) + 2;
            const xs = [], cy = [], half = [], th = [];
            for (let i = 0; i < n; i++) {
                const x = i * STEP - STEP;
                const u = x / w;
                xs.push(x);
                cy.push(h * (v.y + v.slope * u + v.amp * Math.sin(u * 5.4 + T * .9 + v.ph) + v.amp * .45 * Math.sin(u * 12.5 - T * 1.25 + v.ph * 1.7)));
                // Angle de vrille : le ruban se retourne quand cos(θ) change de signe
                const a = u * v.twist * Math.PI + Math.sin(T * .7 + v.ph + u * 3.1) * 1.15 + T * .35;
                th.push(a);
                half.push(h * v.wid * .5 * Math.cos(a));
            }

            // Corps du tissu : dégradé le long du ruban calculé d'après l'éclairage de chaque section
            const g = ctx.createLinearGradient(0, 0, w, 0);
            for (let i = 0; i < n; i += 3) {
                const facing = Math.abs(Math.cos(th[i]));
                const light = .5 + .5 * Math.sin(th[i] + .9);              // orientation vers la lumière
                const spec = Math.pow(Math.max(0, Math.sin(th[i] + .9)), 18); // reflet satiné
                let c = light < .5 ? mix(v.dark, v.mid, light * 2) : mix(v.mid, v.lite, (light - .5) * 2);
                if (Math.cos(th[i]) < 0) c = mix(c, v.dark, .18);           // envers légèrement plus sombre
                c = mix(c, [255, 255, 255], spec * .8);
                const pos = Math.min(1, Math.max(0, xs[i] / w));
                g.addColorStop(pos, rgba(c, v.alpha * (.45 + .55 * facing) + spec * .2));
            }
            ctx.beginPath();
            ctx.moveTo(xs[0], cy[0] - half[0]);
            for (let i = 1; i < n; i++) ctx.lineTo(xs[i], cy[i] - half[i]);
            for (let i = n - 1; i >= 0; i--) ctx.lineTo(xs[i], cy[i] + half[i]);
            ctx.closePath();
            ctx.fillStyle = g;
            // Ombre portée douce : le voile flotte au-dessus du fond
            ctx.shadowColor = 'rgba(20, 32, 90, .14)';
            ctx.shadowBlur = 26;
            ctx.shadowOffsetY = 14;
            ctx.fill();
            ctx.shadowColor = 'transparent';
            ctx.shadowBlur = 0;
            ctx.shadowOffsetY = 0;

            // Fibres : fines lignes qui se resserrent dans les plis
            ctx.lineWidth = .6;
            for (let k = 1; k < STRANDS; k++) {
                const s = k / STRANDS * 2 - 1;
                ctx.beginPath();
                for (let i = 0; i < n; i++) {
                    const y = cy[i] + s * half[i];
                    if (i) ctx.lineTo(xs[i], y); else ctx.moveTo(xs[i], y);
                }
                ctx.strokeStyle = k % 2 ? rgba(v.lite, .16) : rgba(v.dark, .07);
                ctx.stroke();
            }

            // Ourlets : bords nets et lumineux comme sur un vrai voile
            ctx.lineWidth = 1.1;
            [-1, 1].forEach((side) => {
                ctx.beginPath();
                for (let i = 0; i < n; i++) {
                    const y = cy[i] + side * half[i];
                    if (i) ctx.lineTo(xs[i], y); else ctx.moveTo(xs[i], y);
                }
                ctx.strokeStyle = rgba(side < 0 ? v.lite : v.dark, side < 0 ? .55 : .18);
                ctx.stroke();
            });
        };

        const draw = (now) => {
            const t = now / 1000;
            ctx.clearRect(0, 0, w, h);
            veils.forEach((v) => drawVeil(v, t));
        };
        const loop = (now) => {
            raf = requestAnimationFrame(loop);
            if (now - last < 33) return; // ~30 images/s suffisent pour un mouvement fluide et économe
            last = now;
            draw(now);
        };
        const start = () => { if (!raf && visible && !reduced) raf = requestAnimationFrame(loop); };
        const stop = () => { cancelAnimationFrame(raf); raf = 0; };

        resize();
        draw(4000);
        if ('ResizeObserver' in window) new ResizeObserver(() => { resize(); draw(last || 4000); }).observe(canvas);
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([en]) => { visible = en.isIntersecting; if (visible) start(); else stop(); }).observe(canvas);
        } else {
            start();
        }
        document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
    });

    /* Recherche de l'en-tête : bandeau ouvert au clic sur la loupe */
    const tsearch = $('[data-tsearch]');
    const tsToggle = $('[data-tsearch-toggle]');
    if (tsearch && tsToggle) {
        const input = $('input', tsearch);
        const focusables = $$('input, button', tsearch);
        const setSearch = (open) => {
            body.classList.toggle('search-open', open);
            tsearch.setAttribute('aria-hidden', String(!open));
            tsToggle.setAttribute('aria-expanded', String(open));
            focusables.forEach((el) => { el.tabIndex = open ? 0 : -1; });
            if (open) setTimeout(() => { input.focus(); input.select(); }, 80);
        };
        tsToggle.addEventListener('click', (e) => { e.stopPropagation(); setSearch(!body.classList.contains('search-open')); });
        $('[data-tsearch-close]', tsearch).addEventListener('click', () => { setSearch(false); tsToggle.focus(); });
        tsearch.addEventListener('submit', (e) => { if (input.value.trim() === '' && !tsearch.querySelector('input[type=checkbox]:checked')) { e.preventDefault(); input.focus(); } });
        document.addEventListener('click', (e) => { if (body.classList.contains('search-open') && !tsearch.contains(e.target)) setSearch(false); });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && body.classList.contains('search-open')) { setSearch(false); tsToggle.focus(); }
            // Raccourci : « / » ouvre la recherche (hors champ de saisie)
            if (e.key === '/' && !body.classList.contains('search-open') && !/input|textarea|select/i.test(document.activeElement?.tagName || '')) { e.preventDefault(); setSearch(true); }
        });
    }

    /* Recherche dépliable dans l'en-tête */
    const search = $('[data-search]');
    if (search) {
        const input = $('input', search);
        $('button', search).addEventListener('click', () => {
            if (search.classList.contains('is-open') && input.value.trim() !== '') { search.submit(); return; }
            search.classList.add('is-open');
            input.focus();
        });
        input.addEventListener('blur', () => { if (input.value.trim() === '') search.classList.remove('is-open'); });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (body.classList.contains('drawer-open')) setDrawer(false);
        search?.classList.remove('is-open');
    });

    /* Bandeau : diaporama en boucle avec fondu */
    const hero = $('[data-hero]');
    if (hero) {
        const slides = $$('[data-slide]', hero);
        const pager = $('[data-hero-pager]', hero);
        const dots = pager ? $$('button', pager) : [];
        const delay = 8000;
        let index = 0;
        let timer = null;
        hero.style.setProperty('--hero-delay', delay + 'ms');

        const show = (i) => {
            index = (i + slides.length) % slides.length;
            slides.forEach((s, k) => s.classList.toggle('is-active', k === index));
            dots.forEach((d, k) => {
                d.classList.remove('is-active');
                if (k === index) { void d.offsetWidth; d.classList.add('is-active'); }
            });
        };
        const start = () => { stop(); if (slides.length > 1 && !reduced) timer = setInterval(() => show(index + 1), delay); };
        const stop = () => { clearInterval(timer); timer = null; };

        dots.forEach((d, k) => d.addEventListener('click', () => { show(k); start(); }));
        hero.addEventListener('mouseenter', () => { stop(); pager?.classList.add('is-paused'); });
        hero.addEventListener('mouseleave', () => { pager?.classList.remove('is-paused'); show(index); start(); });

        // Balayage tactile
        let x0 = null;
        hero.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
        hero.addEventListener('touchend', (e) => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 50) { show(index + (dx < 0 ? 1 : -1)); start(); }
            x0 = null;
        });
        document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
        start();
    }

    /* Vitrine 3D : carte centrale mise en avant, voisines réduites et estompées */
    $$('[data-showcase]').forEach((sc) => {
        const cards = $$('[data-sc-card]', sc);
        const infos = $$('[data-sc-info]', sc);
        const n = cards.length;
        if (!n) return;
        let active = Math.min(n - 1, parseInt(sc.dataset.start || '0', 10));
        let timer = null;
        const render = () => {
            cards.forEach((card, i) => {
                let o = i - active;
                if (n > 2) { if (o > n / 2) o -= n; if (o < -n / 2) o += n; }
                const a = Math.abs(o);
                card.style.setProperty('--o', o);
                card.style.setProperty('--m', Math.sign(o) * (a === 0 ? 0 : a === 1 ? 1.03 : a === 2 ? 1.86 : 2.5));
                card.style.setProperty('--s', a === 0 ? 1.12 : a === 1 ? .86 : .72);
                card.style.setProperty('--op', a >= 3 ? 0 : a === 2 ? .55 : 1);
                card.style.setProperty('--z', 10 - a);
                card.classList.toggle('is-active', a === 0);
                card.classList.toggle('is-hidden', a >= 3);
                card.setAttribute('tabindex', a >= 3 ? '-1' : '0');
            });
            infos.forEach((info, i) => info.classList.toggle('is-active', i === active));
        };
        const go = (i) => { active = (i + n) % n; render(); };
        const stop = () => { clearInterval(timer); timer = null; };
        const play = () => { stop(); if (!reduced && n > 1) timer = setInterval(() => go(active + 1), 5000); };
        cards.forEach((card, i) => card.addEventListener('click', (e) => {
            if (i !== active) { e.preventDefault(); go(i); play(); }
        }));
        $('[data-sc-prev]', sc)?.addEventListener('click', () => { go(active - 1); play(); });
        $('[data-sc-next]', sc)?.addEventListener('click', () => { go(active + 1); play(); });
        sc.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') { go(active - 1); play(); }
            if (e.key === 'ArrowRight') { go(active + 1); play(); }
        });
        let x0 = null;
        sc.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
        sc.addEventListener('touchend', (e) => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 40) { go(active + (dx < 0 ? 1 : -1)); play(); }
            x0 = null;
        });
        sc.addEventListener('mouseenter', stop);
        sc.addEventListener('mouseleave', play);
        render();
        play();
    });

    /* Rangées : flèches de défilement */
    $$('[data-rail]').forEach((rail) => {
        const track = $('.rail-track', rail);
        const prev = $('[data-rail-prev]', rail);
        const next = $('[data-rail-next]', rail);
        const update = () => {
            prev.disabled = track.scrollLeft < 8;
            next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 8;
        };
        const page = (dir) => {
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            const pad = parseFloat(getComputedStyle(track).paddingLeft) + parseFloat(getComputedStyle(track).paddingRight);
            track.scrollBy({ left: dir * (track.clientWidth - pad + gap), behavior: reduced ? 'auto' : 'smooth' });
        };
        prev.addEventListener('click', () => page(-1));
        next.addEventListener('click', () => page(1));
        track.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        update();
    });

    /* Apparition au défilement : blocs (.reveal) et éléments en cascade (grilles, rangées) */
    const groups = $$('.rail-track, .gb-tiles, .affiche-grid, .grid, .grid-people, .grid-places, .cast, .episodes, .overview-grid');

    /* Chiffres clés : comptage animé quand la section devient visible */
    const counters = $$('[data-count]');
    if (counters.length && 'IntersectionObserver' in window && !reduced) {
        const run = (el) => {
            const end = parseInt(el.dataset.count, 10) || 0;
            const t0 = performance.now();
            const step = (t) => {
                const k = Math.min(1, (t - t0) / 1200);
                el.textContent = Math.round(end * (1 - Math.pow(1 - k, 3))).toLocaleString('fr-FR');
                if (k < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        };
        const co = new IntersectionObserver((entries) => entries.forEach((en) => {
            if (en.isIntersecting) { run(en.target); co.unobserve(en.target); }
        }), { threshold: .6 });
        counters.forEach((el) => co.observe(el));
    }
    groups.forEach((g) => {
        g.dataset.stagger = '';
        Array.from(g.children).forEach((child, i) => child.style.setProperty('--i', i % 12));
    });
    const animated = [...$$('.reveal'), ...groups];
    if ('IntersectionObserver' in window && !reduced) {
        const io = new IntersectionObserver((entries) => entries.forEach((en) => {
            if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
        }), { rootMargin: '0px 0px -10% 0px', threshold: .08 });
        animated.forEach((el) => io.observe(el));
    } else {
        animated.forEach((el) => el.classList.add('is-in'));
    }

    /* Affiches : légère inclinaison 3D qui suit la souris */
    if (matchMedia('(hover: hover) and (pointer: fine)').matches && !reduced) {
        $$('.card').forEach((card) => {
            card.addEventListener('mousemove', (e) => {
                const r = card.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width - .5;
                const y = (e.clientY - r.top) / r.height - .5;
                card.style.setProperty('--ry', (x * 10).toFixed(2) + 'deg');
                card.style.setProperty('--rx', (y * -10).toFixed(2) + 'deg');
            });
            card.addEventListener('mouseleave', () => { card.style.removeProperty('--rx'); card.style.removeProperty('--ry'); });
        });
    }

    /* Notifications */
    $$('.toast').forEach((t) => {
        const close = () => { t.classList.add('hide'); setTimeout(() => t.remove(), 300); };
        $('button', t)?.addEventListener('click', close);
        setTimeout(close, 5500);
    });

    /* Formulaires */
    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));
    $$('[data-toggle-password]').forEach((btn) => btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('input');
        input.type = input.type === 'password' ? 'text' : 'password';
    }));
    $$('[data-otp]').forEach((input) => input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/g, '').slice(0, 6);
        if (input.value.length === 6) input.form.requestSubmit();
    }));

    /* Application installable / hors ligne */
    const sw = document.documentElement.dataset.sw;
    if ('serviceWorker' in navigator && sw) {
        window.addEventListener('load', () => navigator.serviceWorker.register(sw).catch(() => {}));
    }
})();
