<?php
# подключаем конфиг
include 'conf.php';  
require_once 'company_invoice_filters.php';
require_once __DIR__.'/invoice_refusal_reason_access.php';
$refusalSettingsUser = voovi_schet_session_user();
$canManageRefusalReasons = voovi_refusal_reason_admin_allowed($refusalSettingsUser);
session_start();
$userId = (int)$_GET['id'];
$ogrn = isset($_COOKIE['ogrn']) && ctype_digit((string)$_COOKIE['ogrn']) ? $_COOKIE['ogrn'] : '0';
list($dss, $dff) = company_invoice_period(isset($_COOKIE['datas']) ? $_COOKIE['datas'] : '', isset($_COOKIE['dataf']) ? $_COOKIE['dataf'] : '');
session_write_close();
$organizations = mysql_query("SELECT DISTINCT uslugi.id, uslugi.name FROM uslugi JOIN users_access ON users_access.uslugi = uslugi.id WHERE users_access.users = {$userId} AND uslugi.del != '1' ORDER BY uslugi.name, uslugi.id");
?>
<!-- Индикатор принадлежит основной странице (header.php), а не AJAX-фрагменту. -->
<link href="/css/invoice-number-copy.css" rel="stylesheet">

<style>
    .company-invoice-controls {
        margin: 0 0 16px;
        border: 1px solid #dce5ed;
        border-radius: 12px;
        background: #f5f8fb;
    }
    .company-invoice-modes {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        border-bottom: 1px solid #dce5ed;
    }
    .company-invoice-mode {
        min-width: 0;
        min-height: 42px;
        padding: 8px 12px 6px;
        border: 0;
        border-bottom: 2px solid transparent;
        background: transparent;
        color: #405568;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.25;
        white-space: normal;
        overflow-wrap: anywhere;
    }
    .company-invoice-mode:first-child {
        border-start-start-radius: 11px;
        border-inline-end: 1px solid #dce5ed;
    }
    .company-invoice-mode:last-child { border-start-end-radius: 11px; }
    .company-invoice-mode:hover { background: #eaf3fa; }
    .company-invoice-mode[aria-selected="true"] {
        border-bottom-color: #315d96;
        background: #e8f1fb;
        color: #244e78;
    }
    .company-invoice-mode:focus-visible {
        outline: 2px solid #246f9f;
        outline-offset: -3px;
    }
    #tablosn { width: 100%; margin-top: 10px; }
    .company-invoice-filter-area {
        container: company-invoice-filters / inline-size;
    }
    .company-invoice-filter-bar {
        display: grid;
        grid-template-columns: minmax(180px, 1fr) repeat(2, minmax(138px, 160px)) auto;
        align-items: end;
        gap: 12px;
        padding: 14px;
    }
    .company-invoice-filter-field { min-width: 0; }
    .company-invoice-filter-field label {
        display: block;
        margin: 0 0 6px;
        color: #405568;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.25;
    }
    .company-invoice-filter-bar .form-control,
    .company-invoice-filter-bar .btn {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        height: 42px;
        margin: 0;
        padding: 0 10px;
        border: 1px solid #b9c9d8;
        border-radius: 8px;
        background: #fff;
        color: #213648;
        font-size: 14px;
        box-shadow: none;
    }
    .company-invoice-filter-bar .form-control:hover { border-color: #7d98af; }
    .company-invoice-select { position: relative; }
    .company-invoice-filter-bar .company-invoice-select select {
        appearance: none;
        padding-inline-end: 36px;
    }
    .company-invoice-select::after {
        content: "";
        position: absolute;
        inset-inline-end: 16px;
        inset-block-start: 50%;
        width: 7px;
        height: 7px;
        border: solid #536e84;
        border-width: 0 1.5px 1.5px 0;
        transform: translateY(-70%) rotate(45deg);
        pointer-events: none;
    }
    .company-invoice-filter-bar .form-control:focus-visible,
    .company-invoice-filter-bar .btn:focus-visible {
        outline: 2px solid #246f9f;
        outline-offset: 2px;
    }
    .company-invoice-filter-bar #currentMonth {
        padding-inline: 14px;
        border-color: #bfd4e4;
        background: #eaf3fa;
        color: #1d537a;
        font-weight: 600;
    }
    .company-invoice-filter-bar #currentMonth:hover { background: #deedf8; }
    .company-invoice-work-options {
        display: flex;
        align-items: center;
        padding: 9px 14px;
        border-top: 1px solid #dce5ed;
    }
    .company-invoice-work-options[hidden] { display: none; }
    .company-invoice-work-options label {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        min-height: 28px;
        margin: 0;
        color: #405568;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .company-invoice-switch {
        position: relative;
        width: 34px;
        height: 20px;
        border: 1px solid #8499ad;
        border-radius: 12px;
        background: #8499ad;
    }
    .company-invoice-switch::before {
        content: "";
        position: absolute;
        inset: 2px auto auto 2px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: #fff;
    }
    #companyInvoiceNewOnly:checked + .company-invoice-switch {
        border-color: #315d96;
        background: #315d96;
    }
    #companyInvoiceNewOnly:checked + .company-invoice-switch::before { left: 16px; }
    #companyInvoiceNewOnly:focus-visible + .company-invoice-switch {
        outline: 2px solid #246f9f;
        outline-offset: 2px;
    }
    @container company-invoice-filters (max-width: 760px) {
        .company-invoice-filter-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .company-invoice-filter-organization { grid-column: 1 / -1; }
    }
    @container company-invoice-filters (max-width: 480px) {
        .company-invoice-filter-bar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .company-invoice-filter-bar .company-invoice-filter-organization,
        .company-invoice-filter-bar #currentMonth { grid-column: 1 / -1; }
    }
    #tablschetog { container: company-invoice-categories / inline-size; }
    .company-invoice-categories {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 8px;
    }
    .company-invoice-category {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 4px;
        min-width: 0;
        min-height: 66px;
        padding: 8px 11px;
        border: 1px solid #dce5ed;
        border-radius: 9px;
        background: #fff;
        color: #405568;
        text-align: start;
    }
    .company-invoice-category:hover {
        border-color: #96b6cf;
        background: #f5f9fd;
    }
    .company-invoice-category:focus-visible {
        outline: 2px solid #246f9f;
        outline-offset: -3px;
    }
    .company-invoice-category[data-invoice-category="prod"] { --category-active-bg: #c1bbbb; }
    .company-invoice-category[data-invoice-category="schet"] { --category-active-bg: #c1e5fb; }
    .company-invoice-category[data-invoice-category="oplachen"] { --category-active-bg: #fff850; }
    .company-invoice-category[data-invoice-category="postavka"] { --category-active-bg: #e9c3fb; }
    .company-invoice-category[data-invoice-category="ystanovka"] { --category-active-bg: #ffb366; }
    .company-invoice-category[data-invoice-category="naatk"] { --category-active-bg: #85d6d1; }
    .company-invoice-category[data-invoice-category="atk"] { --category-active-bg: #85d6a7; }
    .company-invoice-category[data-invoice-category="otk"] { --category-active-bg: #fb9c9c; }
    .company-invoice-category[data-invoice-category="cher"] { --category-active-bg: #bc9b79; }
    .company-invoice-category[data-invoice-category="missing_renewal"] { --category-active-bg: #e2eaf5; }
    .company-invoice-category[data-invoice-category="vozvrat"] { --category-active-bg: #e45a51; }
    .company-invoice-category[data-invoice-category="pereplata"],
    .company-invoice-category[data-invoice-category="schetall"] { --category-active-bg: #dcf541; }
    .company-invoice-category[aria-pressed="true"] {
        border-color: rgba(15, 33, 50, .4);
        background: var(--category-active-bg);
        color: #0f2132;
    }
    .company-invoice-category-label {
        font-size: 13px;
        font-weight: 600;
        line-height: 1.25;
        overflow-wrap: anywhere;
    }
    .company-invoice-category-metric {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        color: #213648;
        font-size: 22px;
        font-weight: 700;
        line-height: 1;
        font-variant-numeric: tabular-nums;
    }
    .company-invoice-category-metric::after {
        content: "";
        flex: none;
        width: 7px;
        height: 7px;
        margin-inline-end: 3px;
        border: solid #6c879d;
        border-width: 1.5px 1.5px 0 0;
        transform: rotate(45deg);
    }
    .company-invoice-category[aria-pressed="true"] .company-invoice-category-metric {
        color: inherit;
    }
    .company-invoice-category[aria-pressed="true"] .company-invoice-category-metric::after {
        border-color: currentColor;
    }
    @container company-invoice-categories (max-width: 900px) {
        .company-invoice-categories { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    @container company-invoice-categories (max-width: 590px) {
        .company-invoice-categories { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @container company-invoice-categories (max-width: 430px) {
        .company-invoice-categories { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (forced-colors: active) {
        #companyInvoiceNewOnly + .company-invoice-switch { border-color: ButtonText; }
        #companyInvoiceNewOnly:checked + .company-invoice-switch { border-color: Highlight; }
        .company-invoice-switch::before { background: ButtonText; }
        .company-invoice-mode[aria-selected="true"] { border-bottom-color: Highlight; }
        .company-invoice-select select { appearance: auto; }
        .company-invoice-select::after { display: none; }
        .company-invoice-category[aria-pressed="true"] { border-color: Highlight; }
    }
</style>

<div class="company-invoice-controls">
    <div class="company-invoice-mode-bar<?php echo $canManageRefusalReasons ? ' has-reason-settings' : ''; ?>">
    <div id="companyInvoiceModes" class="company-invoice-modes" role="tablist" aria-label="Режим просмотра счетов">
        <button type="button" class="company-invoice-mode" id="companyInvoiceRenewalsTab" role="tab" value="2" aria-selected="true" aria-controls="companyInvoiceModePanel">Контроль продлений</button>
        <button type="button" class="company-invoice-mode" id="companyInvoiceWorkTab" role="tab" value="1" aria-selected="false" aria-controls="companyInvoiceModePanel" tabindex="-1">Работа со счетами</button>
    </div>
    <?php if ($canManageRefusalReasons) { ?>
        <button type="button" class="company-reason-settings-trigger" id="companyReasonSettingsOpen" aria-haspopup="dialog">Причины отказа</button>
    <?php } ?>
    </div>
    <section class="company-invoice-filter-area" aria-label="Фильтры счетов">
        <div class="company-invoice-filter-bar">
            <div class="company-invoice-filter-field company-invoice-filter-organization">
                <label for="getOrg">Организация</label>
                <div class="company-invoice-select">
                    <select class="form-control" id="getOrg">
                        <option value="0">Все организации</option>
                        <?php while ($organization = mysql_fetch_assoc($organizations)): ?>
                            <option value="<?php echo (int)$organization['id']; ?>" <?php if ((int)$ogrn === (int)$organization['id']) echo 'selected'; ?>><?php echo htmlspecialchars($organization['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="company-invoice-filter-field">
                <label for="datestart">Начало периода</label>
                <input class="form-control firstDate" id="datestart" type="date" value="<?php echo $dss; ?>">
            </div>
            <div class="company-invoice-filter-field">
                <label for="datefinish">Конец периода</label>
                <input class="form-control secondDate" id="datefinish" type="date" value="<?php echo $dff; ?>">
            </div>
            <button type="button" class="btn btn-default" id="currentMonth">Текущий месяц</button>
        </div>
        <div id="companyInvoiceWorkOptions" class="company-invoice-work-options" hidden>
            <label>
                <input type="checkbox" class="sr-only" id="companyInvoiceNewOnly" role="switch">
                <span class="company-invoice-switch" aria-hidden="true"></span>
                Только новые счета
            </label>
        </div>
    </section>
</div>
<div id="companyInvoiceModePanel" role="tabpanel" aria-labelledby="companyInvoiceRenewalsTab">
    <div id="tablschetog"></div>
    <div id="tablosn"></div>
</div>
<div id="invoice-number-copy-status" class="sr-only" role="status" aria-atomic="true"></div>
<?php if ($canManageRefusalReasons) { include __DIR__.'/invoice_refusal_reasons_panel.php'; } ?>

<script src="/js/invoice-number-copy.js?v=2"></script>
<script src="js/company-invoice-filters.js?v=renewal-link"></script>
<script>
VooviCompanyInvoiceFilters(jQuery, <?php echo json_encode((string)$userId); ?>);
</script>
<script src="https://mottie.github.io/tablesorter/js/jquery.tablesorter.js"></script>
