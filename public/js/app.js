// Small progressive-enhancement layer. Every feature here is optional:
// forms and links all work without JavaScript.
(() => {
    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
    const root = document.documentElement;

    /* ---------- Theme (light latte / dark espresso) ---------- */
    $$('[data-theme-toggle]').forEach((btn) => btn.addEventListener('click', () => {
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        root.dataset.theme = next;
        localStorage.setItem('theme', next);
    }));

    /* ---------- Mobile sidebar ---------- */
    const toggleNav = (open) => document.body.classList.toggle('nav-open', open);
    $$('[data-nav-toggle]').forEach((btn) => btn.addEventListener('click', (e) => {
        e.stopPropagation();
        toggleNav(!document.body.classList.contains('nav-open'));
    }));
    document.addEventListener('click', (e) => {
        if (document.body.classList.contains('nav-open') && !e.target.closest('.sidebar')) toggleNav(false);
    });

    /* ---------- Dropdowns (<details>): close on outside click / Esc ---------- */
    document.addEventListener('click', (e) => {
        $$('details.dropdown[open]').forEach((d) => { if (!d.contains(e.target)) d.open = false; });
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            $$('details.dropdown[open]').forEach((d) => { d.open = false; });
            toggleNav(false);
        }
    });

    /* ---------- Ctrl/Cmd+K or "/" focuses search ---------- */
    const search = $('#global-search');
    document.addEventListener('keydown', (e) => {
        const typing = /input|textarea|select/i.test(document.activeElement?.tagName || '');
        if (search && ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !typing))) {
            e.preventDefault();
            search.focus();
            search.select();
        }
    });
    const kbd = $('.search kbd');
    if (kbd && !/Mac|iPhone|iPad/.test(navigator.platform)) kbd.textContent = 'Ctrl K';

    /* ---------- Toasts ---------- */
    const toastHost = $('.toasts');
    const dismiss = (t) => { t.classList.add('hide'); setTimeout(() => t.remove(), 300); };
    const wire = (t) => {
        $('button', t)?.addEventListener('click', () => dismiss(t));
        setTimeout(() => dismiss(t), 5000);
    };
    $$('.toast').forEach(wire);
    const toast = (message) => {
        if (!toastHost) return;
        const t = document.createElement('div');
        t.className = 'toast';
        t.setAttribute('role', 'status');
        t.innerHTML = '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/></svg><p></p><button type="button" aria-label="Dismiss">✕</button>';
        $('p', t).textContent = message;
        toastHost.appendChild(t);
        wire(t);
    };

    /* ---------- Copy to clipboard ---------- */
    $$('[data-copy]').forEach((btn) => btn.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(btn.dataset.copy);
            btn.classList.add('copied');
            setTimeout(() => btn.classList.remove('copied'), 1500);
            toast('Copied to clipboard');
        } catch {
            toast('Could not copy – select the text instead');
        }
    }));

    /* ---------- Confirm dialog for destructive forms ---------- */
    const dialog = $('#confirm-dialog');
    let pendingForm = null;
    $$('form[data-confirm]').forEach((form) => form.addEventListener('submit', (e) => {
        if (!dialog || form.dataset.confirmed) return;
        e.preventDefault();
        pendingForm = form;
        $('[data-confirm-title]', dialog).textContent = form.dataset.confirm;
        $('[data-confirm-text]', dialog).textContent = form.dataset.confirmText || 'This cannot be undone.';
        dialog.showModal();
    }));
    dialog?.addEventListener('close', () => {
        if (dialog.returnValue === 'yes' && pendingForm) {
            pendingForm.dataset.confirmed = '1';
            pendingForm.requestSubmit ? pendingForm.requestSubmit() : pendingForm.submit();
        }
        pendingForm = null;
    });

    /* ---------- Show / hide password ---------- */
    $$('[data-reveal]').forEach((btn) => btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.reveal);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        $('.eye', btn).style.display = show ? 'none' : '';
        $('.eye-off', btn).style.display = show ? '' : 'none';
    }));

    /* ---------- Live "passwords match" check on sign-up ---------- */
    $$('[data-password-pair]').forEach((pair) => {
        const [pw, confirm] = $$('input', pair);
        const status = pair.parentElement.querySelector('[data-match-status]');
        if (!pw || !confirm || !status) return;
        const original = status.textContent.trim();
        const check = () => {
            if (!confirm.value) {
                status.textContent = original;
                status.style.color = '';
                confirm.classList.remove('is-invalid');
                return;
            }
            const same = pw.value === confirm.value;
            status.textContent = same ? '✓ Passwords match' : '✕ Passwords don’t match yet';
            status.style.color = same ? 'var(--success)' : 'var(--danger)';
            confirm.classList.toggle('is-invalid', !same);
            confirm.setCustomValidity(same ? '' : 'Passwords don’t match');
        };
        pw.addEventListener('input', check);
        confirm.addEventListener('input', check);
    });

    /* ---------- Chart tooltip ---------- */
    $$('.chart').forEach((chart) => {
        const tip = $('.chart-tip', chart);
        const svg = $('svg', chart);
        $$('.hit', chart).forEach((hit) => {
            const pt = $(`.pt[data-i="${hit.dataset.i}"]`, chart);
            hit.addEventListener('mouseenter', () => {
                const box = svg.getBoundingClientRect();
                const vb = svg.viewBox.baseVal;
                const x = (pt.cx.baseVal.value / vb.width) * box.width;
                const y = (pt.cy.baseVal.value / vb.height) * box.height;
                tip.innerHTML = `<strong>${pt.dataset.count} change${pt.dataset.count === '1' ? '' : 's'}</strong>${pt.dataset.label}`;
                tip.style.left = `${x}px`;
                tip.style.top = `${y}px`;
                tip.classList.add('show');
                pt.classList.add('on');
            });
            hit.addEventListener('mouseleave', () => { tip.classList.remove('show'); pt.classList.remove('on'); });
        });
    });

    /* ---------- Tabs ---------- */
    $$('[data-tabs]').forEach((tabs) => {
        const buttons = $$('button[data-tab]', tabs);
        const show = (id) => {
            buttons.forEach((b) => b.classList.toggle('on', b.dataset.tab === id));
            buttons.forEach((b) => { document.getElementById(b.dataset.tab).hidden = b.dataset.tab !== id; });
        };
        buttons.forEach((b) => b.addEventListener('click', () => show(b.dataset.tab)));
    });

    /* ---------- Avatar dropzone preview ---------- */
    $$('.dropzone').forEach((zone) => {
        const input = $('input[type=file]', zone);
        const preview = $('.preview', zone);
        const label = $('[data-file-label]', zone);
        const showFile = (file) => {
            if (!file) return;
            label.textContent = `${file.name} · ${(file.size / 1024).toFixed(0)} KB`;
            if (file.type.startsWith('image/') && file.type !== 'image/svg+xml') {
                preview.src = URL.createObjectURL(file);
                zone.classList.add('has-file');
            }
        };
        input.addEventListener('change', () => showFile(input.files[0]));
        ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('over'); }));
        ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, () => zone.classList.remove('over')));
        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            if (e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                showFile(input.files[0]);
            }
        });
    });

    /* ---------- Auto-submitting filters ---------- */
    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));

    /* ---------- One-time code input ---------- */
    $$('input.otp').forEach((input) => input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/g, '').slice(0, 6);
        if (input.value.length === 6 && input.dataset.otpSubmit !== undefined) input.form.submit();
    }));
})();
