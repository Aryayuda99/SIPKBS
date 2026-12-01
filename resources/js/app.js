document.addEventListener('DOMContentLoaded', () => {
    const passwordToggle = document.querySelector('[data-password-toggle]');
    const passwordInput = document.querySelector('#password');

    passwordToggle?.addEventListener('click', () => {
        const isPasswordVisible = passwordInput.type === 'password';

        passwordInput.type = isPasswordVisible ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(isPasswordVisible));
        passwordToggle.setAttribute(
            'aria-label',
            isPasswordVisible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi',
        );
        passwordToggle.querySelector('.eye-open')?.classList.toggle('d-none', !isPasswordVisible);
        passwordToggle.querySelector('.eye-closed')?.classList.toggle('d-none', isPasswordVisible);
    });

    document.querySelectorAll('.login-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            form.querySelectorAll('input[required]').forEach((input) => {
                const inputWrap = input.closest('.input-wrap');
                const feedback = inputWrap?.parentElement.querySelector('.invalid-feedback');
                const isInvalid = !input.validity.valid;

                input.classList.toggle('is-invalid', isInvalid);
                inputWrap?.classList.toggle('is-invalid', isInvalid);
                feedback?.classList.toggle('d-block', isInvalid);
            });

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }

            form.classList.add('was-validated');
        });
    });

    document.querySelectorAll('[data-auto-submit]').forEach((input) => {
        input.addEventListener('change', () => input.form?.requestSubmit());
    });
});
