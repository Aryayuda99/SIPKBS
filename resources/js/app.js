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

    const modals = [...document.querySelectorAll('[data-modal]')];
    let activeModal = null;
    let previousFocus = null;

    const closeModal = () => {
        if (!activeModal) return;

        activeModal.hidden = true;
        activeModal = null;
        document.body.classList.remove('modal-open');
        previousFocus?.focus();
    };

    const openModal = (modal, trigger = null) => {
        if (!modal) return;

        if (activeModal) activeModal.hidden = true;
        previousFocus = trigger ?? document.activeElement;
        activeModal = modal;
        modal.hidden = false;
        document.body.classList.add('modal-open');
        modal.querySelector('input:not([type="hidden"]), select, button, a')?.focus();
    };

    document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
        trigger.addEventListener('click', () => openModal(document.getElementById(trigger.dataset.openModal), trigger));
    });

    document.querySelectorAll('[data-close-modal]').forEach((trigger) => {
        trigger.addEventListener('click', closeModal);
    });

    modals.forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeModal();
    });

    document.querySelectorAll('[data-open-detail]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modal = document.getElementById('work-detail-modal');
            const data = trigger.dataset;
            const setText = (id, value) => {
                const element = document.getElementById(id);
                if (element) element.textContent = value || '—';
            };

            setText('detail-code', data.code);
            setText('detail-customer', [data.customer, data.service].filter(Boolean).join(' · '));
            setText('detail-value', data.value);
            setText('detail-date', data.date);
            setText('detail-phone', data.phone);
            setText('detail-work-address', data.workAddress);

            const status = document.getElementById('detail-status');
            if (status) {
                status.textContent = data.status || '—';
                status.classList.toggle('status-pill--complete', (data.status || '').toLowerCase() === 'selesai');
                status.classList.toggle('status-pill--pending', (data.status || '').toLowerCase() !== 'selesai');
            }

            const costList = document.getElementById('detail-cost-list');
            const costs = JSON.parse(data.costs || '[]');
            let totalCosts = 0;
            if (costList) {
                costList.replaceChildren();
                if (costs.length === 0) {
                    const emptyMessage = document.createElement('p');
                    emptyMessage.textContent = 'Biaya belum tercatat.';
                    costList.append(emptyMessage);
                } else {
                    costs.forEach((cost) => {
                        const row = document.createElement('div');
                        const label = document.createElement('span');
                        const amount = document.createElement('strong');
                        const value = Number(cost.nominal) || 0;

                        label.textContent = cost.jenis;
                        amount.textContent = `Rp${new Intl.NumberFormat('id-ID').format(value)}`;
                        row.append(label, amount);
                        costList.append(row);
                        totalCosts += value;
                    });
                }
            }

            const serviceValue = Number((data.value || '').replace(/[^\d]/g, '')) || 0;
            setText('detail-cost-total', `Rp${new Intl.NumberFormat('id-ID').format(totalCosts)}`);
            const workNet = document.getElementById('detail-work-net');
            if (workNet) workNet.classList.toggle('is-pending', data.paid !== 'true');
            setText('detail-work-net', data.paid === 'true'
                ? `Rp${new Intl.NumberFormat('id-ID').format(serviceValue - totalCosts)}`
                : 'Menunggu pembayaran');

            const editLink = document.getElementById('detail-edit-link');
            if (editLink) {
                editLink.href = data.editUrl || '#';
                editLink.hidden = data.paid === 'true';
            }

            openModal(modal, trigger);
        });
    });

    const customerId = document.getElementById('pelanggan-id');
    const customerName = document.getElementById('customer-name');
    const customerPhone = document.getElementById('customer-phone');
    const customerAddress = document.getElementById('customer-address');
    const workAddress = document.getElementById('work-address');
    const workAddressField = document.getElementById('work-address-field');
    const differentWorkAddress = document.getElementById('different-work-address');
    const customerOptions = [...document.querySelectorAll('#known-customers option')];

    const syncCustomer = () => {
        if (!customerId || !customerName || !customerPhone || !customerAddress) return;

        const customer = customerOptions.find((option) => option.value.trim().toLocaleLowerCase() === customerName.value.trim().toLocaleLowerCase());
        const isExistingCustomer = Boolean(customer);
        customerId.value = customer?.dataset.id ?? 'baru';
        customerPhone.readOnly = isExistingCustomer;
        customerAddress.readOnly = isExistingCustomer;
        customerPhone.required = !isExistingCustomer;
        customerAddress.required = !isExistingCustomer;

        if (customer) {
            customerPhone.value = customer.dataset.phone ?? '';
            customerAddress.value = customer.dataset.address ?? '';
        }

        syncWorkAddress();
    };

    function syncWorkAddress() {
        if (!customerAddress || !workAddress || !workAddressField || !differentWorkAddress) return;

        if (customerId?.value !== 'baru' && !customerAddress.value.trim()) {
            differentWorkAddress.checked = true;
        }
        workAddressField.hidden = !differentWorkAddress.checked;
        workAddress.value = differentWorkAddress.checked ? workAddress.value : customerAddress.value;
    }

    customerName?.addEventListener('input', syncCustomer);
    customerAddress?.addEventListener('input', syncWorkAddress);
    differentWorkAddress?.addEventListener('change', syncWorkAddress);
    syncCustomer();

    const amountDisplay = document.getElementById('nilai-jasa-display');
    const amountValue = document.getElementById('nilai-jasa-value');
    const formatThousands = (digits) => digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const syncAmountValue = () => {
        if (!amountDisplay || !amountValue) return;

        const caret = amountDisplay.selectionStart ?? amountDisplay.value.length;
        const digitsBeforeCaret = amountDisplay.value.slice(0, caret).replace(/\D/g, '').length;
        const digits = amountDisplay.value.replace(/\D/g, '');
        const formatted = formatThousands(digits);

        amountDisplay.value = formatted;
        amountValue.value = digits;

        let nextCaret = 0;
        let countedDigits = 0;
        while (nextCaret < formatted.length && countedDigits < digitsBeforeCaret) {
            if (/\d/.test(formatted[nextCaret])) countedDigits++;
            nextCaret++;
        }
        amountDisplay.setSelectionRange(nextCaret, nextCaret);
    };

    amountDisplay?.addEventListener('input', syncAmountValue);
    amountDisplay?.form?.addEventListener('submit', syncAmountValue);
    syncAmountValue();

    modals.filter((modal) => modal.dataset.openOnLoad === 'true').forEach((modal) => openModal(modal));
});
