import Alpine from 'alpinejs';
import Swal from 'sweetalert2';

window.Alpine = Alpine;
window.Swal = Swal;

window.formatCop = (value) => {
    const num = Number(value) || 0;
    return '$' + Math.round(num).toLocaleString('es-CO') + ' COP';
};

window.showNotify = (type, title, text = '') => {
    let stack = document.getElementById('ft-toast-stack');
    if (!stack) {
        stack = document.createElement('div');
        stack.id = 'ft-toast-stack';
        document.body.appendChild(stack);
    }

    const styles = {
        success: {
            iconBg: '#FEF3C7',
            iconColor: '#B45309',
            bar: 'linear-gradient(90deg, #F59E0B, #EA580C)',
            svg: '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>',
        },
        error: {
            iconBg: '#FEE2E2',
            iconColor: '#DC2626',
            bar: 'linear-gradient(90deg, #EF4444, #BE123C)',
            svg: '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>',
        },
        warning: {
            iconBg: '#FFEDD5',
            iconColor: '#C2410C',
            bar: 'linear-gradient(90deg, #F97316, #D97706)',
            svg: '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>',
        },
        info: {
            iconBg: '#E0E7FF',
            iconColor: '#3730A3',
            bar: 'linear-gradient(90deg, #4F46E5, #7C3AED)',
            svg: '<svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z"/></svg>',
        },
    };

    const cfg = styles[type] || styles.info;
    const card = document.createElement('div');
    card.className = 'ft-notify-card';

    const iconWrap = document.createElement('div');
    iconWrap.className = 'ft-notify-icon';
    iconWrap.style.background = cfg.iconBg;
    iconWrap.style.color = cfg.iconColor;
    iconWrap.innerHTML = cfg.svg;

    const body = document.createElement('div');
    body.style.flex = '1';
    body.style.minWidth = '0';

    const h = document.createElement('p');
    h.style.fontFamily = 'Outfit, sans-serif';
    h.style.fontWeight = '800';
    h.style.fontSize = '0.92rem';
    h.style.lineHeight = '1.2';
    h.style.color = '#0F172A';
    h.textContent = title;
    body.appendChild(h);

    if (text) {
        const p = document.createElement('p');
        p.style.fontSize = '0.8rem';
        p.style.lineHeight = '1.35';
        p.style.color = '#475569';
        p.style.marginTop = '0.2rem';
        p.style.wordBreak = 'break-word';
        p.textContent = text;
        body.appendChild(p);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Cerrar');
    closeBtn.style.cssText = 'border:none;background:transparent;color:#94A3B8;font-size:1rem;line-height:1;padding:2px 4px;cursor:pointer;flex-shrink:0;';
    closeBtn.textContent = '✕';

    const bar = document.createElement('div');
    bar.className = 'ft-notify-progress';
    bar.style.background = cfg.bar;

    const dismiss = () => {
        card.classList.remove('ft-show');
        card.classList.add('ft-hide');
        setTimeout(() => card.remove(), 260);
    };

    closeBtn.addEventListener('click', dismiss);
    card.append(iconWrap, body, closeBtn, bar);
    stack.appendChild(card);

    requestAnimationFrame(() => card.classList.add('ft-show'));
    setTimeout(dismiss, 4000);
};

window.copyToClipboard = (text, label = 'Copiado al portapapeles') => {
    navigator.clipboard.writeText(text).then(() => {
        window.showNotify('success', label);
    });
};

window.confirmAction = (event, title, text, confirmText = 'Confirmar') => {
    event.preventDefault();
    const form = event.target;
    Swal.fire({
        icon: 'warning',
        title: title,
        text: text,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    return false;
};

window.promptReject = (event, title, placeholder = 'Escribe el motivo del rechazo...') => {
    event.preventDefault();
    const form = event.target;
    Swal.fire({
        icon: 'error',
        title: title,
        input: 'text',
        inputPlaceholder: placeholder,
        showCancelButton: true,
        confirmButtonText: 'Rechazar',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
    }).then((result) => {
        if (result.isConfirmed) {
            const notesInput = form.querySelector('input[name="admin_notes"]');
            if (notesInput) {
                notesInput.value = result.value || '';
            }
            form.submit();
        }
    });
    return false;
};

// Sanitización estricta en tiempo real para todos los formularios
document.addEventListener('input', (event) => {
    const el = event.target;
    if (!el || (el.tagName !== 'INPUT' && el.tagName !== 'TEXTAREA')) return;

    // Teléfono: estrictamente 10 dígitos numéricos
    if (el.hasAttribute('data-phone-10')) {
        const cleaned = el.value.replace(/\D/g, '').slice(0, 10);
        if (el.value !== cleaned) {
            el.value = cleaned;
        }
        return;
    }

    // Solo números enteros (montos, stock, días, cuentas numéricas)
    if (el.hasAttribute('data-only-numbers')) {
        const max = el.getAttribute('maxlength');
        let cleaned = el.value.replace(/\D/g, '');
        if (max && Number(max) > 0) {
            cleaned = cleaned.slice(0, Number(max));
        }
        if (el.value !== cleaned) {
            el.value = cleaned;
        }
        return;
    }

    // Solo decimales positivos (ej. porcentaje diario)
    if (el.hasAttribute('data-only-decimal')) {
        let cleaned = el.value.replace(/[^0-9.]/g, '');
        const parts = cleaned.split('.');
        if (parts.length > 2) {
            cleaned = parts[0] + '.' + parts.slice(1).join('');
        }
        if (el.value !== cleaned) {
            el.value = cleaned;
        }
        return;
    }

    // Solo letras y espacios (nombres y titulares)
    if (el.hasAttribute('data-only-letters')) {
        const cleaned = el.value.replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]/g, '');
        if (el.value !== cleaned) {
            el.value = cleaned;
        }
        return;
    }

    // Alfanumérico en mayúsculas sin espacios (códigos VIP y promocionales)
    if (el.hasAttribute('data-alphanumeric')) {
        const cleaned = el.value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
        if (el.value !== cleaned) {
            el.value = cleaned;
        }
    }
});

// Bloquear teclas e, E, +, - en campos numéricos
document.addEventListener('keydown', (event) => {
    const el = event.target;
    if (!el || el.tagName !== 'INPUT') return;

    if (el.hasAttribute('data-phone-10') || el.hasAttribute('data-only-numbers')) {
        if (['e', 'E', '+', '-', '.', ','].includes(event.key)) {
            event.preventDefault();
        }
    }
});

Alpine.start();
