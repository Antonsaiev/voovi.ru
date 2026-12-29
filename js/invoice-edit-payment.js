(function () {
    'use strict';
    const editor = document.querySelector('[data-invoice-edit]');
    if (!editor) return;
    const rand = editor.dataset.invoiceEdit;
    const notice = document.getElementById('invoice-payment-notice');
    const details = document.getElementById('invoice-edit-details');
    const form = editor.closest('form');

    // В старой карточке читаем те же квитанции, что и в окне «Платежи по счёту».
    async function checkPayment() {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 10000);
        notice.hidden = false;
        notice.textContent = 'Проверяем оплату…';
        try {
            if (!/^\d+$/.test(rand)) throw new Error();
            const response = await fetch('/divoplata.php?id=0&rand=' + encodeURIComponent(rand), {
                cache: 'no-store', signal: controller.signal
            });
            if (!response.ok) throw new Error();
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const summary = page.querySelector('[data-payments-for]');
            const rows = page.querySelectorAll('[data-payment-amount]');
            if (!summary || summary.dataset.paymentsFor !== rand ||
                summary.dataset.paymentCount !== String(rows.length)) throw new Error();

            let paid = new Decimal(0);
            for (const row of rows) {
                const direction = row.dataset.paymentDirection;
                const amount = new Decimal(row.dataset.paymentAmount.trim().replace(',', '.'));
                if (!amount.isFinite() || !['1', '2'].includes(direction)) throw new Error();
                paid = direction === '1' ? paid.plus(amount) : paid.minus(amount.abs());
            }
            if (paid.gt(0)) {
                notice.textContent = 'По счёту поступила оплата. Менять тарифы, количество, скидку и стоимость нельзя.';
            } else {
                notice.hidden = true;
                return true;
            }
        } catch (error) {
            notice.textContent = 'Не удалось проверить оплату. Обновите страницу и повторите попытку.';
        } finally {
            clearTimeout(timer);
        }
        if (details) details.hidden = false;
        return false;
    }

    checkPayment().then(allowed => {
        if (form) editor.disabled = !allowed;
        else editor.hidden = !allowed;
    });

    // Сохранение этой формы всегда заменяет все позиции, даже при нажатии Enter.
    if (!form) return;
    let verified = false;
    form.addEventListener('submit', async function (event) {
        if (verified) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (editor.disabled) return;
        const button = event.submitter || form.elements.submitsave;
        editor.disabled = true;
        if (!await checkPayment()) {
            notice.scrollIntoView({block: 'center'});
            return;
        }
        editor.disabled = false;
        verified = true;
        try {
            form.requestSubmit(button);
        } finally {
            verified = false;
        }
    }, true);
}());
