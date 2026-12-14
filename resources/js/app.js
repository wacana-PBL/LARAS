// Modul Neon Auth & Realtime dipisahkan agar tidak membebani bundle awal halaman publik.
const navProgress = document.getElementById('laras-nav-progress');

const resetNavProgress = () => {
    if (!navProgress) {
        return;
    }
    navProgress.classList.remove('is-active');
};

if (navProgress) {
    window.addEventListener('pageshow', resetNavProgress);

    document.addEventListener('click', (event) => {
        if (
            event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
        ) {
            return;
        }

        const link = event.target.closest('a[href]');
        if (
            !link
            || link.hasAttribute('download')
            || (link.target && link.target !== '_self')
        ) {
            return;
        }

        const href = link.getAttribute('href') || '';
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) {
            return;
        }

        let destination;
        try {
            destination = new URL(link.href, window.location.href);
        } catch (error) {
            return;
        }

        if (destination.origin !== window.location.origin) {
            return;
        }
        if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash) {
            return;
        }

        navProgress.classList.add('is-active');
    });
}

document.querySelectorAll('[data-flash-toast]').forEach((toast) => {
    const close = toast.querySelector('[data-flash-toast-close]');
    const tone = toast.dataset.flashToast;
    let dismissTimer;

    const dismissToast = () => {
        clearTimeout(dismissTimer);
        toast.classList.add('opacity-0', 'translate-y-1', 'transition', 'duration-200');
        setTimeout(() => toast.remove(), 200);
    };

    if (close) {
        close.hidden = false;
        close.addEventListener('click', dismissToast);
    }

    if (tone === 'success' || tone === 'info') {
        const startTimer = () => {
            clearTimeout(dismissTimer);
            dismissTimer = setTimeout(dismissToast, 4500);
        };
        const stopTimer = () => clearTimeout(dismissTimer);

        toast.addEventListener('mouseenter', stopTimer);
        toast.addEventListener('focusin', stopTimer);
        toast.addEventListener('mouseleave', startTimer);
        toast.addEventListener('focusout', startTimer);
        startTimer();
    }
});

const semproUpload = document.querySelector('[data-sempro-upload]');

if (semproUpload) {
    const fileInput = semproUpload.querySelector('#sempro-file');
    const fileError = semproUpload.querySelector('#sempro-file-error');
    const submitButton = semproUpload.querySelector('button[type="submit"]');
    const submitLabel = submitButton.textContent;

    const validateProposalFile = () => {
        const file = fileInput.files[0];
        let error = '';

        if (file && !fileInput.accept.split(',').some((extension) => file.name.toLowerCase().endsWith(extension))) {
            error = 'Pilih berkas PDF, DOC, atau DOCX.';
        } else if (file?.size > Number(fileInput.dataset.maxBytes)) {
            error = 'Ukuran berkas maksimal 10 MB.';
        }

        fileError.textContent = error;
        fileInput.setAttribute('aria-invalid', String(Boolean(error)));

        return !error;
    };

    fileInput.addEventListener('change', validateProposalFile);

    semproUpload.addEventListener('submit', (event) => {
        if (submitButton.disabled || !validateProposalFile()) {
            event.preventDefault();
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Mengunggah…';
        semproUpload.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', () => {
        submitButton.disabled = false;
        submitButton.textContent = submitLabel;
        semproUpload.removeAttribute('aria-busy');
    });
}

// Menu dropdown navigasi: tombol induk hanya membuka daftar, tidak membuka halaman.
// Di perangkat bermouse, menu langsung muncul saat kursor diarahkan ke tombol.
const canHover = window.matchMedia('(hover: hover)').matches;

document.querySelectorAll('[data-nav-dropdown]').forEach((dropdown) => {
    const toggle = dropdown.querySelector('[data-nav-dropdown-toggle]');
    const panel = dropdown.querySelector('[data-nav-dropdown-panel]');

    if (!toggle || !panel) {
        return;
    }

    let closeTimer = null;

    const isOpen = () => dropdown.hasAttribute('data-open');

    const setOpen = (open) => {
        window.clearTimeout(closeTimer);

        if (open) {
            dropdown.setAttribute('data-open', '');
        } else {
            dropdown.removeAttribute('data-open');
        }

        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    toggle.addEventListener('click', () => setOpen(! isOpen()));

    if (canHover) {
        dropdown.addEventListener('mouseenter', () => setOpen(true));
        // Jeda kecil supaya kursor sempat pindah dari tombol ke panel menu.
        dropdown.addEventListener('mouseleave', () => {
            closeTimer = window.setTimeout(() => setOpen(false), 180);
        });
    }

    document.addEventListener('click', (event) => {
        if (!dropdown.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            setOpen(false);
            toggle.focus();
        }
    });
});

// Preferensi warna aksen: pilihan disimpan per perangkat, token brand digeser
// lewat atribut data-accent di <html> (lihat resources/css/app.css).
const ACCENT_KEY = 'laras:accent';
const accentOptions = document.querySelectorAll('[data-accent-option]');

const paintAccent = (active) => {
    accentOptions.forEach((option) => {
        option.setAttribute('aria-pressed', String(option.dataset.accentOption === active));
    });
};

const applyAccent = (name) => {
    if (!name || name === 'oren') {
        delete document.documentElement.dataset.accent;
    } else {
        document.documentElement.dataset.accent = name;
    }
};

const savedAccent = window.localStorage.getItem(ACCENT_KEY) ?? 'oren';
applyAccent(savedAccent);
paintAccent(savedAccent);

accentOptions.forEach((option) => {
    option.addEventListener('click', () => {
        const name = option.dataset.accentOption;
        applyAccent(name);
        paintAccent(name);
        window.localStorage.setItem(ACCENT_KEY, name);
    });
});

// Tombol mata di kolom password: tampilkan atau sembunyikan isi kolom.
document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle);

    if (!input) {
        return;
    }

    const eyeOpen = button.querySelector('[data-eye-open]');
    const eyeClosed = button.querySelector('[data-eye-closed]');

    button.addEventListener('click', () => {
        const shown = input.type === 'password';

        input.type = shown ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(shown));
        button.setAttribute('aria-label', shown ? 'Sembunyikan password' : 'Tampilkan password');
        eyeOpen?.classList.toggle('hidden', shown);
        eyeClosed?.classList.toggle('hidden', !shown);
        input.focus();
    });
});

