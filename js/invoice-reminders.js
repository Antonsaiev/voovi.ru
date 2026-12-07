(function () {
    'use strict';

    var labels = {call: 'Звонок', booking: 'Контроль брони'};
    var icons = {call: 'icon-phone', booking: 'icon-shield'};

    function chooseReminder(reminders, now) {
        var upcoming = null;
        var past = null;
        Object.keys(labels).forEach(function (kind) {
            var reminder = reminders[kind];
            if (!reminder.date) return;
            var candidate = {kind: kind, date: reminder.date, upcoming: reminder.date >= now};

            if (candidate.upcoming) {
                if (!upcoming || candidate.date < upcoming.date) upcoming = candidate;
            } else if (!past || candidate.date > past.date) {
                past = candidate;
            }
        });
        if (upcoming) upcoming.mixed = !!past;
        return upcoming || past;
    }

    if (typeof module === 'object' && module.exports) {
        module.exports = chooseReminder;
        return;
    }

    var table = document.getElementById('myTable1');
    var dialog = document.getElementById('invoiceReminderDialog');
    if (!table || !dialog) return;

    var form = dialog.querySelector('form');
    var tabs = Array.from(dialog.querySelectorAll('[data-reminder-tab]'));
    var panels = {
        call: dialog.querySelector('[data-reminder-panel="call"]'),
        booking: dialog.querySelector('[data-reminder-panel="booking"]')
    };
    var commentInput = form.elements['call-comment'];
    var error = dialog.querySelector('.invoice-reminder-error');
    var clearButton = dialog.querySelector('[data-reminder-clear]');
    var saveButton = dialog.querySelector('[data-reminder-save]');
    var controls = Array.from(dialog.querySelectorAll('fieldset, button'));
    var timeZone = new Intl.DateTimeFormat('en-GB', {
        timeZone: dialog.dataset.timezone,
        year: 'numeric', month: '2-digit', day: '2-digit'
    });
    var currentButton = null;
    var initialDrafts = {};
    var activeKind = 'call';
    var saving = false;
    var pointerStartedOnBackdrop = false;

    function repaint() {
        var parts = {};
        timeZone.formatToParts(new Date()).forEach(function (part) { parts[part.type] = part.value; });
        var today = parts.year + '-' + parts.month + '-' + parts.day;
        table.querySelectorAll('.invoice-reminder-button').forEach(function (button) {
            var reminders = JSON.parse(button.dataset.reminders);
            var next = chooseReminder(reminders, today);
            var value = next ? next.date.split('-').reverse().join('.') : '';
            button.classList.toggle('is-upcoming', !!next && next.upcoming);
            button.classList.toggle('is-mixed', !!next && !!next.mixed);
            button.classList.toggle('is-past', !!next && !next.upcoming);
            button.querySelector('.invoice-reminder-icon').className =
                'invoice-reminder-icon ' + (next ? icons[next.kind] : 'icon-alarm');
            var valueElement = button.querySelector('.invoice-reminder-value');
            valueElement.textContent = value;
            valueElement.hidden = !value;
            var comment = button.querySelector('.invoice-reminder-comment');
            comment.textContent = reminders.call.comment;
            comment.hidden = !reminders.call.comment;
            var description = next ? labels[next.kind] + ', ' + value + '. ' : '';
            var status = '';
            if (next) {
                if (next.mixed) status = 'Дата ещё не наступила, второе напоминание просрочено. ';
                else if (next.upcoming) status = 'Напоминание предстоит. ';
                else status = 'Напоминание просрочено. ';
            }
            var note = reminders.call.comment ? 'Комментарий к звонку: ' + reminders.call.comment + '. ' : '';
            button.title = description + status + 'Настроить напоминание';
            button.setAttribute('aria-label', description + status + note + 'Настроить напоминание');
            button.parentElement.setAttribute('data-text', next ? next.date : '');
        });
    }

    function showError(message) {
        error.textContent = message;
        error.hidden = !message;
    }

    function draft(kind) {
        var reminder = {
            date: form.elements[kind + '-date'].value,
            email: form.elements[kind + '-email'].checked ? '1' : '0'
        };
        if (kind === 'call') reminder.comment = commentInput.value.trim();
        return reminder;
    }

    function isChanged(kind, settings) {
        var initial = initialDrafts[kind];
        return settings.date !== initial.date || settings.comment !== initial.comment || settings.email !== initial.email;
    }

    function hasUnsavedChanges() {
        return Object.keys(panels).some(function (kind) {
            return form.elements[kind + '-date'].validity.badInput || isChanged(kind, draft(kind));
        });
    }

    function isBackdrop(event) {
        var rect = dialog.getBoundingClientRect();
        return event.target === dialog && (event.clientX < rect.left || event.clientX >= rect.right
            || event.clientY < rect.top || event.clientY >= rect.bottom);
    }

    function showClearButton() {
        var reminder = draft(activeKind);
        clearButton.hidden = !reminder.date && reminder.email === '0';
    }

    function selectTab(kind) {
        activeKind = kind;
        tabs.forEach(function (tab) {
            var selected = tab.dataset.reminderTab === kind;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
        });
        Object.keys(panels).forEach(function (name) { panels[name].hidden = name !== kind; });
        showClearButton();
    }

    function setSaving(value) {
        saving = value;
        controls.forEach(function (control) { control.disabled = value; });
        saveButton.textContent = value ? 'Сохранение…' : 'Сохранить';
    }

    table.addEventListener('click', function (event) {
        var cell = event.target.closest('.invoice-reminder-cell');
        if (!cell || dialog.open) return;
        currentButton = cell.querySelector('.invoice-reminder-button');
        var settings = currentButton.dataset;
        var original = JSON.parse(settings.reminders);

        Object.keys(panels).forEach(function (kind) {
            form.elements[kind + '-date'].value = original[kind].date;
            form.elements[kind + '-email'].checked = original[kind].email;
        });
        commentInput.value = original.call.comment;
        initialDrafts = {call: draft('call'), booking: draft('booking')};
        pointerStartedOnBackdrop = false;
        dialog.querySelector('[data-reminder-invoice]').textContent = settings.number ? 'Счёт № ' + settings.number : '';
        var organization = dialog.querySelector('[data-reminder-organization]');
        organization.textContent = settings.organization;
        organization.hidden = !settings.organization;
        showError('');
        selectTab('call');
        currentButton.focus();
        dialog.showModal();
    });

    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () { selectTab(tab.dataset.reminderTab); });
        tab.addEventListener('keydown', function (event) {
            var indexForKey = {ArrowLeft: 1 - index, ArrowRight: 1 - index, Home: 0, End: tabs.length - 1};
            if (!(event.key in indexForKey)) return;
            event.preventDefault();
            var target = tabs[indexForKey[event.key]];
            selectTab(target.dataset.reminderTab);
            target.focus();
        });
    });
    dialog.querySelectorAll('[data-reminder-close]').forEach(function (button) {
        button.addEventListener('click', function () { dialog.close(); });
    });
    dialog.addEventListener('cancel', function (event) { if (saving) event.preventDefault(); });
    dialog.addEventListener('pointerdown', function (event) { pointerStartedOnBackdrop = isBackdrop(event); });
    dialog.addEventListener('click', function (event) {
        if (pointerStartedOnBackdrop && isBackdrop(event) && !saving && !hasUnsavedChanges()) dialog.close();
        pointerStartedOnBackdrop = false;
    });
    form.addEventListener('input', showClearButton);
    clearButton.addEventListener('click', function () {
        form.elements[activeKind + '-date'].value = '';
        form.elements[activeKind + '-email'].checked = false;
        showError('');
        showClearButton();
        form.elements[activeKind + '-date'].focus();
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (saving || !currentButton) return;

        var changes = {};
        var kinds = Object.keys(panels);
        for (var index = 0; index < kinds.length; index++) {
            var kind = kinds[index];
            var settings = draft(kind);
            var input = form.elements[kind + '-date'];
            if (!input.validity.valid || (!settings.date && settings.email === '1')) {
                selectTab(kind);
                showError('Укажите корректную дату напоминания.');
                input.focus();
                return;
            }
            if (!isChanged(kind, settings)) continue;
            if (kind === 'call' && settings.comment === initialDrafts.call.comment) delete settings.comment;
            changes[kind] = settings;
        }

        if (!Object.keys(changes).length) {
            dialog.close();
            return;
        }
        var rand = currentButton.dataset.rand;
        showError('');
        setSaving(true);
        jQuery.ajax({
            url: form.action, type: 'POST', dataType: 'json', timeout: 15000,
            data: {rand: rand, token: currentButton.dataset.token, reminders: changes},
            success: function (saved) {
                table.querySelectorAll('.invoice-reminder-button').forEach(function (button) {
                    if (button.dataset.rand === rand) button.dataset.reminders = JSON.stringify(saved.reminders);
                });
                repaint();
                jQuery(table).trigger('updateCache');
                dialog.close();
            },
            error: function (xhr) {
                var response = xhr.responseJSON || {};
                if (panels[response.kind]) selectTab(response.kind);
                showError(response.error || 'Не удалось сохранить напоминание. Попробуйте ещё раз.');
            },
            complete: function () { setSaving(false); }
        });
    });

    jQuery(table).on('renewalRowsAdded', repaint);
    repaint();
    var timer = window.setInterval(function () {
        if (table.isConnected) repaint();
        else window.clearInterval(timer);
    }, 30000);
}());
