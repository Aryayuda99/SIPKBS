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
        passwordToggle.querySelector('.eye-open')?.classList.toggle('d-none', isPasswordVisible);
        passwordToggle.querySelector('.eye-closed')?.classList.toggle('d-none', !isPasswordVisible);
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

    document.querySelectorAll('.period-switch button').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('.period-switch button').forEach((option) => {
                const isSelected = option === button;

                option.classList.toggle('is-selected', isSelected);
                option.setAttribute('aria-pressed', String(isSelected));
            });
        });
    });

    const chartPeriod = document.querySelector('#chart-period');
    const chartPlot = document.querySelector('.chart-plot');
    const chartData = {
        6: [
            ['Jan', 43, 36], ['Feb', 61, 48], ['Mar', 52, 41],
            ['Apr', 76, 53], ['Mei', 66, 49], ['Jun', 91, 59],
        ],
        12: [
            ['Jul', 48, 34], ['Agu', 52, 40], ['Sep', 58, 42], ['Okt', 63, 45],
            ['Nov', 57, 39], ['Des', 70, 51], ['Jan', 43, 36], ['Feb', 61, 48],
            ['Mar', 52, 41], ['Apr', 76, 53], ['Mei', 66, 49], ['Jun', 91, 59],
        ],
    };

    chartPeriod?.addEventListener('change', () => {
        const months = chartData[chartPeriod.value.startsWith('12') ? 12 : 6];

        chartPlot?.replaceChildren(...months.map(([month, income, expense]) => {
            const monthColumn = document.createElement('div');
            monthColumn.className = 'chart-month';

            const bars = document.createElement('div');
            bars.className = 'bar-pair';

            [
                ['chart-bar chart-bar--income', income],
                ['chart-bar chart-bar--expense', expense],
            ].forEach(([className, height]) => {
                const bar = document.createElement('span');
                bar.className = className;
                bar.style.setProperty('--bar-height', `${height}%`);
                bars.append(bar);
            });

            const label = document.createElement('span');
            label.textContent = month;
            monthColumn.append(bars, label);

            return monthColumn;
        }));
    });
});
