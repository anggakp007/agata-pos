document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[data-submit-lock], #productModal form');

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            if (!form.checkValidity()) {
                return;
            }

            form.dataset.submitting = 'true';
            const submitButton = form.querySelector('button[type="submit"], button.btn-success, input[type="submit"]');

            if (!submitButton) {
                return;
            }

            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
            const loadingText = form.dataset.loadingText || 'Menyimpan produk…';
            submitButton.innerHTML = `<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>${loadingText}</span>`;
        });
    });
});
