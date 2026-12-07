<?
require_once 'conf.php';
require_once 'schet_identity.php';
require_once 'company_invoice_filters.php';
require_once __DIR__.'/invoice_reminder_settings.php';
require_once __DIR__.'/product_icon.php';
list($_GET['ds'], $_GET['df']) = company_invoice_period(isset($_GET['ds']) ? $_GET['ds'] : '', isset($_GET['df']) ? $_GET['df'] : '');
$_GET['ogr'] = isset($_GET['ogr']) ? (string)(int)$_GET['ogr'] : '0';
$showAll = isset($_GET['tipi']) && $_GET['tipi'] === 'all';
$renewalQueuePageSize = 100;
$renewalQueueLimit = '';
if (isset($renewalQueuePage)) {
    $offset = ($renewalQueuePage - 1) * $renewalQueuePageSize;
    $limit = $renewalQueuePageSize + 1;
    $renewalQueueLimit = " ORDER BY schet.rand LIMIT $limit OFFSET $offset";
}
$invoiceActionUser = voovi_schet_authenticated_user();

function company_invoice_product_cell($product)
{
    $name = htmlspecialchars((string)$product['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<td class="schet-product-col"><span class="company-invoice-product">'
        .invoice_product_icon($product).'<span>'.$name.'</span></span></td>';
}

function company_invoice_reminder_cell($invoice, $user)
{
    $settings = array(
        'rand' => $invoice['rand'],
        'number' => $invoice['ns'],
        'organization' => $invoice['ogrn'],
        'reminders' => json_encode(invoice_reminder_settings($invoice)),
        'token' => voovi_schet_form_token('invoice-reminder:'.$invoice['rand'], $user),
    );
    ?>
    <td class="invoice-reminder-cell"><button type="button" class="invoice-reminder-button" aria-haspopup="dialog" title="Настроить напоминание" aria-label="Настроить напоминание"<?php
    foreach ($settings as $key => $value) {
        echo ' data-'.$key.'="'.htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
    }
    ?>><span class="invoice-reminder-summary"><span class="icon-alarm invoice-reminder-icon" aria-hidden="true"></span><span class="invoice-reminder-value" hidden></span></span><span class="invoice-reminder-comment" hidden></span></button></td>
    <?php
}

function company_invoice_link_cells($invoice)
{
    $cardUrl = VOOVI_MAIN_URL.'/komnete.php?'.http_build_query(array(
        'id' => 1,
        'rand' => $invoice['rand'],
        'p' => 0,
        'ogrn' => isset($invoice['orgh']) ? $invoice['orgh'] : $invoice['ogrn'],
        'kli' => $invoice['idkli'],
        'lico' => $invoice['lico'],
        'gr' => $invoice['gr'],
        'nomerschet' => $invoice['ns'],
        'produkt' => $invoice['produkt'],
        'inn' => $invoice['inn'],
    ));
    $supplierUrl = trim((string)$invoice['url']);
    $supplierScheme = strtolower((string)parse_url($supplierUrl, PHP_URL_SCHEME));
    ?>
    <td class="schet-action-cell"><a href="<?php echo htmlspecialchars($cardUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" title="Карточка счёта Voovi" aria-label="Карточка счёта Voovi"><img src="/css/invoice-card.svg" width="20" height="20" alt=""></a></td>
    <td class="schet-action-cell"><?php if (in_array($supplierScheme, array('http', 'https'), true) && filter_var($supplierUrl, FILTER_VALIDATE_URL)) { ?><a href="<?php echo htmlspecialchars($supplierUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" title="Счёт поставщика" aria-label="Счёт поставщика"><img src="/css/supplier-invoice.svg" width="20" height="20" alt=""></a><?php } ?></td>
    <?php
}

function company_invoice_action_cell($invoice, $user, $renewalList)
{
    $url = VOOVI_MAIN_URL.'/newschet.php?'.http_build_query(array(
        'id' => $invoice['idkli'],
        'parent' => $invoice['produkt'],
        'ogrn' => $invoice['orgh'],
        'inn' => $invoice['inn'],
        'kpp' => $invoice['kpp'],
        'tip' => $_GET['ogr'],
        'head' => '',
        'oldns' => $invoice['ns'],
    ));
    $settings = array(
        'rand' => $invoice['rand'],
        'number' => $invoice['ns'],
        'organization' => $invoice['ogrn'],
        'url' => $url,
        'label' => $renewalList ? 'Выставить счёт' : 'Продлить',
        'type' => $renewalList ? 'prod' : '',
        'token' => voovi_schet_form_token('otkazschet.php:'.$invoice['rand'], $user),
    );
    ?>
    <td class="company-invoice-actions-cell"><button type="button" class="company-invoice-actions-trigger" aria-haspopup="dialog" aria-label="Действия по счёту" title="Действия по счёту"<?php
    foreach ($settings as $key => $value) {
        echo ' data-'.$key.'="'.htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
    }
    ?>><span class="company-invoice-actions-icon" aria-hidden="true"></span></button></td>
    <?php
}

if (!function_exists('schet_tip_text')) {
    function schet_tip_from_tipprod($row) {
        $tip = isset($row['tipprod']) ? trim($row['tipprod']) : '';

        if ($tip == '' || $tip == 'Нет') {
            return '';
        }
        if ($tip == 'Сер/Пос') {
            return 'Сертификат';
        }

        return $tip;
    }

    function schet_tip_fallback_text($row) {
        if (isset($_GET['tip']) && $_GET['tip'] == 'postavka') {
            return 'Поставка';
        }
        if (isset($row['status']) && $row['status'] == '5') {
            return 'Поставка';
        }
        if (isset($row['postprod']) && $row['postprod'] == '1') {
            return 'Поставка';
        }
        if (isset($row['generac']) && $row['generac'] == '546321564') {
            return 'Поставка';
        }
        if (isset($row['ust_sert']) && $row['ust_sert'] == '1') {
            return 'Сертификат';
        }

        return '';
    }

    function schet_tip_load($where) {
        static $cache = array();
        if (isset($cache[$where])) {
            return $cache[$where];
        }

        $q = mysql_query("SELECT ns,tipprod,status,dataprod,datasert,prodlenks,prodlens,postprod,ust_sert,shetold,generac,produkt FROM schet WHERE " . $where . " LIMIT 1");
        if ($q) {
            $cache[$where] = mysql_fetch_assoc($q);
            return $cache[$where];
        }
        $cache[$where] = false;
        return false;
    }

    function schet_tip_load_old($shetold, $produkt) {
        static $cache = array();
        if ($shetold == '') {
            return false;
        }

        $cacheKey = $shetold . '|' . $produkt;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $shetold = mysql_real_escape_string($shetold);
        $where = "ns='" . $shetold . "'";
        if ($produkt != '') {
            $where .= " AND produkt='" . mysql_real_escape_string($produkt) . "'";
        }

        $old = schet_tip_load($where . " AND tipprod!='' AND tipprod!='Нет'");
        if ($old) {
            $cache[$cacheKey] = $old;
            return $cache[$cacheKey];
        }

        $where = "ns LIKE '" . $shetold . "%'";
        if ($produkt != '') {
            $where .= " AND produkt='" . mysql_real_escape_string($produkt) . "'";
        }

        $old = schet_tip_load($where . " AND tipprod!='' AND tipprod!='Нет'");
        if ($old) {
            $cache[$cacheKey] = $old;
            return $cache[$cacheKey];
        }

        $cache[$cacheKey] = schet_tip_load("ns LIKE '" . $shetold . "%' AND tipprod!='' AND tipprod!='Нет'");
        return $cache[$cacheKey];
    }

    function schet_tip_text($row) {
        $text = schet_tip_from_tipprod($row);
        if ($text != '') {
            return $text;
        }

        $full = false;
        if (!empty($row['id'])) {
            $full = schet_tip_load("id='" . mysql_real_escape_string($row['id']) . "'");
        }
        if (!$full && !empty($row['rand'])) {
            $full = schet_tip_load("rand='" . mysql_real_escape_string($row['rand']) . "'");
        }
        if ($full) {
            $row = array_merge($row, $full);
            $text = schet_tip_from_tipprod($row);
            if ($text != '') {
                return $text;
            }
        }

        if (!empty($row['shetold'])) {
            $old = schet_tip_load_old($row['shetold'], isset($row['produkt']) ? $row['produkt'] : '');
            if ($old) {
                $text = schet_tip_from_tipprod($old);
                if ($text != '') {
                    return $text;
                }
            }
        }

        return schet_tip_fallback_text($row);
    }
}
if($_GET['tip']=="prod")
{
	$tipsh="продления";
}
if($_GET['tip']=="schet")
{
	$tipsh="счета";
}
$h=0;
$dataproms = isset($_GET['ys'], $_GET['ms'], $_GET['dayys']) ? $_GET['ys'].'-'.$_GET['ms'].'-'.$_GET['dayys'] : $_GET['ds'];
$datapromf = isset($_GET['yf'], $_GET['mf'], $_GET['dayyf']) ? $_GET['yf'].'-'.$_GET['mf'].'-'.$_GET['dayyf'] : $_GET['df'];
list($dataproms, $datapromf) = company_invoice_period($dataproms, $datapromf);
$m=date('m');
$uslugiogrn = $_GET['ogr'] === '0' ? '' : "uslugi.id='".$_GET['ogr']."' AND ";
if ($_GET['tip'] === 'prod' && $_GET['tipi'] === '2') {
    $pendingWhere = company_pending_renewals_sql($_GET['ds'], $_GET['df']);
    $renewalJoins = "FROM schet LEFT JOIN produkti ON schet.produkt=produkti.id LEFT JOIN uslugi ON produkti.parent=uslugi.id";
    $renewalFilter = "WHERE $uslugiogrn $pendingWhere GROUP BY schet.rand";
    if (!empty($renewalQueueBatch)) {
        $after = mysql_real_escape_string($_GET['after']);
        $renewalFilter = "WHERE $uslugiogrn $pendingWhere AND schet.rand > '$after' GROUP BY schet.rand";
        $renewalQueueLimit = " ORDER BY schet.rand LIMIT $limit";
    }
    if (isset($renewalQueuePage) && empty($renewalQueueBatch)) {
        $countResult = mysql_query("SELECT COUNT(*) AS total FROM (SELECT schet.rand $renewalJoins $renewalFilter) AS renewal_queue");
        if (!$countResult) {
            http_response_code(500);
            return;
        }
        $renewalQueueTotal = (int)mysql_fetch_assoc($countResult)['total'];
    }

    $r = mysql_query("SELECT schet.id,schet.idkli,schet.lico,schet.gr,schet.url,schet.ogrn as orgh,schet.ns,schet.rand,schet.kto,schet.datebron,schet.datezvon,schet.nomerschetks,schet.inn,DATE_FORMAT(schet.dataprod,'%m') as date_po,DATE_FORMAT(schet.dataprod,'%Y') as date_poy,DATE_FORMAT(schet.datasert,'%m') as date_se,DATE_FORMAT(schet.datasert,'%Y') as date_sey,schet.timezvon,schet.messagez,schet.messageb,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,schet.dataprod,schet.datasert,users.f_name,users.l_name,users.o_name,schet.prodlenks,schet.prodlens,schet.produkt $renewalJoins LEFT JOIN users ON schet.kto=users.users_id $renewalFilter$renewalQueueLimit");
    if (!$r) {
        http_response_code(500);
        return;
    }
    $hasNextRenewalPage = isset($renewalQueuePage) && mysql_num_rows($r) > $renewalQueuePageSize;
    $lastRenewal = '';
    ob_start();
    while ((!isset($renewalQueuePage) || $h < $renewalQueuePageSize) && ($res = mysql_fetch_assoc($r))) :
?>
<tr value="<?php echo $res['id'];?>"class="schetprodlenie">
<?php $h++; $lastRenewal = (string)$res['rand']; ?>
<td><?php echo isset($renewalQueuePage) ? $offset + $h : $h; ?></td>
<td style="background:#C1BBBB;"><?echo $res['ns'];?><p><?echo $res['nomerschetks'];?></p></td>
<td class="schet-waiting-cell" title="Ожидаем дату счёта" aria-label="Ожидаем дату счёта"><span class="icon-clock" aria-hidden="true"></span></td>
<td class="schet-waiting-cell" title="Ожидаем номер счёта" aria-label="Ожидаем номер счёта"><span class="icon-clock" aria-hidden="true"></span></td>
<td><?echo $res['inn'];?></td>
<td><?echo $res['kpp'];?></td>
<td style="width: 30%;"><?echo $res['ogrn'];?></td>
<?php company_invoice_product_cell($res); ?>
<td><?php echo htmlspecialchars(implode(' / ', array_keys(company_pending_parts($res, $_GET['ds'], $_GET['df']))), ENT_QUOTES, 'UTF-8'); ?></td>
<td><?echo $res['priceks'];?></td>
<td><?echo $res['price'];?></td>
<td style="width: 4%;"><?php foreach (company_pending_parts($res, $_GET['ds'], $_GET['df']) as $partDate) { echo '<div>'.htmlspecialchars($partDate, ENT_QUOTES, 'UTF-8').'</div>'; } ?></td>
<?php if (!isset($renewalQueuePage)) { ?>
    <td style="width: 7%;background:#C1BBBB;">не продлено</td>
<?php } ?>
<td style="width: 7%;"><?echo $res['f_name'].' '.mb_substr($res['l_name'],0,1,'UTF-8'),'. '.mb_substr($res['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($res, $invoiceActionUser); ?>
<?php company_invoice_action_cell($res, $invoiceActionUser, true); ?>
<?php company_invoice_link_cells($res); ?>
</tr>
<?php
    endwhile;
    $renewalRows = ob_get_clean();
    if (!empty($renewalQueueBatch)) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('rows' => $renewalRows, 'next' => $hasNextRenewalPage ? $lastRenewal : null));
        return;
    }
}

?>
<script>
(function ($) {
    // Фрагмент таблицы перезагружается: обработчик всегда остаётся в одном экземпляре.
    $(document).off('ajaxError.vooviInvoiceRefusal').on('ajaxError.vooviInvoiceRefusal', function (event, xhr, settings) {
        if (!/(^|\/)otkazschet\.php(?:\?|$)/.test(settings.url || '')) return;
        var data = xhr.responseJSON;
        if (!data) { try { data = JSON.parse(xhr.responseText); } catch (_) {} }
        var message = data && typeof data.error === 'string' ? data.error :
            (xhr.status === 403 ? 'Обновите страницу и войдите в Voovi, чтобы выполнить отказ.' : 'Не удалось получить результат отказа. Обновите список, прежде чем повторять действие.');
        if (settings.context && settings.context.id === 'companyInvoiceRefusalForm') {
            var error = settings.context.querySelector('[data-action-error]');
            error.textContent = message;
            error.hidden = false;
            return;
        }
        $('#modal-shadowkube, #kube').hide();
        window.alert(message);
    });
}(jQuery));
</script>
<?php if ($_GET['tip'] === 'otk') { include 'company_refusal_statistics.php'; } ?>

<style>
.schet-queue-total {
    margin: 0 0 10px;
    color: #405568;
    font-size: 14px;
}
.schet-queue-total strong {
    margin-inline-start: 4px;
    color: #213648;
    font-variant-numeric: tabular-nums;
}
.schet-queue-more {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin: 12px 0;
}
.schet-queue-more { min-height: 24px; }
.schet-queue-more [hidden] { display: none; }
.schet-table-scroll {
    width: 100%;
    max-width: 100%;
    margin-left: 0;
    box-sizing: border-box;
    overflow-x: hidden;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
}
body > .schet-table-scroll {
    width: calc(100vw - 16px);
}
.schet-table {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}
.schet-table th,
.schet-table td {
    width: auto !important;
    height: auto !important;
    min-height: 0 !important;
    padding: 5px 5px !important;
    font-size: 13px !important;
    line-height: 1.2 !important;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
    vertical-align: middle;
}
.schet-table th {
    font-size: 13px !important;
}
#myTable1 .schet-waiting-cell {
    background: #e8edf2;
    color: #526170;
    text-align: center;
}
.schet-waiting-cell .icon-clock {
    font-size: 16px;
    vertical-align: middle;
}
.schet-table th.schet-name-col,
.schet-table td[style*="width: 30%"] {
    width: 10.5% !important;
}
.schet-table th[style*="width"],
.schet-table td[style*="width"] {
    width: auto !important;
    min-width: 0;
    max-width: none;
}
.schet-table td[style*="width: 30%"] {
    width: 10.5% !important;
    min-width: 0;
    max-width: none;
    white-space: normal;
}
.schet-table .schet-nowrap-col,
.schet-table .schet-nowrap-col p {
    white-space: nowrap !important;
    overflow-wrap: normal !important;
    word-break: normal !important;
}
.schet-table .schet-nowrap-col {
    overflow: hidden;
    text-overflow: ellipsis;
    font-size: 13px !important;
}
.schet-table th.schet-nowrap-col {
    white-space: normal !important;
    overflow: visible;
    text-overflow: clip;
    overflow-wrap: anywhere !important;
    word-break: break-word !important;
    font-size: 12px !important;
}
.schet-table .schet-nowrap-col p {
    display: inline !important;
    margin: 0 0 0 2px !important;
}
.schet-table .schet-nowrap-col p:first-child {
    margin-left: 0 !important;
}
.schet-table .schet-nowrap-col br {
    display: none;
}
.schet-table .schet-invoice-date-col {
    width: 68px !important;
}
.schet-table .schet-invoice-number-col {
    width: 80px !important;
    font-size: 13px !important;
}
.schet-table .schet-old-invoice-col {
    width: 120px !important;
    font-size: 13px !important;
}
.schet-table .schet-inn-col {
    width: 104px !important;
    overflow: visible !important;
    text-overflow: clip !important;
}
.schet-table .schet-kpp-col {
    width: 78px !important;
    overflow: visible !important;
    text-overflow: clip !important;
}
.schet-table .schet-prolong-date-col {
    width: 64px !important;
    font-size: 13px !important;
}
.schet-table th.schet-type-col,
.schet-table td.schet-type-col {
    width: 54px !important;
}
.schet-table td.schet-type-icon-cell {
    padding-inline: 3px !important;
    text-align: center;
}
.schet-table .schet-type-icons {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    vertical-align: middle;
}
.schet-table .schet-type-icons:has(> svg:only-child) {
    display: flex;
    justify-content: center;
}
.schet-table .schet-type-icons svg {
    width: 20px;
    height: 20px;
    flex: none;
}
.schet-type-delivery {
    color: #315d96;
    --schet-type-icon-fill: #dceaff;
}
.schet-type-certificate {
    color: #29745b;
    --schet-type-icon-fill: #dff4e9;
}
.schet-type-icon-surface {
    fill: var(--schet-type-icon-fill);
}
.schet-table .schet-sum-col {
    width: 36px !important;
    font-size: 13px !important;
}
.schet-table .schet-status-col {
    width: 46px !important;
    font-size: 13px !important;
}
.schet-table .schet-manager-col {
    width: 46px !important;
    font-size: 13px !important;
}
#myTable1 .schet-product-col {
    width: clamp(44px, 10vw, 114px) !important;
    font-size: 13px !important;
}
.company-invoice-product {
    container: invoice-product / inline-size;
    display: flex;
    align-items: center;
    gap: 5px;
    text-align: left;
}
.company-invoice-product img { flex: none; object-fit: contain; }
.company-invoice-product > span { min-width: 0; overflow-wrap: anywhere; }
@container invoice-product (max-width: 74px) {
    .company-invoice-product img { margin-inline: auto; }
    .company-invoice-product img + span {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip-path: inset(50%);
        white-space: nowrap;
    }
}
.schet-table .schet-company-col {
    width: 160px !important;
    font-size: 14px !important;
}
.schet-table .schet-small-col {
    width: 28px !important;
    font-size: 13px !important;
    text-align: center;
}
.schet-table .schet-compact-text {
    display: inline-block;
    max-width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    vertical-align: middle;
}
.schet-table .schet-account-text {
    display: block;
}
.schet-table .schet-account-line {
    display: block;
    max-width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.12;
}
.schet-table .schet-old-invoice-col .schet-account-text,
.schet-table .schet-old-invoice-col .schet-account-line {
    max-width: none !important;
    overflow: visible !important;
    text-overflow: clip !important;
}
.schet-table .schet-type-short {
    display: inline-block;
    max-width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    vertical-align: middle;
}
.schet-table th:nth-last-child(-n+3),
.schet-table td:nth-last-child(-n+3),
.schet-table th:first-child,
.schet-table td:first-child {
    width: 28px !important;
    padding-left: 2px !important;
    padding-right: 2px !important;
    text-align: center;
}
#myTable1 .schet-action-cell {
    padding: 4px 0 !important;
    text-align: center !important;
    vertical-align: middle;
}
#myTable1 .schet-action-cell > :is(a, .tablesorter-header-inner) {
    display: flex;
    width: 24px;
    height: 24px;
    margin: 0 auto;
    align-items: center;
    justify-content: center;
}
#myTable1 .schet-action-cell > a {
    border-radius: 6px;
}
#myTable1 .schet-action-cell > a:hover {
    background: #e7eef9;
}
#myTable1 .schet-action-cell > a:focus-visible {
    outline: 2px solid #315d96;
    outline-offset: -2px;
}
.schet-table p {
    margin: 1px 0;
}
.schet-table ul {
    margin: 0;
    padding: 0;
    list-style: none;
}
.schet-table img {
    max-width: 20px;
    height: auto;
}
</style>
<?php if (isset($renewalQueueTotal)) { ?>
    <p class="schet-queue-total">Всего к продлению <strong><?php echo number_format($renewalQueueTotal, 0, ',', ' '); ?></strong></p>
<?php } ?>
<div class="schet-table-scroll">
<table id="myTable1" class="tablesorter schet-table">
<thead style="
    background: white;
