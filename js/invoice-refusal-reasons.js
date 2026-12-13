(function () {
    'use strict';

    const panel = document.getElementById('companyReasonSettings');
    const trigger = document.getElementById('companyReasonSettingsOpen');
    const close = panel.querySelector('.company-reason-settings-close');
    const tabs = Array.from(panel.querySelectorAll('[role="tab"]'));
    const body = panel.querySelector('[role="tabpanel"]');
    const list = panel.querySelector('.company-reason-items');
    const add = panel.querySelector('.company-reason-add');
    const editorHome = panel.querySelector('.company-reason-editor-home');
    const editor = panel.querySelector('.company-reason-editor');
    const name = editor.elements.name;
    const error = panel.querySelector('.company-reason-error');
    const status = panel.querySelector('.company-reason-status');
    const icons = {edit: 'glyphicon glyphicon-pencil', archive: 'glyphicon glyphicon-folder-close', restore: 'glyphicon glyphicon-repeat'};
    let activeTab = 0;
    let reasons = null;
    let editId = 0;
    let editingRow = null;
    let busy = false;

    function showError(message) {
        error.textContent = message;
        error.hidden = !message;
    }

    function button(label, action, id) {
        const element = document.createElement('button');
        const icon = document.createElement('span');
        element.type = 'button';
        element.className = 'company-reason-icon-button company-reason-' + action;
        element.setAttribute('aria-label', label);
        element.dataset.reasonTooltip = label;
        element.dataset.action = action;
        element.dataset.reasonId = id;
        icon.className = icons[action];
        icon.setAttribute('aria-hidden', 'true');
        element.append(icon);
        return element;
    }

    function resetEditor() {
        editor.hidden = true;
        editorHome.append(editor);
        editorHome.after(error);
        if (editingRow) editingRow.classList.remove('is-editing');
        editingRow = null;
        list.querySelectorAll('button[data-action]').forEach(control => { control.disabled = false; });
    }

    function render() {
        const archived = activeTab === 1;
        add.hidden = !reasons || archived || !editor.hidden;
        list.replaceChildren();
        if (!reasons) return;

        const visible = reasons.filter(reason => reason.archived === archived);
        status.textContent = visible.length ? '' : (archived ? 'В архиве пока нет причин.' : 'Добавьте причину отказа.');
        for (const reason of visible) {
            const row = document.createElement('li');
            const label = document.createElement('span');
            label.textContent = reason.name;
            const actions = document.createElement('span');
            actions.className = 'company-reason-item-actions';
            if (!archived) actions.append(button('Изменить', 'edit', reason.id));
            actions.append(button(archived ? 'Восстановить' : 'Отправить в архив', archived ? 'restore' : 'archive', reason.id));
            row.append(label, actions);
            list.append(row);
        }
    }

    function updateRefusalOptions() {
        const options = document.querySelector('#companyInvoiceRefusalForm .company-invoice-reasons');
        if (!options) return;

        options.replaceChildren();
        for (const reason of reasons.filter(item => !item.archived)) {
            const label = document.createElement('label');
            label.className = 'company-invoice-reason';
            const input = document.createElement('input');
            input.type = 'radio';
            input.name = 'tipotkaz';
            input.value = reason.id;
            input.required = true;
            const text = document.createElement('span');
            text.textContent = reason.name;
            label.append(input, text);
            options.append(label);
        }
        if (!options.childElementCount) options.textContent = 'Нет активных причин отказа.';
        options.dispatchEvent(new Event('change', {bubbles: true}));
    }

    async function request(values) {
        busy = true;
        panel.setAttribute('aria-busy', 'true');
        const controls = panel.querySelectorAll('button:enabled, input:enabled');
        controls.forEach(element => { element.disabled = true; });
        showError('');
        try {
            const response = await fetch('/invoice_refusal_reasons.php', values ? {
                method: 'POST',
                body: new URLSearchParams(Object.assign({token: panel.dataset.token}, values))
            } : undefined);
            const payload = await response.json();
            if (!response.ok) {
                showError(payload.error || 'Не удалось загрузить причины отказа.');
                return false;
            }
            reasons = payload.reasons;
            updateRefusalOptions();
            return true;
        } catch (requestError) {
            showError('Справочник недоступен. Откройте панель заново или повторите сохранение.');
            return false;
        } finally {
            busy = false;
            panel.removeAttribute('aria-busy');
            controls.forEach(element => { element.disabled = false; });
        }
    }

    function selectTab(index) {
        activeTab = index;
        tabs.forEach((tab, position) => {
            tab.setAttribute('aria-selected', String(position === index));
            tab.tabIndex = position === index ? 0 : -1;
        });
        body.setAttribute('aria-labelledby', tabs[index].id);
        resetEditor();
        showError('');
        render();
        if (panel.open) tabs[index].focus();
    }

    function startEdit(reason, row) {
        resetEditor();
        editingRow = row || null;
        if (editingRow) {
            editingRow.classList.add('is-editing');
            editingRow.append(editor);
        }
        editor.append(error);
        editId = reason ? reason.id : 0;
        name.value = reason ? reason.name : '';
        showError('');
        editor.hidden = false;
        add.hidden = true;
        list.querySelectorAll('button[data-action]').forEach(control => { control.disabled = true; });
        name.focus();
    }

    function finishEdit() {
        resetEditor();
        showError('');
        render();
        const original = list.querySelector('[data-action="edit"][data-reason-id="' + editId + '"]');
        (original || add).focus();
    }

    trigger.addEventListener('click', async () => {
        if (busy || panel.open) return;
        reasons = null;
        selectTab(0);
        status.textContent = 'Загрузка…';
        panel.showModal();
        if (await request()) render();
        else status.textContent = '';
        tabs[activeTab].focus();
    });
    close.addEventListener('click', () => panel.close());
    panel.addEventListener('cancel', event => {
        if (busy || !editor.hidden) event.preventDefault();
        if (!busy && !editor.hidden) finishEdit();
    });
    panel.addEventListener('close', () => trigger.focus());
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => selectTab(index));
        tab.addEventListener('keydown', event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            selectTab(event.key === 'Home' ? 0 : event.key === 'End' ? 1 : 1 - index);
        });
    });
    add.addEventListener('click', () => startEdit(null));
    editor.querySelector('.company-reason-editor-cancel').addEventListener('click', finishEdit);
    editor.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy) return;
        if (await request({action: editId ? 'edit' : 'add', id: editId, name: name.value})) {
            finishEdit();
        } else {
            name.focus();
        }
    });
    list.addEventListener('click', async event => {
        const control = event.target.closest('button[data-action]');
        if (!control || busy) return;
        const id = Number(control.dataset.reasonId);
        const action = control.dataset.action;
        if (action === 'edit') {
            startEdit(reasons.find(reason => reason.id === id), control.closest('li'));
            return;
        }
        if (await request({action, id})) {
            render();
            tabs[activeTab].focus();
        } else {
            control.focus();
        }
    });
}());