// Lonceng notifikasi: buka/tutup panel, tutup lewat klik luar atau Escape,
// dan tandai semua notifikasi sudah dibaca.
document.querySelectorAll('[data-notif]').forEach((menu) => {
    const toggle = menu.querySelector('[data-notif-toggle]');
    const panel = menu.querySelector('[data-notif-panel]');

    if (!toggle || !panel) {
        return;
    }

    const setOpen = (open) => {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
    };

    setOpen(false);

    toggle.addEventListener('click', () => setOpen(panel.hidden));

    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });

    menu.querySelector('[data-notif-read-all]')?.addEventListener('click', (event) => {
        const readAllUrl = event.currentTarget.dataset.notifReadAll;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        if (readAllUrl && csrfToken) {
            fetch(readAllUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                credentials: 'same-origin',
            }).catch(() => {});
        }

        menu.querySelectorAll('[data-notif-item]').forEach((item) => {
            item.setAttribute('data-read', 'true');
            item.querySelector('[data-notif-dot]')?.classList.replace('bg-brand', 'bg-transparent');
        });
        menu.querySelector('[data-notif-badge]')?.remove();
        event.currentTarget.remove();
        toggle.setAttribute('aria-label', 'Notifikasi, tidak ada yang belum dibaca');
    });
});

// Popup notifikasi (frame "notif - ..." di Figma): satu mesin untuk semua dialog.
let activeDialog = null;
let lastFocused = null;
let autoAdvance = null;

const openDialog = (id) => {
    const dialog = document.querySelector(`[data-notif-dialog="${id}"]`);

    if (!dialog) {
        return;
    }

    if (!activeDialog) {
        lastFocused = document.activeElement;
    }

    if (activeDialog) {
        activeDialog.hidden = true;
        activeDialog.classList.remove('flex');
    }

    window.clearTimeout(autoAdvance);

    dialog.hidden = false;
    dialog.classList.add('flex');
    document.body.style.overflow = 'hidden';
    activeDialog = dialog;

    (dialog.querySelector('[data-dialog-panel]') ?? dialog).focus();

    if (dialog.dataset.notifAuto) {
        autoAdvance = window.setTimeout(
            () => openDialog(dialog.dataset.notifAuto),
            Number(dialog.dataset.notifDelay || 1600),
        );
    }
};

