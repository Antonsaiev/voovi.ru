(function () {
    'use strict';

    var table = document.getElementById('myTable1');
    var dialog = document.getElementById('companyInvoiceActionsDialog');
    if (!table || !dialog) return;

    var form = dialog.querySelector('form');
    var options = dialog.querySelector('.company-invoice-action-options');
    var issue = dialog.querySelector('[data-action-issue]');
    var refuse = dialog.querySelector('[data-action-refuse]');
    var back = dialog.querySelector('[data-action-back]');
    var close = dialog.querySelector('[data-action-close]');
    var confirm = dialog.querySelector('[data-action-confirm]');
    var error = dialog.querySelector('[data-action-error]');
    var reasonFields = form.querySelector('fieldset');
    var reasonList = form.querySelector('.company-invoice-reasons');
    var current;
    var saving = false;
    var pointerStartedOnBackdrop = false;

    function isBackdrop(event) {
        var rect = dialog.getBoundingClientRect();
        return event.target === dialog && (event.clientX < rect.left || event.clientX >= rect.right
            || event.clientY < rect.top || event.clientY >= rect.bottom);
    }

    function updateConfirm() {
        confirm.disabled = saving || !reasonFields.querySelector(':checked');
    }

    function showRefusal(visible) {
        options.hidden = visible;
        form.hidden = !visible;
        (visible ? reasonList : refuse).focus();
    }

    table.addEventListener('click', function (event) {
        var trigger = event.target.closest('.company-invoice-actions-trigger');
        if (!trigger || dialog.open || saving) return;
        current = trigger.dataset;
        pointerStartedOnBackdrop = false;
        form.reset();
        updateConfirm();
        error.hidden = true;
        options.hidden = false;
        form.hidden = true;
        issue.href = current.url;
        issue.querySelector('[data-action-issue-label]').textContent = current.label;
        dialog.querySelector('[data-action-number]').textContent = 'Счёт № ' + current.number;
        var organization = dialog.querySelector('[data-action-organization]');
        organization.textContent = current.organization;
        organization.hidden = !current.organization;
        dialog.showModal();
    });

    issue.addEventListener('click', function () { dialog.close(); });
    refuse.addEventListener('click', function () { showRefusal(true); });
    back.addEventListener('click', function () { showRefusal(false); });
    close.addEventListener('click', function () { dialog.close(); });
    reasonFields.addEventListener('change', updateConfirm);
    dialog.addEventListener('cancel', function (event) { if (saving) event.preventDefault(); });
    dialog.addEventListener('pointerdown', function (event) { pointerStartedOnBackdrop = isBackdrop(event); });
    dialog.addEventListener('click', function (event) {
        if (pointerStartedOnBackdrop && isBackdrop(event) && !saving) dialog.close();
        pointerStartedOnBackdrop = false;
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var reason = reasonFields.querySelector(':checked');
        if (!current || saving || !reason) return;

        var data = {rand: current.rand, tipotkaz: reason.value, tipschet: current.type, creation_token: current.token};
        error.hidden = true;
        saving = true;
        reasonFields.disabled = back.disabled = close.disabled = true;
        updateConfirm();
        confirm.textContent = 'Сохранение…';
        jQuery.ajax({
            url: form.action,
            type: 'POST',
            dataType: 'json',
            context: form,
            data: data,
            timeout: 15000,
            success: function () { dialog.close(); },
            complete: function () {
                saving = false;
                reasonFields.disabled = back.disabled = close.disabled = false;
                updateConfirm();
                confirm.textContent = 'Подтвердить отказ';
            }
        });
    });
}());
