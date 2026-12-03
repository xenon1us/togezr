(() => {
    'use strict';

    const badge = document.querySelector('#invite-badge');
    const toasts = document.querySelector('#invite-toasts');
    if (!badge || !toasts) return;

    const storageKey = 'togezr.seen-invites.' + document.body.dataset.userId;
    let seen = new Set();
    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
        if (Array.isArray(saved)) seen = new Set(saved);
    } catch {
        // A tab can still remember notifications when storage is disabled.
    }

    function showToast(invitation) {
        const card = document.createElement('article');
        card.className = 'toast';
        card.dataset.invitation = String(invitation.id);

        const title = document.createElement('strong');
        title.textContent = invitation.sender + ' приглашает вас';
        const details = document.createElement('p');
        details.textContent = '«' + invitation.name + '» · ' + invitation.member_count + ' из ' + invitation.capacity + ' мест занято';
        const link = document.createElement('a');
        link.href = '/invitations';
        link.textContent = 'Открыть приглашения';
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.textContent = '×';
        close.setAttribute('aria-label', 'Закрыть уведомление');

        card.append(title, details, link, close);
        toasts.append(card);
        const expiry = setTimeout(() => card.remove(), 10000);
        close.addEventListener('click', () => {
            clearTimeout(expiry);
            card.remove();
        });
    }

    function updateInvitations(pending) {
        badge.textContent = String(pending.length);
        badge.hidden = pending.length === 0;
        badge.setAttribute('aria-label', 'Новых приглашений: ' + pending.length);
        const active = new Set(pending.map(item => String(item.id)));
        for (const card of [...toasts.children]) {
            if (!active.has(card.dataset.invitation)) card.remove();
        }
        let changed = false;
        for (const item of pending) {
            const id = String(item.id);
            if (seen.has(id)) continue;
            showToast(item);
            seen.add(id);
            changed = true;
        }
        if (changed) {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify([...seen]));
            } catch {
                // In-memory tracking is enough for the current page.
            }
        }
    }

    function updateSections(html) {
        const fragment = new DOMParser().parseFromString(html, 'text/html');
        const nextSections = new Map(
            Array.from(fragment.querySelectorAll('[data-live]'), section => [section.dataset.live, section])
        );
        for (const current of document.querySelectorAll('[data-live]')) {
            const updated = nextSections.get(current.dataset.live);
            if (!updated || current.contains(document.activeElement) || current.innerHTML === updated.innerHTML) continue;
            current.replaceChildren(...updated.childNodes);
        }
    }

    let timer;
    let loading = false;
    async function refresh() {
        if (loading) return;
        loading = true;
        clearTimeout(timer);
        try {
            const response = await fetch(window.location.href, {
                headers: { 'X-Togezr-Update': '1' },
                cache: 'no-store'
            });
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }
            if (response.status === 404 && window.location.pathname === '/lobby') {
                window.location.assign('/lobbies');
                return;
            }
            if (!response.ok) return;
            const update = await response.json();
            updateInvitations(update.invitations);
            updateSections(update.html);
        } catch {
            // A temporary connection problem is retried on the next poll.
        } finally {
            loading = false;
            timer = setTimeout(refresh, 2000);
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) refresh();
    });
    refresh();
})();