const closeDialog = () => {
    if (!activeDialog) {
        return;
    }

    window.clearTimeout(autoAdvance);
    activeDialog.hidden = true;
    activeDialog.classList.remove('flex');
    activeDialog = null;
    document.body.style.overflow = '';
    lastFocused?.focus();
    lastFocused = null;
};

// Tombol pemicu: data-notif-open, dengan cek isian kosong atau centang syarat.
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-notif-open]');

    if (opener) {
        const fields = opener.dataset.notifFields;

        if (fields && [...document.querySelectorAll(fields)].some((field) => !field.value.trim())) {
            openDialog(opener.dataset.notifEmpty);
            return;
        }

        const checkbox = opener.dataset.notifCheckbox;

        if (checkbox && !document.querySelector(checkbox)?.checked) {
            openDialog(opener.dataset.notifUnchecked);
            return;
        }

        const dialogEl = document.querySelector(`[data-notif-dialog="${opener.dataset.notifOpen}"]`);
        if (dialogEl) {
            if (opener.dataset.notifTarget) {
                dialogEl.dataset.notifPendingTarget = opener.dataset.notifTarget;
            } else {
                delete dialogEl.dataset.notifPendingTarget;
            }

            if (opener.dataset.notifSubject !== undefined) {
                const subjectEl = dialogEl.querySelector('[data-notif-subject-target]');
                if (subjectEl) {
                    subjectEl.textContent = opener.dataset.notifSubject;
                }
            }
        }

        openDialog(opener.dataset.notifOpen);
        return;
    }

    const action = event.target.closest('[data-notif-act]');

    if (action) {
        const act = action.dataset.notifAct;

        // Kirim form sungguhan: data-notif-act="submit:#id-form" atau "submit:dynamic".
        if (act.startsWith('submit:')) {
            const selector = act.slice(7);
            const targetSelector = selector === 'dynamic' ? activeDialog?.dataset.notifPendingTarget : selector;
            const targetEl = targetSelector ? document.querySelector(targetSelector) : null;

            closeDialog();

            if (targetEl instanceof HTMLFormElement) {
                targetEl.requestSubmit();
            } else if (targetEl instanceof HTMLButtonElement && targetEl.form) {
                targetEl.form.requestSubmit(targetEl);
            }
            return;
        }

        if (act.startsWith('open:')) {
            openDialog(act.slice(5));
            return;
        }

        closeDialog();
        return;
    }

    const link = event.target.closest('[data-notif-href]');

    if (link) {
        window.location.href = link.dataset.notifHref;
        return;
    }

    if (activeDialog && event.target === activeDialog) {
        closeDialog();
    }
});

// Tab dan Shift+Tab berputar di dalam dialog yang terbuka.
const focusablesIn = (dialog) =>
    [...dialog.querySelectorAll('a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])')]
        .filter((element) => !element.hasAttribute('disabled') && element.getClientRects().length > 0);

