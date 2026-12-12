document.querySelectorAll('[data-flash-toast]').forEach((toast) => {
    const close = toast.querySelector('[data-flash-toast-close]');

    close.hidden = false;
    close.addEventListener('click', () => toast.remove());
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
        menu.querySelectorAll('[data-notif-item]').forEach((item) => {
            item.setAttribute('data-read', 'true');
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

        openDialog(opener.dataset.notifOpen);
        return;
    }

    const action = event.target.closest('[data-notif-act]');

    if (action) {
        const act = action.dataset.notifAct;

        // Kirim form sungguhan: data-notif-act="submit:#id-form".
        if (act.startsWith('submit:')) {
            const form = document.querySelector(act.slice(7));

            closeDialog();
            form?.requestSubmit();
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
