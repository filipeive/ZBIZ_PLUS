import Swal from 'sweetalert2';

function localeLabels() {
    const lang = (document.documentElement.lang || 'pt').toLowerCase();
    if (lang.startsWith('en')) {
        return {
            title: 'Confirm action',
            confirmText: 'Confirm',
            cancelText: 'Cancel',
        };
    }

    return {
        title: 'Confirmar ação',
        confirmText: 'Confirmar',
        cancelText: 'Cancelar',
    };
}

/**
 * Reusable themed confirmation dialog backed by SweetAlert2.
 * Returns a Promise<boolean> resolving true only when confirmed.
 */
export async function zbConfirm(message, options = {}) {
    const labels = localeLabels();

    if (typeof Swal?.fire !== 'function') {
        return window.confirm(message);
    }

    const result = await Swal.fire({
        icon: options.icon || 'warning',
        title: options.title || labels.title,
        text: message,
        showCancelButton: true,
        confirmButtonText: options.confirmText || labels.confirmText,
        cancelButtonText: options.cancelText || labels.cancelText,
        reverseButtons: true,
        focusCancel: true,
    });

    return Boolean(result.isConfirmed);
}

window.zbConfirm = zbConfirm;

// Intercept forms marked with data-confirm="..."
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
    const message = submitter?.dataset?.confirm || form.dataset.confirm;
    if (!message) return;

    if (form.dataset.zbConfirmed === '1') {
        delete form.dataset.zbConfirmed;
        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    const confirmed = await zbConfirm(message);
    if (!confirmed) return;

    form.dataset.zbConfirmed = '1';
    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit(submitter || undefined);
    } else {
        form.submit();
    }
}, true);
