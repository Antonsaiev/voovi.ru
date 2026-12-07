<style>
    #myTable1 .company-invoice-actions-cell {
        width: 36px !important;
        text-align: center !important;
        vertical-align: middle;
    }
    .company-invoice-actions-trigger {
        display: inline-grid;
        place-items: center;
        width: 28px;
        height: 28px;
        padding: 0;
        border: 1px solid #c9dbe9;
        border-radius: 6px;
        background: #f1f7fc;
        color: #16527d;
    }
    .company-invoice-actions-icon {
        display: inline-block;
        width: 3px;
        height: 3px;
        border-radius: 50%;
        background: currentColor;
        box-shadow: -5px 0 currentColor, 5px 0 currentColor;
        vertical-align: middle;
    }
    .company-invoice-actions-trigger:hover { background: #e2f0fa; }
    .company-invoice-actions-trigger:focus-visible { outline: 2px solid #246f9f; outline-offset: 2px; }
    #companyInvoiceActionsTitle:focus { outline: none; }
    #companyInvoiceActionsDialog [data-action-organization] { font-weight: 600; color: #263746; overflow-wrap: anywhere; }
    .company-invoice-action-options { display: grid; gap: 8px; padding: 20px 24px; }
    .company-invoice-action-options .company-invoice-action-option {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 44px;
        padding: 8px 12px;
        border: 1px solid #c9dbe9;
        border-radius: 8px;
        background: #f1f7fc;
        color: #16527d;
        font-size: 14px;
        font-weight: 600;
        text-align: left;
        text-decoration: none;
    }
    .company-invoice-action-options .company-invoice-action-option:hover { background: #e2f0fa; }
    .company-invoice-action-options [data-action-refuse].company-invoice-action-option {
        border-color: #edcdcd;
        background: #fff7f6;
        color: #842e2e;
    }
    .company-invoice-action-options [data-action-refuse].company-invoice-action-option:hover { background: #fceae9; }
    .company-invoice-action-options .company-invoice-action-option:focus-visible { outline: 2px solid #246f9f; outline-offset: 2px; }
    .company-invoice-refusal-fields { min-width: 0; margin: 0; padding: 16px 24px 20px; border: 0; }
    .company-invoice-refusal-fields legend {
        float: left;
        width: 100%;
        margin: 0 0 8px;
        border: 0;
        color: #263746;
        font-size: 14px;
        font-weight: 600;
    }
    .company-invoice-reasons {
        clear: both;
        max-height: clamp(120px, calc(100dvh - 260px), 480px);
        overflow-y: auto;
        overscroll-behavior: contain;
        scrollbar-gutter: stable;
        padding: 4px;
        border: 1px solid #c8d6e2;
        border-radius: 8px;
        background: #f6f9fc;
    }
    .company-invoice-reason {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-height: 38px;
        margin: 0;
        padding: 9px 10px;
        border: 1px solid transparent;
        border-radius: 6px;
        color: #263746;
        font-size: 14px;
        font-weight: 400;
        cursor: pointer;
    }
    .company-invoice-reason:hover { background: #eef4fa; }
    .company-invoice-reason:has(:checked) { border-color: #aac9df; background: #e2f0fa; color: #16527d; }
    .company-invoice-reason input { flex: none; margin: 3px 0 0; accent-color: #17659b; }
    .company-invoice-reason span { overflow-wrap: anywhere; }
    .company-invoice-reason-empty { margin: 8px; color: #526170; }
    .company-invoice-refusal-footer { justify-content: space-between; }
    .company-invoice-refusal-footer button {
        min-height: 40px;
        padding: 8px 14px;
        border: 1px solid #c8d6e2;
        border-radius: 8px;
        background: #fff;
        color: #365367;
        font-size: 13px;
        font-weight: 600;
    }
    .company-invoice-refusal-footer [data-action-back]:hover { background: #f1f7fc; }
    .company-invoice-refusal-footer [data-action-confirm] { border-color: #9c3434; background: #9c3434; color: #fff; }
    .company-invoice-refusal-footer [data-action-confirm]:hover:not(:disabled) { background: #802626; }
    .company-invoice-refusal-footer button:disabled { opacity: .55; cursor: default; }
    .company-invoice-refusal-footer button:focus-visible,
    .company-invoice-reasons:focus-visible { outline: 2px solid #246f9f; outline-offset: 2px; }
</style>

<dialog id="companyInvoiceActionsDialog" class="invoice-reminder-dialog" aria-labelledby="companyInvoiceActionsTitle">
    <header class="invoice-reminder-heading">
        <h2 id="companyInvoiceActionsTitle" tabindex="-1" autofocus>Действия по счёту</h2>
        <p data-action-number></p>
        <p data-action-organization hidden></p>
        <button type="button" class="invoice-reminder-close" data-action-close aria-label="Закрыть">×</button>
    </header>
    <div class="company-invoice-action-options">
        <a class="company-invoice-action-option" data-action-issue target="_blank" rel="noopener">
            <img src="/css/invoice-card.svg" width="20" height="20" alt="">
            <span data-action-issue-label></span>
        </a>
        <button type="button" class="company-invoice-action-option" data-action-refuse>
            <span class="glyphicon glyphicon-remove" aria-hidden="true"></span> Отказать
        </button>
    </div>
    <form id="companyInvoiceRefusalForm" action="/otkazschet.php" method="post" hidden>
        <fieldset class="company-invoice-refusal-fields">
            <legend id="companyInvoiceReasonLabel">Причина отказа</legend>
            <div class="company-invoice-reasons" tabindex="0" aria-labelledby="companyInvoiceReasonLabel">
                <?php
                $reasons = mysql_query("SELECT id, value FROM prichotk ORDER BY id");
                if (!$reasons || !mysql_num_rows($reasons)) {
                    echo '<p class="company-invoice-reason-empty">Причины отказа недоступны.</p>';
                }
                while ($reasons && $reason = mysql_fetch_assoc($reasons)) {
                    echo '<label class="company-invoice-reason"><input type="radio" name="tipotkaz" value="'.(int)$reason['id'].'" required><span>'
                        .htmlspecialchars($reason['value'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</span></label>';
                }
                ?>
            </div>
        </fieldset>
        <p class="invoice-reminder-error" role="alert" data-action-error hidden></p>
        <footer class="invoice-reminder-footer company-invoice-refusal-footer">
            <button type="button" data-action-back>Назад</button>
            <button type="submit" data-action-confirm disabled>Подтвердить отказ</button>
        </footer>
    </form>
</dialog>
<script src="/js/company-invoice-actions.js?v=backdrop"></script>