">
<tr>
<th>№</th>
<?if($_GET['tip']=="prod"&&$_GET['tipi']=="2")
{?>
<th>Старый № счета</th>
<?}?>
<th>дата счета</th>
<th>№ счета</th>
<th>инн</th>
<th>кпп</th>
<th class="schet-name-col">наименование</th>
<th class="schet-product-col">продукт</th>
<th>тип</th>
<th>К</th>
<th>С</th>
<th>продление</th>
<?php if (!isset($renewalQueuePage)) { ?><th>статус</th><?php } ?>
<th>менеджер</th>
<th class="invoice-reminder-column">Напоминание</th>
<th class="company-invoice-actions-cell sorter-false" aria-label="Действия по счёту" title="Действия по счёту"><span class="company-invoice-actions-icon" aria-hidden="true"></span></th>
<th class="schet-action-cell sorter-false" title="Карточка счёта Voovi" aria-label="Карточка счёта Voovi"><img src="/css/invoice-card.svg" width="20" height="20" alt=""></th>
<th class="schet-action-cell sorter-false" title="Счёт поставщика" aria-label="Счёт поставщика"><img src="/css/supplier-invoice.svg" width="20" height="20" alt=""></th>
    
</tr>
</thead>
<tbody  >
<?
if($_GET['tip']=="prod")
{
if ($_GET['tipi']=="2"){?>
<?php echo $renewalRows; } ?>
<?if($_GET['tipi']=="1")
{?>
<?php $r = mysql_query("SELECT schet.id,schet.idkli,schet.lico,schet.ogrn as orgh,schet.gr,schet.url,schet.produkt,schet.ns,schet.rand,schet.kto,schet.datebron,schet.datezvon,schet.shetold,schet.timezvon,schet.messagez,schet.messageb,schet.nomerschetks,schet.inn,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join schetprodlen on schet.shetold=schetprodlen.schetold left join users on schet.kto=users.users_id where $uslugiogrn schet.del!='1' and schet.shetold='' and schet.tipprod='' and schet.prodlens='0'and schet.prodlenks='0' and schet.cher='0' and (schet.dataprod BETWEEN'".$_GET['ms']."' and '".$_GET['mf']."' or schet.datasert BETWEEN'".$_GET['ms']."' and '".$_GET['mf']."')group by schet.ns");
while($res = mysql_fetch_assoc($r))  : ?>
<tr value="<?php echo $res['id'];?>"class="schetprodlenie">
<?$h++;?>
<td><?echo $h;?></td>
<td style="
    width: 4%;background:#C1BBBB;
"><?echo $res['prodschet'];?></td>
<td style="background:#C1BBBB;"><?echo $res['shetold'];?></td>
<td><?echo $res['inn'];?></td>
<td><?echo $res['kpp'];?></td>
<td style="width: 30%;"><?echo $res['ogrn'];?></td>
<?php company_invoice_product_cell($res); ?>
<td><?echo schet_tip_text($res);?></td>
<td><?echo $res['price'];?></td>
<td><?echo $res['priceks'];?></td>
<td style="width: 4%;"> <?echo $res['prodschet'];?></td>
<td style="width: 5%;">продлено</td>
<td style="width: 7%;"><?echo $res['f_name'].' '.mb_substr($res['l_name'],0,1,'UTF-8'),'. '.mb_substr($res['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($res, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($res, $invoiceActionUser, true); ?>
<?php company_invoice_link_cells($res); ?>
<?if( $res['tipprod']=='Сер/Пос')
{
	echo'</tr>';
	echo'<tr class="schetprodlenie">';
	echo'<td>';
	echo $h;
	echo'</td>';
	echo'<td style="background:#C1BBBB;">';
	echo $res['prodschet'];
	echo'</td>';
	echo'<td style="background:#C1BBBB;">';
	echo $res['shetold'];
	echo'</td>';
	echo'<td>';
	echo $res['inn'];
	echo'</td>';
	echo'<td>';
	echo $res['kpp'];
	echo'</td>';
	echo'<td>';
	echo $res['ogrn'];
	echo'</td>';
	company_invoice_product_cell($res);
	echo'<td>';
	echo "Поставка";
	echo'</td>';
	echo'<td>';
	echo $res['price'];
	echo'</td>';
	echo'<td>';
	echo $res['priceks'];
	echo'</td>';
	echo'<td>';
	echo $res['dataprod'];
	echo'</td>';
	echo'<td>';
	echo $res['prodschet'];
	echo'</td>';
	echo'<td>';
	echo $res['f_name'].' '.mb_substr($res['l_name'],0,1,'UTF-8'),'. '.mb_substr($res['o_name'],0,1,'UTF-8').'.';
	echo'</td>';
	company_invoice_reminder_cell($res, $invoiceActionUser);
	echo '<td></td>';
	company_invoice_link_cells($res);
	echo'</tr>';
}else{?>
</tr>
        <!--
   <tr>
       <td></td>
       <td></td>
       <td></td>
       <td></td>
       <td></td>
       <td></td>
       <td></td>
       <td></td>
       <td></td>
   </tr>!-->
<?}?>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="schet"){
if ($showAll || $_GET['tipi'] === "1"){?>
<?php $rs = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.oplachenks,schet.url,schet.oplachen,schet.idkli,DATE_FORMAT(schet.datasert,'%d.%m.%Y') as sert,DATE_FORMAT(schet.dataprod,'%d.%m.%Y') as prod,schet.gr,schet.ogrn,schet.lico,schet.nomerschetks,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.timezvon,schet.messagez,schet.messageb,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,schet.produkt,users.f_name,users.l_name,users.o_name,kvobop.tip as yes FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn schet.del!='1'AND schet.oplachenks!= '1' and schet.oplachen != '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($ress = mysql_fetch_assoc($rs))  : ?>
<tr value="<?php echo $ress['id'];?> "class="schetdol">
<?$h++;
if($ress['yes']=="11"||$ress['yes']=="1")
{
	$color="background:#FFF850;";
}
else
{
	$color="background:#C1E5FB;";
}
?>

<td><?echo $h;?></td>
<td style="background:#C1E5FB;" id="datasch<?echo $ress['rand'];?>"><?php
$dayvis=$ress['d'];
	$monvis=$ress['m'];
	$yesrvis=$ress['y'];
    $dss= $yesrvis.".".$monvis.".".$dayvis;
echo $yesrvis.".".$monvis.".".$dayvis;?></td>
<script>
$(function() {
  $("#myTable1").tablesorter();
});
var dat=document.getElementById('datasch<?echo $ress['rand'];?>').innerHTML;
document.getElementById('datasch<?echo $ress['rand'];?>').innerHTML=dat.split('.').reverse().join('.');
</script>
<td style="background:#C1E5FB;"><?php echo $ress['ns'];?><?if($ress['nomerschetks']!=''){?><p><?php echo $ress['nomerschetks'];?></p><?}?></td>
<td><?echo $ress['inn'];?></td>
<td><?echo $ress['kpp'];?></td>
<td style="width: 30%;"><?echo $ress['ogrn'];?></td>
<?php company_invoice_product_cell($ress); ?>
<td><?echo schet_tip_text($ress);?></td>
<td style="background:#C1E5FB;"><?echo $ress['priceks'];?></td>
<td style="<?echo $color;?>"><?echo $ress['price'];?></td>
    <td><?$userdatas = mysql_fetch_assoc(mysql_query("SELECT DATE_FORMAT(schet.datasert,'%d.%m.%Y') as sert,DATE_FORMAT(schet.dataprod,'%d.%m.%Y') as prod,dataprod,prodlens,prodlenks,datasert FROM schet WHERE ns = '".$ress['shetold']."' "));
        if($userdatas['dataprod']!=""&&$userdatas['datasert']=="") {echo $userdatas['prod'];}if($userdatas['datasert']!=""&&$userdatas['dataprod']=="") {echo $userdatas['sert'];}if($userdatas['dataprod']!=""&&$userdatas['datasert']!=""){if($userdatas['prodlens']=="1"){echo $userdatas['prod'];}if($userdatas['prodlenks']=="1"){?><br><?echo $userdatas['sert'];}}if($userdatas['dataprod']==""&&$userdatas['datasert']==""){echo "Нет продления";}?></td>
<td style="width: 6%;background:#C1E5FB;">Счет выставлен</td>
<td style="width: 7%;"><?echo $ress['f_name'].' '.mb_substr($ress['l_name'],0,1,'UTF-8'),'. '.mb_substr($ress['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($ress, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($ress, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($ress); ?>
</tr>

<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{?>
<?php $rs = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.idkli,schet.gr,schet.ogrn,schet.url,schet.lico,schet.datasert,dataprod,schet.shetold,schet.oplachenks,schet.oplachen,schet.nomerschetks,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.produkt,schet.timezvon,schet.messagez,schet.messageb,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn schet.del!='1'AND schet.oplachenks!= '1' and schet.oplachen != '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns ");
while($ress = mysql_fetch_assoc($rs))  : ?>
<tr value="<?php echo $ress['id'];?> "class="schetdol">
<?$h++;
if($ress['yes']=="11"||$ress['yes']=="1")
{
	$color="background:#FFF850;";
}
else
{
	$color="background:#C1E5FB;";
}
?>

<td><?echo $h;?></td>
<td style="background:#C1E5FB;" id="datasch<?echo $ress['rand'];?>"><?php
$dayvis=$ress['d'];
	$monvis=$ress['m'];
	$yesrvis=$ress['y'];
    $dss= $yesrvis.".".$monvis.".".$dayvis;
echo $yesrvis.".".$monvis.".".$dayvis;?></td>
<script>
$(function() {
  $("#myTable1").tablesorter();
});
var dat=document.getElementById('datasch<?echo $ress['rand'];?>').innerHTML;
document.getElementById('datasch<?echo $ress['rand'];?>').innerHTML=dat.split('.').reverse().join('.');
</script>
<td style="background:#C1E5FB;"><?php echo $ress['ns'];?><?if($ress['nomerschetks']!=''){?><p><?php echo $ress['nomerschetks'];?></p><?}?></td>
<td><?echo $ress['inn'];?></td>
<td><?echo $ress['kpp'];?></td>
<td style="width: 30%;"><?echo $ress['ogrn'];?></td>
<?php company_invoice_product_cell($ress); ?>
<td><?echo schet_tip_text($ress);?></td>
<td style="background:#C1E5FB;"><?echo $ress['priceks'];?></td>
<td style="<?echo $color;?>"><?echo $ress['price'];?></td>
<td ><p id="datpr<?echo $ress['rand'];?>"><?$userdatas = mysql_fetch_assoc(mysql_query("SELECT DATE_FORMAT(schet.datasert,'%Y.%m.%d') as sert,DATE_FORMAT(schet.dataprod,'%Y.%m.%d') as prod,dataprod,prodlens,prodlenks,datasert FROM schet WHERE ns = '".$ress['shetold']."' "));
   if($userdatas['dataprod']!=""&&$userdatas['datasert']=="") {echo $userdatas['prod'];}if($userdatas['datasert']!=""&&$userdatas['dataprod']=="") {echo $userdatas['sert'];}if($userdatas['dataprod']!=""&&$userdatas['datasert']!=""){if($userdatas['prodlens']=="1"){echo $userdatas['prod'];}if($userdatas['prodlenks']=="1"){?><br><?echo $userdatas['sert'];}}if($userdatas['dataprod']==""&&$userdatas['datasert']==""){echo "Нет продления";}?></p></td>
   <script> $(function() {
    $("#myTable1").tablesorter();
    });
    var dat=document.getElementById('datpr<?echo $ress['rand'];?>').innerHTML;

    document.getElementById('datpr<?echo $ress['rand'];?>').innerHTML=dat.split('.').reverse().join('.');</script>

    <td style="width: 6%;background:#C1E5FB;">Счет выставлен</td>
<td style="width: 7%;"><?echo $ress['f_name'].' '.mb_substr($ress['l_name'],0,1,'UTF-8'),'. '.mb_substr($ress['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($ress, $invoiceActionUser); ?>
</td>
    <?php company_invoice_action_cell($ress, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($ress); ?>
</tr>


<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="oplachen"){
if ($showAll || $_GET['tipi'] === "1"){
$status = company_invoice_stage_status_sql('oplachen');?>
<?php $ro = mysql_query("SELECT schet.id,schet.ns,schet.ogrn as orgh,schet.rand,schet.kto,schet.shetold,schet.oplachenks,schet.idkli,schet.url,schet.gr,schet.timezvon,schet.messagez,schet.messageb,schet.ogrn,schet.lico,schet.oplachen,schet.nomerschetks,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($reso = mysql_fetch_assoc($ro))  : ?>
<tr value="<?php echo $reso['id'];?> "class="schetopl">
<?$h++;
if($reso['yes']=="11"||$reso['yes']=="1")
{
	$color="background:#FFF850;"."color:#666;";
}
else
{
	$color="background:#FFF850;";
}
?>

<td><?echo $h;?></td>
<td style="background:#FFF850;"><?php echo $reso['d'].".".$reso['m'].".".$reso['y'];?></td>
<td style="background:#FFF850;"><?php echo $reso['ns'];?><?if($reso['nomerschetks']!=''){?><p><?php echo $reso['nomerschetks'];?></p><?}?></td>
<td><?echo $reso['inn'];?></td>
<td><?echo $reso['kpp'];?></td>
<td style="width: 30%;"><?echo $reso['ogrn'];?></td>
<?php company_invoice_product_cell($reso); ?>
<td><?echo schet_tip_text($reso);?></td>
<td style="background:#FFF850;"><?echo $reso['priceks'];?></td>
<td style="<?echo $color;?>"><?echo $reso['price'];?></td>
<td><?echo $reso['dataprod'];?></td>
<td style="width: 6%;background:#FFF850;">
<?if ($reso['status']==''){
	echo"в работе";
}
if ($reso['status']=='1'){
	echo"Ждем документы";
}
if ($reso['status']=='2'){
	echo"На проверке";
}
if ($reso['status']=='3'){
	echo"Отклонен";
}
if ($reso['status']=='4'){
	echo"Проверен";
}
if ($reso['status']=='6'){
	echo"Ожидание кассы";
}
if ($reso['status']=='7'){
	echo"Ожидание кассы клиента";
}
if ($reso['status']=='16'){
	echo"Выезд";
}
if ($reso['status']=='19'){
	echo"Получение в лич.каб.";
}
if ($reso['status']=='20'){
	echo"Получение в офисе";
}
if ($reso['status']=='35'){
	echo"Заявка";
}
if ($reso['status']=='37'){
	echo"Ждем опись";
}
if ($reso['status']=='38'){
	echo"Опись принята";
}
if ($reso['status']=='39'){
	echo"Опись передана менеджеру";
}
if ($reso['status']=='40'){
	echo"Отправить в ГС1";
}
if ($reso['status']=='41'){
	echo"Ждем КИЗ";
}
if ($reso['status']=='42'){
	echo"Маркировка КИЗ без оборудования";
}
if ($reso['status']=='43'){
	echo"Маркировка КИЗ с оборудования";
}
if ($reso['status']=='44'){
	echo"Оплачен в ТС";
}
if ($reso['status']=='45'){
	echo"Ждем ККТ";
}
if ($reso['status']=='47'){
	echo"Товар получен";
}
if ($reso['status']=='48'){
	echo"Товар получен без ФН";
}
if ($reso['status']=='49'){
	echo"На продлении";
}
?>

</td>
<td style="width: 7%;"><?echo $reso['f_name'].' '.mb_substr($reso['l_name'],0,1,'UTF-8'),'. '.mb_substr($reso['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($reso, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($reso, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($reso); ?>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{
$status = company_invoice_stage_status_sql('oplachen');?>
<?php $ro = mysql_query("SELECT schet.id,schet.ns,schet.ogrn as orgh,schet.rand,schet.kto,schet.shetold,schet.oplachenks,schet.oplachen,schet.url,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($reso = mysql_fetch_assoc($ro))  : ?>
<tr value="<?php echo $reso['id'];?> "class="schetopl">
<?$h++;
if($reso['yes']=="11"||$reso['yes']=="1")
{
	$color="background:#FFF850;"."color:#666;";
}
else
{
	$color="background:#FFF850;";
}
?>

<td><?echo $h;?></td>
<td style="background:#FFF850;"><?php echo $reso['d'].".".$reso['m'].".".$reso['y'];?></td>
<td style="background:#FFF850;"><?php echo $reso['ns'];?><?if($reso['nomerschetks']!=''){?><p><?php echo $reso['nomerschetks'];?></p><?}?></td>
<td><?echo $reso['inn'];?></td>
<td><?echo $reso['kpp'];?></td>
<td style="width: 30%;"><?echo $reso['ogrn'];?></td>
<?php company_invoice_product_cell($reso); ?>
<td><?echo schet_tip_text($reso);?></td>
<td style="background:#FFF850;"><?echo $reso['priceks'];?></td>
<td style="<?echo $color;?>"><?echo $reso['price'];?></td>
<td><?echo $reso['dataprod'];?></td>
<td style="width: 6%;background:#FFF850;"><?if ($reso['status']==''){
	echo"в работе";
}
if ($reso['status']=='1'){
	echo"Ждем документы";
}
if ($reso['status']=='2'){
	echo"На проверке";
}
if ($reso['status']=='3'){
	echo"Отклонен";
}
if ($reso['status']=='4'){
	echo"Проверен";
}
if ($reso['status']=='6'){
	echo"Ожидание кассы";
}
if ($reso['status']=='7'){
	echo"Ожидание кассы клиента";
}
if ($reso['status']=='16'){
	echo"Выезд";
}
if ($reso['status']=='19'){
	echo"Получение в лич.каб.";
}
if ($reso['status']=='20'){
	echo"Получение в офисе";
}
if ($reso['status']=='35'){
	echo"Заявка";
}
if ($reso['status']=='37'){
	echo"Ждем опись";
}
if ($reso['status']=='38'){
	echo"Опись принята";
}
if ($reso['status']=='39'){
	echo"Опись передана менеджеру";
}
if ($reso['status']=='40'){
	echo"Отправить в ГС1";
}
if ($reso['status']=='41'){
	echo"Ждем КИЗ";
}
if ($reso['status']=='42'){
	echo"Маркировка КИЗ без оборудования";
}
if ($reso['status']=='43'){
	echo"Маркировка КИЗ с оборудования";
}
if ($reso['status']=='44'){
	echo"Оплачен в ТС";
}
if ($reso['status']=='45'){
	echo"Ждем ККТ";
}
if ($reso['status']=='47'){
	echo"Товар получен";
}
if ($reso['status']=='48'){
	echo"Товар получен без ФН";
}
if ($reso['status']=='49'){
	echo"На продлении";
}
?></td>
<td style="width: 7%;"><?echo $reso['f_name'].' '.mb_substr($reso['l_name'],0,1,'UTF-8'),'. '.mb_substr($reso['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($reso, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($reso, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($reso); ?>
</tr>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="postavka"){
if ($showAll || $_GET['tipi'] === "1"){?>
<?php $rpos = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.ogrn as orgh,schet.shetold,schet.oplachenks,schet.oplachen,schet.url,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn schet.status = '5'and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($respos = mysql_fetch_assoc($rpos))  : ?>
<tr value="<?php echo $respos['id'];?> "class="schetpos">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#E9C3FB;"><?php echo $respos['d'].".".$respos['m'].".".$respos['y'];?></td>
<td style="background:#E9C3FB;"><?php echo $respos['ns'];?><?if($respos['nomerschetks']!=''){?><p><?php echo $respos['nomerschetks'];?></p><?}?></td>
<td><?echo $respos['inn'];?></td>
<td><?echo $respos['kpp'];?></td>
<td style="width: 30%;"><?echo $respos['ogrn'];?></td>
<?php company_invoice_product_cell($respos); ?>
<td><?echo schet_tip_text($respos);?></td>
<td style="background:#E9C3FB;"><?echo $respos['priceks'];?></td>
<td style="background:#E9C3FB;"><?echo $respos['price'];?></td>
<td><?echo $respos['dataprod'];?></td>
<td style="width: 6%;background:#E9C3FB;">Поставка</td>
<td style="width: 7%;"><?echo $respos['f_name'].' '.mb_substr($respos['l_name'],0,1,'UTF-8'),'. '.mb_substr($respos['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($respos, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($respos, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($respos); ?>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{?>
<?php $rpos = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.ogrn as orgh,schet.shetold,schet.oplachenks,schet.oplachen,schet.url,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn schet.status = '5'and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($respos = mysql_fetch_assoc($rpos))  : ?>
<tr value="<?php echo $respos['id'];?> "class="schetpos">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#E9C3FB;"><?php echo $respos['d'].".".$respos['m'].".".$respos['y'];?></td>
<td style="background:#E9C3FB;"><?php echo $respos['ns'];?><?if($respos['nomerschetks']!=''){?><p><?php echo $respos['nomerschetks'];?></p><?}?></td>
<td><?echo $respos['inn'];?></td>
<td><?echo $respos['kpp'];?></td>
<td style="width: 30%;"><?echo $respos['ogrn'];?></td>
<?php company_invoice_product_cell($respos); ?>
<td><?echo schet_tip_text($respos);?></td>
<td style="background:#E9C3FB;"><?echo $respos['priceks'];?></td>
<td style="background:#E9C3FB;"><?echo $respos['price'];?></td>
<td><?echo $respos['dataprod'];?></td>
<td style="width: 6%;background:#E9C3FB;">Поставка</td>
<td style="width: 7%;"><?echo $respos['f_name'].' '.mb_substr($respos['l_name'],0,1,'UTF-8'),'. '.mb_substr($respos['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($respos, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($respos, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($respos); ?>
</tr>
<?php endwhile; ?>
<?}
}?>
<?if($_GET['tip']=="ystanovka"){
if ($showAll || $_GET['tipi'] === "1"){
$status = company_invoice_stage_status_sql('ystanovka');?>
<?php $ryv = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.ogrn as orgh,schet.shetold,schet.oplachenks,schet.oplachen,schet.url,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0'and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resyv = mysql_fetch_assoc($ryv))  : ?>
<tr value="<?php echo $resyv['id'];?> "class="schetyv">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#FFB366;"><?php echo $resyv['d'].".".$resyv['m'].".".$resyv['y'];?></td>
<td style="background:#FFB366;"><?php echo $resyv['ns'];?><?if($resyv['nomerschetks']!=''){?><p><?php echo $resyv['nomerschetks'];?></p><?}?></td>
<td><?echo $resyv['inn'];?></td>
<td><?echo $resyv['kpp'];?></td>
<td style="width: 30%;"><?echo $resyv['ogrn'];?></td>
<?php company_invoice_product_cell($resyv); ?>
<td><?echo schet_tip_text($resyv);?></td>
<td style="background:#FFB366;"><?echo $resyv['priceks'];?></td>
<td style="background:#FFB366;"><?echo $resyv['price'];?></td>
<td><?echo $resyv['dataprod'];?></td>
<td style="width: 6%;background:#FFB366;"><?if ($resyv['status']=='17'){
	echo"Установка";
}
if ($resyv['status']=='18'){
	echo"Выезд";
}
if ($resyv['status']=='161'){
	echo"Произв.устан.";
}
if ($resyv['status']=='36'){
	echo"Регистрация + Настройка";
}
if ($resyv['status']=='50'){
	echo"Установка в офисе";
}
if ($resyv['status']=='51'){
	echo"Выезд";
}
?></td>
<td style="width: 7%;"><?echo $resyv['f_name'].' '.mb_substr($resyv['l_name'],0,1,'UTF-8'),'. '.mb_substr($resyv['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resyv, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resyv, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resyv); ?>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{
$status = company_invoice_stage_status_sql('ystanovka');?>
<?php $ryv = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.oplachenks,schet.oplachen,schet.url,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resyv = mysql_fetch_assoc($ryv))  : ?>
<tr value="<?php echo $resyv['id'];?> "class="schetyv">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#FFB366;"><?php echo $resyv['d'].".".$resyv['m'].".".$resyv['y'];?></td>
<td style="background:#FFB366;"><?php echo $resyv['ns'];?><?if($resyv['nomerschetks']!=''){?><p><?php echo $resyv['nomerschetks'];?></p><?}?></td>
<td><?echo $resyv['inn'];?></td>
<td><?echo $resyv['kpp'];?></td>
<td style="width: 30%;"><?echo $resyv['ogrn'];?></td>
<?php company_invoice_product_cell($resyv); ?>
<td><?echo schet_tip_text($resyv);?></td>
<td style="background:#FFB366;"><?echo $resyv['priceks'];?></td>
<td style="background:#FFB366;"><?echo $resyv['price'];?></td>
<td><?echo $resyv['dataprod'];?></td>
<td style="width: 6%;background:#FFB366;"><?if ($resyv['status']=='17'){
	echo"Установка";
}
if ($resyv['status']=='18'){
	echo"Выезд";
}
if ($resyv['status']=='161'){
	echo"Произв.устан.";
}
if ($resyv['status']=='36'){
	echo"Регистрация + Настройка";
}
if ($resyv['status']=='50'){
	echo"Установка в офисе";
}
if ($resyv['status']=='51'){
	echo"Выезд";
}
?></td>
<td style="width: 7%;"><?echo $resyv['f_name'].' '.mb_substr($resyv['l_name'],0,1,'UTF-8'),'. '.mb_substr($resyv['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resyv, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resyv, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resyv); ?>
</tr>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="naatk"){
if ($showAll || $_GET['tipi'] === "1"){
$status = company_invoice_stage_status_sql('naatk');?>
<?php $rna = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.oplachenks,schet.url,schet.oplachen,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.nomerschetks,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resrna = mysql_fetch_assoc($rna))  : ?>
<tr value="<?php echo $resrna['id'];?> "class="schetna">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#85D6D1;"><?php echo $resrna['d'].".".$resrna['m'].".".$resrna['y'];?></td>
<td style="background:#85D6D1;"><?php echo $resrna['ns'];?><?if($resrna['nomerschetks']!=''){?><p><?php echo $resrna['nomerschetks'];?></p><?}?></td>
<td><?echo $resrna['inn'];?></td>
<td><?echo $resrna['kpp'];?></td>
<td style="width: 30%;"><?echo $resrna['ogrn'];?></td>
<?php company_invoice_product_cell($resrna); ?>
<td><?echo schet_tip_text($resrna);?></td>
<td style="background:#85D6D1;"><?echo $resrna['priceks'];?></td>
<td style="background:#85D6D1;"><?echo $resrna['price'];?></td>
<td><?echo $resrna['dataprod'];?></td>
<td style="width: 6%;background:#85D6D1;"><?
if ($resrna['status']=='21'){
	echo"Частично на отгрузке";
}
if ($resrna['status']=='65'){
	echo"На отгрузке.";
}
if ($resrna['status']=='77'){
	echo"На отгрузке.";
}
if ($resrna['status']=='52'){
	echo"Выдали";
}
if ($resrna['status']=='53'){
	echo"Жем закрывающие документы";
}
if ($resrna['status']=='60'){
	echo"На отгрузке.";
}
?></td>
<td style="width: 7%;"><?echo $resrna['f_name'].' '.mb_substr($resrna['l_name'],0,1,'UTF-8'),'. '.mb_substr($resrna['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resrna, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resrna, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resrna); ?>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2"){
$status = company_invoice_stage_status_sql('naatk');?>
<?php $rna = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.url,schet.oplachenks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.oplachen,schet.nomerschetks,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resrna = mysql_fetch_assoc($rna))  : ?>
<tr value="<?php echo $resrna['id'];?> "class="schetna">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#85D6D1;"><?php echo $resrna['d'].".".$resrna['m'].".".$resrna['y'];?></td>
<td style="background:#85D6D1;"><?php echo $resrna['ns'];?><?if($resrna['nomerschetks']!=''){?><p><?php echo $resrna['nomerschetks'];?></p><?}?></td>
<td><?echo $resrna['inn'];?></td>
<td><?echo $resrna['kpp'];?></td>
<td style="width: 30%;"><?echo $resrna['ogrn'];?></td>
<?php company_invoice_product_cell($resrna); ?>
<td><?echo schet_tip_text($resrna);?></td>
<td style="background:#85D6D1;"><?echo $resrna['priceks'];?></td>
<td style="background:#85D6D1;"><?echo $resrna['price'];?></td>
<td><?echo $resrna['dataprod'];?></td>
<td style="width: 6%;background:#85D6D1;"><?
if ($resrna['status']=='21'){
	echo"Частично на отгрузке";
}
if ($resrna['status']=='65'){
	echo"На отгрузке.";
}
if ($resrna['status']=='77'){
	echo"На отгрузке.";
}
if ($resrna['status']=='52'){
	echo"Выдали";
}
if ($resrna['status']=='53'){
	echo"Жем закрывающие документы";
}
if ($resrna['status']=='60'){
	echo"На отгрузке.";
}
?></td>
<td style="width: 7%;"><?echo $resrna['f_name'].' '.mb_substr($resrna['l_name'],0,1,'UTF-8'),'. '.mb_substr($resrna['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resrna, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resrna, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resrna); ?>
</tr>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="atk"){
if ($showAll || $_GET['tipi'] === "1"){?>
<?php $ratk = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.oplachenks,schet.url,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn schet.del='0' AND schet.akt = '1' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resatk = mysql_fetch_assoc($ratk))  : ?>
<tr value="<?php echo $resatk['id'];?> "class="schetatk">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#85D6A7;"><?php echo $resatk['d'].".".$resatk['m'].".".$resatk['y'];?></td>
<td style="background:#85D6A7;"><?php echo $resatk['ns'];?><?if($resatk['nomerschetks']!=''){?><p><?php echo $resatk['nomerschetks'];?></p><?}?></td>
<td><?echo $resatk['inn'];?></td>
<td><?echo $resatk['kpp'];?></td>
<td style="width: 30%;"><?echo $resatk['ogrn'];?></td>
<?php company_invoice_product_cell($resatk); ?>
<td><?echo schet_tip_text($resatk);?></td>
<td style="background:#85D6A7;"><?echo $resatk['priceks'];?></td>
<td style="background:#85D6A7;"><?echo $resatk['price'];?></td>
<td><?echo $resatk['dataprod'];?></td>
<td style="width: 6%;background:#85D6A7;">Отгружен</td>
<td style="width: 7%;"><?echo $resatk['f_name'].' '.mb_substr($resatk['l_name'],0,1,'UTF-8'),'. '.mb_substr($resatk['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resatk, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resatk, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resatk); ?>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{?>
<?php $ratk = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.oplachenks,schet.url,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn schet.del='0' AND schet.akt = '1'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resatk = mysql_fetch_assoc($ratk))  : ?>
<tr value="<?php echo $resatk['id'];?> "class="schetatk">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#85D6A7;"><?php echo $resatk['d'].".".$resatk['m'].".".$resatk['y'];?></td>
<td style="background:#85D6A7;"><?php echo $resatk['ns'];?><?if($resatk['nomerschetks']!=''){?><p><?php echo $resatk['nomerschetks'];?></p><?}?></td>
<td><?echo $resatk['inn'];?></td>
<td><?echo $resatk['kpp'];?></td>
<td style="width: 30%;"><?echo $resatk['ogrn'];?></td>
<?php company_invoice_product_cell($resatk); ?>
<td><?echo schet_tip_text($resatk);?></td>
<td style="background:#85D6A7;"><?echo $resatk['priceks'];?></td>
<td style="background:#85D6A7;"><?echo $resatk['price'];?></td>
<td><?echo $resatk['dataprod'];?></td>
<td style="width: 6%;background:#85D6A7;">Отгружен</td>
<td style="width: 7%;"><?echo $resatk['f_name'].' '.mb_substr($resatk['l_name'],0,1,'UTF-8'),'. '.mb_substr($resatk['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resatk, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resatk, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resatk); ?>
</tr>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="otk"){
if ($showAll || $_GET['tipi'] === "1"){?>
<?php $rotk = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.oplachenks,schet.url,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status,prichotk.value as avl FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet left join prichotk on schet.prichotk=prichotk.id WHERE  schet.shetold='' and $uslugiogrn schet.del='0' AND schet.otk = '0' AND schet.cher = '1' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resotk = mysql_fetch_assoc($rotk))  : ?>
<tr value="<?php echo $resotk['id'];?> "class="schetotk">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#FB9C9C;"><?php echo $resotk['d'].".".$resotk['m'].".".$resotk['y'];?></td>
<td style="background:#FB9C9C;"><?php echo $resotk['ns'];?><?if($resotk['nomerschetks']!=''){?><p><?php echo $resotk['nomerschetks'];?></p><?}?></td>
<td><?echo $resotk['inn'];?></td>
<td><?echo $resotk['kpp'];?></td>
<td style="width: 30%;"><?echo $resotk['ogrn'];?></td>
<?php company_invoice_product_cell($resotk); ?>
<td><?echo schet_tip_text($resotk);?></td>
<td style="background:#FB9C9C;"><?echo $resotk['priceks'];?></td>
<td style="background:#FB9C9C;"><?echo round($resotk['price'], 1);?></td>
<td><?echo $resotk['dataprod'];?></td>
<td style="width: 6%;background:#FB9C9C;"><?echo $resotk['avl'];?></td>
<td style="width: 7%;"><?echo $resotk['f_name'].' '.mb_substr($resotk['l_name'],0,1,'UTF-8'),'. '.mb_substr($resotk['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resotk, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resotk, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resotk); ?>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{?>

<?php $rotk = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.oplachenks,schet.ogrn as orgh,schet.url,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status,prichotk.value as avl FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet left join prichotk on schet.prichotk=prichotk.id WHERE  schet.shetold!='' and $uslugiogrn schet.del='0'  AND schet.otk = '0' AND schet.cher = '1' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resotk = mysql_fetch_assoc($rotk))  : ?>
<tr value="<?php echo $resotk['id'];?> "class="schetotk">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#FB9C9C;"><?php echo $resotk['d'].".".$resotk['m'].".".$resotk['y'];?></td>
<td style="background:#FB9C9C;"><?php echo $resotk['ns'];?><?if($resotk['nomerschetks']!=''){?><p><?php echo $resotk['nomerschetks'];?></p><?}?></td>
<td><?echo $resotk['inn'];?></td>
<td><?echo $resotk['kpp'];?></td>
<td style="width: 30%;"><?echo $resotk['ogrn'];?></td>
<?php company_invoice_product_cell($resotk); ?>
<td><?echo schet_tip_text($resotk);?></td>
<td style="background:#FB9C9C;"><?echo $resotk['priceks'];?></td>
<td style="background:#FB9C9C;"><?echo round($resotk['price'], 1);?></td>
<td><?echo $resotk['dataprod'];?></td>
<td style="width: 13%;background:#FB9C9C;"><?echo $resotk['avl'];?></td>
<td style="width: 7%;"><?echo $resotk['f_name'].' '.mb_substr($resotk['l_name'],0,1,'UTF-8'),'. '.mb_substr($resotk['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resotk, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resotk, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resotk); ?>
</tr>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="cher"){
if ($showAll || $_GET['tipi'] === "1"){?>
<?php $rcher = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.oplachenks,schet.ogrn as orgh,schet.url,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn schet.del='0' AND schet.otk = '1' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($rescher = mysql_fetch_assoc($rcher))  : ?>
<tr value="<?php echo $rescher['id'];?> "class="schetcher">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#BC9B79;"><?php echo $rescher['d'].".".$rescher['m'].".".$rescher['y'];?></td>
<td style="background:#BC9B79;"><?php echo $rescher['ns'];?><?if($rescher['nomerschetks']!=''){?><p><?php echo $rescher['nomerschetks'];?></p><?}?></td>
<td><?echo $rescher['inn'];?></td>
<td><?echo $rescher['kpp'];?></td>
<td style="width: 30%;"><?echo $rescher['ogrn'];?></td>
<?php company_invoice_product_cell($rescher); ?>
<td><?echo schet_tip_text($rescher);?></td>
<td style="background:#BC9B79;"><?echo $rescher['priceks'];?></td>
<td style="background:#BC9B79;"><?echo $rescher['price'];?></td>
<td><?echo $rescher['dataprod'];?></td>
<td style="width: 6%;background:#BC9B79;">Черновик</td>
<td style="width: 7%;"><?echo $rescher['f_name'].' '.mb_substr($rescher['l_name'],0,1,'UTF-8'),'. '.mb_substr($rescher['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($rescher, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($rescher, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($rescher); ?>
</tr>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{?>
<?php $rcher = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.url,schet.oplachenks,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn schet.del='0'   AND schet.otk = '1' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($rescher = mysql_fetch_assoc($rcher))  : ?>
<tr value="<?php echo $rescher['id'];?> "class="schetcher">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#BC9B79;"><?php echo $rescher['d'].".".$rescher['m'].".".$rescher['y'];?></td>
<td style="background:#BC9B79;"><?php echo $rescher['ns'];?><?if($rescher['nomerschetks']!=''){?><p><?php echo $rescher['nomerschetks'];?></p><?}?></td>
<td><?echo $rescher['inn'];?></td>
<td><?echo $rescher['kpp'];?></td>
<td style="width: 30%;"><?echo $rescher['ogrn'];?></td>
<?php company_invoice_product_cell($rescher); ?>
<td><?echo schet_tip_text($rescher);?></td>
<td style="background:#BC9B79;"><?echo $rescher['priceks'];?></td>
<td style="background:#BC9B79;"><?echo $rescher['price'];?></td>
<td><?echo $rescher['dataprod'];?></td>
<td style="width: 6%;background:#BC9B79;">Черновик</td>
<td style="width: 7%;"><?echo $rescher['f_name'].' '.mb_substr($rescher['l_name'],0,1,'UTF-8'),'. '.mb_substr($rescher['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($rescher, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($rescher, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($rescher); ?>
</tr>
</tr>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="vozvrat"){
if ($showAll || $_GET['tipi'] === "1"){
$status = company_invoice_stage_status_sql('vozvrat');?>
<?php $rvoz = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.url,schet.oplachenks,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resvoz = mysql_fetch_assoc($rvoz))  : ?>
<tr value="<?php echo $resvoz['id'];?> "class="schetvoz">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#E45A51;"><?php echo $resvoz['d'].".".$resvoz['m'].".".$resvoz['y'];?></td>
<td style="background:#E45A51;"><?php echo $resvoz['ns'];?><?if($resvoz['nomerschetks']!=''){?><p><?php echo $resvoz['nomerschetks'];?></p><?}?></td>
<td><?echo $resvoz['inn'];?></td>
<td><?echo $resvoz['kpp'];?></td>
<td style="width: 30%;"><?echo $resvoz['ogrn'];?></td>
<?php company_invoice_product_cell($resvoz); ?>
<td><?echo schet_tip_text($resvoz);?></td>
<td style="background:#E45A51;"><?echo $resvoz['priceks'];?></td>
<td style="background:#E45A51;"><?echo $resvoz['price'];?></td>
<td><?echo $resvoz['dataprod'];?></td>
<td style="width: 6%;background:#E45A51;">Возврат</td>
<td style="width: 7%;"><?echo $resvoz['f_name'].' '.mb_substr($resvoz['l_name'],0,1,'UTF-8'),'. '.mb_substr($resvoz['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resvoz, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resvoz, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resvoz); ?>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{
$status = company_invoice_stage_status_sql('vozvrat');?>
<?php $rvoz = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.url,schet.oplachenks,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($resvoz = mysql_fetch_assoc($rvoz))  : ?>
<tr value="<?php echo $resvoz['id'];?> "class="schetvoz">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#E45A51;"><?php echo $resvoz['d'].".".$resvoz['m'].".".$resvoz['y'];?></td>
<td style="background:#E45A51;"><?php echo $resvoz['ns'];?><?if($resvoz['nomerschetks']!=''){?><p><?php echo $resvoz['nomerschetks'];?></p><?}?></td>
<td><?echo $resvoz['inn'];?></td>
<td><?echo $resvoz['kpp'];?></td>
<td style="width: 30%;"><?echo $resvoz['ogrn'];?></td>
<?php company_invoice_product_cell($resvoz); ?>
<td><?echo schet_tip_text($resvoz);?></td>
<td style="background:#E45A51;"><?echo $resvoz['priceks'];?></td>
<td style="background:#E45A51;"><?echo $resvoz['price'];?></td>
<td><?echo $resvoz['dataprod'];?></td>
<td style="width: 6%;background:#E45A51;">Возврат</td>
<td style="width: 7%;"><?echo $resvoz['f_name'].' '.mb_substr($resvoz['l_name'],0,1,'UTF-8'),'. '.mb_substr($resvoz['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($resvoz, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($resvoz, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($resvoz); ?>
</tr>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="pereplata"){
if ($showAll || $_GET['tipi'] === "1"){
$status = company_invoice_stage_status_sql('pereplata');?>
<?php $rpere = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.ogrn as orgh,schet.url,schet.oplachenks,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($respere = mysql_fetch_assoc($rpere))  : ?>
<tr value="<?php echo $respere['id'];?> "class="schetpere">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#DCF541;"><?php echo $respere['d'].".".$respere['m'].".".$respere['y'];?></td>
<td style="background:#DCF541;"><?php echo $respere['ns'];?><?if($respere['nomerschetks']!=''){?><p><?php echo $respere['nomerschetks'];?></p><?}?></td>
<td><?echo $respere['inn'];?></td>
<td><?echo $respere['kpp'];?></td>
<td style="width: 30%;"><?echo $respere['ogrn'];?></td>
<?php company_invoice_product_cell($respere); ?>
<td><?echo schet_tip_text($respere);?></td>
<td style="background:#DCF541;"><?echo $respere['priceks'];?></td>
<td style="background:#DCF541;"><?echo $respere['price'];?></td>
<td><?echo $respere['dataprod'];?></td>
<td style="width: 6%;background:#DCF541;">Переплата</td>
<td style="width: 7%;"><?echo $respere['f_name'].' '.mb_substr($respere['l_name'],0,1,'UTF-8'),'. '.mb_substr($respere['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($respere, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($respere, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($respere); ?>
</tr>
<?php endwhile; ?>
<?}
if ($showAll || $_GET['tipi'] === "2")
{
$status = company_invoice_stage_status_sql('pereplata');?>
<?php $rpere = mysql_query("SELECT schet.id,schet.ns,schet.rand,schet.kto,schet.shetold,schet.url,schet.ogrn as orgh,schet.oplachenks,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold!='' and $uslugiogrn $status and schet.del='0'AND schet.oplachenks= '1'  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' and (schet.prodlenks='0' or schet.prodlen='0') and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
while($respere = mysql_fetch_assoc($rpere))  : ?>
<tr value="<?php echo $respere['id'];?> "class="schetpere">
<?$h++;
?>
<td><?echo $h;?></td>
<td style="background:#DCF541;"><?php echo $respere['d'].".".$respere['m'].".".$respere['y'];?></td>
<td style="background:#DCF541;"><?php echo $respere['ns'];?><?if($respere['nomerschetks']!=''){?><p><?php echo $respere['nomerschetks'];?></p><?}?></td>
<td><?echo $respere['inn'];?></td>
<td><?echo $respere['kpp'];?></td>
<td style="width: 30%;"><?echo $respere['ogrn'];?></td>
<?php company_invoice_product_cell($respere); ?>
<td><?echo schet_tip_text($respere);?></td>
<td style="background:#DCF541;"><?echo $respere['priceks'];?></td>
<td style="background:#DCF541;"><?echo $respere['price'];?></td>
<td><?echo $respere['dataprod'];?></td>
<td style="width: 6%;background:#DCF541;">Переплата</td>
<td style="width: 7%;"><?echo $respere['f_name'].' '.mb_substr($respere['l_name'],0,1,'UTF-8'),'. '.mb_substr($respere['o_name'],0,1,'UTF-8').'.';?></td>
<?php company_invoice_reminder_cell($respere, $invoiceActionUser); ?>
    <?php company_invoice_action_cell($respere, $invoiceActionUser, false); ?>
<?php company_invoice_link_cells($respere); ?>
</tr>
<?php endwhile; ?>
<?}}?>
<?if($_GET['tip']=="schetall"){
if ($showAll || $_GET['tipi'] === "1") {
?>
    <?php $rschetall = mysql_query("SELECT schet.id,schet.akt,schet.cher,schet.otk,schet.dataprod,schet.ns,schet.rand,schet.kto,schet.shetold,schet.url,schet.ogrn as orgh,schet.oplachenks,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE  schet.shetold='' and $uslugiogrn  schet.del='0' and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."'  group by schet.ns");
    while($resschetall = mysql_fetch_assoc($rschetall))  :
        if( $resschetall['oplachenks']!="1")
        {
            $color="background:#C1E5FB;";
            $statussi="Счет выставлен";
        }
        if($resschetall['oplachenks'] =="1")
        {

            if ($resschetall['status']==''){
                $statussi="в работе";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='1'){
                $statussi="Ждем документы";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='2'){
                $statussi="На проверке";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='3'){
                $statussi="Отклонен";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='4'){
                $statussi="Проверен";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='6'){
                $statussi="Ожидание кассы";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='7'){
                $statussi="Ожидание кассы клиента";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='16'){
                $statussi="Выезд";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='19'){
                $statussi="Получение в лич.каб.";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='20'){
                $statussi="Получение в офисе";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='35'){
                $statussi="Заявка";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='37'){
                $statussi="Ждем опись";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='38'){
                $statussi="Опись принята";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='39'){
                $statussi="Опись передана менеджеру";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='40'){
                $statussi="Отправить в ГС1";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='41'){
                $statussi="Ждем КИЗ";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='42'){
                $statussi="Маркировка КИЗ без оборудования";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='43'){
                $statussi="Маркировка КИЗ с оборудования";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='44'){
                $statussi="Оплачен в ТС";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='45'){
                $statussi="Ждем ККТ";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='47'){
                $statussi="Товар получен";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='48'){
                $statussi="Товар получен без ФН";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='49'){
                $statussi="На продлении";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='5'){
                $statussi="Поставка";
                $color="background:#E9C3FB;";
            }
            if ($resschetall['status']=='17'){
                $statussi="Установка";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='18'){
                $statussi="Выезд";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='161'){
                $statussi="Произв.устан.";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='36'){
                $statussi="Регистрация + Настройка";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='50'){
                $statussi="Установка в офисе";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='51'){
                $statussi="Выезд";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='21'){
                $statussi="Частично на отгрузке";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='65'){
                $statussi="На отгрузке.";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='77'){
                $statussi="На отгрузке.";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='52'){
                $statussi="Выдали";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='53'){
                $statussi="Жем закрывающие документы";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='60'){
                $statussi="На отгрузке.";
                $color="background:#85D6D1;";
            }
            if ($resschetall['akt']=='1' && $resrna['cher']=='0'){
                $statussi="Отгруженые";
                $color="background:#85D6A7;";
            }
            if ($resschetall['otk']=='0' && $resrna['cher']=='1'){
                $statussi="Отказ";
                $color="background:#FB9C9C;";
            }
            if ($resschetall['otk']=='1' && $resrna['cher']=='0'){
                $statussi="Черновик";
                $color="background:#BC9B79;";
            }
            if ($resschetall['status']=='23' || $resschetall['status']=='12356'){
                $statussi="Возврат";
                $color="background:#E45A51;";
            }
            if ($resschetall['status']=='12354' || $resschetall['status']=='12355'){
                $statussi="Переплата";
                $color="background:#DCF541;";
            }

        }
        ?>

        <tr value="<?php echo $resschetall['id'];?> "class="schetpere">
            <?$h++;

            ?>
            <td><?echo $h;?></td>
            <td style="<? echo $color;?>"><?php echo $resschetall['d'].".".$resschetall['m'].".".$resschetall['y'];?></td>
            <td style="<? echo $color;?>"><?php echo $resschetall['ns'];?><?if($resschetall['nomerschetks']!=''){?><p><?php echo $resschetall['nomerschetks'];?></p><?}?></td>
            <td><?echo $resschetall['inn'];?></td>
            <td><?echo $resschetall['kpp'];?></td>
            <td style="width: 30%;"><?echo $resschetall['ogrn'];?></td>
            <?php company_invoice_product_cell($resschetall); ?>
            <td><?echo schet_tip_text($resschetall);?></td>
            <td style="<? echo $color;?>"><?echo $resschetall['priceks'];?></td>
            <td style="<? echo $color;?>"><?echo $resschetall['price'];?></td>
            <td><?echo $resschetall['dataprod'];?></td>
            <td style="width: 6%;<? echo $color;?>"><?echo $statussi;?></td>
            <td style="width: 7%;"><?echo $resschetall['f_name'].' '.mb_substr($resschetall['l_name'],0,1,'UTF-8'),'. '.mb_substr($resschetall['o_name'],0,1,'UTF-8').'.';?></td>
            <?php company_invoice_reminder_cell($resschetall, $invoiceActionUser); ?>
            <?php company_invoice_action_cell($resschetall, $invoiceActionUser, false); ?>
            <?php company_invoice_link_cells($resschetall); ?>
        </tr>
    <?php endwhile; }?>
<?if ($showAll || $_GET['tipi'] === "2")
{?>
    <?php $openRenewalsWhere = $showAll
        ? company_issued_renewals_sql($dataproms, $datapromf)
        : company_open_renewals_sql($_GET['ds'], $_GET['df']);
$rschetall = mysql_query("SELECT schet.id,schet.ns,schet.akt,schet.cher,schet.otk,DATE_FORMAT(schet.datasert,'%Y.%m.%d') as sert,DATE_FORMAT(schet.dataprod,'%Y.%m.%d') as prod,schet.rand,schet.kto,schet.prodlenks,schet.prodlens,schet.shetold,schet.url,schet.ogrn as orgh,schet.oplachenks,schet.oplachen,schet.nomerschetks,schet.timezvon,schet.messagez,schet.messageb,schet.idkli,schet.gr,schet.ogrn,schet.lico,schet.datebron,schet.datezvon,schet.inn,schet.d,schet.m,schet.y,schet.kpp,schet.name as ogrn,produkti.name,produkti.icon,produkti.tel,schet.tipprod,schet.price,schet.priceks,DATE_FORMAT(schet.dataprod,'%m') as date_po,DATE_FORMAT(schet.dataprod,'%Y') as date_poy,DATE_FORMAT(schet.datasert,'%m') as date_se,DATE_FORMAT(schet.datasert,'%Y') as date_sey,schet.dataprod,schet.datasert,users.f_name,users.l_name,users.o_name,kvobop.tip as yes,schet.status FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id left join users on schet.kto=users.users_id left join kvobop on schet.rand=kvobop.schet WHERE $uslugiogrn $openRenewalsWhere group by schet.rand");
    while($resschetall = mysql_fetch_assoc($rschetall))  :
        if( $resschetall['oplachenks']!="1")
        {
            $color="background:#C1E5FB;";
            $statussi="Счет выставлен";
        }
        if($resschetall['oplachenks'] =="1")
        {

            if ($resschetall['status']==''){
                $statussi="в работе";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='1'){
                $statussi="Ждем документы";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='2'){
                $statussi="На проверке";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='3'){
                $statussi="Отклонен";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='4'){
                $statussi="Проверен";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='6'){
                $statussi="Ожидание кассы";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='7'){
                $statussi="Ожидание кассы клиента";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='16'){
                $statussi="Выезд";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='19'){
                $statussi="Получение в лич.каб.";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='20'){
                $statussi="Получение в офисе";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='35'){
                $statussi="Заявка";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='37'){
                $statussi="Ждем опись";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='38'){
                $statussi="Опись принята";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='39'){
                $statussi="Опись передана менеджеру";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='40'){
                $statussi="Отправить в ГС1";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='41'){
                $statussi="Ждем КИЗ";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='42'){
                $statussi="Маркировка КИЗ без оборудования";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='43'){
                $statussi="Маркировка КИЗ с оборудования";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='44'){
                $statussi="Оплачен в ТС";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='45'){
                $statussi="Ждем ККТ";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='47'){
                $statussi="Товар получен";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='48'){
                $statussi="Товар получен без ФН";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='49'){
                $statussi="На продлении";
                $color="background:#FFF850;";
            }
            if ($resschetall['status']=='5'){
                $statussi="Поставка";
                $color="background:#E9C3FB;";
            }
            if ($resschetall['status']=='17'){
                $statussi="Установка";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='18'){
                $statussi="Выезд";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='161'){
                $statussi="Произв.устан.";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='36'){
                $statussi="Регистрация + Настройка";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='50'){
                $statussi="Установка в офисе";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='51'){
                $statussi="Выезд";
                $color="background:#FFB366;";
            }
            if ($resschetall['status']=='21'){
                $statussi="Частично на отгрузке";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='65'){
                $statussi="На отгрузке.";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='77'){
                $statussi="На отгрузке.";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='52'){
                $statussi="Выдали";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='53'){
                $statussi="Жем закрывающие документы";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='60'){
                $statussi="На отгрузке.";
                $color="background:#85D6D1;";
            }
            if ($resschetall['status']=='23' || $resschetall['status']=='12356'){
                $statussi="Возврат";
                $color="background:#E45A51;";
            }
            if ($resschetall['status']=='12354' || $resschetall['status']=='12355'){
                $statussi="Переплата";
                $color="background:#DCF541;";
            }

        }
        if ($resschetall['shetold']==''){
            $statussi="Не продлено";
            $color="background:#C1BBBB;";
        }
        if ($resschetall['akt']=='1' && $resschetall['cher']=='0' && $resschetall['otk']=='0' &&$resschetall['shetold']!='')
        {
            $statussi="Отгружен";
            $color="background:#85D6A7;";
        }
        if ($resschetall['otk']=='0' && $resschetall['cher']=='1'){
            $statussi="Отказ";
            $color="background:#FB9C9C;";
        }
        if ($resschetall['otk']=='1' && $resschetall['cher']=='0'){
            $statussi="Черновик";
            $color="background:#BC9B79;";
        }
        ?>
        <tr value="<?php echo $resschetall['id'];?> "class="schetpere">
            <?$h++;

            ?>
            <td><?echo $h;?></td>
            <td style="<? echo $color;?>"><?php echo $resschetall['d'].".".$resschetall['m'].".".$resschetall['y'];?></td>
            <td style="<? echo $color;?>"><?php echo $resschetall['ns'];?><?if($resschetall['nomerschetks']!=''){?><p><?php echo $resschetall['nomerschetks'];?></p><?}?></td>
            <td><?echo $resschetall['inn'];?></td>
            <td><?echo $resschetall['kpp'];?></td>
            <td style="width: 30%;"><?echo $resschetall['ogrn'];?></td>
            <?php company_invoice_product_cell($resschetall); ?>
            <td><?php echo $resschetall['tipprod'] === 'Сер/Пос' ? 'Сертификат / Поставка' : schet_tip_text($resschetall); ?></td>
            <td style="<? echo $color;?>"><?echo $resschetall['priceks'];?></td>
            <td style="<? echo $color;?>"><?echo $resschetall['price'];?></td>
            <?if($resschetall['shetold']!=''){?>
            <td><p id="datpr<?echo $resschetall['rand'];?>"><?$userdatas = mysql_fetch_assoc(mysql_query("SELECT DATE_FORMAT(schet.datasert,'%Y.%m.%d') as sert,DATE_FORMAT(schet.dataprod,'%Y.%m.%d') as prod,dataprod,prodlens,prodlenks,datasert FROM schet WHERE ns = '".$resschetall['shetold']."' "));
                    if($userdatas['dataprod']!=""&&$userdatas['datasert']=="") {echo $userdatas['prod'];}if($userdatas['datasert']!=""&&$userdatas['dataprod']=="") {echo $userdatas['sert'];}if($userdatas['dataprod']!=""&&$userdatas['datasert']!=""){if($userdatas['prodlens']=="1"){echo $userdatas['prod'];}if($userdatas['prodlenks']=="1"){?><br><?echo $userdatas['sert'];}}if($userdatas['dataprod']==""&&$userdatas['datasert']==""){echo "Нет продления";}?></p>
            </td><?}
            if($resschetall['shetold']==''){?>
                    <td><p id="datpr<?echo $resschetall['rand'];?>"><?if($resschetall['datasert']!=""){echo $resschetall['sert'];}if($resschetall['dataprod']!=""){echo $resschetall['prod'];}?></p></td><?}?>
            <script> $(function() {
                    $("#myTable1").tablesorter();
                });
                var dat=document.getElementById('datpr<?echo $resschetall['rand'];?>').innerHTML;

                document.getElementById('datpr<?echo $resschetall['rand'];?>').innerHTML=dat.split('.').reverse().join('.');</script>
            <td style="width: 6%;<? echo $color;?>"><?echo $statussi;?></td>
            <td style="width: 7%;"><?echo $resschetall['f_name'].' '.mb_substr($resschetall['l_name'],0,1,'UTF-8'),'. '.mb_substr($resschetall['o_name'],0,1,'UTF-8').'.';?></td>
            <?php company_invoice_reminder_cell($resschetall, $invoiceActionUser); ?>
            <?php company_invoice_action_cell($resschetall, $invoiceActionUser, false); ?>
            <?php company_invoice_link_cells($resschetall); ?>
        </tr>
            <?php endwhile; ?>
<?}}?>
</tbody>
</table>
</div>
<?php if (isset($renewalQueuePage) && $hasNextRenewalPage) { ?>
    <div class="schet-queue-more" data-renewal-next="<?php echo htmlspecialchars($lastRenewal, ENT_QUOTES, 'UTF-8'); ?>">
        <span role="status"></span>
        <button type="button" class="btn btn-default" hidden>Загрузить ещё</button>
    </div>
<?php } ?>
<?php if (!$h && $_GET['tip'] === 'prod' && $_GET['tipi'] === '2') { ?>
    <p class="company-tab-loading">За выбранный период продлений нет.</p>
<?php } ?>
<?php require __DIR__.'/invoice_reminder_dialog.php'; ?>
<?php require __DIR__.'/company_invoice_actions_dialog.php'; ?>


<script>
$(function() {
  $("#myTable1").tablesorter();
});

$(document).ready(function() {
  $('#clickme').click(function() {
    var key = Math.floor(Math.random() * 1000);
    $('<tr><td>' + key + '</td></tr>').prependTo($('#tbod1'));
    $("#myTable1").trigger('updateCache');
  });

});

$(function() {
  $("#myTable2").tablesorter();
});</script>
<script>
(function() {
  function addClass(node, className) {
    if (!node || !className) {
      return;
    }
    if ((' ' + node.className + ' ').indexOf(' ' + className + ' ') === -1) {
      node.className = node.className ? node.className + ' ' + className : className;
    }
  }

  function cleanText(value) {
    return (value || '').replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '');
  }

  function markColumn(table, index, className) {
    var rows = table.rows;
    for (var i = 0; i < rows.length; i++) {
      if (rows[i].cells && rows[i].cells[index]) {
        addClass(rows[i].cells[index], className);
        if (className.indexOf('schet-nowrap-col') !== -1) {
          setCellTitle(rows[i].cells[index]);
        }
      }
    }
  }

  function setCellTitle(cell) {
    var fullText = cleanText(cell.textContent);
    if (fullText && !cell.getAttribute('title')) {
      cell.setAttribute('title', fullText);
    }
  }

  function cellParts(cell) {
    var parts = [];
    if (!cell) {
      return parts;
    }

    for (var i = 0; i < cell.childNodes.length; i++) {
      var node = cell.childNodes[i];
      var text = '';

      if (node.nodeType === 3) {
        text = cleanText(node.nodeValue);
      } else if (node.nodeType === 1) {
        text = cleanText(node.textContent);
      }

      if (text) {
        parts.push(text);
      }
    }

    if (!parts.length) {
      var fallback = cleanText(cell.textContent);
      if (fallback) {
        parts.push(fallback);
      }
    }

    return parts;
  }

  function shortAccountPart(value, isSecondary) {
    value = cleanText(value).replace(/\s+/g, '');
    if (!value) {
      return '';
    }
    if (isSecondary && value.length > 14) {
      return value.substr(0, 10) + '...' + value.substr(value.length - 3);
    }
    if (!isSecondary && value.length > 12) {
      return value.substr(0, 9) + '...' + value.substr(value.length - 3);
    }
    return value;
  }

  function compactAccountCell(cell, keepTitle, showFullParts) {
    if (!cell || cell.getAttribute('data-schet-account-ready') === '1') {
      return;
    }

    var parts = cellParts(cell);
    if (!parts.length) {
      return;
    }

    var fullText = parts.join(' / ');
    var displayParts = [];
    for (var i = 0; i < parts.length; i++) {
      displayParts.push(showFullParts ? cleanText(parts[i]).replace(/\s+/g, '') : shortAccountPart(parts[i], i > 0));
    }

    cell.setAttribute('data-schet-account-ready', '1');
    if (keepTitle && parts.length > 1) {
      cell.setAttribute('title', fullText);
    } else {
      cell.removeAttribute('title');
    }
    cell.innerHTML = '';

    var span = document.createElement('span');
    span.className = 'schet-compact-text schet-account-text';
    for (var p = 0; p < displayParts.length; p++) {
      var line = document.createElement('span');
      line.className = 'schet-account-line';
      line.textContent = displayParts[p];
      span.appendChild(line);
    }
    cell.appendChild(span);
  }

  function shortDateText(value) {
    return cleanText(value).replace(/(\d{4})[.-](\d{2})[.-](\d{2})|(\d{2})[.-](\d{2})[.-](\d{4})/g, function(match, y1, m1, d1, d2, m2, y2) {
      if (y1) {
        return d1 + '.' + m1 + '.' + y1.substr(2, 2);
      }
      return d2 + '.' + m2 + '.' + y2.substr(2, 2);
    });
  }

  function compactDateCell(cell) {
    if (!cell || cell.getAttribute('data-schet-date-ready') === '1') {
      return;
    }

    var fullText = cleanText(cell.textContent);
    if (!fullText) {
      return;
    }

    var matches = fullText.match(/\d{4}[.-]\d{2}[.-]\d{2}|\d{2}[.-]\d{2}[.-]\d{4}/g);
    var displayText = shortDateText(fullText);
    if (matches && matches.length > 1) {
      var unique = [];
      for (var i = 0; i < matches.length; i++) {
        if (unique.indexOf(matches[i]) === -1) {
          unique.push(matches[i]);
        }
      }
      displayText = [];
      for (var u = 0; u < unique.length; u++) {
        displayText.push(shortDateText(unique[u]));
      }
      displayText = displayText.join('/');
    }

    cell.setAttribute('data-schet-date-ready', '1');
    cell.setAttribute('title', fullText);
    cell.innerHTML = '';

    var span = document.createElement('span');
    span.className = 'schet-compact-text';
    span.textContent = displayText;
    cell.appendChild(span);
  }


  function shortTypeText(fullText) {
    var text = cleanText(fullText);
    var key = text.toLowerCase();
    var map = {
      'установка': 'Уст',
      'установка в офисе': 'Уст. оф.',
      'техническое сопровождение': 'Тех. сопр.',
      'сопровождение': 'Сопр'
    };

    if (map[key]) {
      return map[key];
    }
    if (text.length <= 7) {
      return text;
    }

    var words = text.split(' ');
    if (words.length > 1) {
      var shortWords = [];
      for (var i = 0; i < words.length; i++) {
        if (words[i]) {
          shortWords.push(words[i].charAt(0).toUpperCase());
        }
      }
      if (shortWords.length > 1) {
        return shortWords.join('.') + '.';
      }
    }

    return text.substr(0, 5);
  }

  var deliveryTypeIcon = '<svg class="schet-type-delivery" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
    '<path class="schet-type-icon-surface" d="M11.1 3.4a2 2 0 0 1 1.8 0l7 3.6A2 2 0 0 1 21 8.8v6.4a2 2 0 0 1-1.1 1.8l-7 3.6a2 2 0 0 1-1.8 0l-7-3.6A2 2 0 0 1 3 15.2V8.8A2 2 0 0 1 4.1 7z"/>' +
    '<path d="m3.3 7.8 8.7 4.5 8.7-4.5M12 12.3v8.5M7.6 5.2l8.8 4.6"/>' +
    '</svg>';
  var certificateTypeIcon = '<svg class="schet-type-certificate" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' +
    '<rect class="schet-type-icon-surface" x="4" y="2.75" width="14" height="17" rx="2.5"/>' +
    '<path d="M7.5 7h7m-7 3.5h4.5"/>' +
    '<path class="schet-type-icon-surface" d="m14.7 17.8-.9 4 2.7-1.4 2.7 1.4-.9-4"/>' +
    '<circle cx="16.5" cy="15.3" r="3.8" fill="#fff"/>' +
    '<path d="m15.1 15.3.9.9 1.8-1.8"/>' +
    '</svg>';
  var invoiceTypeIcons = {
    'поставка': deliveryTypeIcon,
    'сертификат': certificateTypeIcon,
    'сертификат/поставка': certificateTypeIcon + deliveryTypeIcon,
    'поставка/сертификат': deliveryTypeIcon + certificateTypeIcon,
    'сер/пос': certificateTypeIcon + deliveryTypeIcon
  };

  function renderTypeCell(cell) {
    if (!cell || cell.getAttribute('data-schet-type-ready') === '1') {
      return;
    }

    var fullText = cleanText(cell.textContent);
    if (!fullText) {
      return;
    }

    var typeKey = fullText.toLowerCase().replace(/\s*\/\s*/g, '/');
    if (typeKey === 'сер/пос') {
      fullText = 'Сертификат / Поставка';
    }

    cell.setAttribute('data-schet-type-ready', '1');
    cell.setAttribute('title', fullText);
    cell.innerHTML = '';

    var shortNode = document.createElement('span');
    if (Object.prototype.hasOwnProperty.call(invoiceTypeIcons, typeKey)) {
      var icons = document.createElement('span');
      icons.className = 'schet-type-icons';
      icons.innerHTML = invoiceTypeIcons[typeKey];
      cell.classList.add('schet-type-icon-cell');
      cell.appendChild(icons);
      shortNode.className = 'sr-only';
      shortNode.textContent = fullText;
      cell.appendChild(shortNode);
      return;
    }

    shortNode.className = 'schet-type-short';
    shortNode.textContent = shortTypeText(fullText);
    cell.appendChild(shortNode);
  }

  window.savoirCompactSchetTables = function(root) {
    root = root || document;
    var tables = root.querySelectorAll ? root.querySelectorAll('.schet-table') : [];

    for (var t = 0; t < tables.length; t++) {
      var table = tables[t];
      var headers = table.querySelectorAll('thead th');
      var typeColumn = -1;

      for (var h = 0; h < headers.length; h++) {
        var label = cleanText(headers[h].textContent).toLowerCase();
        var compact = label.replace(/\s+/g, '');

        if (label === '№') {
          markColumn(table, h, 'schet-index-col');
        }
        if (compact === 'датасчета') {
          markColumn(table, h, 'schet-nowrap-col schet-invoice-date-col');
          var dateRows = table.tBodies && table.tBodies.length ? table.tBodies[0].rows : [];
          for (var dr = 0; dr < dateRows.length; dr++) {
            if (dateRows[dr].cells && dateRows[dr].cells[h]) {
              compactDateCell(dateRows[dr].cells[h]);
            }
          }
        }
        if (compact === '№счета') {
          markColumn(table, h, 'schet-nowrap-col schet-invoice-number-col');
          var invoiceRows = table.tBodies && table.tBodies.length ? table.tBodies[0].rows : [];
          for (var ir = 0; ir < invoiceRows.length; ir++) {
            if (invoiceRows[ir].cells && invoiceRows[ir].cells[h]) {
              compactAccountCell(invoiceRows[ir].cells[h], false, false);
            }
          }
        }
        if (compact === 'старый№счета') {
          markColumn(table, h, 'schet-nowrap-col schet-old-invoice-col');
          var oldInvoiceRows = table.tBodies && table.tBodies.length ? table.tBodies[0].rows : [];
          for (var oir = 0; oir < oldInvoiceRows.length; oir++) {
            if (oldInvoiceRows[oir].cells && oldInvoiceRows[oir].cells[h]) {
              compactAccountCell(oldInvoiceRows[oir].cells[h], true, true);
            }
          }
        }
        if (compact === 'инн') {
          markColumn(table, h, 'schet-nowrap-col schet-inn-col');
        }
        if (compact === 'кпп') {
          markColumn(table, h, 'schet-nowrap-col schet-kpp-col');
        }
        if (compact === 'продление') {
          markColumn(table, h, 'schet-nowrap-col schet-prolong-date-col');
          var prolongRows = table.tBodies && table.tBodies.length ? table.tBodies[0].rows : [];
          for (var pr = 0; pr < prolongRows.length; pr++) {
            if (prolongRows[pr].cells && prolongRows[pr].cells[h]) {
              compactDateCell(prolongRows[pr].cells[h]);
            }
          }
        }
        if (compact === 'тип') {
          typeColumn = h;
          markColumn(table, h, 'schet-nowrap-col schet-type-col');
        }
        if (compact === 'к' || compact === 'с') {
          markColumn(table, h, 'schet-sum-col');
        }
        if (compact === 'статус') {
          markColumn(table, h, 'schet-status-col');
        }
        if (compact === 'менеджер') {
          markColumn(table, h, 'schet-manager-col');
        }
        if (compact === 'наименование') {
          markColumn(table, h, 'schet-company-col');
        }
        if (compact === 'продукт') {
          markColumn(table, h, 'schet-product-col');
        }
      }

      if (typeColumn !== -1) {
        var rows = table.tBodies && table.tBodies.length ? table.tBodies[0].rows : [];
        for (var r = 0; r < rows.length; r++) {
          if (rows[r].cells && rows[r].cells[typeColumn]) {
            renderTypeCell(rows[r].cells[typeColumn]);
          }
        }
      }
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      window.savoirCompactSchetTables();
    });
  } else {
    window.savoirCompactSchetTables();
  }
})();

/*$( "#datestart" ).change(function () {
	document.getElementById('modal-shadowkube').style.display="block";
	 document.getElementById('kube').style.display="block";
	var date = new Date(document.getElementById('datestart').value); 
var y = date.getFullYear();
 var m = date.getMonth()+1;
 datastart=document.getElementsByClassName("firstDate")[0].value;
	datafinish=document.getElementsByClassName("secondDate")[0].value;
                $.ajax({  
                    url: "tablschetosn.php",  
                    cache: false,  
					data: "tip=<?echo $_GET['tip'];?>&na="+m+"&nay="+y+"&ms="+datastart+"&mf="+datafinish+"&ogr=<?echo $_GET['ogr'];?>&tipi=<?echo $_GET['tipi'];?>",	
                    success: function(html){  
                        $("#tablosn").html(html);  
						document.getElementById('modal-shadowkube').style.display="none";
						document.getElementById('kube').style.display="none";
                    }  
                });  
            });
$( "#datefinish" ).change(function () {
	document.getElementById('modal-shadowkube').style.display="block";
	 document.getElementById('kube').style.display="block";
	var date = new Date(document.getElementById('datestart').value); 
var y = date.getFullYear();
 var m = date.getMonth()+1;
 datastart=document.getElementsByClassName("firstDate")[0].value;
	datafinish=document.getElementsByClassName("secondDate")[0].value;
                $.ajax({  
                    url: "tablschetosn.php",  
                    cache: false,  
					data: "tip=<?echo $_GET['tip'];?>&na="+m+"&nay="+y+"&ms="+datastart+"&mf="+datafinish+"&ogr=<?echo $_GET['ogr'];?>&tipi=<?echo $_GET['tipi'];?>",	
                    success: function(html){  
                        $("#tablosn").html(html); 
                        document.getElementById('modal-shadowkube').style.display="none";
                        document.getElementById('kube').style.display="none";						
                    }  
                });  
            });*/
		
</script>
