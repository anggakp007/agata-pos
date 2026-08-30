document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-app-toast]').forEach((toast) => {
        const hide = () => {
            toast.style.transition = 'opacity .18s ease, transform .18s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-8px)';
            window.setTimeout(() => toast.remove(), 190);
        };

        const timer = window.setTimeout(hide, 5000);
        toast.querySelector('[data-toast-close]')?.addEventListener('click', () => {
            window.clearTimeout(timer);
            hide();
        });
    });
});