document.addEventListener('keydown', (event) => {
    if (!activeDialog) {
        return;
    }

    if (event.key === 'Escape') {
        closeDialog();
        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const focusables = focusablesIn(activeDialog);

    if (focusables.length === 0) {
        event.preventDefault();
        return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const atPanel = document.activeElement === activeDialog.querySelector('[data-dialog-panel]');

    if (event.shiftKey && (atPanel || document.activeElement === first)) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
});

// Notifikasi revisi di lonceng menautkan halaman dengan #id popup, jadi popup
// langsung terbuka saat halaman dimuat.
const openDialogFromHash = () => {
    const id = window.location.hash.replace('#', '');

    if (id) {
        openDialog(id);
    }
};

window.addEventListener('hashchange', openDialogFromHash);
openDialogFromHash();

// Pagination sisi klien untuk daftar admin tanpa pagination server-side.
document.querySelectorAll('[data-client-paginate]').forEach((container) => {
    const perPage = Math.max(1, Number(container.dataset.perPage) || 10);
    const label = container.dataset.label || 'data';
    const nav = container.dataset.paginateNav
        ? document.querySelector(container.dataset.paginateNav)
        : null;

    const getAllItems = () => [...container.querySelectorAll('[data-paginate-item]')];
    const getVisibleItems = () => getAllItems().filter((el) => el.dataset.filterHidden !== 'true');

    let currentPage = 1;

    const base = 'inline-flex h-9 min-w-9 items-center justify-center gap-1.5 rounded-lg px-3 text-sm font-medium leading-5 transition-colors';
    const idle = `${base} cursor-pointer border border-line bg-white text-ink hover:border-brand hover:bg-brand-soft hover:text-brand`;
    const active = `${base} border border-brand bg-brand text-white`;
    const disabled = `${base} border border-line bg-white text-muted opacity-50`;
    const ellipsis = 'inline-flex h-9 min-w-9 items-center justify-center px-1 text-sm text-muted';
    const prevIcon = '<svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>';
    const nextIcon = '<svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>';

    const escapeHtml = (value) => String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');

    const render = () => {
        const allItems = getAllItems();
        const items = getVisibleItems();
        const total = items.length;
        const lastPage = Math.max(1, Math.ceil(total / perPage));
        currentPage = Math.min(Math.max(1, currentPage), lastPage);

        const startIdx = (currentPage - 1) * perPage;
        const endIdx = startIdx + perPage;

        allItems.forEach((el) => el.classList.add('hidden'));
        items.slice(startIdx, endIdx).forEach((el) => el.classList.remove('hidden'));

        if (!nav) {
            return;
        }

        const hasPages = total > perPage;
        nav.hidden = !hasPages;
        nav.classList.toggle('flex', hasPages);

        if (!hasPages) {
            nav.innerHTML = '';
            return;
        }

        const start = Math.max(1, currentPage - 2);
        const end = Math.min(lastPage, currentPage + 2);

        const controls = [];

        if (currentPage === 1) {
            controls.push(`<span class="${disabled}" aria-disabled="true">${prevIcon}<span class="hidden sm:inline">Sebelumnya</span></span>`);
        } else {
            controls.push(`<button type="button" data-page="${currentPage - 1}" class="${idle}" aria-label="Halaman sebelumnya">${prevIcon}<span class="hidden sm:inline">Sebelumnya</span></button>`);
        }

        if (start > 1) {
            controls.push(`<button type="button" data-page="1" class="${idle}" aria-label="Halaman 1">1</button>`);
            if (start > 2) {
                controls.push(`<span class="${ellipsis}" aria-hidden="true">…</span>`);
            }
        }

        for (let page = start; page <= end; page += 1) {
            if (page === currentPage) {
                controls.push(`<span class="${active}" aria-current="page">${page}</span>`);
            } else {
                controls.push(`<button type="button" data-page="${page}" class="${idle}" aria-label="Halaman ${page}">${page}</button>`);
            }
        }

        if (end < lastPage) {
            if (end < lastPage - 1) {
                controls.push(`<span class="${ellipsis}" aria-hidden="true">…</span>`);
            }
            controls.push(`<button type="button" data-page="${lastPage}" class="${idle}" aria-label="Halaman ${lastPage}">${lastPage}</button>`);
        }

        if (currentPage < lastPage) {
            controls.push(`<button type="button" data-page="${currentPage + 1}" class="${idle}" aria-label="Halaman berikutnya"><span class="hidden sm:inline">Berikutnya</span>${nextIcon}</button>`);
        } else {
            controls.push(`<span class="${disabled}" aria-disabled="true"><span class="hidden sm:inline">Berikutnya</span>${nextIcon}</span>`);
        }

        nav.innerHTML = `<p class="m-0 text-sm text-slate">Menampilkan <strong class="font-medium text-ink">${startIdx + 1}–${Math.min(endIdx, total)}</strong> dari <strong class="font-medium text-ink">${total}</strong> ${escapeHtml(label)}</p><div class="flex flex-wrap items-center justify-center gap-2">${controls.join('')}</div>`;
    };

    if (nav) {
        nav.addEventListener('click', (event) => {
            const button = event.target.closest('button[data-page]');
            if (!button) {
                return;
            }

            currentPage = Number(button.dataset.page);
            render();
            container.scrollTop = 0;

            if (container.parentElement && getComputedStyle(container.parentElement).overflowY === 'auto') {
                container.parentElement.scrollTop = 0;
            }
        });
    }

    container.addEventListener('paginate:refresh', () => {
        currentPage = 1;
        render();
    });

    render();
});
