(function () {
    'use strict';

    function setup(editor) {
        var form = editor.closest('form');
        var panel = editor.querySelector('[data-agency-panel]');
        var rows = editor.querySelector('[data-agency-rows]');
        var status = editor.querySelector('[data-agency-status]');
        var error = editor.querySelector('[data-agency-error]');
        var dirty = editor.querySelector('[data-agency-dirty]');
        var retryButton = editor.querySelector('[data-agency-retry]');
        var autosave = Boolean(retryButton);
        var saveTimer;
        var saving = false;
        var unacknowledged = null;
        var number = form.querySelector('[name="nomerschetks"]');
        var url = form.querySelector('[name="url"]');
        var amount = form.querySelector('[name="priceks"]');
        var mode = form.querySelector('[name="schet_mode"]');
        var otherSupplier = editor.querySelector('[data-agency-other-supplier]');
        var state = editor.dataset.state;
        var bill = editor.dataset.bill;
        var cancelIntent = false;
        var originalState = state;
        var siblings = JSON.parse(editor.dataset.siblings);
        var proposals = JSON.parse(editor.dataset.proposals);
        var hasRoles = editor.dataset.hasRoles === '1';
        var submitter;
        var timer;
        var request = 0;

        function value(input) {
            return input && input.value.trim() !== '0' ? input.value.trim() : '';
        }

        function hasManualRequisites() {
            return Boolean(otherSupplier && value(number) && value(url) && amount && amount.value.trim());
        }

        function manualDefaults() {
            if (!otherSupplier) { return; }
            var row = rows.querySelector('[data-agency-row]:not([data-agency-additional])');
            if (!row || row.dataset.rowId !== '0') { return; }
            if (!hasManualRequisites()) {
                if (!row.agencyManualDefault || row.agencyEdited) { return; }
                row.agencyManualDefault = false;
                row.querySelector('[data-agency-field="state"]').value = 'unset';
                row.querySelector('[data-agency-field="certificates"]').value = '';
                row.querySelectorAll('[data-agency-role]').forEach(function (input) { input.checked = false; });
                updateRow(row);
                return;
            }
            if (otherSupplier.checked) { return; }
            var proposal = proposals.find(function (item) {
                return item.owned && !item.extra && !item.service && !item.invoice_default;
            });
            var certificates = 0;
            form.querySelectorAll('[data-agency-generation="1"]').forEach(function (input) {
                if (/^[0-9]+(?:\.0+)?$/.test(input.value)) { certificates += Number(input.value); }
            });
            if (certificates > 2147483647) { certificates = 0; }
            var roles = proposal ? proposal.roles.slice() : (mode && mode.value === '2' ? ['S'] : ['L', 'S']);
            if (certificates && !roles.includes('D')) { roles.push('D'); }
            roles = roles.filter(function (role) {
                return role === 'D' || !siblings.some(function (sibling) { return sibling.roles.includes(role); });
            });
            var stateField = row.querySelector('[data-agency-field="state"]');
            if (row.agencyEdited && (stateField.value !== 'expected' || row.agencyCertificatesEdited)) { return; }
            row.querySelectorAll('[data-agency-role]').forEach(function (input) {
                if (!row.agencyEdited || input.value === 'D') { input.checked = roles.includes(input.value); }
            });
            stateField.value = row.querySelector('[data-agency-role]:checked') ? 'expected' : 'unset';
            row.querySelector('[data-agency-field="certificates"]').value =
                roles.includes('D') ? (certificates || (proposal && proposal.certificates) || '') : '';
            row.agencyManualDefault = true;
            updateRow(row);
        }

        function rowValue(row) {
            function get(key) { return row.querySelector('[data-agency-field="' + key + '"]').value; }
            var state = get('state');
            var roles = Array.from(row.querySelectorAll('[data-agency-role]:checked')).map(function (role) { return role.value; });
            if (row.hasAttribute('data-agency-removed')) { state = 'unset'; }
            else if (row.hasAttribute('data-agency-additional') && roles.length) { state = 'expected'; }
            return {
                id: row.dataset.rowId, version: row.dataset.rowVersion, state: state,
                extra: get('extra'), service: get('service'),
                roles: state === 'expected' ? roles : [],
                certificates: state === 'expected' && roles.indexOf('D') !== -1 ? (get('certificates') || '0') : '0'
            };
        }

        function updateRow(row) {
            var current = rowValue(row);
            var additional = row.hasAttribute('data-agency-additional');
            var removed = row.hasAttribute('data-agency-removed');
            row.querySelector('.agency-controls').hidden = removed;
            row.querySelector('[data-agency-roles]').hidden = removed;
            row.querySelector('[data-agency-certificates]').hidden = current.roles.indexOf('D') === -1;
            if (additional) {
                row.querySelector('[data-agency-removal]').hidden = !removed;
            } else {
                var hints = {
                    unset: 'Укажите, ожидается ли АВ.',
                    expected: current.roles.length ? '' : 'Выберите хотя бы одну роль.',
                    none: 'Voovi пропустит автоподстановку для этой позиции.'
                };
                row.querySelector('[data-agency-state-help]').textContent = hints[current.state];
            }
        }

        function hasChange(row, current) {
            return row.hasAttribute('data-agency-removed') ||
                (current.id === '0' && current.state === 'unset' && row.agencyEdited && !row.hasAttribute('data-agency-additional')) ||
                (row.hasAttribute('data-agency-additional') && current.id === '0') ||
                JSON.stringify(current) !== JSON.stringify(row.agencyOriginal);
        }

        function refreshChanges() {
            if (autosave) { return; }
            dirty.hidden = !Array.from(rows.children).some(function (row) { return hasChange(row, rowValue(row)); });
            if (!error.hidden) {
                error.hidden = true;
                Array.from(rows.querySelectorAll('[data-agency-invalid]')).forEach(function (row) {
                    row.removeAttribute('data-agency-invalid');
                });
            }
        }

        function positionIssue(row, position) {
            if (position.state !== 'expected') { return null; }
            var additional = row.hasAttribute('data-agency-additional');
            if (additional && position.extra === '0' && position.service === '0') {
                return {field: '[data-agency-field="extra"]', message: 'Выберите доппродукт или допуслугу.'};
            }
            if (!position.roles.length) {
                return {field: '[data-agency-role]', message: 'Выберите хотя бы одну роль.'};
            }
            var certificates = row.querySelector('[data-agency-field="certificates"]');
            if (position.roles.indexOf('D') !== -1 && !certificates.validity.valid) {
                return {field: '[data-agency-field="certificates"]', message: 'Укажите целое количество ЭЦП.'};
            }
            return null;
        }

        function overlappingRoles(row, position) {
            var conflicts = [];
            position.roles.forEach(function (role) {
                if (role === 'D' || row.agencyOriginal.roles.indexOf(role) !== -1) { return; }
                siblings.forEach(function (sibling) {
                    if (sibling.roles.indexOf(role) !== -1) { conflicts.push(role + ' — ' + sibling.number); }
                });
            });
            return conflicts;
        }

        function saveStatus(message) {
            dirty.textContent = message;
            dirty.hidden = !message;
        }

        function queueSave(immediate) {
            if (!autosave || state !== 'kontur') { return; }
            clearTimeout(saveTimer);
            if (!saving) { saveTimer = setTimeout(saveNext, immediate ? 0 : 320); }
        }

        function showSaveError(message) {
            error.textContent = message;
            error.hidden = false;
            retryButton.hidden = false;
            saveStatus('Изменения не сохранены');
        }

        async function saveNext() {
            var operation = unacknowledged;
            var incomplete = false;
            if (!operation && !cancelIntent) {
                Array.from(rows.children).some(function (row) {
                    var position = rowValue(row);
                    if (position.id === '0' && position.state === 'unset' &&
                        (!row.agencyEdited || row.hasAttribute('data-agency-additional'))) {
                        if (row.hasAttribute('data-agency-removed')) { row.remove(); }
                        return false;
                    }
                    if (!hasChange(row, position)) { return false; }
                    var issue = positionIssue(row, position);
                    if (issue) { incomplete = true; return false; }
                    operation = {row: row, position: position};
                    return true;
                });
                if (!operation) {
                    saveStatus(incomplete ? 'Заполните позицию для сохранения' : 'Сохранено');
                    return;
                }
                var conflicts = overlappingRoles(operation.row, operation.position);
                if (conflicts.length) {
                    operation.confirmed = window.confirm('Эти роли уже ожидаются на связанных счетах: ' +
                        conflicts.join(', ') + '. Сохранить самостоятельное ожидание?');
                    if (!operation.confirmed) { showSaveError('Самостоятельное ожидание не подтверждено.'); return; }
                }
            }

            saving = true;
            retryButton.hidden = true;
            error.hidden = true;
            saveStatus('Сохраняем…');
            var sent = new URLSearchParams({rand: editor.dataset.rand, token: form.elements.agency_token.value});
            if (operation) {
                operation.row.agencySaving = true;
                unacknowledged = operation;
                sent.set('position', JSON.stringify(operation.position));
                sent.set('confirmed', operation.confirmed ? '1' : '0');
            } else { sent.set('cancel', '1'); }

            var repeat = false;
            try {
                var response = await fetch('/invoice_agency_autosave.php', {
                    method: 'POST', body: sent, credentials: 'same-origin'
                });
                if (response.status >= 400 && response.status < 500) { unacknowledged = null; }
                var result = await response.json().catch(function () {
                    throw new Error('Не удалось получить подтверждение сохранения. Повторите попытку.');
                });
                if (!response.ok) { throw new Error(result.error || 'Не удалось сохранить.'); }
                if (result.cancelled) { window.location.reload(); return; }
                var row = operation.row;
                var changes = result.position;
                unacknowledged = null;
                row.dataset.rowId = changes.id;
                row.dataset.rowVersion = changes.version;
                row.agencyOriginal = Object.assign({}, operation.position, changes);
                if (changes.id === '0' && row.hasAttribute('data-agency-removed')) {
                    var restoreFocused = row.contains(document.activeElement);
                    row.remove();
                    if (restoreFocused) { editor.querySelector('[data-agency-add]').focus(); }
                }
                repeat = true;
            } catch (failure) {
                showSaveError(failure.message === 'Failed to fetch' ? 'Проверьте подключение и повторите.' : failure.message);
            } finally {
                if (operation) { operation.row.agencySaving = false; }
                saving = false;
                if (repeat) { queueSave(true); }
            }
        }

        function remember(row) {
            row.agencyOriginal = rowValue(row);
            updateRow(row);
        }

        function addRow() {
            var template = editor.querySelector('[data-agency-template]');
            rows.appendChild(template.content.cloneNode(true));
            var row = rows.lastElementChild;
            remember(row);
            return row;
        }

        function renderingState() {
            var manual = hasManualRequisites();
            var external = manual && otherSupplier.checked;
            var usable = otherSupplier ? manual && !external : state === 'kontur';
            var hasSaved = rows.querySelector('[data-agency-row]:not([data-row-id="0"])');
            if (otherSupplier) { otherSupplier.closest('label').hidden = !manual; }
            panel.hidden = !usable && (Boolean(otherSupplier) || !hasSaved);
            Array.from(rows.children).forEach(function (row) { row.disabled = !usable; });
            manualDefaults();
            editor.querySelector('[data-agency-add]').disabled = !usable;
            editor.querySelector('[data-agency-cancel]').hidden = !autosave || editor.dataset.creating !== '1';
            status.textContent = manual && state === 'other' ?
                'Если счёт выставил другой поставщик, отметьте «Счёт не Контура».' : usable ?
                (editor.dataset.pending === '1' ? 'Счёт Контура оформляется. Роли можно сохранить до получения номера.' : '') :
                'Для изменения ожиданий присоедините счёт Контура.';
        }

        function showSiblings() {
            var box = editor.querySelector('[data-agency-siblings]');
            var list = box.querySelector('ul');
            list.textContent = '';
            siblings.forEach(function (sibling) {
                var item = document.createElement('li');
                item.textContent = sibling.number + ' — ' + (sibling.roles.join(', ') || 'без настроенных ролей');
                list.appendChild(item);
            });
            box.querySelector('[data-agency-sibling-count]').textContent = siblings.length;
            box.hidden = siblings.length === 0;
        }

        function applyProposal(item) {
            var row = Array.from(rows.children).find(function (row) {
                var current = rowValue(row);
                return !row.hasAttribute('data-agency-removed') && Number(current.extra) === item.extra &&
                    Number(current.service) === item.service;
            });
            if (!row && (item.extra || item.service)) {
                row = addRow();
                row.agencyProposed = true;
                row.querySelector('[data-agency-field="extra"]').value = item.extra;
                row.querySelector('[data-agency-field="service"]').value = item.service;
            }
            if (!row) { return; }
            var current = rowValue(row);
            var additional = row.hasAttribute('data-agency-additional');
            var unconfigured = current.id === '0' && (current.state === 'unset' || (additional && !current.roles.length));
            if (unconfigured && !row.agencyEdited) {
                row.querySelector('[data-agency-field="state"]').value = 'expected';
                Array.from(row.querySelectorAll('[data-agency-role]')).forEach(function (role) {
                    if (item.roles.indexOf(role.value) !== -1) { role.checked = true; }
                });
            }
            if (item.certificates && unconfigured &&
                rowValue(row).roles.indexOf('D') !== -1 && current.certificates === '0') {
                row.querySelector('[data-agency-field="certificates"]').value = item.certificates;
            }
            updateRow(row);
        }

        function applyAutomaticProposals() {
            proposals.forEach(function (item) {
                if (item.owned && item.roles.length && (!item.invoice_default || editor.dataset.embedded !== '1')) {
                    applyProposal(item);
                }
            });
            refreshChanges();
        }

        function preview() {
            var revision = ++request;
            clearTimeout(timer);
            renderingState();
            timer = setTimeout(function () {
                var data = new URLSearchParams({
                    client: editor.dataset.client, rand: editor.dataset.rand, product: editor.dataset.product,
                    token: editor.dataset.token, number: value(number), url: value(url)
                });
                fetch('/invoice_agency_context.php', {method: 'POST', body: data, credentials: 'same-origin'}).then(function (response) {
                    if (!response.ok) { throw new Error('preview'); }
                    return response.json();
                }).then(function (result) {
                    if (revision !== request) { return; }
                    if (result.bill !== bill) {
                        Array.from(rows.children).forEach(function (row) {
                            if (row.agencyProposed && !row.agencyEdited) { row.remove(); }
                        });
                    }
                    bill = result.bill;
                    state = result.state;
                    siblings = result.siblings;
                    proposals = result.proposals;
                    editor.dataset.pending = result.pending ? '1' : '0';
                    showSiblings();
                    applyAutomaticProposals();
                    renderingState();
                }).catch(function () {
                    if (revision === request && !panel.hidden) { status.textContent = 'Не удалось проверить счёт Контура.'; }
                });
            }, 160);
        }

        Array.from(rows.children).forEach(remember);
        var retry = JSON.parse(editor.dataset.retry);
        (Array.isArray(retry) ? retry : []).forEach(function (saved) {
            if (!saved || !/^(expected|none|unset)$/.test(saved.state)) { return; }
            var row = Array.from(rows.children).find(function (candidate) {
                return String(saved.id) !== '0' && candidate.dataset.rowId === String(saved.id);
            }) || (!Number(saved.extra) && !Number(saved.service) ?
                rows.querySelector('[data-agency-row]:not([data-agency-additional])') : addRow());
            row.agencyEdited = true;
            if (saved.state === 'unset' && row.hasAttribute('data-agency-additional') && row.dataset.rowId !== '0') {
                row.setAttribute('data-agency-removed', '');
                updateRow(row);
                return;
            }
            ['extra', 'service', 'state', 'certificates'].forEach(function (key) {
                row.querySelector('[data-agency-field="' + key + '"]').value = saved[key];
            });
            Array.from(row.querySelectorAll('[data-agency-role]')).forEach(function (role) {
                role.checked = Array.isArray(saved.roles) && saved.roles.indexOf(role.value) !== -1;
            });
            updateRow(row);
        });
        showSiblings();
        applyAutomaticProposals();
        renderingState();
        editor.querySelector('[data-agency-cancel]').addEventListener('click', function () {
            if (!window.confirm('Отменить оформление счёта в Контуре и отключить его ожидания АВ?')) { return; }
            cancelIntent = true;
            queueSave(true);
        });
        editor.querySelector('[data-agency-add]').addEventListener('click', function () {
            addRow().querySelector('[data-agency-field="extra"]').focus();
            if (autosave && !saving && retryButton.hidden) { saveStatus('Заполните позицию для сохранения'); }
            refreshChanges();
        });
        rows.addEventListener('click', function (event) {
            var button = event.target.closest('[data-agency-remove], [data-agency-undo]');
            if (!button) { return; }
            var row = button.closest('[data-agency-row]');
            if (button.hasAttribute('data-agency-undo')) {
                row.removeAttribute('data-agency-removed');
                updateRow(row);
                row.querySelector('[data-agency-remove]').focus();
            } else if (row.dataset.rowId === '0' && !row.agencySaving &&
                !(unacknowledged && unacknowledged.row === row)) {
                row.remove();
                editor.querySelector('[data-agency-add]').focus();
            } else {
                row.setAttribute('data-agency-removed', '');
                updateRow(row);
                row.querySelector('[data-agency-undo]').focus();
            }
            refreshChanges();
            queueSave();
        });
        rows.addEventListener('change', function (event) {
            var row = event.target.closest('[data-agency-row]');
            if (!row) { return; }
            row.agencyEdited = true;
            if (event.target.matches('[data-agency-role][value="D"], [data-agency-field="certificates"]')) {
                row.agencyCertificatesEdited = true;
            }
            if (!row.hasAttribute('data-agency-additional')) {
                var stateField = row.querySelector('[data-agency-field="state"]');
                if (event.target.hasAttribute('data-agency-role')) {
                    if (event.target.checked) { stateField.value = 'expected'; }
                } else if (event.target === stateField && stateField.value !== 'expected') {
                    Array.from(row.querySelectorAll('[data-agency-role]:checked')).forEach(function (role) {
                        role.checked = false;
                    });
                }
            }
            updateRow(row);
            refreshChanges();
            queueSave();
        });
        if (autosave) {
            retryButton.addEventListener('click', function () { queueSave(true); });
            rows.addEventListener('input', function (event) {
                if (event.target.matches('[data-agency-field="certificates"]')) { queueSave(); }
            });
        }
        [number, url].forEach(function (field) {
            if (field) { field.addEventListener('input', preview); }
        });
        if (otherSupplier) {
            [amount, otherSupplier].forEach(function (field) {
                if (field) { field.addEventListener('input', function () { renderingState(); refreshChanges(); }); }
            });
            form.addEventListener('input', function (event) {
                if (event.target === mode || event.target.matches('[data-agency-generation]')) { manualDefaults(); }
            });
            form.addEventListener('click', function (event) {
                if (event.target.matches('.newschet-tarif-check input')) { manualDefaults(); }
            });
        }
        form.addEventListener('click', function (event) {
            var button = event.target.closest('button, input[type="submit"]');
            if (button && button.type === 'submit') { submitter = button; }
        }, true);
        form.addEventListener('submit', function (event) {
            if (autosave) {
                event.preventDefault();
                queueSave(true);
                return;
            }
            var action = event.submitter || submitter;
            var creating = action && action.name === 'submitsch' && action.value === 'kontur';
            if (creating) { return; }
            var manual = hasManualRequisites();
            var external = manual && otherSupplier.checked;
            var saveAgency = manual && !external;
            var changes = [];
            var collisions = [];
            var invalid;
            var main = rows.querySelector('[data-agency-row]:not([data-agency-additional])');
            if (manual && !external && rowValue(main).state === 'unset') {
                invalid = {row: main, field: '[data-agency-field="state"]',
                    message: 'Выберите «АВ не ожидаем» или «Ждём АВ» и хотя бы одну роль.'};
            } else if (manual && !external) {
                var mainIssue = positionIssue(main, rowValue(main));
                if (mainIssue) { invalid = Object.assign({row: main}, mainIssue); }
            }
            Array.from(rows.children).forEach(function (row) {
                var current = rowValue(row);
                if (!hasChange(row, current)) { return; }
                if (current.id === '0' && current.state === 'unset') { return; }
                var issue = positionIssue(row, current);
                if (issue && !invalid) { invalid = Object.assign({row: row}, issue); }
                collisions = collisions.concat(overlappingRoles(row, current));
                changes.push(current);
            });
            var confirmed = editor.querySelector('[data-agency-confirmed]');
            confirmed.value = '0';
            if (!cancelIntent && saveAgency && invalid) {
                event.preventDefault();
                event.stopImmediatePropagation();
                error.textContent = invalid.message;
                error.hidden = false;
                invalid.row.setAttribute('data-agency-invalid', '');
                invalid.row.querySelector(invalid.field).focus();
                return;
            }
            var leaving = originalState === 'kontur' && hasRoles && (external || state !== 'kontur');
            if (!cancelIntent && (leaving || (saveAgency && collisions.length))) {
                var message = leaving ? 'При смене поставщика текущие ожидания АВ перестанут действовать.' :
                    'Эти роли уже ожидаются на связанных счетах: ' + Array.from(new Set(collisions)).join(', ') +
                    '. Сохранить самостоятельное ожидание?';
                if (!window.confirm(message)) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    return;
                }
                confirmed.value = '1';
            }
            if (cancelIntent) { confirmed.value = '1'; }
            editor.querySelector('[data-agency-intent]').value = '0';
            editor.querySelector('[data-agency-cancel-intent]').value = cancelIntent ? '1' : '0';
            editor.querySelector('[data-agency-payload]').value = !cancelIntent && saveAgency ? JSON.stringify(changes) : '[]';
        }, true);
    }

    var mountedEditors = new WeakSet();
    function mount(root) {
        root.querySelectorAll('[data-invoice-agency]').forEach(function (editor) {
            if (mountedEditors.has(editor)) { return; }
            setup(editor);
            mountedEditors.add(editor);
        });
    }
    window.VooviInvoiceAgency = {mount: mount};
    mount(document);
})();
