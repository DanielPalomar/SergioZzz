import '@fontsource/space-grotesk/400.css';
import '@fontsource/space-grotesk/500.css';
import '@fontsource/space-grotesk/600.css';
import '@fontsource/space-grotesk/700.css';
import 'bootstrap/dist/css/bootstrap.min.css';
import '../css/turnoges.css';
import Alert from 'bootstrap/js/dist/alert';
import Collapse from 'bootstrap/js/dist/collapse';
import Dropdown from 'bootstrap/js/dist/dropdown';
import Modal from 'bootstrap/js/dist/modal';
import Tooltip from 'bootstrap/js/dist/tooltip';
import Alpine from 'alpinejs';

window.bootstrap = { Alert, Collapse, Dropdown, Modal, Tooltip };
window.Alpine = Alpine;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        new Tooltip(el, { trigger: 'hover focus click' });
    });
});

// Cambio de tema Claro / Oscuro persistido en localStorage
window.toggleTurnogesTheme = function () {
    const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    try {
        localStorage.setItem('tg_theme', next);
    } catch (_) {}
};

// Confirmación modal
window.showAppConfirm = function (message, options = {}) {
    return new Promise((resolve) => {
        const modalEl = document.getElementById('globalConfirmModal');
        if (!modalEl) {
            resolve(window.confirm(message));
            return;
        }

        const titleEl = document.getElementById('globalConfirmTitle');
        const msgEl = document.getElementById('globalConfirmMessage');
        const confirmBtn = document.getElementById('globalConfirmBtn');

        if (titleEl) titleEl.textContent = options.title || 'Confirmar acción';
        if (msgEl) msgEl.textContent = message;
        if (confirmBtn) {
            confirmBtn.textContent = options.btnText || 'Confirmar';
            confirmBtn.className = `btn btn-sm ${options.btnClass || 'btn-danger'} px-3`;
        }

        const modalInstance = Modal.getOrCreateInstance(modalEl);
        let confirmed = false;

        const handleConfirmClick = () => {
            confirmed = true;
            modalInstance.hide();
        };

        const handleHidden = () => {
            confirmBtn?.removeEventListener('click', handleConfirmClick);
            modalEl.removeEventListener('hidden.bs.modal', handleHidden);
            resolve(confirmed);
        };

        confirmBtn?.addEventListener('click', handleConfirmClick, { once: true });
        modalEl.addEventListener('hidden.bs.modal', handleHidden, { once: true });
        modalInstance.show();
    });
};

document.addEventListener('submit', (event) => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;
    if (!form || !form.hasAttribute('data-confirm')) return;

    if (form.dataset.confirmApproved === 'true') {
        delete form.dataset.confirmApproved;
        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    window.showAppConfirm(
        form.getAttribute('data-confirm') || '¿Seguro que deseas continuar?',
        {
            title: form.getAttribute('data-confirm-title') || 'Confirmar acción',
            btnText: form.getAttribute('data-confirm-btn') || 'Confirmar',
            btnClass: form.getAttribute('data-confirm-class') || 'btn-danger',
        }
    ).then((approved) => {
        if (approved) {
            form.dataset.confirmApproved = 'true';
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
    });
}, true);

Alpine.start();

// Pantalla de carga y protección contra doble envío
document.addEventListener('DOMContentLoaded', () => {
    const loadingScreen = document.querySelector('[data-loading-screen]');
    if (!loadingScreen) return;

    const showLoadingScreen = () => {
        loadingScreen.classList.remove('d-none');
        loadingScreen.classList.add('d-flex');
        loadingScreen.setAttribute('aria-hidden', 'false');
    };

    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        const form = event.target instanceof HTMLFormElement ? event.target : null;
        if (form && !form.hasAttribute('data-no-loading') && form.checkValidity()) {
            showLoadingScreen();
            const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                setTimeout(() => {
                    submitBtn.disabled = true;
                }, 10);
            }
        }
    });

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const target = event.target instanceof Element ? event.target : null;
        const link = target?.closest('a[href]');
        if (!link || link.hasAttribute('data-no-loading') || link.hasAttribute('data-bs-toggle') || link.hasAttribute('data-bs-target')) {
            return;
        }
        const rawHref = link.getAttribute('href') || '';
        if (rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
            return;
        }
        if (link.target || link.hasAttribute('download') || link.origin !== window.location.origin) {
            return;
        }
        const destination = new URL(link.href, window.location.href);
        if (destination.pathname === window.location.pathname && destination.search === window.location.search) {
            return;
        }
        showLoadingScreen();
    });

    window.addEventListener('pageshow', () => {
        loadingScreen.classList.add('d-none');
        loadingScreen.classList.remove('d-flex');
        loadingScreen.setAttribute('aria-hidden', 'true');
        document.querySelectorAll('button[type="submit"]:disabled, input[type="submit"]:disabled').forEach((btn) => {
            btn.disabled = false;
        });
    });
});
