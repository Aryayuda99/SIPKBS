import { initLucideIcons } from './icons';

window.initLucideIcons = initLucideIcons;

document.addEventListener('DOMContentLoaded', () => {
    initLucideIcons();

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

    const profileForm = document.querySelector('[data-settings-profile-form]');
    if (profileForm) {
        const nameField = profileForm.querySelector('[data-profile-name]');
        const editButton = profileForm.querySelector('[data-profile-edit]');
        const saveButton = profileForm.querySelector('[data-profile-save]');
        const cancelButton = profileForm.querySelector('[data-profile-cancel]');
        const setEditing = (editing) => {
            if (!nameField) return;
            nameField.readOnly = !editing;
            nameField.tabIndex = editing ? 0 : -1;
            editButton.hidden = editing;
            saveButton.hidden = !editing;
            cancelButton.hidden = !editing;
            if (editing) nameField.focus();
        };

        editButton?.addEventListener('click', () => setEditing(true));
        cancelButton?.addEventListener('click', () => {
            if (nameField) nameField.value = profileForm.dataset.originalName ?? '';
            setEditing(false);
        });
    }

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

    const costModal = document.getElementById('settings-cost-modal');
    const costTypeField = document.getElementById('settings-cost-type');
    const costEditTypeField = document.getElementById('settings-cost-edit-type');
    const costValueField = document.getElementById('settings-cost-value');
    document.querySelectorAll('[data-cost-rule-edit]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (costTypeField) costTypeField.value = trigger.dataset.type ?? '';
            if (costTypeField) costTypeField.disabled = true;
            if (costEditTypeField) {
                costEditTypeField.value = trigger.dataset.type ?? '';
                costEditTypeField.disabled = false;
            }
            if (costValueField) costValueField.value = trigger.dataset.value ?? '';
            const title = document.getElementById('settings-cost-modal-title');
            if (title) title.textContent = `Edit Aturan: ${trigger.dataset.type ?? ''}`;
            openModal(costModal, trigger);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach((trigger) => {
        trigger.addEventListener('click', closeModal);
    });

    const modalWithErrors = modals.find((modal) => modal.dataset.openOnLoad === 'true');
    if (modalWithErrors) openModal(modalWithErrors);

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

            const proofLink = document.getElementById('detail-proof-link');
            if (proofLink) {
                proofLink.href = data.proofUrl || '#';
                proofLink.hidden = !data.proofUrl;
            }

            openModal(modal, trigger);
        });
    });

    const customerId = document.getElementById('pelanggan-id');
    const customerName = document.getElementById('customer-name');
    const customerPhone = document.getElementById('customer-phone');
    const customerAddress = document.getElementById('customer-address');
    const customerSelect = document.getElementById('customer-select');
    const workAddress = document.getElementById('work-address');
    const syncWorkAddress = () => {
        if (!customerAddress || !workAddress) return;
        workAddress.value = customerAddress.value;
    };

    const syncCustomer = () => {
        if (!customerId || !customerName || !customerPhone || !customerAddress) return;

        const selectedId = customerSelect?.value ?? 'baru';
        const customer = selectedId === 'baru' ? null : customerSelect?.selectedOptions[0];
        const isNewCustomer = !customer;
        const changedToNew = isNewCustomer && customerId.value !== 'baru';
        customerId.value = selectedId;
        customerName.readOnly = !isNewCustomer;
        customerPhone.readOnly = !isNewCustomer;
        customerAddress.readOnly = false;
        customerName.required = isNewCustomer;
        customerPhone.required = isNewCustomer;
        customerAddress.required = true;

        if (customer) {
            customerName.value = customer.dataset.name ?? '';
            customerPhone.value = customer.dataset.phone ?? '';
            customerAddress.value = customer.dataset.address ?? '';
        } else if (changedToNew) {
            customerName.value = '';
            customerPhone.value = '';
            customerAddress.value = '';
            if (workAddress) workAddress.value = '';
        }

        syncWorkAddress();
    };

    customerSelect?.addEventListener('change', syncCustomer);
    customerAddress?.addEventListener('input', syncWorkAddress);
    customerAddress?.form?.addEventListener('submit', syncWorkAddress);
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

    const paymentForm = document.querySelector('[data-payment-form]');
    if (paymentForm) {
        const workSelect = paymentForm.querySelector('#payment-work');
        const customerField = paymentForm.querySelector('#payment-customer');
        const serviceValueField = paymentForm.querySelector('#payment-service-value');
        const amountField = paymentForm.querySelector('#payment-amount');
        const amountError = paymentForm.querySelector('[data-amount-error]');
        const proofInput = paymentForm.querySelector('[data-proof-input]');
        const filePreview = paymentForm.querySelector('[data-file-preview]');
        const fileName = paymentForm.querySelector('[data-file-name]');
        const fileError = paymentForm.querySelector('[data-file-error]');
        const submitButton = paymentForm.querySelector('[data-submit-payment]');
        const accountNames = { '101': 'Kas Tunai', '102': 'Bank Operasional' };
        const currency = (value) => `Rp${new Intl.NumberFormat('id-ID').format(Number(value) || 0)}`;
        const numericAmount = (field) => Number(String(field?.value ?? '').replace(/\./g, '')) || 0;
        const editableFields = [...paymentForm.querySelectorAll('input:not([type="file"]), select, textarea')];
        const initialFieldValues = editableFields.map((field) => field.value);

        const getCostInputs = () => [...paymentForm.querySelectorAll('[data-cost-amount]')];
        const formatCurrencyInput = (field) => {
            if (!field) return;

            const caret = field.selectionStart ?? field.value.length;
            const digitsBeforeCaret = field.value.slice(0, caret).replace(/\D/g, '').length;
            const digits = field.value.replace(/\D/g, '');
            const formatted = formatThousands(digits);
            field.value = formatted;

            let nextCaret = 0;
            let countedDigits = 0;
            while (nextCaret < formatted.length && countedDigits < digitsBeforeCaret) {
                if (/\d/.test(formatted[nextCaret])) countedDigits++;
                nextCaret++;
            }
            field.setSelectionRange(nextCaret, nextCaret);
        };

        [amountField, ...getCostInputs()].forEach((field) => {
            formatCurrencyInput(field);
            field?.addEventListener('input', () => formatCurrencyInput(field));
            field?.addEventListener('blur', () => formatCurrencyInput(field));
        });

        const updatePaymentSummary = () => {
            const serviceValue = Number(workSelect?.selectedOptions[0]?.dataset.value) || 0;
            const paymentAmount = numericAmount(amountField);
            const costs = getCostInputs().map((input) => numericAmount(input));
            const total = serviceValue ? costs.reduce((sum, value) => sum + value, 0) : 0;
            const receiptAmount = serviceValue ? paymentAmount : 0;
            const totalElement = paymentForm.querySelector('[data-total-cost]');
            const netElement = paymentForm.querySelector('[data-net-value]');

            if (totalElement) totalElement.textContent = currency(total);
            if (netElement) netElement.textContent = currency(receiptAmount - total);

            const receiptSource = paymentForm.querySelector('#payment-source')?.value || '';
            const receiptAccount = accountNames[receiptSource] ?? 'Pilih sumber penerimaan';
            const receiptDebit = paymentForm.querySelector('[data-receipt-debit]');
            const receiptCredit = paymentForm.querySelector('[data-receipt-credit]');
            if (receiptDebit) receiptDebit.textContent = `Debit ${receiptSource || '—'} · ${receiptAccount}`;
            if (receiptCredit) receiptCredit.textContent = `Kredit 401 · Pendapatan Jasa Kuras Limbah — ${currency(receiptAmount)}`;

            const costSourceSelect = paymentForm.querySelector('[data-cost-source]');
            const costSourceCode = costSourceSelect?.value || '';
            const costSourceName = accountNames[costSourceCode] ?? 'Pilih sumber dana';
            const costDebit = paymentForm.querySelector('[data-cost-debit]');
            const credits = paymentForm.querySelector('[data-cost-credits]');
            if (costDebit) costDebit.textContent = `Debit 501 · Beban Langsung — ${currency(total)}`;
            if (credits) credits.textContent = `Kredit ${costSourceCode || '—'} · ${costSourceName} — ${currency(total)}`;
        };

        const validatePayment = () => {
            const serviceValue = Number(workSelect?.selectedOptions[0]?.dataset.value) || 0;
            const amountIsValid = serviceValue > 0 && numericAmount(amountField) > 0;
            const fileIsValid = !proofInput?.files?.[0] || Boolean(fileError?.hidden);
            const allFieldsAreValid = paymentForm.checkValidity() && amountIsValid && fileIsValid;

            amountError?.toggleAttribute('hidden', !amountField?.value || amountIsValid);
            if (submitButton) {
                submitButton.disabled = paymentForm.dataset.storeAvailable !== 'true' || !allFieldsAreValid;
            }
        };

        const setSelectedFile = (file) => {
            if (!proofInput || !filePreview || !fileName || !fileError) return;

            const allowedTypes = ['image/png', 'image/jpeg', 'application/pdf'];
            const maxSize = 5 * 1024 * 1024;
            if (file && (!allowedTypes.includes(file.type) || file.size > maxSize)) {
                proofInput.value = '';
                filePreview.hidden = true;
                fileError.hidden = false;
                validatePayment();
                return;
            }

            fileError.hidden = true;
            filePreview.hidden = !file;
            fileName.textContent = file?.name ?? '';
            validatePayment();
        };

        workSelect?.addEventListener('change', (event) => {
            const option = workSelect.selectedOptions[0];
            const serviceValue = Number(option?.dataset.value) || 0;
            if (customerField) customerField.value = option?.dataset.customer ?? '';
            if (serviceValueField) serviceValueField.value = serviceValue ? currency(serviceValue) : '';
            if (amountField && (event.isTrusted || !amountField.value)) amountField.value = serviceValue ? Math.round(serviceValue) : '';

            const wageField = paymentForm.querySelector('[data-cost-amount="wage"]');
            const disposalField = paymentForm.querySelector('[data-cost-amount="disposal"]');
            const mealField = paymentForm.querySelector('[data-cost-amount="meal"]');
            if (wageField) wageField.value = wageField.dataset.wageType === 'Persentase'
                ? Math.round(serviceValue * Number(wageField.dataset.defaultValue || 0) / 100)
                : Math.round(Number(wageField.dataset.defaultValue || 0));
            if (disposalField) disposalField.value = serviceValue ? Math.round(Number(disposalField.dataset.defaultValue) || 0) : 0;
            if (mealField) mealField.value = serviceValue ? Math.round(Number(mealField.dataset.defaultValue) || 0) : 0;
            [wageField, disposalField, mealField, amountField].forEach((field) => formatCurrencyInput(field));
            updatePaymentSummary();
            validatePayment();
        });
        if (workSelect?.value) {
            workSelect.dispatchEvent(new Event('change'));
        }

        paymentForm.addEventListener('input', () => {
            updatePaymentSummary();
            validatePayment();
        });
        paymentForm.addEventListener('change', () => {
            updatePaymentSummary();
            validatePayment();
        });

        proofInput?.addEventListener('change', () => setSelectedFile(proofInput.files?.[0]));
        paymentForm.querySelector('[data-replace-file]')?.addEventListener('click', () => proofInput?.click());
        paymentForm.querySelector('[data-remove-file]')?.addEventListener('click', () => {
            if (proofInput) proofInput.value = '';
            setSelectedFile(null);
        });

        const uploadZone = paymentForm.querySelector('[data-upload-zone]');
        uploadZone?.addEventListener('dragover', (event) => event.preventDefault());
        uploadZone?.addEventListener('drop', (event) => {
            event.preventDefault();
            const [file] = event.dataTransfer?.files ?? [];
            if (!file || !proofInput) return;

            const transfer = new DataTransfer();
            transfer.items.add(file);
            proofInput.files = transfer.files;
            setSelectedFile(file);
        });

        paymentForm.addEventListener('submit', (event) => {
            validatePayment();
            if (!paymentForm.checkValidity() || paymentForm.dataset.storeAvailable !== 'true') {
                event.preventDefault();
                paymentForm.reportValidity();
                return;
            }

            [amountField, ...getCostInputs()].forEach((field) => {
                field.value = field.value.replace(/\./g, '');
            });
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Menyimpan pembayaran…';
            }
        });

        paymentForm.querySelector('[data-cancel-payment]')?.addEventListener('click', (event) => {
            const hasEnteredData = editableFields.some((field, index) => field.value !== initialFieldValues[index])
                || Boolean(proofInput?.files?.length);
            if (hasEnteredData && !window.confirm('Batalkan pengisian pembayaran? Data yang sudah dimasukkan akan hilang.')) {
                event.preventDefault();
            }
        });

        if (workSelect?.selectedOptions[0]?.dataset.value) {
            workSelect.dispatchEvent(new Event('change'));
        } else {
            updatePaymentSummary();
        }
        validatePayment();
    }

    const expenseForm = document.querySelector('[data-expense-form]');
    if (expenseForm) {
        const categoryField = expenseForm.querySelector('[data-expense-category]');
        const sourceField = expenseForm.querySelector('[data-expense-source]');
        const expenseAmount = expenseForm.querySelector('[data-expense-amount]');
        const updateExpenseJournal = () => {
            const category = categoryField?.selectedOptions[0];
            const source = sourceField?.selectedOptions[0];
            const debitCode = category?.value ?? '—';
            const debitName = category?.dataset.name ?? 'Pilih kategori pengeluaran';
            const creditCode = source?.value ?? '—';
            const creditName = source?.dataset.name ?? 'Pilih sumber dana';

            const account = expenseForm.querySelector('[data-expense-account]');
            const debit = expenseForm.querySelector('[data-expense-debit]');
            const credit = expenseForm.querySelector('[data-expense-credit]');
            if (account) account.textContent = `${debitCode} — ${debitName}`;
            if (debit) debit.textContent = `${debitCode} · ${debitName}`;
            if (credit) credit.textContent = `${creditCode} · ${creditName}`;
        };

        categoryField?.addEventListener('change', updateExpenseJournal);
        sourceField?.addEventListener('change', updateExpenseJournal);
        const formatExpenseAmount = () => {
            if (!expenseAmount) return;

            const caret = expenseAmount.selectionStart ?? expenseAmount.value.length;
            const digitsBeforeCaret = expenseAmount.value.slice(0, caret).replace(/\D/g, '').length;
            const digits = expenseAmount.value.replace(/\D/g, '');
            const formatted = formatThousands(digits);
            expenseAmount.value = formatted;

            let nextCaret = 0;
            let countedDigits = 0;
            while (nextCaret < formatted.length && countedDigits < digitsBeforeCaret) {
                if (/\d/.test(formatted[nextCaret])) countedDigits++;
                nextCaret++;
            }
            expenseAmount.setSelectionRange(nextCaret, nextCaret);
        };
        expenseAmount?.addEventListener('input', formatExpenseAmount);
        expenseAmount?.addEventListener('blur', formatExpenseAmount);
        formatExpenseAmount();
        expenseForm.querySelector('[data-expense-proof]')?.addEventListener('change', (event) => {
            const fileLabel = expenseForm.querySelector('[data-expense-file-label]');
            const file = event.target.files?.[0];
            if (fileLabel) fileLabel.textContent = file?.name ?? 'PNG, JPG, atau PDF (maks. 5 MB)';
        });
        expenseForm.addEventListener('submit', (event) => {
            if (!expenseForm.checkValidity()) {
                event.preventDefault();
                expenseForm.reportValidity();
                return;
            }
            if (expenseAmount) expenseAmount.value = expenseAmount.value.replace(/\./g, '');
            const submitButton = expenseForm.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Menyimpan pengeluaran…';
            }
        });
        updateExpenseJournal();
    }

    const fundingForm = document.querySelector('[data-funding-form]');
    if (fundingForm) {
        const typeField = fundingForm.querySelector('[data-funding-type]');
        const sourceField = fundingForm.querySelector('[data-funding-source]');
        const fundingAmount = fundingForm.querySelector('[data-funding-amount]');
        const updateFundingJournal = () => {
            const type = typeField?.selectedOptions[0];
            const source = sourceField?.selectedOptions[0];
            const sourceCode = source?.value ?? '—';
            const sourceName = source?.dataset.name ?? 'Pilih sumber dana';
            const creditCode = type?.dataset.code ?? '—';
            const creditName = type?.dataset.name ?? 'Pilih jenis transaksi';
            const debit = fundingForm.querySelector('[data-funding-debit]');
            const credit = fundingForm.querySelector('[data-funding-credit]');
            const isOutflow = type?.dataset.direction === 'out'
                || type?.value === 'Pembayaran Pokok Pinjaman'
                || type?.value === 'Pembayaran Bunga Pinjaman';
            if (debit) debit.textContent = isOutflow ? `${creditCode} · ${creditName}` : `${sourceCode} · ${sourceName}`;
            if (credit) credit.textContent = isOutflow ? `${sourceCode} · ${sourceName}` : `${creditCode} · ${creditName}`;
        };

        const formatFundingAmount = () => {
            if (!fundingAmount) return;

            const caret = fundingAmount.selectionStart ?? fundingAmount.value.length;
            const digitsBeforeCaret = fundingAmount.value.slice(0, caret).replace(/\D/g, '').length;
            const digits = fundingAmount.value.replace(/\D/g, '');
            const formatted = formatThousands(digits);
            fundingAmount.value = formatted;

            let nextCaret = 0;
            let countedDigits = 0;
            while (nextCaret < formatted.length && countedDigits < digitsBeforeCaret) {
                if (/\d/.test(formatted[nextCaret])) countedDigits++;
                nextCaret++;
            }
            fundingAmount.setSelectionRange(nextCaret, nextCaret);
        };

        typeField?.addEventListener('change', updateFundingJournal);
        sourceField?.addEventListener('change', updateFundingJournal);
        fundingAmount?.addEventListener('input', formatFundingAmount);
        fundingAmount?.addEventListener('blur', formatFundingAmount);
        formatFundingAmount();
        fundingForm.querySelector('[data-funding-proof]')?.addEventListener('change', (event) => {
            const fileLabel = fundingForm.querySelector('[data-funding-file-label]');
            const file = event.target.files?.[0];
            if (fileLabel) fileLabel.textContent = file?.name ?? 'PNG, JPG, atau PDF (maks. 5 MB)';
        });
        fundingForm.addEventListener('submit', (event) => {
            if (!fundingForm.checkValidity()) {
                event.preventDefault();
                fundingForm.reportValidity();
                return;
            }
            if (fundingAmount) fundingAmount.value = fundingAmount.value.replace(/\./g, '');
            const submitButton = fundingForm.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Menyimpan transaksi…';
            }
        });
        updateFundingJournal();
    }

    const transferForm = document.querySelector('[data-transfer-form]');
    if (transferForm) {
        const sourceField = transferForm.querySelector('[data-transfer-source]');
        const destinationField = transferForm.querySelector('[data-transfer-destination]');
        const amountField = transferForm.querySelector('[data-transfer-amount]');
        const submitButton = transferForm.querySelector('[data-transfer-submit]');
        const amountError = transferForm.querySelector('[data-transfer-error]');
        const sourceLabel = transferForm.querySelector('[data-transfer-source-label]');
        const destinationLabel = transferForm.querySelector('[data-transfer-destination-label]');
        const accountNames = { '101': 'Kas Tunai', '102': 'Bank Operasional' };
        const balanceCents = Object.fromEntries([...document.querySelectorAll('[data-transfer-balance]')]
            .map((card) => [card.dataset.transferBalance, Number(card.dataset.balanceCents) || 0]));
        const numericAmount = () => Number(String(amountField?.value ?? '').replace(/\./g, '')) || 0;

        const formatAmount = () => {
            if (!amountField) return;

            const caret = amountField.selectionStart ?? amountField.value.length;
            const digitsBeforeCaret = amountField.value.slice(0, caret).replace(/\D/g, '').length;
            const formatted = formatThousands(amountField.value.replace(/\D/g, ''));
            amountField.value = formatted;
            let nextCaret = 0;
            let countedDigits = 0;
            while (nextCaret < formatted.length && countedDigits < digitsBeforeCaret) {
                if (/\d/.test(formatted[nextCaret])) countedDigits++;
                nextCaret++;
            }
            amountField.setSelectionRange(nextCaret, nextCaret);
        };

        const updateTransferPreview = () => {
            const sourceOption = sourceField?.selectedOptions[0];
            if (sourceField && destinationField && sourceField.value === destinationField.value) {
                const alternative = [...destinationField.options].find((opt) => opt.value !== sourceField.value);
                if (alternative) destinationField.value = alternative.value;
            }
            const destinationOption = destinationField?.selectedOptions[0];

            const sourceCode = sourceOption?.dataset.code ?? '101';
            const sourceName = sourceOption?.dataset.name ?? accountNames[sourceCode] ?? 'Kas Tunai';
            const destCode = destinationOption?.dataset.code ?? '102';
            const destName = destinationOption?.dataset.name ?? accountNames[destCode] ?? 'Bank Operasional';

            if (sourceLabel) sourceLabel.textContent = `${sourceCode} · ${sourceName}`;
            if (destinationLabel) destinationLabel.textContent = `${destCode} · ${destName}`;

            const amount = numericAmount();
            const availableCents = balanceCents[sourceField?.value ?? ''] ?? 0;
            const validAmount = amount > 0 && amount * 100 <= availableCents;
            amountError?.toggleAttribute('hidden', !amountField?.value || validAmount);
            if (submitButton) submitButton.disabled = !validAmount || sourceField?.value === destinationField?.value;
        };

        transferForm.querySelector('[data-transfer-proof]')?.addEventListener('change', (event) => {
            const fileLabel = transferForm.querySelector('[data-transfer-file-label]');
            const file = event.target.files?.[0];
            if (fileLabel) fileLabel.textContent = file?.name ?? 'PNG, JPG, atau PDF (opsional, maks. 5 MB)';
        });

        amountField?.addEventListener('input', () => { formatAmount(); updateTransferPreview(); });
        amountField?.addEventListener('blur', formatAmount);
        sourceField?.addEventListener('change', updateTransferPreview);
        destinationField?.addEventListener('change', updateTransferPreview);
        transferForm.addEventListener('submit', (event) => {
            updateTransferPreview();
            if (!transferForm.checkValidity() || submitButton?.disabled) {
                event.preventDefault();
                transferForm.reportValidity();
                return;
            }
            if (amountField) amountField.value = amountField.value.replace(/\./g, '');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Menyimpan transfer…';
            }
        });

        formatAmount();
        updateTransferPreview();
    }
});
