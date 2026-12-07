<style>
    #myTable1 .invoice-reminder-column,
    #myTable1 .invoice-reminder-cell {
        width: 134px !important;
        padding: 3px 4px !important;
        vertical-align: middle;
    }
    .invoice-reminder-button {
        display: grid;
        gap: 2px;
        width: 100%;
        min-height: 31px;
        padding: 4px 6px;
        border: 1px solid #dfe7ef;
        border-radius: 6px;
        background: #f6f9fc;
        color: #365367;
        font-size: 11px;
        line-height: 1.24;
        text-align: left;
        font-variant-numeric: tabular-nums;
    }
    .invoice-reminder-button:hover { border-color: #8cb6d5; }
    .invoice-reminder-button [hidden] { display: none !important; }
    .invoice-reminder-summary { display: flex; align-items: center; justify-content: center; gap: 5px; }
    .invoice-reminder-icon { font-size: 15px; }
    .invoice-reminder-comment { white-space: pre-wrap; overflow-wrap: anywhere; }
    .invoice-reminder-button.is-upcoming {
        background: #fff;
    }
    .invoice-reminder-button.is-mixed {
        border-color: #e6cd75;
        background: #fff5cd;
        color: #674600;
    }
    .invoice-reminder-button.is-past {
        border-color: #edb9b9;
        background: #fff0ef;
        color: #842e2e;
    }
    .invoice-reminder-value {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 12px;
        font-weight: 700;
    }
    .invoice-reminder-dialog {
        box-sizing: border-box;
        width: min(460px, calc(100vw - 28px));
        max-height: calc(100dvh - 28px);
        margin: auto;
        padding: 0;
        overflow: auto;
        border: 1px solid #d5e0e9;
        border-radius: 14px;
        background: #fff;
        color: #263746;
        box-shadow: 0 18px 56px rgba(23, 45, 64, .25);
    }
    .invoice-reminder-dialog::backdrop { background: rgba(23, 36, 50, .46); }
    .invoice-reminder-dialog [hidden] { display: none !important; }
    .invoice-reminder-dialog form { margin: 0; }
    .invoice-reminder-heading {
        position: relative;
        padding: 24px 60px 18px 24px;
        border-bottom: 1px solid #e4ecf2;
    }
    .invoice-reminder-heading h2 {
        margin: 0;
        color: #263746;
        font-size: 22px;
        font-weight: 700;
    }
    .invoice-reminder-heading p { margin: 5px 0 0; color: #526170; }
    .invoice-reminder-heading [data-reminder-organization] { color: #263746; font-weight: 600; overflow-wrap: anywhere; }
    .invoice-reminder-close {
        position: absolute;
        top: 16px;
        right: 16px;
        width: 32px;
        height: 32px;
        padding: 0;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: #526170;
        font-size: 24px;
        line-height: 1;
    }
    .invoice-reminder-close:hover { background: #f1f7fc; color: #16527d; }
    .invoice-reminder-tabs {
        display: flex;
        gap: 4px;
        margin: 16px 24px 0;
        padding: 4px;
        border: 1px solid #e4ecf2;
        border-radius: 8px;
        background: #f1f5f8;
    }
    .invoice-reminder-tabs button {
        flex: 1;
        min-height: 36px;
        padding: 5px 8px;
        border: 1px solid transparent;
        border-radius: 6px;
        background: transparent;
        color: #526170;
        font-weight: 600;
    }
    .invoice-reminder-tabs button[aria-selected="true"] {
        border-color: #c9dbe9;
        background: #fff;
        color: #16527d;
    }
    .invoice-reminder-fields {
        width: min(100%, 400px);
        margin: 0 auto;
        padding: 20px 24px;
        border: 0;
        text-align: center;
    }
    .invoice-reminder-date-field {
        display: block;
        width: min(100%, 216px);
        margin: 0 auto;
    }
    .invoice-reminder-date-field input {
        position: relative;
        width: 100%;
        height: 40px;
        margin-top: 6px;
        padding-inline: 32px;
        text-align: center;
    }
    .invoice-reminder-date-field input::-webkit-datetime-edit {
        text-align: center;
    }
    .invoice-reminder-date-field input::-webkit-calendar-picker-indicator {
        position: absolute;
        inset-inline-end: 10px;
    }
    .invoice-reminder-comment-field { display: block; margin: 10px 0 0; }
    .invoice-reminder-comment-field textarea { margin-top: 6px; resize: vertical; }
    .invoice-reminder-email {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin: 14px 0 0;
        padding: 10px 12px;
        border: 1px solid #dfe7ef;
        border-radius: 8px;
        background: #f6f9fc;
        cursor: pointer;
    }
    .invoice-reminder-email input { margin: 0; accent-color: #17659b; }
    .invoice-reminder-error { margin: 0 24px 16px; color: #a52c2c; }
    .invoice-reminder-footer {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        padding: 14px 24px;
        border-top: 1px solid #e4ecf2;
    }
    .invoice-reminder-footer button { min-height: 38px; }
    .invoice-reminder-footer [data-reminder-clear] { margin-right: auto; color: #a52c2c; }
    .invoice-reminder-button:focus-visible,
    .invoice-reminder-dialog :is(button, input, textarea):focus-visible {
        outline: 2px solid #246f9f;
        outline-offset: 2px;
    }
</style>

<dialog id="invoiceReminderDialog" class="invoice-reminder-dialog" aria-labelledby="invoiceReminderTitle" data-timezone="<?php echo htmlspecialchars(date_default_timezone_get(), ENT_QUOTES, 'UTF-8'); ?>">
    <form action="/bron.php" method="post" novalidate>
        <header class="invoice-reminder-heading">
            <h2 id="invoiceReminderTitle">Напоминание по счёту</h2>
            <p data-reminder-invoice></p>
            <p data-reminder-organization hidden></p>
            <button type="button" class="invoice-reminder-close" data-reminder-close aria-label="Закрыть">×</button>
        </header>
        <div class="invoice-reminder-tabs" role="tablist" aria-label="Вид напоминания">
            <button type="button" id="invoiceReminderCallTab" role="tab" data-reminder-tab="call" aria-selected="true" aria-controls="invoiceReminderCallPanel">Звонок</button>
            <button type="button" id="invoiceReminderBookingTab" role="tab" data-reminder-tab="booking" aria-selected="false" aria-controls="invoiceReminderBookingPanel" tabindex="-1">Контроль брони</button>
        </div>
        <fieldset id="invoiceReminderCallPanel" class="invoice-reminder-fields" role="tabpanel" aria-labelledby="invoiceReminderCallTab" data-reminder-panel="call">
            <label class="invoice-reminder-date-field">Дата звонка<input class="form-control" name="call-date" type="date" min="2000-01-01" autofocus></label>
            <label class="invoice-reminder-comment-field">Комментарий<textarea class="form-control" name="call-comment" rows="3" maxlength="200"></textarea></label>
            <label class="invoice-reminder-email"><input name="call-email" type="checkbox"> Отправить напоминание на почту</label>
        </fieldset>
        <fieldset id="invoiceReminderBookingPanel" class="invoice-reminder-fields" role="tabpanel" aria-labelledby="invoiceReminderBookingTab" data-reminder-panel="booking" hidden>
            <label class="invoice-reminder-date-field">Дата контроля<input class="form-control" name="booking-date" type="date" min="2000-01-01"></label>
            <label class="invoice-reminder-email"><input name="booking-email" type="checkbox"> Отправить напоминание на почту</label>
        </fieldset>
        <p class="invoice-reminder-error" role="alert" hidden></p>
        <footer class="invoice-reminder-footer">
            <button type="button" class="btn btn-link" data-reminder-clear hidden>Снять напоминание</button>
            <button type="button" class="btn btn-default" data-reminder-close>Отмена</button>
            <button type="submit" class="btn btn-primary" data-reminder-save>Сохранить</button>
        </footer>
    </form>
</dialog>

<script src="/js/invoice-reminders.js?v=renewal-scroll"></script>
