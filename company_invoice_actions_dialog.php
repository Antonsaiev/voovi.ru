<link rel="stylesheet" href="/css/company-invoice-actions-trigger.css">
<style>
    #myTable1 .company-invoice-actions-cell {
        width: 36px !important;
        text-align: center !important;
        vertical-align: middle;
    }
    #companyInvoiceActionsTitle:focus { outline: none; }
    #companyInvoiceActionsDialog [hidden] { display: none !important; }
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
    #companyInvoiceActionsDialog:has(#companyInvoiceRenewalLinkForm:not([hidden])) { width: min(720px, calc(100vw - 28px)); }
    #companyInvoiceRenewalLinkForm { padding: 16px 24px 0; }
    #companyInvoiceRenewalLinkForm .invoice-reminder-footer { margin: 0 -24px; }
    #companyInvoiceRenewalLinkForm input[type="search"] { margin-bottom: 8px; }
    #companyInvoiceRenewalLinkForm .company-invoice-reasons { max-height: min(46vh, 420px); }
    .renewal-link-candidate {
        --renewal-link-section-padding: 8px;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
        padding: 8px;
        border: 1px solid #d5e0e9;
        border-radius: 8px;
        background: #fff;
    }
    .renewal-link-candidate + .renewal-link-candidate { margin-top: 6px; }
    .renewal-link-candidate:has(input:checked) { border-color: #aac9df; background: #f1f7fc; }
    .renewal-link-candidate summary {
        display: block;
        padding: 5px 6px;
        cursor: pointer;
        overflow-wrap: anywhere;
    }
    .renewal-link-candidate summary::-webkit-details-marker { display: none; }
    .renewal-link-candidate summary:focus-visible { outline: 2px solid #246f9f; outline-offset: 2px; }
    .renewal-link-disclosure {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 20px;
        margin-top: 4px;
        border-radius: 4px;
        color: #16527d;
    }
    .renewal-link-disclosure::after {
        content: '';
        width: 7px;
        height: 7px;
        border: solid currentColor;
        border-width: 0 2px 2px 0;
        transform: translateY(-2px) rotate(45deg);
    }
    .renewal-link-candidate details[open] .renewal-link-disclosure::after { transform: translateY(2px) rotate(225deg); }
    .renewal-link-candidate summary:hover .renewal-link-disclosure,
    .renewal-link-candidate summary:focus-visible .renewal-link-disclosure { background: #e8f1f8; }
    .renewal-link-candidate-numbers { display: inline-flex; flex-wrap: wrap; gap: 4px 12px; }
    .renewal-link-candidate-number { font-weight: 600; }
    .renewal-link-candidate-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px 7px;
        margin-top: 6px;
        color: #526170;
        font-size: 12px;
    }
    .renewal-link-date { padding: 2px 6px; border-radius: 4px; background: #ecf2f8; }
    .renewal-link-shipment { background: #e7f4ed; color: #285d46; }
    .renewal-link-candidate-identity {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px 12px;
        margin-top: 6px;
        font-size: 13px;
    }
    .renewal-link-product { display: inline-flex; align-items: center; gap: 6px; font-weight: 600; }
    .renewal-link-product img, .renewal-link-product-sprite { width: 20px; height: 20px; flex: 0 0 20px; object-fit: contain; }
    .renewal-link-product-sprite { background: url('/img/product_icons_20x20.png') 0 -300px no-repeat; }
    .renewal-link-manager { color: #526170; }
    .renewal-link-candidate-actions { display: flex; flex-direction: column; justify-content: space-between; gap: 8px; }
    .renewal-link-choice {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        min-height: 32px;
        margin: 0;
        padding: 0 7px;
        color: #16527d;
        cursor: pointer;
    }
    .renewal-link-choice input { margin: 0; accent-color: #17659b; }
    .renewal-link-detail-body { display: grid; gap: 8px; padding: 8px 6px 0; overflow-wrap: anywhere; }
    .renewal-link-detail-body p, .renewal-link-tariffs { margin: 0; }
    .renewal-link-detail-section { padding: var(--renewal-link-section-padding); border: 1px solid #d5e0e9; border-radius: 8px; background: #f6f9fc; }
    .renewal-link-comment { white-space: pre-line; }
    .renewal-link-tariffs { padding: 0; list-style: none; }
    .renewal-link-tariffs li { padding: 5px 0; }
    .renewal-link-tariffs li + li { border-top: 1px solid #d5e0e9; }
    .renewal-link-tariffs small { display: block; color: #526170; }
    .renewal-link-candidate:not(:has(details[open])) .renewal-link-card { display: none; }
    .renewal-link-candidate:has(.renewal-link-tariffs) .renewal-link-card {
        margin-bottom: calc(var(--renewal-link-section-padding) + 1px);
    }
    @media (max-width: 500px) {
        #companyInvoiceRenewalLinkForm { padding-inline: 12px; }
        #companyInvoiceRenewalLinkForm .invoice-reminder-footer { margin-inline: -12px; }
        .renewal-link-candidate { gap: 4px; padding: 6px; }
    }
    #companyInvoiceRenewalLinkForm [data-link-submit] { border-color: #17659b; background: #17659b; color: #fff; }
    #companyInvoiceRenewalLinkForm [data-link-submit]:hover:not(:disabled) { background: #16527d; }
    .company-invoice-link-context { margin-bottom: 12px; color: #526170; overflow-wrap: anywhere; }
    .company-invoice-link-confirmation { margin: 12px 0; font-weight: 600; overflow-wrap: anywhere; }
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
        <button type="button" class="company-invoice-action-option" data-action-link hidden>
            <span class="glyphicon glyphicon-link" aria-hidden="true"></span> Связать с выставленным счётом
        </button>
        <button type="button" class="company-invoice-action-option" data-action-refuse>
            <span class="glyphicon glyphicon-remove" aria-hidden="true"></span> Отказать
        </button>
    </div>
    <form id="companyInvoiceRefusalForm" action="/otkazschet.php" method="post" hidden>
        <fieldset class="company-invoice-refusal-fields">
            <legend id="companyInvoiceReasonLabel">Причина отказа</legend>
            <div class="company-invoice-reasons" tabindex="0" aria-labelledby="companyInvoiceReasonLabel">
                <?php
                $reasons = mysql_query("SELECT id, value FROM prichotk WHERE archived=0 ORDER BY id");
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
    <form id="companyInvoiceRenewalLinkForm" action="/link_invoice_renewal.php" method="post" hidden>
        <p class="company-invoice-link-context" data-link-context></p>
        <label for="companyInvoiceRenewalSearch">Выставленный счёт</label>
        <input type="search" class="form-control" id="companyInvoiceRenewalSearch" placeholder="Номер Savoir или Контура" autocomplete="off">
        <p class="company-invoice-link-context" role="status" data-link-status></p>
        <div class="company-invoice-reasons" role="group" aria-label="Подходящие счета" data-link-candidates hidden></div>
        <p class="company-invoice-link-confirmation" data-link-confirmation hidden></p>
        <p class="company-invoice-link-context" data-link-combined hidden>Из контроля уйдут обе позиции старого счёта — сертификат и поставка.</p>
        <p class="invoice-reminder-error" role="alert" data-link-error hidden></p>
        <footer class="invoice-reminder-footer company-invoice-refusal-footer">
            <button type="button" data-link-back>Назад</button>
            <button type="submit" class="btn btn-primary" data-link-submit disabled>Связать счета</button>
        </footer>
    </form>
</dialog>
<script src="/js/company-invoice-actions.js?v=renewal-link-card-alignment"></script>
