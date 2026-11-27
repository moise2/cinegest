/*
 * Gestion de la session côté navigateur.
 * - Une activité réelle sur la page (frappe, clic, défilement) prolonge la session (appel discret au serveur).
 * - Une minute avant l'expiration, une fenêtre propose de rester connecté ou de se déconnecter.
 * - À l'expiration, retour à l'écran de connexion. L'état est partagé entre les onglets ouverts.
 */
(() => {
    const meta = document.querySelector('meta[name="cg-session"]');
    if (!meta) return;

    const timeout = Number(meta.dataset.timeout) || 1800;
    const WARN = 60;
    const KEY = 'cg-session';
    let idleAt = Date.now() + Number(meta.dataset.idle) * 1000;   // fin de session pour inactivité
    let maxAt = Date.now() + Number(meta.dataset.max) * 1000;     // fin de session (durée maximale)
    let touchedAt = Date.now();                                   // dernier contact avec le serveur
    let lastInteraction = 0;
    let pinging = false;
    let expired = false;
    let box = null;

    const share = () => { try { localStorage.setItem(KEY, JSON.stringify({ idleAt, maxAt, touchedAt })); } catch (e) { /* stockage indisponible */ } };
    share();
    window.addEventListener('storage', (e) => {
        if (e.key !== KEY || !e.newValue) return;
        try {
            const d = JSON.parse(e.newValue);
            if (d.touchedAt > touchedAt) { idleAt = d.idleAt; maxAt = d.maxAt; touchedAt = d.touchedAt; hide(); }
        } catch (err) { /* valeur illisible */ }
    });

    const expire = () => {
        if (expired) return;
        expired = true;
        window.location.href = meta.dataset.login;
    };
    window.addEventListener('cg:session-expired', expire);

    const ping = async () => {
        if (pinging) return;
        pinging = true;
        try {
            const res = await fetch(meta.dataset.ping, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (res.status === 401) { expire(); return; }
            if (!res.ok) return;
            const d = await res.json();
            touchedAt = Date.now();
            idleAt = touchedAt + d.idle * 1000;
            maxAt = touchedAt + d.max * 1000;
            share();
            hide();
        } catch (e) {
            /* réseau indisponible : nouvel essai au prochain cycle */
        } finally {
            pinging = false;
        }
    };

    const logout = () => {
        const form = document.createElement('form');
        form.method = 'post';
        form.action = meta.dataset.logout;
        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = document.querySelector('meta[name="csrf-token"]')?.content || '';
        form.appendChild(token);
        document.body.appendChild(form);
        form.submit();
    };

    const show = (seconds, final) => {
        if (!box) {
            box = document.createElement('div');
            box.className = 'cg-session';
            box.setAttribute('role', 'alertdialog');
            box.setAttribute('aria-modal', 'true');
            box.setAttribute('aria-labelledby', 'cg-session-title');
            box.innerHTML = `
                <div class="cg-session-card">
                    <span class="cg-session-kicker">Sécurité du compte</span>
                    <h2 id="cg-session-title"></h2>
                    <p class="cg-session-text"></p>
                    <div class="cg-session-count"><b>60</b><span>secondes</span></div>
                    <div class="cg-session-actions">
                        <button type="button" class="cg-session-stay">Rester connecté</button>
                        <button type="button" class="cg-session-out">Se déconnecter</button>
                    </div>
                </div>`;
            box.querySelector('.cg-session-stay').addEventListener('click', ping);
            box.querySelector('.cg-session-out').addEventListener('click', logout);
            document.body.appendChild(box);
            requestAnimationFrame(() => box.classList.add('is-open'));
            box.querySelector(final ? '.cg-session-out' : '.cg-session-stay').focus();
        }
        box.classList.toggle('is-final', final);
        box.querySelector('h2').textContent = final ? 'Votre session arrive à son terme' : 'Votre session va expirer';
        box.querySelector('.cg-session-text').textContent = final
            ? 'Par sécurité, une connexion ne peut pas durer plus longtemps. Enregistrez votre travail : vous devrez vous reconnecter.'
            : 'Sans activité de votre part, vous allez être déconnecté. Souhaitez-vous rester connecté ?';
        box.querySelector('.cg-session-stay').hidden = final;
        box.querySelector('.cg-session-out').textContent = final ? 'Se reconnecter maintenant' : 'Se déconnecter';
        box.querySelector('.cg-session-count b').textContent = String(Math.max(0, Math.ceil(seconds)));
    };

    const hide = () => {
        if (!box) return;
        const el = box;
        box = null;
        el.classList.remove('is-open');
        setTimeout(() => el.remove(), 200);
    };

    // Activité réelle de l'utilisateur
    let throttle = 0;
    const mark = () => {
        const now = Date.now();
        if (now - throttle < 2000) return;
        throttle = now;
        lastInteraction = now;
    };
    ['keydown', 'mousedown', 'touchstart', 'wheel', 'mousemove'].forEach((evt) => document.addEventListener(evt, mark, { passive: true }));

    setInterval(() => {
        if (expired) return;
        const now = Date.now();
        const idleLeft = (idleAt - now) / 1000;
        const maxLeft = (maxAt - now) / 1000;
        // Marge de quelques secondes : le serveur doit avoir constaté l'expiration avant la redirection
        if (idleLeft <= -3 || maxLeft <= -3) { expire(); return; }

        // Activité récente : prolonger discrètement la session (au plus toutes les 5 minutes)
        if (!box && lastInteraction > touchedAt && (now - touchedAt) / 1000 > Math.min(300, timeout / 3)) {
            ping();
            return;
        }

        const left = Math.min(idleLeft, maxLeft);
        if (left <= WARN) {
            show(left, maxLeft <= idleLeft);
        } else if (box) {
            hide();
        }
    }, 1000);
})();
