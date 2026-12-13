(function () {
    'use strict';

    var table = document.getElementById('myTable1');
    var dialog = document.getElementById('companyInvoiceActionsDialog');
    if (!table || !dialog) return;

    var form = dialog.querySelector('#companyInvoiceRefusalForm');
    var options = dialog.querySelector('.company-invoice-action-options');
    var issue = dialog.querySelector('[data-action-issue]');
    var refuse = dialog.querySelector('[data-action-refuse]');
    var back = dialog.querySelector('[data-action-back]');
    var close = dialog.querySelector('[data-action-close]');
    var confirm = dialog.querySelector('[data-action-confirm]');
    var error = dialog.querySelector('[data-action-error]');
    var reasonFields = form.querySelector('fieldset');
    var reasonList = form.querySelector('.company-invoice-reasons');
    var link = dialog.querySelector('[data-action-link]');
    var linkForm = dialog.querySelector('#companyInvoiceRenewalLinkForm');
    var linkSearch = linkForm.querySelector('input[type="search"]');
    var linkCandidates = linkForm.querySelector('[data-link-candidates]');
    var linkStatus = linkForm.querySelector('[data-link-status]');
    var linkError = linkForm.querySelector('[data-link-error]');
    var linkSubmit = linkForm.querySelector('[data-link-submit]');
    var linkBack = linkForm.querySelector('[data-link-back]');
    var linkConfirmation = linkForm.querySelector('[data-link-confirmation]');
    var linkCombined = linkForm.querySelector('[data-link-combined]');
    var money = new Intl.NumberFormat('ru-RU', {style: 'currency', currency: 'RUB'});
    var searchTimer;
    var searchRequest;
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

    function stopLinkSearch() {
        window.clearTimeout(searchTimer);
        if (searchRequest) {
            searchRequest.abort();
            searchRequest = null;
        }
    }

    function updateLinkSelection() {
        var selected = linkCandidates.querySelector(':checked');
        linkConfirmation.hidden = !selected;
        linkCombined.hidden = !selected || current.combinedRenewal !== '1';
        linkSubmit.disabled = !selected || saving;
        if (selected) {
            linkConfirmation.textContent = 'Счёт № ' + selected.dataset.number + ' продлевает счёт № ' + current.number;
        }
    }

    function linkCandidateElement(tag, className, value) {
        var element = document.createElement(tag);
        element.className = className;
        if (value) element.textContent = value;
        return element;
    }

    function renderLinkCandidate(candidate) {
        var row = linkCandidateElement('div', 'renewal-link-candidate');
        var details = document.createElement('details');
        var summary = document.createElement('summary');
        var numbers = linkCandidateElement('span', 'renewal-link-candidate-numbers');
        numbers.appendChild(linkCandidateElement('span', 'renewal-link-candidate-number',
            'S ' + candidate.number + ' · ' + money.format(candidate.amount)));
        if (candidate.supplier || candidate.supplierAmount !== null) {
            var supplier = [candidate.supplier, candidate.supplierAmount === null ? '' : money.format(candidate.supplierAmount)];
            numbers.appendChild(linkCandidateElement('span', 'renewal-link-candidate-number',
                'К ' + supplier.filter(Boolean).join(' · ')));
        }
        summary.appendChild(numbers);
        var meta = linkCandidateElement('span', 'renewal-link-candidate-meta');
        var issued = linkCandidateElement('span', 'renewal-link-date', candidate.date || '—');
        issued.title = 'Дата выставления счёта';
        var shipment = linkCandidateElement('span', 'renewal-link-date renewal-link-shipment', candidate.shipmentMonth || '—');
        shipment.title = 'Месяц и год отгрузки';
        meta.appendChild(issued);
        meta.appendChild(shipment);
        meta.appendChild(linkCandidateElement('span', '', candidate.status));
        summary.appendChild(meta);

        var identity = linkCandidateElement('span', 'renewal-link-candidate-identity');
        if (candidate.product) {
            var product = linkCandidateElement('span', 'renewal-link-product');
            if (candidate.productIcon) {
                var icon = document.createElement('img');
                icon.src = candidate.productIcon;
                icon.alt = '';
                icon.width = icon.height = 20;
                product.appendChild(icon);
            } else {
                var fallbackIcon = linkCandidateElement('span', 'renewal-link-product-sprite');
                fallbackIcon.setAttribute('aria-hidden', 'true');
                product.appendChild(fallbackIcon);
            }
            product.appendChild(document.createTextNode(candidate.product));
            identity.appendChild(product);
        }
        identity.appendChild(linkCandidateElement('span', 'renewal-link-manager',
            candidate.manager ? 'Менеджер: ' + candidate.manager : 'Менеджер не указан'));
        summary.appendChild(identity);
        var disclosure = linkCandidateElement('span', 'renewal-link-disclosure');
        disclosure.appendChild(linkCandidateElement('span', 'sr-only', 'Подробности счёта'));
        summary.appendChild(disclosure);
        details.appendChild(summary);

        var content = linkCandidateElement('div', 'renewal-link-detail-body');
        if (candidate.comment) {
            var comment = linkCandidateElement('div', 'renewal-link-detail-section');
            comment.appendChild(linkCandidateElement('strong', '', 'Комментарий'));
            comment.appendChild(linkCandidateElement('p', 'renewal-link-comment', candidate.comment));
            content.appendChild(comment);
        }
        if (candidate.tariffs.length) {
            var tariffs = linkCandidateElement('div', 'renewal-link-detail-section');
            tariffs.appendChild(linkCandidateElement('strong', '', 'Тарифы счёта'));
            var list = linkCandidateElement('ul', 'renewal-link-tariffs');
            candidate.tariffs.forEach(function (tariff) {
                var line = linkCandidateElement('li', '', tariff.name + ' · ' + tariff.quantity + ' шт.');
                Object.keys(tariff.dates).forEach(function (label) {
                    line.appendChild(linkCandidateElement('small', '', label + ': ' + tariff.dates[label]));
                });
                list.appendChild(line);
            });
            tariffs.appendChild(list);
            content.appendChild(tariffs);
        }
        details.appendChild(content);
        row.appendChild(details);

        var actions = linkCandidateElement('div', 'renewal-link-candidate-actions');
        var choice = linkCandidateElement('label', 'renewal-link-choice');
        var radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'target';
        radio.value = candidate.rand;
        radio.dataset.number = candidate.number;
        radio.setAttribute('aria-label', 'Выбрать счёт ' + candidate.number);
        choice.appendChild(radio);
        choice.appendChild(document.createTextNode('Выбрать'));
        actions.appendChild(choice);
        var cardLink = linkCandidateElement('a', 'btn btn-default btn-sm renewal-link-card', 'Открыть счёт');
        cardLink.href = candidate.url;
        cardLink.target = '_blank';
        cardLink.rel = 'noopener';
        actions.appendChild(cardLink);
        row.appendChild(actions);
        return row;
    }

    function searchLinkCandidates() {
        searchRequest = jQuery.ajax({
            url: linkForm.action,
            type: 'POST',
            dataType: 'json',
            data: {action: 'search', source: current.rand, token: current.linkToken, search: linkSearch.value},
            success: function (response) {
                linkStatus.textContent = response.candidates.length ? '' : 'Подходящие счета не найдены.';
                linkCandidates.hidden = !response.candidates.length;
                response.candidates.forEach(function (candidate) {
                    linkCandidates.appendChild(renderLinkCandidate(candidate));
                });
            },
            error: function (xhr, status) {
                if (status !== 'abort') {
                    linkStatus.textContent = '';
                    linkError.textContent = (xhr.responseJSON || {}).error || 'Не удалось загрузить счета.';
                    linkError.hidden = false;
                }
            }
        });
    }

    function queueLinkSearch(delay) {
        stopLinkSearch();
        linkCandidates.textContent = '';
        linkCandidates.hidden = true;
        linkError.hidden = true;
        linkStatus.textContent = 'Ищем счета…';
        updateLinkSelection();
        searchTimer = window.setTimeout(searchLinkCandidates, delay);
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
        linkForm.hidden = true;
        link.hidden = !current.linkToken;
        issue.href = current.url;
        issue.querySelector('[data-action-issue-label]').textContent = current.label;
        dialog.querySelector('[data-action-number]').textContent = 'Счёт № ' + current.number;
        var organization = dialog.querySelector('[data-action-organization]');
        organization.textContent = current.organization;
        organization.hidden = !current.organization;
        dialog.showModal();
    });

    issue.addEventListener('click', function () { dialog.close(); });
    link.addEventListener('click', function () {
        options.hidden = true;
        linkForm.hidden = false;
        linkSearch.value = '';
        linkForm.querySelector('[data-link-context]').textContent = [current.product, current.renewalDates].filter(Boolean).join(' · ');
        linkSearch.focus();
        queueLinkSearch(0);
    });
    linkSearch.addEventListener('input', function () { queueLinkSearch(250); });
    linkCandidates.addEventListener('change', updateLinkSelection);
    linkBack.addEventListener('click', function () {
        stopLinkSearch();
        linkForm.hidden = true;
        options.hidden = false;
        link.focus();
    });
    refuse.addEventListener('click', function () { showRefusal(true); });
    back.addEventListener('click', function () { showRefusal(false); });
    close.addEventListener('click', function () { dialog.close(); });
    reasonFields.addEventListener('change', updateConfirm);
    dialog.addEventListener('cancel', function (event) { if (saving) event.preventDefault(); });
    dialog.addEventListener('close', stopLinkSearch);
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

    linkForm.addEventListener('submit', function (event) {
        event.preventDefault();
        var target = linkCandidates.querySelector(':checked');
        if (!target || saving) return;
        saving = true;
        linkError.hidden = true;
        linkSearch.disabled = linkBack.disabled = close.disabled = true;
        jQuery(linkCandidates).find('input').prop('disabled', true);
        updateLinkSelection();
        linkSubmit.textContent = 'Сохраняем…';
        jQuery.ajax({
            url: linkForm.action,
            type: 'POST',
            dataType: 'json',
            data: {action: 'link', source: current.rand, target: target.value, token: current.linkToken},
            success: function () {
                dialog.close();
                jQuery(document).trigger('voovi:invoice-renewal-linked');
            },
            error: function (xhr) {
                linkError.textContent = (xhr.responseJSON || {}).error || 'Не удалось связать счета. Повторите попытку.';
                linkError.hidden = false;
            },
            complete: function () {
                saving = false;
                linkSearch.disabled = linkBack.disabled = close.disabled = false;
                jQuery(linkCandidates).find('input').prop('disabled', false);
                linkSubmit.textContent = 'Связать счета';
                updateLinkSelection();
            }
        });
    });
}());
