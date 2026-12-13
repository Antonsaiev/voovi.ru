<?php
# подключаем конфиг
include 'conf.php';
require_once __DIR__.'/invoice_money.php';
require_once __DIR__.'/product_icon.php';
# проверка авторизации
if (isset($_COOKIE['id']) and isset($_COOKIE['hash']))
{
    $userdata = mysql_fetch_assoc(mysql_query("SELECT * FROM users WHERE users_id = '".intval($_COOKIE['id'])."' LIMIT 1"));
    if(($userdata['users_hash'] !== $_COOKIE['hash']) or ($userdata['users_id'] !== $_COOKIE['id']))
    {
        setcookie('id', '', time() - 60*24*30*12, '/');
        setcookie('hash', '', time() - 60*24*30*12, '/');
        setcookie('errors', '1', time() + 60*24*30*12, '/');
        header('Location: index.php'); exit();
    }
}
else
{
    setcookie('errors', '2', time() + 60*24*30*12, '/');
    header('Location: index.php'); exit();
}
session_start();
if (empty($_SESSION['kontur_csrf'])) {
    $_SESSION['kontur_csrf'] = bin2hex(openssl_random_pseudo_bytes(32));
}
$konturDocumentsCsrf = $_SESSION['kontur_csrf'];
session_write_close();
include 'invoice_action.php';
require_once __DIR__.'/invoice_agency_form.php';
$pav = "SELECT * FROM schet WHERE del = '0' AND rand = $_GET[rand]";
$pavresult = mysql_query($pav);
$pavoir = mysql_fetch_array($pavresult);
$fsdhhgf = "SELECT * FROM ogrn WHERE ogrn =".$pavoir['ogrn'];
$rfsdhhgf = mysql_query($fsdhhgf);
$pfsdhhgf = mysql_fetch_array($rfsdhhgf);
$sch = "SELECT DISTINCT 
ns,nomerschet,
kolichschet,
nomerschetks,
priceks,
tell,
gotov,
akt,
otk,
d,
m,
y,
start_acp,
end_acp,
prodlen,shetold,
prodlen_acp,
oplachen,
oplachenks,
vladelec,
fadress,
generac,
name,
lico,
rand,
otdel,
filial,
god,
nomerdog,
data,
produkt,
price,
kto,
inn,kpp,
koment,
ogrn,
skidka,
podpisant,
dataprod,
tipprod,
datasert,
datacar,
groupi,agent,kol_opis,sos_opis,goroddd,kvogorod
FROM schet WHERE del = '0' AND rand ='".$_GET['rand']."' ORDER BY id DESC";
$schetresult = mysql_query($sch);
$schet = mysql_fetch_array($schetresult);
$previousInvoiceNumber = trim((string)$schet['shetold']);
$previousInvoiceUrl = '';
if ($previousInvoiceNumber !== '' && $previousInvoiceNumber !== '0') {
    $previousRand = voovi_schet_find_rand($previousInvoiceNumber, $pavoir['idkli']);
    if ($previousRand !== null) {
        $previousInvoiceResult = mysql_query("SELECT rand, ns, idkli, ogrn, lico, gr, produkt, inn FROM schet
            WHERE rand='".mysql_real_escape_string($previousRand)."' AND del='0' ORDER BY id LIMIT 1");
        if ($previousInvoiceResult && ($previousInvoice = mysql_fetch_assoc($previousInvoiceResult))) {
            $previousInvoiceUrl = voovi_schet_card_url($previousInvoice);
        }
    }
}
$agencyHeader = $schet ? voovi_agency_invoice_header($schet['rand']) : null;
// Номер в старом поле может принадлежать другому поставщику; Контур определяется связью.
$konturCardQuery = mysql_query("SELECT l.id FROM bills_voovi_links l LEFT JOIN bills b ON l.BillId=b.BillId WHERE l.schet_rand = '".mysql_real_escape_string($schet['rand'])."' AND (b.status IS NULL OR b.status <> 'deleted') LIMIT 1");
$konturCard = $konturCardQuery ? mysql_fetch_assoc($konturCardQuery) : false;
$kli = "SELECT * FROM ogrn WHERE id =".$_GET['kli'];
$kliresult = mysql_query($kli);
$klient = mysql_fetch_array($kliresult);
$komneteRandSql = mysql_real_escape_string(isset($_GET['rand']) ? $_GET['rand'] : '');
// Опись нужна только для группы маркировки; учитываем все продукты счёта.
$komneteMarkingResult = mysql_query("SELECT 1 FROM schet s INNER JOIN produkti p ON p.id = s.produkt " .
    "WHERE s.del = '0' AND s.rand = '".$komneteRandSql."' AND p.parent = 22 LIMIT 1");
$komneteHasMarking = $komneteMarkingResult && mysql_fetch_row($komneteMarkingResult);
$komneteRequestedProductId = isset($_GET['produkt']) ? intval($_GET['produkt']) : 0;
$komneteCurrentProductId = isset($schet['produkt']) ? intval($schet['produkt']) : 0;
$komneteProductId = $komneteCurrentProductId;
if ($komneteRequestedProductId > 0 && $komneteRandSql !== '') {
    $komneteProductInInvoiceResult = mysql_query("SELECT id FROM schet WHERE del = '0' AND rand = '".$komneteRandSql."' AND produkt = '".$komneteRequestedProductId."' LIMIT 1");
    if ($komneteProductInInvoiceResult && mysql_fetch_array($komneteProductInInvoiceResult)) {
        $komneteProductId = $komneteRequestedProductId;
    }
}
$sav1 = "SELECT * FROM produkti WHERE id = '".$komneteProductId."' ORDER BY id DESC";
$savresult1 = mysql_query($sav1);
$savoir1 = mysql_fetch_array($savresult1);
$sav = "SELECT * FROM uslugi WHERE id = '".$savoir1['parent']."' ORDER BY id DESC";
$savresult = mysql_query($sav);
$savoir = mysql_fetch_array($savresult);
$rpissetkomment = "SELECT * FROM schetoldkomment WHERE schet ='".$_GET['rand']."' ORDER BY id DESC";
$reissetkomment = mysql_query($rpissetkomment);
$peissetkomment = mysql_fetch_array($reissetkomment);
$ktoi = '';
if(!empty($schet['sos_opis'])){
    $ktol = "SELECT * FROM users WHERE users_id =".intval($schet['sos_opis']);
    $ktor = mysql_query($ktol);
    $ktop = mysql_fetch_array($ktor);
    $ktoi = $ktop['f_name'].' '.$ktop['l_name'];
}
if (!function_exists('komnete_h')) {
    function komnete_h($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('komnete_clean_number')) {
    function komnete_clean_number($value) {
        $number = (float)str_replace(',', '.', (string)$value);
        if (abs($number - round($number)) < 0.01) {
            return number_format($number, 0, '.', ' ');
        }

        return rtrim(rtrim(number_format($number, 2, '.', ' '), '0'), '.');
    }
}
if (!function_exists('komnete_money')) {
    function komnete_money($value) {
        return komnete_clean_number($value).' руб.';
    }
}

$komneteInvoiceItems = array();
$komneteInvoiceTotal = $schet['price'];
$komneteInvoiceAmountError = false;
try {
    $komneteAmounts = voovi_invoice_document_amounts($schet['rand'], $schet, 0);
} catch (RuntimeException $error) {
    $komneteAmounts = array('items' => array());
    $komneteInvoiceAmountError = true;
}
$komneteInvoiceQuantity = 0;
$komneteInvoiceQuery = mysql_query("SELECT * FROM schet WHERE del = '0' AND rand = '".mysql_real_escape_string(isset($_GET['rand']) ? $_GET['rand'] : '')."' ORDER BY id ASC");
if ($komneteInvoiceQuery) {
    while($komneteInvoiceRow = mysql_fetch_array($komneteInvoiceQuery)) {
        $komneteItemCode = isset($komneteInvoiceRow['prod']) ? $komneteInvoiceRow['prod'] : '';
        $komneteItemName = '';
        $komneteUnitPrice = 0;

        if (intval($komneteItemCode) > 0) {
            $komneteTariffQuery = mysql_query("SELECT * FROM tarif WHERE id = ".intval($komneteItemCode)." LIMIT 1");
            $komneteTariff = $komneteTariffQuery ? mysql_fetch_array($komneteTariffQuery) : false;
            if ($komneteTariff) {
                $komneteItemName = isset($komneteTariff['name']) ? $komneteTariff['name'] : '';
                $komneteUnitPrice = isset($komneteTariff['price']) ? (float)str_replace(',', '.', $komneteTariff['price']) : 0;
            }
        }

        if ($komneteItemName === '' && !empty($komneteInvoiceRow['produkt'])) {
            $komneteProductQuery = mysql_query("SELECT * FROM produkti WHERE id = ".intval($komneteInvoiceRow['produkt'])." LIMIT 1");
            $komneteProduct = $komneteProductQuery ? mysql_fetch_array($komneteProductQuery) : false;
            if ($komneteProduct) {
                $komneteItemName = isset($komneteProduct['name']) ? $komneteProduct['name'] : '';
            }
        }

        if ($komneteItemName === '') {
            $komneteItemName = $komneteItemCode !== '' ? 'Позиция '.$komneteItemCode : 'Позиция без названия';
        }

        $komneteQuantity = isset($komneteInvoiceRow['kvo']) ? (float)str_replace(',', '.', $komneteInvoiceRow['kvo']) : 0;
        $komneteDiscount = isset($komneteInvoiceRow['skidka']) ? (float)str_replace(',', '.', $komneteInvoiceRow['skidka']) : 0;
        $komneteLineAmount = isset($komneteAmounts['items'][$komneteInvoiceRow['id']])
            ? $komneteAmounts['items'][$komneteInvoiceRow['id']] : null;
        $komneteInvoiceItems[] = array(
            'code' => $komneteItemCode,
            'name' => $komneteItemName,
            'quantity' => $komneteQuantity,
            'unit_price' => $komneteUnitPrice,
            'discount' => $komneteDiscount,
            'total' => $komneteLineAmount ? $komneteLineAmount['gross'] : null
        );
        $komneteInvoiceQuantity += $komneteQuantity;
    }
}
if (isset($komneteAmounts['items']['travel'])) {
    $komneteTravel = $komneteAmounts['items']['travel'];
    $komneteInvoiceItems[] = array(
        'name' => 'Выезд специалиста',
        'quantity' => $komneteTravel['quantity'],
        'unit_price' => $schet['goroddd'],
        'discount' => $schet['skidka'],
        'total' => $komneteTravel['gross']
    );
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="ru" lang="ru">
<head>
    <title></title>
    <meta http-equiv="content-type" content="text/html" charset="utf-8" />
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/kontur-documents.css?v=3">
    <link href="css/kontur-card.css?v=5" rel="stylesheet">

    <!--<link rel="stylesheet" type="text/css" href="css/normalize.css" />
    <link rel="stylesheet" type="text/css" href="css/demo.css" />
    <link rel="stylesheet" type="text/css" href="css/component.css" /> -->
    <link rel="stylesheet" href="editor.css">
<script type="text/javascript" src="ckeditor/ckeditor.js"></script>
<script type="text/javascript" src="AjexFileManager/ajex.js"></script>
<!-- Иконки -->
<meta name="description" content="An Icon Font Generated By IcoMoon.io">
<meta name="viewport" content="width=device-width">
<link rel="stylesheet" href="style.css?v=invoice-product-link">
<!-- Иконки -->
<style>
    html,
    body {
        max-width: 100%;
        overflow-x: hidden;
    }
    body.komnete-modern {
        margin: 0;
        padding: 18px;
        background: #f3f6f8;
        color: #26313d;
        font-family: "Helvetica Neue", Arial, sans-serif;
    }
    .komnete-modern *,
    .komnete-modern *:before,
    .komnete-modern *:after {
        box-sizing: border-box;
    }
    .komnete-page {
        width: 100%;
        display: block;
        margin: 0 auto 34px !important;
        padding: 0 12px 28px !important;
        background: #f3f6f8 !important;
    }
    .komnete-page:before,
    .komnete-page:after {
        content: " ";
        display: table;
    }
    .komnete-page:after {
        clear: both;
    }
    .komnete-topline,
    .komnete-titlebar {
        grid-column: 1 / -1;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        height: auto !important;
        min-height: 46px;
        margin: 0 0 10px !important;
        padding: 12px 16px !important;
        overflow: visible !important;
        border: 1px solid #dfe6ec !important;
        border-radius: 8px;
        background: #fff !important;
        color: #26313d !important;
        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.06);
        font-size: 16px !important;
        line-height: 1.35;
    }
    .komnete-titlebar {
        margin-bottom: 18px !important;
    }
    .komnete-topline {
        justify-content: center;
        text-align: center;
        font-weight: 700;
    }
    .komnete-topline > div {
        width: 100%;
    }
    .komnete-titlebar br {
        display: none;
    }
    .komnete-topline > div,
    .komnete-titlebar > div,
    .komnete-titlebar > b {
        float: none !important;
        padding: 0 !important;
    }
    .komnete-titlebar {
        align-items: center;
        justify-content: space-between;
        gap: 14px 18px;
    }
    .komnete-invoice-meta {
        display: flex;
        flex: 1 1 560px;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 10px 16px;
        min-width: 0;
    }
    .komnete-meta-item {
        display: inline-flex;
        align-items: baseline;
        gap: 5px;
        min-width: 0;
        color: #26313d;
        font-size: 14px;
        white-space: nowrap;
    }
	    .komnete-meta-item b {
	        color: #526170;
	        font-size: 12px;
	        text-transform: uppercase;
	    }
	    .komnete-invoice-meta-item {
	        align-items: center;
	    }
	    .komnete-invoice-toggle {
	        min-height: 28px;
	        padding: 4px 9px;
	        border: 1px solid #2f7fb8 !important;
	        border-radius: 6px !important;
	        background: #fff !important;
	        color: #2f7fb8 !important;
	        font-size: 12px;
	        font-weight: 700;
	        line-height: 1.2;
	    }
	    .komnete-invoice-toggle:hover,
	    .komnete-invoice-toggle:focus {
	        background: #eef6fb !important;
	        color: #276b9c !important;
	        outline: 0;
	    }
	    .komnete-invoice-details {
	        clear: both;
	        width: 100%;
	        margin: -8px 0 14px !important;
	        padding: 13px 16px;
	        border: 1px solid #dfe6ec;
	        border-radius: 8px;
	        background: #fff;
	        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.06);
	    }
	    .komnete-invoice-details.is-collapsed {
	        display: none;
	    }
	    .komnete-invoice-details-head {
	        display: flex;
	        align-items: center;
	        justify-content: space-between;
	        gap: 12px;
	        margin-bottom: 10px;
	        color: #26313d;
	        font-size: 15px;
	        font-weight: 800;
	    }
	    .komnete-invoice-total {
	        color: #526170;
	        font-size: 13px;
	        font-weight: 700;
	    }
	    .komnete-invoice-table-wrap {
	        width: 100%;
	        overflow-x: auto;
	    }
	    .komnete-invoice-table {
	        min-width: 720px;
	    }
	    .komnete-invoice-table .komnete-invoice-name {
	        min-width: 260px;
	        font-weight: 700;
	    }
	    .komnete-invoice-table .komnete-invoice-money,
	    .komnete-invoice-table .komnete-invoice-qty {
	        white-space: nowrap;
	        text-align: right;
	    }
	    .komnete-invoice-empty {
	        margin: 0;
	        color: #6c7884;
	        font-size: 13px;
	    }
	    .komnete-invoice-detail-row.is-collapsed {
	        display: none;
	    }
	    .komnete-invoice-detail-cell {
	        padding: 0 !important;
	        background: #f8fafb !important;
	    }
	    .komnete-invoice-detail-cell .komnete-invoice-details {
	        margin: 0 !important;
	        border-right: 0;
	        border-left: 0;
	        border-radius: 0;
	        box-shadow: none;
	    }
	    .komnete-status-area {
	        display: flex;
	        flex: 0 1 440px;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 8px;
        min-width: 300px;
    }
    .komnete-status-field {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .komnete-status-label {
        margin: 0;
        color: #526170;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .komnete-status-toggle {
        min-height: 32px;
        padding: 5px 12px;
        border: 1px solid #2f7fb8 !important;
        border-radius: 6px !important;
        background: #fff !important;
        color: #2f7fb8 !important;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.2;
    }
    .komnete-status-toggle:hover,
    .komnete-status-toggle:focus {
        background: #eef6fb !important;
        color: #276b9c !important;
        outline: 0;
    }
    .komnete-status-history {
        flex: 0 0 100%;
        margin-top: 2px;
        padding: 12px;
        border: 1px solid #dfe6ec;
        border-radius: 8px;
        background: #f8fafb;
        color: #26313d;
        font-size: 13px;
        text-align: left;
    }
    .komnete-status-history.is-collapsed {
        display: none;
    }
    .komnete-status-item {
        padding-bottom: 8px;
        margin-bottom: 8px;
        border-bottom: 1px solid #edf1f4;
    }
    .komnete-status-item:last-child {
        padding-bottom: 0;
        margin-bottom: 0;
        border-bottom: 0;
    }
    .komnete-status-meta {
        display: block;
        margin-bottom: 2px;
        color: #526170;
        font-size: 12px;
        font-weight: 700;
    }
    .komnete-status-empty {
        margin: 0;
        color: #6c7884;
    }
    .komnete-titlebar a {
        color: #2f7fb8;
        font-weight: 700;
    }
    .komnete-titlebar b#konttakt {
        float: none !important;
        display: inline-flex;
        align-items: center;
        padding: 0 !important;
        color: #526170;
        font-size: 14px;
        line-height: 1.35;
    }
    .komnete-titlebar select#status {
        min-height: 32px;
        padding: 4px 9px;
        border: 1px solid #2f7fb8 !important;
        border-radius: 6px;
        background: #2f7fb8 !important;
        color: #fff !important;
        font-size: 13px;
        font-weight: 700;
    }
    .komnete-page > .col-md-12,
    .komnete-page > .col-md-9,
    .komnete-page > .col-md-6,
    .komnete-page > .col-md-3 {
        float: left !important;
        min-width: 0;
        padding-right: 9px;
        padding-left: 9px;
    }
    .komnete-page > .col-md-12 {
        clear: both;
        width: 100% !important;
        padding-right: 0;
        padding-left: 0;
    }
    .komnete-page > .col-md-3 {
        width: 25% !important;
    }
    .komnete-page > .col-md-9 {
        width: 75% !important;
    }
    .komnete-page > .col-md-6 {
        width: 50% !important;
    }
    .komnete-page > .col-md-12 > .col-md-12:empty {
        display: none;
    }
    .komnete-page > .col-md-12 > .col-md-12[style*="border: 2px solid"] {
        display: none;
    }
    .komnete-page > .col-md-12[style*="overflow"] {
        padding: 12px 14px 0 !important;
        border: 1px solid #dfe6ec;
        border-bottom: 0;
        border-radius: 8px 8px 0 0;
        background: #fff;
        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.05);
    }
    .komnete-page > .col-md-12[style*="margin-top: 10px"] {
        margin-top: 0 !important;
        margin-bottom: 0;
        padding: 12px !important;
        border: 1px solid #dfe6ec;
        border-top: 0;
        border-radius: 0 0 8px 8px;
        background: #fff;
        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.05);
        overflow-x: auto;
    }
    .komnete-modern .nav-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 0;
        border-bottom: 0;
    }
    .komnete-modern .nav-tabs > li {
        float: none;
        margin: 0;
    }
    .komnete-modern .nav-tabs > li > a {
        min-height: 36px;
        margin: 0;
        padding: 8px 12px;
        border: 1px solid transparent;
        border-radius: 6px;
        color: #526170;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.25;
    }
    .komnete-modern .nav-tabs > li.active > a,
    .komnete-modern .nav-tabs > li.active > a:hover,
    .komnete-modern .nav-tabs > li.active > a:focus {
        border-color: #2f7fb8;
        background: #2f7fb8;
        color: #fff;
    }
    .komnete-modern .nav-tabs > li > a:hover,
    .komnete-modern .nav-tabs > li > a:focus {
        border-color: #dfe6ec;
        background: #f3f7fa;
        color: #26313d;
    }
    .komnete-page > .col-md-3 {
        padding: 18px !important;
        border: 1px solid #dfe6ec;
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.06);
    }
    .komnete-page > .col-md-3 > div[style*="rotate"] {
        display: none;
    }
    .komnete-page > .col-md-3 p {
        margin: 0 0 12px !important;
        padding-bottom: 12px;
        border-bottom: 1px solid #edf1f4;
        color: #26313d;
        font-size: 13px !important;
        line-height: 1.45;
    }
    .komnete-page > .col-md-3 p:last-child {
        margin-bottom: 0 !important;
        padding-bottom: 0;
        border-bottom: 0;
    }
    .komnete-docs-block {
        display: grid;
        gap: 10px;
        max-width: 100%;
        margin-top: 12px;
    }
    .komnete-doc-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(120px, auto);
        align-items: center;
        gap: 6px 10px;
        max-width: 100%;
        min-width: 0;
    }
    .komnete-doc-row-wide {
        grid-template-columns: minmax(0, 1fr);
        align-items: flex-start;
        gap: 8px;
    }
    .komnete-doc-control {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
        max-width: 100%;
        margin: 0;
        color: inherit;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.35;
    }
    .komnete-doc-control-normal {
        font-weight: normal;
    }
    .komnete-renewal-date {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .komnete-renewal-date .htext-add { width: 108px; }
    .komnete-renewal-date [aria-invalid="true"] { border-color: #b94a48; }

    .komnete-doc-label {
        min-width: 0;
        white-space: nowrap;
        overflow-wrap: normal;
    }
    .komnete-doc-control select,
    .komnete-doc-control input[type="date"] {
        flex: 0 1 170px;
        max-width: 100%;
        min-height: 34px;
        margin: 0 !important;
        padding: 5px 10px !important;
        font-size: 13px !important;
        line-height: 1.25;
        box-sizing: border-box;
    }
    .komnete-doc-control input[type="checkbox"] {
        flex: 0 0 auto;
        width: 16px;
        height: 16px;
        min-height: 0 !important;
        margin: 0 !important;
    }
    .komnete-page > .col-md-3 .komnete-doc-state {
        align-self: center;
        min-width: 0;
        max-width: 100%;
        margin: 0 !important;
        padding: 0 !important;
        border-bottom: 0;
        color: #26313d;
        font-size: 13px !important;
        line-height: 1.35;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    .komnete-doc-akt {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        min-width: 0;
        max-width: 100%;
        font-size: 13px;
        line-height: 1.35;
    }
    .komnete-doc-akt-label,
    .komnete-doc-akt-value {
        min-width: 0;
        overflow-wrap: anywhere;
        font-weight: 700;
    }
    .komnete-page > .col-md-3 .htext-add,
    .komnete-page > .col-md-3 input:not([type="checkbox"]),
    .komnete-page > .col-md-3 select {
        min-height: 34px;
        margin-top: 5px;
        padding: 5px 10px !important;
        font-size: 13px !important;
        line-height: 1.25;
        box-sizing: border-box;
    }
    .komnete-sidebar-contact {
        margin-bottom: 16px;
        padding-bottom: 16px;
        border-bottom: 1px solid #edf1f4;
    }
    .komnete-sidebar-contact-title {
        padding: 10px 12px;
        border: 1px solid #dfe6ec;
        border-bottom: 0;
        border-radius: 8px 8px 0 0;
        background: #f8fafb;
        color: #1f2d3a;
        font-size: 15px;
        font-weight: 700;
        line-height: 1.25;
    }
    .komnete-sidebar-contact-body {
        padding: 12px;
        border: 1px solid #dfe6ec;
        border-radius: 0 0 8px 8px;
        background: #fff;
    }
    .komnete-contact-widget .form-group {
        display: block;
        margin: 0 0 10px;
    }
    .komnete-contact-widget .control-label {
        display: block;
        float: none;
        width: 100%;
        margin: 0 0 4px;
        padding: 0;
        color: #526170;
        text-align: left;
        font-size: 12px;
    }
    .komnete-contact-widget .col-sm-9 {
        float: none;
        width: 100%;
        padding: 0;
    }
    .komnete-contact-widget .komnete-contact-view .komnete-contact-row {
        display: flex;
        flex-wrap: nowrap;
        align-items: flex-start;
        gap: 8px;
    }
    .komnete-contact-widget .komnete-contact-view .control-label {
        flex: 0 0 auto;
        width: auto;
        margin: 0;
        padding-top: 6px;
        white-space: nowrap;
    }
    .komnete-contact-widget .komnete-contact-view .col-sm-9 {
        flex: 1 1 auto;
        width: auto;
        min-width: 0;
    }
    .komnete-contact-widget .komnete-contact-view .form-control-static {
        min-height: 0;
        padding: 6px 0;
        line-height: 1.35;
    }
    .komnete-contact-widget .form-control,
    .komnete-contact-widget .form-control-static {
        min-height: 32px;
        padding: 6px 8px;
        font-size: 13px !important;
    }
    .komnete-contact-static {
        margin: 0;
        overflow-wrap: anywhere;
    }
    .komnete-contact-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 8px;
    }
    .komnete-link-button {
        padding: 0;
        border: 0;
        background: transparent;
        color: #2f7fb8;
        font-size: 13px;
        font-weight: 700;
    }
    .komnete-contact-select {
        margin-bottom: 8px;
    }
    .komnete-contact-empty {
        margin: 8px 0;
        color: #6c7884;
        font-size: 13px;
    }
    .komnete-contact-muted {
        color: #8a98a5;
    }
    .komnete-contact-radio {
        display: inline-flex !important;
        align-items: center;
        gap: 7px;
        margin: 3px 12px 3px 0;
        font-size: 13px;
        font-weight: normal;
        line-height: 1.2;
        white-space: nowrap;
    }
    .komnete-contact-radio input[type="radio"] {
        position: static !important;
        flex: 0 0 auto;
        margin: 0 !important;
        vertical-align: middle;
    }
    .komnete-contact-widget .komnete-contact-row-inline {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 10px;
    }
    .komnete-contact-widget .komnete-contact-row-inline .control-label {
        flex: 0 0 auto;
        width: auto;
        margin: 0;
    }
    .komnete-contact-widget .komnete-contact-row-inline .col-sm-9 {
        display: flex;
        flex: 1 1 auto;
        flex-wrap: wrap;
        align-items: center;
        width: auto;
        min-width: 0;
    }
    .komnete-phone-list {
        display: grid;
        gap: 6px;
    }
    .komnete-phone-view {
        display: grid;
        gap: 6px;
        margin-bottom: 6px;
    }
    .komnete-phone-display {
        min-height: 32px;
        padding: 6px 8px;
        border: 1px solid #edf1f4;
        border-radius: 6px;
        background: #f8fafb;
        color: #26313d;
        font-size: 13px;
        line-height: 1.35;
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    .komnete-phone-row {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .komnete-phone-row .komnete-phone-input {
        flex: 1 1 auto;
        min-width: 0;
        margin: 0;
    }
    .komnete-phone-remove {
        flex: 0 0 32px;
        width: 32px;
        min-height: 32px;
        padding: 0;
        border: 1px solid #d5dde4 !important;
        border-radius: 6px !important;
        background: #fff !important;
        color: #d9534f !important;
        font-size: 18px;
        font-weight: 700;
        line-height: 1;
    }
    .komnete-phone-add {
        width: 100%;
        min-height: 32px;
        margin-top: 6px;
        border: 1px dashed #9bbbd2 !important;
        border-radius: 6px !important;
        background: #f8fafb !important;
        color: #2f7fb8 !important;
        font-size: 13px;
        font-weight: 700;
    }
    .komnete-phone-edit {
        width: 100%;
        min-height: 32px;
        margin-top: 6px;
        border: 1px solid #2f7fb8 !important;
        border-radius: 6px !important;
        background: #fff !important;
        color: #2f7fb8 !important;
        font-size: 13px;
        font-weight: 700;
    }
    .komnete-contact-edit {
        min-height: 30px;
        padding: 4px 10px;
        border: 1px solid #2f7fb8 !important;
        border-radius: 6px !important;
        background: #fff !important;
        color: #2f7fb8 !important;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
    }
    .komnete-contact-edit-actions {
        display: flex;
        gap: 8px;
        margin-top: 8px;
    }
    .komnete-phone-edit-actions {
        display: flex;
        gap: 8px;
        margin-top: 8px;
    }
    .komnete-phone-save,
    .komnete-phone-cancel,
    .komnete-contact-save,
    .komnete-contact-cancel {
        flex: 1 1 0;
        min-height: 32px;
        border-radius: 6px !important;
        font-size: 13px;
        font-weight: 700;
    }
    .komnete-phone-save,
    .komnete-contact-save {
        border: 1px solid #2f7fb8 !important;
        background: #2f7fb8 !important;
        color: #fff !important;
    }
    .komnete-phone-cancel,
    .komnete-contact-cancel {
        border: 1px solid #d5dde4 !important;
        background: #fff !important;
        color: #526170 !important;
    }
    .komnete-contact-create {
        width: 100%;
        margin-top: 8px;
    }
	    .komnete-page > #zv,
	    .komnete-page > #vs,
	    .komnete-page > .komnete-extra-column {
	        padding: 18px !important;
	        border: 1px solid #dfe6ec;
	        border-radius: 8px;
	        background: #fff;
	        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.06);
    }
    .komnete-page > #zv form {
        margin: 0;
    }
    .komnete-page > #zv input[type="submit"] {
        height: 42px;
        margin: 12px 0 0 !important;
        border: 0 !important;
        background: #2f7fb8 !important;
        background-image: none !important;
        color: #fff !important;
        box-shadow: none !important;
    }
	    .komnete-page > #vs {
	        overflow-x: auto;
	    }
	    .komnete-page > #zv {
	        display: flex;
	        flex-direction: column;
	        gap: 18px;
	    }
	    .komnete-page > #zv > #vs,
	    .komnete-page > #zv > .komnete-extra-column {
	        float: none !important;
	        clear: both;
	        width: 100% !important;
	    }
	    .komnete-page > #zv > .komnete-current-comment,
	    .komnete-page > #zv > .komnete-comments-history,
	    .komnete-page > #zv > .komnete-extra-column,
	    .komnete-page > .komnete-extra-column {
	        margin: 0 !important;
	    }
	    .komnete-page > #zv > .komnete-extra-column,
	    .komnete-page > .komnete-extra-column {
	        margin-top: 8px !important;
	    }
	    .komnete-page > #zv > .komnete-extra-column > br,
	    .komnete-page > .komnete-extra-column > br {
	        display: none;
	    }
	    .komnete-page > #zv > .komnete-extra-column > div#vladelec,
	    .komnete-page > .komnete-extra-column > div#vladelec {
	        margin-top: 0 !important;
	    }
	    .komnete-page > #zv > .komnete-extra-column > div#vladelec + div,
	    .komnete-page > .komnete-extra-column > div#vladelec + div {
	        margin-bottom: 18px !important;
	    }
	    .komnete-page > #zv > .komnete-extra-column > div#vladelec + div:last-child,
	    .komnete-page > .komnete-extra-column > div#vladelec + div:last-child {
	        margin-bottom: 0 !important;
	    }
	    .komnete-page > .col-md-6 {
	        padding-right: 0;
	        padding-left: 0;
    }
    .komnete-page > .col-md-6 .form-group {
        display: flex !important;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 8px;
        clear: both;
        margin-right: 0;
        margin-left: 0;
        margin-bottom: 10px;
    }
    .komnete-page > .col-md-6 .form-group:before,
    .komnete-page > .col-md-6 .form-group:after {
        content: none !important;
        display: none !important;
    }
    .komnete-page > .col-md-6 .form-group > .control-label {
        float: none !important;
        width: auto !important;
        flex: 0 0 170px;
        padding: 7px 0 0 !important;
        text-align: left !important;
    }
    .komnete-page > .col-md-6 .form-group > .col-sm-9 {
        float: none !important;
        width: auto !important;
        min-width: 0;
        flex: 1 1 260px;
        padding-right: 0;
        padding-left: 0;
    }
    .komnete-page > .col-md-6 .form-control-static {
        min-height: 0;
        padding-top: 7px;
        padding-bottom: 7px;
        overflow-wrap: anywhere;
    }
    .komnete-page > .col-md-6 a[onclick="konttakt()"] {
        position: static !important;
        float: right;
        display: inline-block;
        margin: 0 0 10px !important;
        color: #2f7fb8 !important;
    }
    .komnete-page > .col-md-6 #tele {
        float: none !important;
        display: inline-block;
        max-width: 100%;
        overflow-wrap: anywhere;
    }
    .komnete-page > .col-md-6 .hidee {
        margin-top: 4px !important;
    }
    .komnete-modern #agent,
    .komnete-modern #dobp,
    .komnete-modern #dobpp {
        float: none !important;
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
    }
    .komnete-modern #agent > .form-control,
    .komnete-modern #dobp.form-control {
        float: none !important;
        width: 100% !important;
        height: auto !important;
        margin-bottom: 10px;
        padding: 10px;
    }
    .komnete-modern #os,
    .komnete-modern #dobusl,
    .komnete-modern #shtsert,
    .komnete-modern #dobpr,
    .komnete-modern #dobppr,
    .komnete-modern #dobuslpr,
    .komnete-modern #shtsertpr {
        float: none !important;
        width: 100% !important;
        height: auto !important;
        min-height: 0 !important;
        margin: 0 0 10px !important;
        padding: 0 !important;
    }
    .komnete-modern #agent label,
    .komnete-modern #dobp label,
    .komnete-modern #dobpp label {
        float: none !important;
        width: 100% !important;
        padding-top: 0 !important;
        text-align: left !important;
    }
    .komnete-modern #agent select,
    .komnete-modern #agent input,
    .komnete-modern #dobp select,
    .komnete-modern #dobp input,
    .komnete-modern #dobpp select,
    .komnete-modern #dobpp input {
        float: none !important;
        width: 100% !important;
        max-width: 100%;
        margin: 4px 0 0 !important;
    }
    .komnete-modern #agent > .komnete-op-row {
        display: flex !important;
        flex-wrap: nowrap;
        align-items: flex-start;
        gap: 10px 28px;
        overflow: hidden;
    }
    .komnete-modern #agent > .komnete-op-row > .komnete-op-title {
        display: inline-flex !important;
        flex: 1 1 360px;
        align-items: center;
        gap: 8px;
        width: auto !important;
        min-width: 240px;
        margin: 0 !important;
        padding-top: 4px !important;
    }
    .komnete-modern #agent > .komnete-op-row > .komnete-op-title span {
        display: inline-block;
        min-width: 0;
        max-width: 100%;
        overflow-wrap: break-word;
        word-break: normal;
    }
    .komnete-modern #agent > .komnete-op-row > .komnete-op-field,
    .komnete-modern #dobp .komnete-dp-row > .komnete-dp-product,
    .komnete-modern #dobp .komnete-dp-row > .komnete-dp-type,
    .komnete-modern #dobp .komnete-dp-row > .komnete-dp-sht {
        display: inline-flex !important;
        align-items: center;
        gap: 8px;
        width: auto !important;
        height: auto !important;
        min-height: 36px;
        float: none !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    .komnete-modern .komnete-is-hidden {
        display: none !important;
    }
    .komnete-modern #agent .komnete-op-field label,
    .komnete-modern #dobp .komnete-dp-row .komnete-dp-type label,
    .komnete-modern #dobp .komnete-dp-row .komnete-dp-sht label {
        width: auto !important;
        margin: 0 !important;
        padding: 0 !important;
        white-space: nowrap;
    }
    .komnete-modern #agent .komnete-op-field select,
    .komnete-modern #agent .komnete-op-field input,
    .komnete-modern #dobp .komnete-dp-row select,
    .komnete-modern #dobp .komnete-dp-row input {
        width: auto !important;
        margin: 0 !important;
        font-size: 13px !important;
    }
    .komnete-op-type select,
    .komnete-dp-type select {
        min-width: 150px;
        max-width: 190px;
    }
    .komnete-modern #agent > .komnete-op-row > .komnete-op-type {
        flex: 0 0 310px;
        max-width: 310px;
    }
    .komnete-modern #agent > .komnete-op-row > .komnete-op-sht {
        flex: 0 0 auto;
        max-width: 150px;
    }
    .komnete-modern #agent .komnete-op-sht input,
    .komnete-modern #dobp .komnete-dp-row .komnete-dp-sht input {
        width: 54px !important;
        min-width: 54px;
        max-width: 54px;
        flex: 0 0 54px;
        text-align: center;
    }
    .komnete-modern #dobp.komnete-dp-list {
        display: grid !important;
        gap: 8px;
        padding: 8px !important;
    }
    .komnete-modern #dobp .komnete-dp-row {
        display: flex !important;
        flex-wrap: nowrap;
        align-items: flex-start;
        gap: 8px 12px;
        width: 100% !important;
        min-height: 0 !important;
        padding: 8px !important;
        border: 1px solid #edf1f4;
        border-radius: 6px;
        background: #f8fafb;
        overflow: hidden;
    }
    .komnete-modern #dobp .komnete-dp-row > .komnete-dp-product {
        flex: 1 1 360px;
        min-width: 250px;
    }
    .komnete-modern #dobp .komnete-dp-row > .komnete-dp-type {
        flex: 0 0 245px;
    }
    .komnete-modern #dobp .komnete-dp-row > .komnete-dp-sht {
        flex: 0 0 auto;
        max-width: 150px;
    }
    .komnete-modern #dobp .komnete-dp-services {
        flex: 1 1 100%;
        width: 100% !important;
        margin-top: 4px !important;
        padding-top: 8px !important;
        border-top: 1px solid #edf1f4;
    }
    .komnete-modern div#vladelec,
    .komnete-modern div#konttakt {
        margin-top: 0 !important;
        padding: 12px 14px !important;
        border: 1px solid #dfe6ec !important;
        border-bottom: 0 !important;
        border-radius: 8px 8px 0 0 !important;
        background: #fff !important;
        color: #1f2d3a !important;
        font-size: 16px !important;
        font-weight: 700;
        line-height: 1.3;
    }
    .komnete-modern div#vladelec + div,
    .komnete-modern div#vladelec + table,
    .komnete-modern div#konttakt + div,
    .komnete-modern div#konttakt + table {
        margin-bottom: 18px !important;
        padding: 14px !important;
        border: 1px solid #dfe6ec !important;
        border-radius: 0 0 8px 8px !important;
        background: #fff !important;
        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.05);
    }
    .komnete-extra-panel {
        display: grid;
        gap: 14px;
    }
    .komnete-extra-row {
        display: grid;
        grid-template-columns: minmax(145px, auto) minmax(0, 1fr);
        align-items: start;
        gap: 8px 12px;
        margin: 0;
        padding-bottom: 12px;
        border-bottom: 1px solid #edf1f4;
    }
    .komnete-extra-row:last-child {
        padding-bottom: 0;
        border-bottom: 0;
    }
    .komnete-extra-row .control-label {
        float: none !important;
        width: auto !important;
        margin: 0;
        padding: 7px 0 0 !important;
        text-align: left !important;
        color: #526170;
        font-size: 13px;
    }
    .komnete-extra-field {
        min-width: 0;
    }
    .komnete-extra-field .form-control {
        width: 100%;
        max-width: 100%;
    }
    .komnete-readonly-value {
        min-height: 34px;
        margin: 0;
        padding: 7px 0;
        color: #26313d;
        font-size: 13px;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }
    .komnete-extra-actions {
        display: flex;
        gap: 8px;
        margin-top: 8px;
    }
    .komnete-extra-edit,
    .komnete-extra-save,
    .komnete-extra-cancel,
    .komnete-add-dp-button {
        min-height: 32px;
        padding: 5px 10px;
        border-radius: 6px !important;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.2;
    }
    .komnete-extra-edit,
    .komnete-extra-cancel,
    .komnete-add-dp-button {
        border: 1px solid #d5dde4 !important;
        background: #fff !important;
        color: #2f7fb8 !important;
    }
    .komnete-extra-save {
        border: 1px solid #2f7fb8 !important;
        background: #2f7fb8 !important;
        color: #fff !important;
    }
    .komnete-dp-add-control {
        display: inline-flex !important;
        align-items: center;
        gap: 8px;
        width: auto !important;
        height: auto !important;
        min-height: 36px;
        margin: 0 0 8px !important;
        float: none !important;
    }
    .komnete-dp-add-control select {
        width: min(230px, 100%) !important;
        margin: 0 !important;
        font-size: 13px !important;
    }
    .komnete-modern #dobp .komnete-dp-add-control {
        display: inline-flex !important;
        width: auto !important;
        height: auto !important;
        margin: 0 !important;
        float: none !important;
    }
    .komnete-modern #dobp .komnete-dp-add-control select {
        flex: 0 1 230px;
        width: min(230px, 100%) !important;
        margin: 0 !important;
        font-size: 13px !important;
    }
    @media (max-width: 700px) {
        .komnete-modern #agent > .komnete-op-row,
        .komnete-modern #dobp .komnete-dp-row {
            flex-wrap: wrap;
        }
        .komnete-modern #agent > .komnete-op-row > .komnete-op-title,
        .komnete-modern #agent > .komnete-op-row > .komnete-op-type,
        .komnete-dp-product,
        .komnete-dp-type {
            flex: 1 1 100%;
            max-width: none;
        }
    }
    .komnete-modern .komnete-marking-panel {
        min-height: 0;
    }
    .komnete-modern .komnete-marking-strip {
        display: flex;
        align-items: stretch;
        clear: both;
        width: 100% !important;
        padding-right: 0 !important;
        padding-left: 0 !important;
        margin: 0 0 18px !important;
    }
    .komnete-modern .komnete-marking-strip div#konttakt {
        display: flex;
        flex: 0 0 270px;
        align-items: center;
        justify-content: center;
        margin-top: 0 !important;
        padding: 10px 14px !important;
        border-right: 0 !important;
        border-bottom: 1px solid #dfe6ec !important;
        border-radius: 8px 0 0 8px !important;
        white-space: nowrap;
    }
    .komnete-modern .komnete-marking-panel-wide {
        display: flex;
        flex: 1 1 auto;
        flex-wrap: nowrap;
        align-items: center;
        gap: 18px;
        min-width: 0;
        min-height: 0;
        margin-bottom: 0 !important;
        padding: 10px 14px !important;
        border-left: 0 !important;
        border-radius: 0 8px 8px 0 !important;
    }
    .komnete-modern .komnete-marking-strip div#konttakt + .komnete-marking-panel-wide {
        margin-bottom: 0 !important;
        border-radius: 0 8px 8px 0 !important;
    }
    .komnete-modern .komnete-marking-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px 14px;
        margin-bottom: 12px;
    }
    .komnete-modern .komnete-marking-panel-wide .komnete-marking-row {
        flex: 1 1 0;
        flex-wrap: nowrap;
        margin-bottom: 0;
        min-width: 0;
    }
    .komnete-modern .komnete-marking-row:last-child {
        margin-bottom: 0;
    }
    .komnete-modern .komnete-marking-row label {
        flex: 0 0 190px;
        margin: 0;
        color: #26313d;
        font-size: 13px;
    }
    .komnete-modern .komnete-marking-row input {
        width: 90px;
        min-height: 34px;
        font-size: 14px !important;
    }
    .komnete-modern .komnete-marking-panel-wide .komnete-marking-row input {
        flex: 0 0 90px;
    }
    .komnete-modern .komnete-marking-row select {
        flex: 1 1 220px;
        min-height: 34px;
        font-size: 14px !important;
    }
    .komnete-modern .komnete-marking-panel-wide .komnete-marking-row select {
        min-width: 0;
    }
    @media (max-width: 1100px) {
        .komnete-modern .komnete-marking-panel-wide {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }
        .komnete-modern .komnete-marking-panel-wide .komnete-marking-row {
            flex: 0 1 auto;
            width: 100%;
        }
        .komnete-modern .komnete-marking-row label {
            flex: 0 1 190px;
        }
        .komnete-modern .komnete-marking-panel-wide .komnete-marking-row select {
            flex: 1 1 260px;
        }
    }
    @media (max-width: 700px) {
        .komnete-modern .komnete-marking-strip {
            flex-direction: column;
            align-items: stretch;
        }
        .komnete-modern .komnete-marking-strip div#konttakt {
            flex: 0 0 auto;
            width: 100%;
            justify-content: flex-start;
            border-right: 1px solid #dfe6ec !important;
            border-bottom: 0 !important;
            border-radius: 8px 8px 0 0 !important;
            white-space: normal;
        }
        .komnete-modern .komnete-marking-panel-wide,
        .komnete-modern .komnete-marking-strip div#konttakt + .komnete-marking-panel-wide {
            width: 100%;
            border-left: 1px solid #dfe6ec !important;
            border-radius: 0 0 8px 8px !important;
        }
        .komnete-modern .komnete-marking-panel-wide .komnete-marking-row {
            flex-wrap: wrap;
        }
    }
    @media (max-width: 520px) {
        .komnete-modern .komnete-marking-row {
            gap: 7px;
        }
        .komnete-modern .komnete-marking-row label,
        .komnete-modern .komnete-marking-row input,
        .komnete-modern .komnete-marking-row select {
            flex: 1 1 100% !important;
            width: 100% !important;
        }
    }
	    .komnete-modern .komnete-comments-history {
	        clear: both;
	        margin-top: 0;
	        padding-top: 0;
	    }
	    .komnete-modern .komnete-current-comment {
	        margin-bottom: 0;
	    }
    .komnete-modern .komnete-current-comment-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid #dfe6ec;
        border-bottom: 0;
        border-radius: 8px 8px 0 0;
        background: #fff;
        color: #1f2d3a;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.3;
    }
    .komnete-modern .komnete-current-comment-body {
        min-height: 76px;
        padding: 14px;
        border: 1px solid #dfe6ec;
        border-radius: 0 0 8px 8px;
        background: #f8fafb;
        color: #26313d;
        font-size: 14px;
        line-height: 1.45;
        overflow-wrap: anywhere;
        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.05);
    }
    .komnete-modern .komnete-current-comment-body p:last-child {
        margin-bottom: 0;
    }
    .komnete-modern .komnete-comment-edit {
        min-height: 30px;
        padding: 5px 12px;
        border: 1px solid #2f7fb8 !important;
        border-radius: 6px !important;
        background: #fff !important;
        color: #2f7fb8 !important;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.2;
    }
    .komnete-modern .komnete-comment-edit:hover,
    .komnete-modern .komnete-comment-edit:focus {
        background: #eef6fb !important;
        color: #276b9c !important;
        outline: 0;
    }
    .komnete-modern .komnete-comment-form.is-collapsed {
        display: none;
    }
    .komnete-modern .komnete-section-title {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid #dfe6ec;
        border-bottom: 0;
        border-radius: 8px 8px 0 0;
        background: #fff;
        color: #1f2d3a;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.3;
    }
    .komnete-modern .komnete-comments-history.is-collapsed .komnete-section-title {
        border-bottom: 1px solid #dfe6ec;
        border-radius: 8px;
        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.05);
    }
    .komnete-modern .komnete-comments-history.is-collapsed .komnete-section-body {
        display: none;
    }
    .komnete-modern .komnete-comments-toggle {
        min-height: 30px;
        padding: 5px 12px;
        border: 1px solid #2f7fb8 !important;
        border-radius: 6px !important;
        background: #fff !important;
        color: #2f7fb8 !important;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.2;
    }
    .komnete-modern .komnete-comments-toggle:hover,
    .komnete-modern .komnete-comments-toggle:focus {
        background: #eef6fb !important;
        color: #276b9c !important;
        outline: 0;
    }
    .komnete-modern .komnete-section-body {
        padding: 14px;
        border: 1px solid #dfe6ec;
        border-radius: 0 0 8px 8px;
        background: #fff;
        color: #26313d;
        font-size: 14px;
        box-shadow: 0 8px 22px rgba(31, 45, 58, 0.05);
    }
    .komnete-modern .komnete-comment-item {
        padding-bottom: 12px;
        margin-bottom: 12px;
        border-bottom: 1px solid #edf1f4;
    }
    .komnete-modern .komnete-comment-item:last-child {
        padding-bottom: 0;
        margin-bottom: 0;
        border-bottom: 0;
    }
    .komnete-modern .komnete-comment-meta {
        display: block;
        margin-bottom: 4px;
        color: #26313d;
        font-weight: 700;
    }
    .komnete-modern .komnete-comment-text {
        overflow-wrap: anywhere;
        line-height: 1.4;
    }
    .komnete-modern .komnete-comment-empty {
        margin: 0;
        color: #6c7884;
    }
    .komnete-modern .table {
        width: 100%;
        margin-bottom: 0;
        background: #fff;
        color: #26313d;
        font-size: 13px;
    }
    .komnete-modern .table > thead > tr > th {
        border-bottom: 1px solid #dfe6ec;
        background: #f8fafb;
        color: #526170;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
    }
    .komnete-modern .table > tbody > tr > td,
    .komnete-modern .table > thead > tr > th {
        padding: 9px 10px;
        vertical-align: middle;
        border-top: 1px solid #edf1f4;
    }
    .komnete-modern input,
    .komnete-modern select,
    .komnete-modern textarea,
    .komnete-modern .form-control,
    .komnete-modern .htext-add,
    .komnete-modern .vib {
        max-width: 100%;
        border: 1px solid #d5dde4 !important;
        border-radius: 6px !important;
        background: #fff !important;
        color: #26313d;
        box-shadow: none !important;
    }
    .komnete-modern input:focus,
    .komnete-modern select:focus,
    .komnete-modern textarea:focus,
    .komnete-modern .form-control:focus {
        border-color: #6aa7d6 !important;
        box-shadow: 0 0 0 3px rgba(106, 167, 214, 0.16) !important;
        outline: 0;
    }
    .komnete-modern .btn,
    .komnete-modern .button,
    .komnete-modern button,
    .komnete-modern input[type="submit"] {
        border-radius: 6px !important;
        font-weight: 700;
    }
    .komnete-modern .btn-success,
    .komnete-modern input.btn-success {
        border-color: #2f7fb8 !important;
        background: #2f7fb8 !important;
        background-image: none !important;
        color: #fff !important;
        text-shadow: none !important;
    }
    .komnete-modern .btn-success:hover,
    .komnete-modern input.btn-success:hover {
        border-color: #276b9c !important;
        background: #276b9c !important;
        color: #fff !important;
    }
    .komnete-modern a {
        color: #2f7fb8;
        cursor: pointer;
    }
    .komnete-modern a:hover,
    .komnete-modern a:focus {
        color: #276b9c;
    }
    .komnete-modern .alert {
        border-radius: 6px;
    }
    .komnete-modern .cke {
        border: 1px solid #dfe6ec !important;
        border-radius: 8px !important;
        overflow: hidden;
        box-shadow: none;
    }
    .komnete-modern .tab-content {
        min-width: 760px;
    }
    .komnete-modern hr {
        margin: 11px 0;
        border-top-color: #edf1f4;
    }
    @media (max-width: 920px) {
        body.komnete-modern {
            padding: 10px;
        }
        .komnete-page {
            display: block;
            padding: 0 4px 20px !important;
        }
        .komnete-page > .col-md-12,
        .komnete-page > .col-md-9,
        .komnete-page > .col-md-6,
        .komnete-page > .col-md-3 {
            float: none !important;
            width: 100% !important;
            margin-bottom: 14px;
            padding-right: 0;
            padding-left: 0;
        }
        .komnete-page > .col-md-12[style*="margin-top: 10px"] {
            margin-top: 0 !important;
            border-top: 1px solid #dfe6ec;
            border-radius: 8px;
        }
        .komnete-page > .col-md-12[style*="overflow"] {
            margin-bottom: 12px;
            border-bottom: 1px solid #dfe6ec;
            border-radius: 8px;
        }
        .komnete-topline,
        .komnete-titlebar {
            display: block;
            padding: 12px !important;
        }
        .komnete-titlebar select#status {
            width: 100%;
            margin-top: 8px;
        }
        .komnete-status-area {
            justify-content: flex-start;
            min-width: 0;
        }
        .komnete-status-field {
            width: 100%;
            align-items: flex-start;
            flex-direction: column;
        }
	        .komnete-status-toggle {
	            width: 100%;
	        }
	        .komnete-invoice-details {
	            margin-top: 0 !important;
	            padding: 11px;
	        }
	        .komnete-invoice-details-head {
	            align-items: flex-start;
	            flex-direction: column;
	        }
	        .komnete-modern .table {
	            display: block;
	            overflow-x: auto;
            white-space: nowrap;
        }
        .komnete-modern div[style*="float: left"] {
            float: none !important;
            width: 100% !important;
        }
        .komnete-page > .col-md-6 .form-group > .control-label,
        .komnete-page > .col-md-6 .form-group > .col-sm-9 {
            flex-basis: 100%;
        }
    }
</style>
<link rel="stylesheet" href="css/invoice-detail.css?v=9">
</head>
<body class="komnete-modern">

<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.11.0/jquery.min.js"></script>
<!------------------- Маска заполнения текстового поля --------------------------->
<script src="js/jquery.maskedinput.min.js"></script>
<script src="js/is.mobile.js"></script>
<script>
    (function( $ ){
        //// ---> Проверка на существование элемента на странице
        jQuery.fn.exists = function() {
            return jQuery(this).length;
        }
        //	Phone Mask
        $(function() {

            if(!is_mobile()){
                for (var i = 0; i < 99999; i++) {
                    if($('#user_phone' + i).exists()){
                        $('#user_phone' + i).each(function(){
                            $(this).mask("9(999) 999-99-99");
                        });
                        $('#user_phone' + i)
                            .addClass('rfield')
                            .removeAttr('required')
                            .removeAttr('pattern')
                            .removeAttr('title')
                            .attr({'placeholder':'_(___) ___ __ __'});
                    }  if($('#guser_phone' + i).exists()){
                        $('#guser_phone' + i).each(function(){
                            $(this).mask("9(9999) 99-99-99");
                        });
                        $('#guser_phone' + i)
                            .addClass('rfield')
                            .removeAttr('required')
                            .removeAttr('pattern')
                            .removeAttr('title')
                            .attr({'placeholder':'_(____) __ __ __'});
                    }
                }
            }
        });
    })( jQuery );
</script>
<!------------------- Маска заполнения текстового поля --------------------------->
<?php include_once 'voovi_spinner.php'; ?>
<div class="row komnete-page" style="
    background: #f7f7f7;
">

    <div class="komnete-topline" style="margin-bottom: 3px;height: 35px;font-size: 19px;background: #26BB84;white-space: nowrap;overflow: hidden;color: #fff;">
        <?php if (!empty($klient['id'])) { ?>
            <a class="komnete-client-link" href="/kartklient.php?id=<?php echo (int)$klient['id']; ?>" target="_top">← Карточка клиента</a>
        <?php } ?>
        <div> <?php
            $string = $klient['naim'];
            //$string = strip_tags($string);
            //$string = substr($string, 0, 100);
            //$string = rtrim($string, "!,.-");
            //$string = substr($string, 0, strrpos($string, ' '));
            //echo $string."… ";
            echo $string;
            ?>
        </div>
    </div>

    <div class="komnete-titlebar" style="margin-bottom: 15px;height: 55px;font-size: 21px;background: #26BB84;padding: 8px;color: #fff;">
        <div class="komnete-invoice-meta">
            <span class="komnete-meta-item"><b id="kontur-header-label">Счёт поставщика</b><span id="kontur-header-reference"><?php
                $konturHeaderNumber = !empty($schet['nomerschetks']) ? $schet['nomerschetks'] : '—';
                $konturHeaderUrl = isset($pavoir['url']) ? trim($pavoir['url']) : '';
                $konturHeaderScheme = strtolower((string)parse_url($konturHeaderUrl, PHP_URL_SCHEME));
                if (!empty($schet['nomerschetks']) && filter_var($konturHeaderUrl, FILTER_VALIDATE_URL)
                    && in_array($konturHeaderScheme, array('http', 'https'), true)) {
                    echo '<a href="'.htmlspecialchars($konturHeaderUrl, ENT_QUOTES, 'UTF-8').'" target="_blank" rel="noopener noreferrer">'.htmlspecialchars($konturHeaderNumber, ENT_QUOTES, 'UTF-8').'</a>';
                } else {
                    echo htmlspecialchars($konturHeaderNumber, ENT_QUOTES, 'UTF-8');
                }
            ?></span></span>
            <span class="komnete-meta-item"><b>Счет</b><span><?php
                if($schet['oferta'] == 1){
                    echo '-ОФЕРТА ';
                }
                $schetNs = trim((string)$schet['ns']);
                $invoiceNumber = '';
                if ($schet['nomerschet'] !== 'В КС') {
                    if ($schetNs !== '' && $schetNs !== '0') $invoiceNumber = 'S_'.$schetNs;
                } elseif (!empty($schet['nomerschetks'])) {
                    $prefix = array('№', ' ', 'С', 'ч', 'е', 'т');
                    $invoiceNumber = 'K_'.str_replace($prefix, '', $schet['nomerschetks']);
                }
                if ($invoiceNumber === '') {
                    echo '&mdash;';
                } elseif ($schetNs !== '' && $schetNs !== '0') {
                    $editInvoiceUrl = invoice_tariff_edit_url($schetNs);
                    echo '<a href="'.komnete_h($editInvoiceUrl).'" target="_blank" rel="noopener noreferrer"'
                        .' title="Редактировать тарифы счёта">'.komnete_h($invoiceNumber).'</a>';
                } else {
                    echo komnete_h($invoiceNumber);
                }
            ?></span></span>
            <span class="komnete-meta-item"><b>ИНН</b><span><?php echo $schet['inn']; ?></span></span>
            <?php if ($previousInvoiceNumber !== '' && $previousInvoiceNumber !== '0') { ?>
                <span class="komnete-meta-item"><b>Предыдущий счёт</b>
                    <?php if ($previousInvoiceUrl !== '') { ?>
                        <a href="<?php echo komnete_h($previousInvoiceUrl); ?>"><?php echo komnete_h($previousInvoiceNumber); ?></a>
                    <?php } else { echo komnete_h($previousInvoiceNumber); } ?>
                </span>
            <?php } ?>
        </div>
        <div class="komnete-status-area">
            <div class="komnete-status-field">
                <label class="komnete-status-label" for="status">Статус работы</label>
                <?php
                $result4 = "SELECT * from schet_status WHERE schet='$_GET[rand]' ORDER BY id DESC ";
                $results = mysql_query($result4);
                $persons = mysql_fetch_array($results);
                $lis = "SELECT * FROM status WHERE id ='".$persons['status']."' ";
                $resultlis = mysql_query($lis);
                $personlis = mysql_fetch_array($resultlis);

                $currentStatusName = !empty($personlis['name']) ? $personlis['name'] : 'Не задан';
                echo '<select id="status" name="status" onchange="staTus(this.value)">';
                echo '<option value="0">'.$currentStatusName.'</option>';
                $query3 = mysql_query("SELECT * from status WHERE inv = '0' AND del = '0' AND uslugi = '$savoir1[parent]' ORDER BY id ASC");
                while($row3 = mysql_fetch_array($query3)) {
                    echo '<option value="'.$row3['id'].'" data-savoir-status-id="'.$row3['id'].'">';
                    echo $row3['name'];
                    echo '</option>';
                }
                echo '</select>';
                ?>
                <button type="button" class="komnete-status-toggle" aria-expanded="false">Показать историю</button>
            </div>
            <div id="komnete-status-history" class="komnete-status-history is-collapsed">
                <?php
                $statusHistoryFound = false;
                $wequery = mysql_query("SELECT * FROM schet_status WHERE schet ='".$_GET['rand']."' ORDER BY id DESC");
                while($rowzw = mysql_fetch_array($wequery)) {
                    $statusHistoryFound = true;
                    $zktolgenerac = "SELECT * FROM users WHERE users_id =".$rowzw['kto'];
                    $zktorgenerac = mysql_query($zktolgenerac);
                    $zktopgenerac = mysql_fetch_array($zktorgenerac);
                    $zkto = $zktopgenerac['f_name'];
                    $status = $rowzw['status'];
                    $lis = "SELECT * FROM status WHERE id ='".$status."' ";
                    $resultlis = mysql_query($lis);
                    $statusRow = mysql_fetch_array($resultlis);
                    echo '<div class="komnete-status-item"><span class="komnete-status-meta">'.$rowzw['data'].' / '.mb_substr($zkto,0,1,'UTF-8').'. '.$zktopgenerac['l_name'].'</span>'.htmlspecialchars($statusRow['name'], ENT_QUOTES, 'UTF-8').'</div>';
                }
                if(!$statusHistoryFound){
                    echo '<p class="komnete-status-empty">Истории изменений пока нет.</p>';
                }
                ?>
            </div>
        </div>
        <div id ="call_incomings"style="display: none;float: left;">
            <div id="allctscrool" style="padding-left: 40px;display: block;margin-left: 10px;background: white;height: 40px;margin-bottom: 1px;margin-top: 1px;width: 700px;" >
                <div style="width: 40%;float:left;color: black;">
                    <label id="inn_call" style="font-size: 11px;"></label>
                    <label id="naim_call" style="font-size: 11px;width: 100%;position: relative;bottom: 10px;"></label>
                </div>
                <input style="width: 35%;float: left;font-size: 16pt;height: 40px;" class="form-control" id="numberscrool"type="text" readonly>
                <button type="button" class="down_oncess" id="down_oncess" style="height: 40px !important;"><label class="down_once_repit" title="Перевод вызова"><</label></button>
                <button type="button" style="width: 50px; height: 40px; float: left;background: red;border: 1px solid #d3d3d3;color: black;" id="mute_voice"  class="glyphicon glyphicon-volume-off" ></button>
                <button type="button" style="width: 50px; height: 40px; color: white;background: #fb0000;border: 1px solid #d3d3d3" id="hangupall"  class="glyphicon glyphicon-phone-alt"></button>
            </div>
            <div id="replay" style="margin-left: 429px;background: white;position: absolute;width: 20%;border: 1px solid rgb(211, 211, 211);box-shadow: rgba(0, 0, 0, 0.5) 0px 0px 10px;display: none;z-index: 9999;">
                <select class="form-control" id="number_sot" style="height: 40px;">
                    <option>Выберите контакт</option>
                    <?php $rgrafi= mysql_query("SELECT * from users where iptel!='' ");
                    while($resgrafi  = mysql_fetch_assoc($rgrafi ))  : ?>
                        <option><?echo $resgrafi["iptel"];?> <?echo $resgrafi['f_name'].' '.mb_substr($resgrafi['l_name'],0,1,'UTF-8'),'. '.mb_substr($resgrafi['o_name'],0,1,'UTF-8').'.';?></option>
                    <? endwhile;?>
                </select>
                <input style="width: 90%;float: left;font-size: 16pt;height: 42px;border-right: none;" class="replaynumber form-control" type="text" id="replaynumber" >
                <button type="button" class="replay_once" id="replay_once" value="R">R</button>
                <div id="allctheader">
                    <form class="placi" id="kewi" style="    color: black;">
                        <div class="keybord_linei">
                            <button type="button" class="keyi">7</button>
                            <button type="button"  class="keyi">8</button>
                            <button type="button"  class="keyi">9</button>
                        </div>
                        <div class="keybord_linei">
                            <button type="button"  class="keyi">4</button>
                            <button type="button"  class="keyi">5</button>
                            <button type="button"  class="keyi">6</button>
                        </div>
                        <div class="keybord_linei">
                            <button type="button"  class="keyi">1</button>
                            <button  type="button" class="keyi">2</button>
                            <button type="button"  class="keyi">3</button>
                        </div>
                        <div class="keybord_linei">
                            <button type="button"  class="keyi">0</button>
                            <button type="button"  class="cleari">C</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <script>
            function staTus(str) {
                if (str=="0") {
                    $.ajax({
                        type: "GET",
                        url: "getstatusschet.php",
                        data: "status="+str+"&schet=<?php echo $_GET['rand']; ?>&kto=<?php echo $userdata['users_id']; ?>",
                        success: function(msg){
                            $("#statusinfo").html(msg);
                        }});
                } else {
                    $.ajax({
                        type: "GET",
                        url: "getstatusschet.php",
                        data: "status="+str+"&schet=<?php echo $_GET['rand']; ?>&kto=<?php echo $userdata['users_id']; ?>",
                        success: function(msg){
                            $("#statusinfo").html(msg);
                        }});
                }
            }
	            $(function(){
	                var hiddenStatusStorageKeys = [
	                    <?php echo json_encode('savoirBottomTilesHidden:' . (string)$userdata['users_id'] . ':' . (string)$savoir1['parent']); ?>,
	                    <?php echo json_encode('savoirBottomTilesHidden:' . (string)$userdata['users_id'] . ':' . (string)$userdata['inogrn']); ?>,
	                    'savoirBottomTilesHidden'
	                ].filter(function(storageKey, index, keys) {
	                    return storageKey && keys.indexOf(storageKey) === index;
	                });

	                function readHiddenStatusTiles(storageKey) {
	                    try {
	                        var value = window.localStorage.getItem(storageKey);
	                        var items = value ? JSON.parse(value) : [];
	                        return Array.isArray(items) ? items : [];
	                    } catch (e) {
	                        return [];
	                    }
	                }

	                function hideStoredStatusOptions() {
	                    var hidden = [];

	                    hiddenStatusStorageKeys.forEach(function(storageKey) {
	                        hidden = hidden.concat(readHiddenStatusTiles(storageKey));
	                    });

	                    if (!hidden.length) {
	                        return;
	                    }

	                    $("#status option[data-savoir-status-id]").each(function(){
	                        var statusId = $(this).attr("data-savoir-status-id");
	                        var tileId = "/toha.php?status=" + statusId;
	                        var isHidden = hidden.some(function(hiddenTileId) {
	                            return hiddenTileId === tileId || hiddenTileId.indexOf(tileId + "#") === 0;
	                        });

	                        if (isHidden) {
	                            $(this).remove();
	                        }
	                    });
	                }

	                hideStoredStatusOptions();

	                $(".komnete-status-toggle").off("click.komneteStatus").on("click.komneteStatus", function(){
	                    var history = $("#komnete-status-history");
                    var willOpen = history.hasClass("is-collapsed");
                    history.toggleClass("is-collapsed", !willOpen);
                    $(this)
                        .attr("aria-expanded", willOpen ? "true" : "false")
                        .text(willOpen ? "Скрыть историю" : "Показать историю");
                });
            });
        </script>

        <!-- ---------------------------------------------------------- -->
    </div>
    <div id="allmadal" class="allca"></div>
    <div id="allc" class="allc">
    </div>
    <div id="allmadalc" class="allca"></div>
    <div id="allct" class="allc" style="width: 20%;left: 35%;height: auto;padding: 30px;display: none;">
        <div id="allctscrool" style="display: none;" >
            <div style=" width: 50%; float: left; ">
                <label id="inn_call" style="font-size: 12pt;"></label>
                <label id="naim_call" style="font-size: 12pt;"></label>
            </div>
            <input style="width: 40%;float: left;font-size: 16pt;height: 42px;" class="form-control" id="numberscrool"type="text" readonly>
            <button type="button" style="width: 10%; height: 40px; color: white;background: #fb0000;" id="hangupall"  class="glyphicon glyphicon-phone-alt"></button>
        </div>
        <div>
            <form class="plac "id="kew">
                <div>
                    <input class=" display form-control" type="text"/>
                    <button type="button" class="clear_once">&lt;</button>
                </div>

                <div class="keybord_line">
                    <button type="button" class="key">7</button>
                    <button type="button"  class="key">8</button>
                    <button type="button"  class="key">9</button>
                </div>
                <div class="keybord_line">
                    <button type="button"  class="key">4</button>
                    <button type="button"  class="key">5</button>
                    <button type="button"  class="key">6</button>
                </div>
                <div class="keybord_line">
                    <button type="button"  class="key">1</button>
                    <button  type="button" class="key">2</button>
                    <button type="button"  class="key">3</button>
                </div>
                <div class="keybord_line">
                    <button type="button" style="width: 20%; color: white;background: #fb0000;" id="hangup" class="glyphicon glyphicon-phone-alt"></button>
                    <button type="button"  class="key">0</button>
                    <button type="button"  class="clear">C</button>
                    <button type="button" style="width: 20%; background: #5cb85c;color: white;border-radius: 3px;"id="callphone" class="glyphicon glyphicon-earphone"></button>
                </div>
            </form>
        </div>
    </div>
<!--    <div class="alert alert-warning" role="alert" style="-->
<!--    margin: 0 10px;-->
<!--    margin-bottom: 12px;-->
<!--">-->
<!--        --><?php
//        if(empty($schet['lico'])){
//            echo '<strong><span class="glyphicon glyphicon-info-sign" aria-hidden="true"></span></strong> Выберите контактное лицо<br>';
//        }
//        if(empty($schet['vladelec'])){
//            echo '<strong><span class="glyphicon glyphicon-info-sign" aria-hidden="true"></span></strong> Выберите владельца сертификата<br>';
//        }
//        if(empty($schet['fadress'])){
//            echo '<strong><span class="glyphicon glyphicon-info-sign" aria-hidden="true"></span></strong> Заполните фактический адрес<br>';
//        }
//        if(empty($peissetkomment['komment'])){
//            echo '<span class="glyphicon glyphicon-play-circle" aria-hidden="true"></span> Заполните коментарии<br>';
//        }
//        ?>
<!--    </div>-->


    <?php if (!empty($schet['rand']) && (string)$pavoir['cher'] !== '1') { ?>
    <?php
    $konturLookup = $konturCard || (trim((string)$pavoir['nomerschetks']) !== '' && (string)$pavoir['nomerschetks'] !== '0');
    ?>
    <?php if ($konturLookup) { ?>
    <details id="kontur-invoice-card" class="kontur-card" data-rand="<?php echo htmlspecialchars($schet['rand'], ENT_QUOTES, 'UTF-8'); ?>" hidden data-lookup="1" data-csrf="<?php echo htmlspecialchars($konturDocumentsCsrf, ENT_QUOTES, 'UTF-8'); ?>">
        <summary class="kontur-card-summary"><span class="kontur-card-label">Состав счёта Контура</span><span class="kontur-card-status"></span></summary>
        <div class="kontur-card-content" aria-live="polite"></div>
    </details>
    <script src="js/kontur-form-core.js?v=15" defer></script>
    <script src="js/kontur-documents.js?v=5" defer></script>
    <script src="js/kontur-card.js?v=14" defer></script>
    <?php } ?>
    <div id="kontur-invoice-add" class="kontur-card">
        <a class="btn btn-success" href="kontur_invoice.php?rand=<?php echo rawurlencode($schet['rand']); ?>" target="_blank" rel="noopener">Добавить счёт Контура</a>
        <span style="margin-left: 12px; color: #58756b;"></span>
    </div>
    <?php } ?>
    <?php include 'docpage.php'; ?>

    <?php if ($komneteHasMarking) { ?>
    <div class="col-md-12 komnete-marking-strip">
        <div id="konttakt" style="
            background: #1590d2;
            padding: 2px 10px;
            color: #fff;
            font-size: 18px;
            border: 1px solid #1590d2;
        ">Только для маркировки</div>
        <div class="komnete-marking-panel komnete-marking-panel-wide" style="padding: 5px;border: 1px solid #ccc;background: #fff; font-size: 14px;">
            <div class="komnete-marking-row">
                <label for="kol_opis"><b>Количество строк в описе:</b></label>
                <input id="kol_opis" type="text" name="kol_opis" value="<?php echo htmlspecialchars($schet['kol_opis'], ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="komnete-marking-row">
                <label for="sos_opis<?php echo $_GET['rand']; ?>"><b>Кто составил опись:</b></label>
                <select id="sos_opis<?php echo $_GET['rand']; ?>" class="htext-add">
                    <option style="font-size: 14px;" value="<?php echo htmlspecialchars($schet['sos_opis'], ENT_QUOTES, 'UTF-8'); ?>" selected><?php echo htmlspecialchars($ktoi, ENT_QUOTES, 'UTF-8'); ?></option>
                    <option style="font-size: 14px;" value="4113">Коневец Татьяна</option>
                </select>
            </div>
        </div>
    </div>

    <?php } ?>

    <div class="col-md-12">
        <div class="col-md-12" style="
    border: 2px solid #8BC08B;
    margin: 7px 0;
">
        </div>
    </div>
    <div class="col-md-3 komnete-sidebar">
        <div class="komnete-sidebar-contact">
            <div class="komnete-sidebar-contact-title">Контактное лицо:</div>
            <div class="komnete-sidebar-contact-body">
                <?php include 'addkontakt.php'; ?>
            </div>
        </div>
        <div class="komnete-legacy-pointer" style="
  -moz-transform: rotate(45deg);/* Firefox */
  -o-transform: rotate(45deg);/* Opera */
  -webkit-transform: rotate(45deg);/* Safari y Chrome */
  filter: progid:DXImageTransform.Microsoft.Matrix(sizingMethod='auto expand', M11=0.7071067811865476, M12=-0.7071067811865475, M21=0.7071067811865475, M22=0.7071067811865476);/* IE */
  background: #1590d2;
  width: 10px;
  height: 10px;
  position: absolute;
  right: 0;
  margin: 11px 0;
  "></div>
        <?php
        echo '<td>';
        $result = mysql_query("SELECT count(*) FROM schetizbran WHERE kto = '".$userdata['users_id']."' AND schet =".$_GET['rand']);
        $class = mysql_result($result, 0);
        if($class == 0){
            echo '<a style="font-size: 14px;" title="В избранные" href="./schetizbran.php?tip=1&id='.$_GET['rand'].'">Добавить счет в избранное <span class="glyphicon glyphicon-star"></span></a>';
        }else{
            echo '<a style="font-size: 14px;" title="Из избранные" href="./schetizbran.php?tip=2&users='.$userdata['users_id'].'&id='.$_GET['rand'].'">Убрать счет из избранных <span class="glyphicon glyphicon-star-empty" aria-hidden="true"></span></a>';
        }
        echo '</td>';
        ?>
        <br>

        <p style="font-size: 14px;"><b>Счет выставил:</b>
            <?php
            $ktolgenerac = "SELECT * FROM users WHERE users_id =".$schet['kto'];
            $ktorgenerac = mysql_query($ktolgenerac);
            $ktopgenerac = mysql_fetch_array($ktorgenerac);
            $kto = $ktopgenerac['f_name'];
            echo mb_substr($kto,0,1,'UTF-8'),'. ';
            echo $ktopgenerac['l_name'];
            if (isset($userdata['adm']) && (string)$userdata['adm'] === '1') {
                echo ' <button type="button" class="komnete-manager-edit" data-toggle="modal" data-target="#invoice-manager-modal" title="Сменить менеджера" aria-label="Сменить менеджера"><span class="glyphicon glyphicon-pencil" aria-hidden="true"></span></button>';
            }
            ?>
        </p>
        <?php
        $currentAgentId = intval($schet['agent']);
        $kto = '';
        if($currentAgentId > 0){
            $ktolgenerac = "SELECT * FROM agent WHERE id =".$currentAgentId;
            $ktorgenerac = mysql_query($ktolgenerac);
            $ktopgenerac = mysql_fetch_array($ktorgenerac);
            $kto = isset($ktopgenerac['name']) ? $ktopgenerac['name'] : '';
        }
        ?>
        <p style="font-size: 14px;"><b>Агент:</b>
            <select id="agentich" class=" htext-add">
                <option value="" <?php if($currentAgentId === 0){ echo 'selected'; } ?>></option>
                <?$r=mysql_query("SELECT * from agent ");
                while($res = mysql_fetch_assoc($r)) :?>
                    <option value="<?php echo $res['id'];?>" <?php if(intval($res['id']) === $currentAgentId){ echo 'selected'; } ?>><?php echo htmlspecialchars($res['name']);?></option>
                <?php endwhile; ?>
            </select>

            <script>
                $('#agentich').change(function () {
                    var agentich = document.getElementById("agentich").value;
                    $.ajax({
                        type: "GET",
                        url: "pusya.php",
                        data: "tel="+document.getElementById("agentich").value+"&tip=agentich&rand=<?php echo $_GET['rand']; ?>",
                        success: function(msg){
                        }
                    });
                });
            </script>
        </p>
        <p style="font-size: 14px;"><b>Тел. ЛК:</b>
            <input id="tellich" type="text" class=" htext-add" value="<?php echo $schet['tell'];?>">

            <script>
                $('#tellich').keyup(function () {
                    $.ajax({
                        type: "GET",
                        url: "pusya.php",
                        data: "tel="+document.getElementById("tellich").value+"&tip=tellich&rand=<?php echo $_GET['rand']; ?>",
                        success: function(msg){
                        }
                    });
                });
            </script>
        </p>

        <?php
        require_once __DIR__.'/invoice_renewal.php';
        $renewalGenerationQuery=mysql_query("SELECT 1 FROM schet WHERE rand='".$komneteRandSql."' AND del='0' AND gen='1' AND kvo>0 LIMIT 1");
        $renewalType=voovi_invoice_renewal_type($schet,$renewalGenerationQuery && mysql_fetch_row($renewalGenerationQuery));
        ?>
        <fieldset class="komnete-renewal-group">
            <legend>Продление</legend>
        <p style="font-size: 14px;"><b>	Тип продления:</b>
            <select id="tipprod" class=" htext-add">
                <option value="">Не выбран</option>
                <option <?php
                if($renewalType == "Сертификат"){
                    echo "selected";
                }?> >Сертификат</option>
                <option <?php
                if($renewalType == "Поставка"){
                    echo "selected";
                }?> >Поставка</option>
                <option <?php
                if($renewalType == "Сер/Пос"){
                    echo "selected";
                }?> >Сер/Пос</option>
                <option <?php
                if($renewalType == "Нет"){
                    echo "selected";
                }?> >Нет</option>
            </select>
        </p>
        <p id="dataprods" style="font-size: 14px;"<?php
            if (!in_array($renewalType, array('Сертификат','Сер/Пос'), true)) echo ' hidden';
        ?>><label for="dataproda">Дата сертификата:</label>
            <span class="komnete-renewal-date">
                <input id="dataproda" type="text" class="htext-add" inputmode="numeric" placeholder="ДД.ММ.ГГГГ" autocomplete="off">
                <input id="dataproda-calendar" type="date" class="sr-only" tabindex="-1" aria-label="Календарь сертификата"
                    min="1000-01-01" max="9999-12-31"
                    value="<?php echo htmlspecialchars($schet['dataprod'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="button" class="btn btn-default btn-xs" data-renewal-calendar
                    aria-label="Выбрать дату сертификата в календаре"><span class="glyphicon glyphicon-calendar" aria-hidden="true"></span></button>
            </span>

        </p>
        <p id="dataprodp" style="font-size: 14px;"<?php
            if (!in_array($renewalType, array('Поставка','Сер/Пос'), true)) echo ' hidden';
        ?>><label for="datasert">Дата поставки:</label>
            <span class="komnete-renewal-date">
                <input id="datasert" type="text" class="htext-add" inputmode="numeric" placeholder="ДД.ММ.ГГГГ" autocomplete="off">
                <input id="datasert-calendar" type="date" class="sr-only" tabindex="-1" aria-label="Календарь поставки"
                    min="1000-01-01" max="9999-12-31"
                    value="<?php echo htmlspecialchars($schet['datasert'], ENT_QUOTES, 'UTF-8'); ?>">
                <button type="button" class="btn btn-default btn-xs" data-renewal-calendar
                    aria-label="Выбрать дату поставки в календаре"><span class="glyphicon glyphicon-calendar" aria-hidden="true"></span></button>
            </span>

        </p>
        <p id="komneteRenewalError" role="alert" hidden>Не удалось сохранить продление. Попробуйте ещё раз.</p>
        </fieldset>
        <script>
            (function ($) {
                var type = document.getElementById('tipprod');
                var certificateDate = document.getElementById('dataproda');
                var deliveryDate = document.getElementById('datasert');
                var error = document.getElementById('komneteRenewalError');
                var $controls = $(type).add('.komnete-renewal-date :input');
                var savedType = type.value;
                var requests = $.Deferred().resolve().promise();

                function updateFields() {
                    document.getElementById('dataprods').hidden = type.value !== 'Сертификат' && type.value !== 'Сер/Пос';
                    document.getElementById('dataprodp').hidden = type.value !== 'Поставка' && type.value !== 'Сер/Пос';
                }

                var invoiceRand = <?php echo json_encode(isset($_GET['rand']) ? (string)$_GET['rand'] : '', JSON_HEX_TAG); ?>;

                function saveRenewal(data) {
                    function send() { return sendRenewal(data); }
                    requests = requests.then(send, send);
                    return requests;
                }

                function sendRenewal(data) {
                    data.rand = invoiceRand;
                    error.hidden = true;
                    var result = $.Deferred();
                    fetch('pusya.php?' + new URLSearchParams(data).toString(), {
                        credentials: 'same-origin', cache: 'no-store', keepalive: true
                    }).then(function (response) {
                        if (!response.ok || response.redirected) throw new Error('Не удалось сохранить продление');
                        result.resolve();
                    }).catch(function () {
                        error.hidden = false;
                        result.reject();
                    });
                    return result.promise();
                }

                function parseRenewalDate(value) {
                    var text = value.trim();
                    if (!text) return '';
                    var date = /^(\d{2})(\.?)(\d{2})\2([1-9]\d{3})$/.exec(text);
                    if (!date) return null;
                    var iso = date[4] + '-' + date[3] + '-' + date[1];
                    var parsed = new Date(iso);
                    return !isNaN(parsed.getTime()) && parsed.toISOString().slice(0, 10) === iso ? iso : null;
                }

                function displayRenewalDate(iso) {
                    return iso ? iso.split('-').reverse().join('.') : '';
                }

                function formatRenewalInput(input, event) {
                    var inputType = event.inputType || '';
                    if (event.isComposing || inputType === 'insertFromPaste' || !/^[0-9.]*$/.test(input.value)) return;
                    var text = input.value;
                    var digits = text.replace(/\./g, '');
                    if (digits.length > 8) return;
                    var groups = [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4)];
                    var formatted = groups.filter(Boolean).join('.');
                    var deleting = inputType.indexOf('delete') === 0;
                    var atEnd = input.selectionStart === text.length;
                    if (atEnd && !deleting && (digits.length === 2 || digits.length === 4)) formatted += '.';
                    if (formatted === text) return;

                    var digitsBeforeCursor = text.slice(0, input.selectionStart).replace(/\./g, '').length;
                    var cursor = 0;
                    while (digitsBeforeCursor > 0) {
                        if (formatted[cursor] !== '.') digitsBeforeCursor--;
                        cursor++;
                    }
                    if (atEnd) cursor = formatted.length;
                    input.value = formatted;
                    input.setSelectionRange(cursor, cursor);
                }

                function bindDate(input, field) {
                    var picker = document.getElementById(input.id + '-calendar');
                    var openPicker = input.parentNode.querySelector('[data-renewal-calendar]');
                    var saved = picker.value;
                    input.value = displayRenewalDate(saved);
                    var scheduled = null;
                    var pending = [];
                    var nextVersion = 0;
                    var savedVersion = 0;
                    var sentOnExit = null;

                    function save(closing) {
                        var value = parseRenewalDate(input.value);
                        if (value === null) {
                            input.setAttribute('aria-invalid', 'true');
                            return;
                        }
                        input.removeAttribute('aria-invalid');
                        input.value = displayRenewalDate(value);
                        if (closing && sentOnExit === value) return;
                        if (scheduled && scheduled.value === value && !closing) return;
                        if (pending.length ? pending[pending.length - 1].value === value : value === saved) {
                            scheduled = null;
                            return;
                        }

                        var edit = {value: value, version: ++nextVersion};
                        scheduled = edit;
                        function send() {
                            if (scheduled !== edit) return;
                            scheduled = null;
                            var expected = [saved].concat(pending.map(function (item) { return item.value; }));
                            pending.push(edit);
                            return sendRenewal({tip: field, tel: value, renewal_type: type.value,
                                renewal_expected: JSON.stringify(expected)})
                                .done(function () {
                                    if (edit.version > savedVersion) {
                                        savedVersion = edit.version;
                                        saved = value;
                                    }
                                }).always(function () {
                                    pending = pending.filter(function (item) { return item !== edit; });
                                });
                        }
                        if (closing) {
                            sentOnExit = value;
                            send();
                        } else requests = requests.then(send, send);
                    }

                    $(input).on('blur', function () { save(false); }).on('input', function (event) {
                        formatRenewalInput(input, event.originalEvent || event);
                        sentOnExit = null;
                        input.removeAttribute('aria-invalid');
                    }).on('keydown', function (event) {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            input.blur();
                        }
                    });

                    $(openPicker).on('click', function () {
                        var value = parseRenewalDate(input.value);
                        picker.value = value === null ? saved : value;
                        if (typeof picker.showPicker === 'function') {
                            try {
                                picker.showPicker();
                                return;
                            } catch (error) {}
                        }
                        picker.classList.remove('sr-only');
                        picker.removeAttribute('tabindex');
                        picker.focus();
                    });
                    $(picker).on('change', function () {
                        if (!picker.validity.valid) return;
                        input.value = displayRenewalDate(picker.value);
                        sentOnExit = null;
                        save(false);
                    });

                    return {
                        flush: function () { save(true); },
                        resetExit: function () { sentOnExit = null; },
                        clear: function () {
                            input.value = '';
                            input.removeAttribute('aria-invalid');
                            saved = '';
                            sentOnExit = null;
                            scheduled = null;
                        }
                    };
                }

                var certificate = bindDate(certificateDate, 'dataprod');
                var delivery = bindDate(deliveryDate, 'datasert');

                function flushDates() {
                    certificate.flush();
                    delivery.flush();
                }
                document.addEventListener('visibilitychange', function () {
                    if (document.visibilityState === 'hidden') flushDates();
                    else {
                        certificate.resetExit();
                        delivery.resetExit();
                    }
                });
                window.addEventListener('pagehide', flushDates);
                window.addEventListener('voovi:invoice-closing', flushDates);

                $(type).on('change', function () {
                    var value = type.value;
                    $controls.prop('disabled', true);
                    saveRenewal({tip: 'tipprod', tel: value}).done(function () {
                        savedType = value;
                        if (value === '') {
                            certificate.clear();
                            delivery.clear();
                        }
                        updateFields();
                    }).fail(function () {
                        type.value = savedType;
                        updateFields();
                    }).always(function () { $controls.prop('disabled', false); });
                });
                updateFields();
            }(jQuery));
        </script>
        <?php
        if (in_array($savoir1['parent'], ['24'])) {
        // Этот код выполнится, если значение найдено в массиве
        $strDocsElements = '
        <div class="komnete-docs-block">
        <div class="komnete-doc-row">
            <label id="textTN" class="komnete-doc-control">
                <span class="komnete-doc-label">ТН</span>
                   <select id="successTN" onchange="TNUpdateSelect()">
                        <option value="не подписана" selected>--Не подписана--</option>
                        <option value="в диадоке">В диадоке</option>
                        <option value="оригинал">Оригинал</option>
                    </select>
            </label>
            <p id="textToChangeTN" class="komnete-doc-state"></p>
        </div>
        <div class="komnete-doc-row">
            <label id="textTNDate" class="komnete-doc-control">
                    <span class="komnete-doc-label">Дата ТН</span>
                    <input type="date" id="dateTN" onchange="TNDateUpdateDate()" name="date"/>
            </label>
            <p id="textToChangeTNDate" class="komnete-doc-state"></p>
        </div>
        <div class="komnete-doc-row">
            <label id="textDogovor" class="komnete-doc-control">
                <span class="komnete-doc-label">Договор</span>
                   <select id="successTDogovor" onchange="DogovorUpdateSelect()">
                        <option value="не подписан" selected>--Не подписан--</option>
                        <option value="в диадоке">В диадоке</option>
                        <option value="оригинал">Оригинал</option>
                    </select>
            </label>
            <p id="textToChangeDogovor" class="komnete-doc-state"></p>
        </div>
        </div>
        ';
        } else {
        $strDocsElements = '
        <div class="komnete-docs-block">
        <div class="komnete-doc-row">
            <label id="textDocs" class="komnete-doc-control">
                    <span class="komnete-doc-label">Заявление в докси</span>
                    <input type="checkbox" id="successDocs" onchange="DocsUpdateText()">
            </label>
            <p id="textToChangeDocs" class="komnete-doc-state"></p>
        </div>
        <div class="komnete-doc-row">
            <label id="textContract" class="komnete-doc-control">
                    <span class="komnete-doc-label">Договор</span>
                    <select id="successContract" onchange="ContractUpdateSelect()">
                        <option value="не нужен" selected>--Не нужен--</option>
                        <option value="в диадоке">В диадоке</option>
                        <option value="в докси">В докси</option>
                    </select>
            </label>
            <p id="textToChangeContract" class="komnete-doc-state"></p>
        </div>
        <div id="container" class="komnete-doc-row komnete-doc-row-wide">

            <label class="komnete-doc-control komnete-doc-control-normal">
                <input type="checkbox" id="needDiadok" onchange="ElectronicallySignedUpdateText()">
                <span class="komnete-doc-label">Закрывающие в диадок</span>
            </label>
        
            <div class="komnete-doc-akt">
                <span id="textAkt" class="komnete-doc-akt-label">Статус акта:</span>
                <span id="newText" class="komnete-doc-akt-value">нет данных</span>
            </div>
        
        </div>
        </div>
        ';
        }
        echo $strDocsElements;
        ?>


        <script type="text/javascript">
            DocsGetText()
            ContractGetText()
            AktGetText()
            TNGetText()
            DogovorGetText()
            TNDateGetText()
            ElectronicallySignedGetStatus()
            
            function AktGetText() {
                let textElement = document.getElementById("newText");
                let status_akt =  "<?php echo getStatusAkt( $_GET['rand']); ?>";
                if (status_akt) {
                    textElement.innerText = status_akt;
                }
            }
            function DocsGetText() {
                var checkBox = document.getElementById("successDocs");
                var textDocs = document.getElementById("textDocs");
                var textElement = document.getElementById("textToChangeDocs");
                var check =  "<?php echo getStatusDocs( $_GET['rand'])[0]; ?>";
                var text =  "<?php echo getStatusDocs( $_GET['rand'])[1]; ?>";
                if (checkBox) {
                if (check == "1") {
                    checkBox.checked = true;
                    textDocs.style.color = "green";
                    textElement.innerHTML = text;
                } else {
                    checkBox.checked = false;
                    textDocs.style.color = "red";
                }
            }
            }

            function ElectronicallySignedGetStatus() {
                var checkBox = document.getElementById("needDiadok");
                if (!checkBox) return;

                var label = checkBox.closest("label"); // красим текст "Закрывающие в диадок"
                var check = "<?php echo getStatusElectronicallySigned($_GET['rand']); ?>";

                if (check == "1") {
                    checkBox.checked = true;
                    if (label) label.style.color = "green";
                } else {
                    checkBox.checked = false;
                    if (label) label.style.color = "red";
                }
            }

            function ContractGetText() {
                var selectBox = document.getElementById("successContract"); // Измененное имя переменной для ясности
                var textContract = document.getElementById("textContract");
                var textElement = document.getElementById("textToChangeContract");
                var status = "<?php echo getStatusContract($_GET['rand'])[0]; ?>";
                var text = "<?php echo getStatusContract($_GET['rand'])[1]; ?>";
                if (selectBox) {
                // Устанавливаем выбранную опцию и соответствующий цвет
                if (status && status !== "не нужен") {
                    selectBox.value = status; //
                    textContract.style.color = "green";
                    textElement.innerHTML = text;
                } else {
                    selectBox.value = "не нужен"; // Устанавливаем значение по умолчанию или другую вашу логику
                    textContract.style.color = "red";
                    textElement.innerHTML = text;
                }
            }
            }

            function TNGetText() {
                var selectBox = document.getElementById("successTN"); // Измененное имя переменной для ясности
                var textContract = document.getElementById("textTN");
                var textElement = document.getElementById("textToChangeTN");
                var status = "<?php echo getStatusTN($_GET['rand'])[0]; ?>";
                var text = "<?php echo getStatusTN($_GET['rand'])[1]; ?>";
                if (selectBox) {
                // Устанавливаем выбранную опцию и соответствующий цвет
                if (status && status !== "не подписана") {
                    selectBox.value = status; //
                    textContract.style.color = "green";
                    textElement.innerHTML = text;
                } else {
                    selectBox.value = "не подписана"; // Устанавливаем значение по умолчанию или другую вашу логику
                    textContract.style.color = "red";
                    textElement.innerHTML = text;
                }
            }
            }

            function DogovorGetText() {
                var selectBox = document.getElementById("successTDogovor"); // Измененное имя переменной для ясности
                var textContract = document.getElementById("textDogovor");
                var textElement = document.getElementById("textToChangeDogovor");
                var status = "<?php echo getStatusDogovor($_GET['rand'])[0]; ?>";
                var text = "<?php echo getStatusDogovor($_GET['rand'])[1]; ?>";
                if (selectBox) {
                // Устанавливаем выбранную опцию и соответствующий цвет
                if (status && status !== "не подписан") {
                    selectBox.value = status; //
                    textContract.style.color = "green";
                    textElement.innerHTML = text;
                } else {
                    selectBox.value = "не подписан"; // Устанавливаем значение по умолчанию или другую вашу логику
                    textContract.style.color = "red";
                    textElement.innerHTML = text;
                }
            }
            }

            function TNDateGetText() {
                var dateBox = document.getElementById("successTN"); // Измененное имя переменной для ясности
                var textContract = document.getElementById("textTNDate");
                var textElement = document.getElementById("textToChangeTNDate");
                var dateTN = document.getElementById("dateTN");
                var status = "<?php echo getStatusDateTN($_GET['rand'])[0]; ?>";
                var text = "<?php echo getStatusDateTN($_GET['rand'])[1]; ?>";
                console.log(status)
                if (dateBox) {
                // Устанавливаем выбранную опцию и соответствующий цвет
                if (status) {
                    dateTN.value = status; //
                    textContract.style.color = "green";
                    textElement.innerHTML = text;
                } else {
                    dateTN.value = ''; // Устанавливаем значение по умолчанию или другую вашу логику
                    textContract.style.color = "red";
                    textElement.innerHTML = text;
                }
            }
            }


            function DocsUpdateText() {
                // Отменяем событие по умолчанию для checkbox
                let rand = "<?php echo $_GET['rand']; ?>";
                let currentDate = new Date();
                let checkBox = document.getElementById("successDocs");
                let textElement = document.getElementById("textToChangeDocs");
                let textDocs = document.getElementById("textDocs");
                // Показываем окно подтверждения
                const isConfirmed = window.confirm("Вы уверены, что хотите продолжить?");
                console.log(isConfirmed);
                // Если пользователь подтвердил действие
                if (isConfirmed) {

                    if (checkBox.checked) {
                        textDocs.style.color = "green";
                    } else {
                        textDocs.style.color = "red";
                    }

                    $.ajax({
                        type: "POST",
                        url: "availability_doc.php",
                        data: {
                            action: "docs",
                            checkboxStatus: checkBox.checked,
                            currentTime: currentDate.toISOString(),
                            rand: rand
                        },
                        success: function(response) {
                            textElement.innerHTML = response;
                        }
                    });
                } else {
                    checkBox.checked = !checkBox.checked
                }
            }

            function ContractUpdateSelect() {
                var rand = "<?php echo $_GET['rand']; ?>";
                var currentDate = new Date();
                var selectBox = document.getElementById("successContract");
                var selectBoxValue = selectBox.value;
                console.log(selectBoxValue);
                var textElement = document.getElementById("textToChangeContract");
                var textContract = document.getElementById("textContract");
                if (selectBoxValue === "не нужен") {
                    textContract.style.color = "red";
                } else {
                    textContract.style.color = "green";
                }
                $.ajax({
                    type: "POST",
                    url: "availability_doc.php",
                    data: { action: "contract",
                        checkboxStatus: selectBox.value,
                        currentTime: currentDate.toISOString(),
                        rand: rand},
                    success: function(response) {
                        textElement.innerHTML = response;
                    }
                });
            }

            function TNUpdateSelect() {
                var rand = "<?php echo $_GET['rand']; ?>";
                var currentDate = new Date();
                var selectBox = document.getElementById("successTN");
                var selectBoxValue = selectBox.value;
                console.log(selectBoxValue);
                var textElement = document.getElementById("textToChangeTN");
                var textContract = document.getElementById("textTN");
                if (selectBoxValue === "не подписана") {
                    textContract.style.color = "red";
                } else {
                    textContract.style.color = "green";
                }
                $.ajax({
                    type: "POST",
                    url: "availability_doc.php",
                    data: { action: "tn",
                        checkboxStatus: selectBoxValue,
                        currentTime: currentDate.toISOString(),
                        rand: rand},
                    success: function(response) {
                        textElement.innerHTML = response;
                    }
                });
            }

            function DogovorUpdateSelect() {
                var rand = "<?php echo $_GET['rand']; ?>";
                var currentDate = new Date();
                var selectBox = document.getElementById("successTDogovor");
                var selectBoxValue = selectBox.value;
                console.log(selectBoxValue);
                var textElement = document.getElementById("textToChangeDogovor");
                var textContract = document.getElementById("textDogovor");
                if (selectBoxValue === "не подписан") {
                    textContract.style.color = "red";
                } else {
                    textContract.style.color = "green";
                }
                $.ajax({
                    type: "POST",
                    url: "availability_doc.php",
                    data: { action: "dogovor",
                        checkboxStatus: selectBoxValue,
                        currentTime: currentDate.toISOString(),
                        rand: rand},
                    success: function(response) {
                        textElement.innerHTML = response;
                    }
                });
            }

            function TNDateUpdateDate() {
                var rand = "<?php echo $_GET['rand']; ?>";
                var currentDate = new Date();
                var dateBox = document.getElementById("dateTN");
                var selectBoxValue = dateBox.value;
                console.log(selectBoxValue);
                var textElement = document.getElementById("textToChangeTNDate");
                var textContract = document.getElementById("textTNDate");
                if (selectBoxValue === "") {
                    textContract.style.color = "red";
                } else {
                    textContract.style.color = "green";
                }
                $.ajax({
                    type: "POST",
                    url: "availability_doc.php",
                    data: { action: "tn_date",
                        checkboxStatus: selectBoxValue,
                        currentTime: currentDate.toISOString(),
                        rand: rand},
                    success: function(response) {
                        textElement.innerHTML = response;
                    }
                });
            }

            function ElectronicallySignedUpdateText() {
                let rand = "<?php echo $_GET['rand']; ?>";
                let currentDate = new Date();
                let checkBox = document.getElementById("needDiadok");
                if (!checkBox) return;

                let label = checkBox.closest("label");
                if (label) label.style.color = checkBox.checked ? "green" : "red";

                $.ajax({
                    type: "POST",
                    url: "availability_doc.php",
                    data: {
                        action: "need_diadok",
                        checkboxStatus: checkBox.checked,
                        currentTime: currentDate.toISOString(),
                        rand: rand
                    },
                    success: function(response) {
                        console.log(response);
                    }
                });
            }



        </script>


        <!--<p id="datacart"><b>	Дата выезда:</b>
<input id="datacar" type="date" class=" htext-add" value="<?php /*echo $schet['datacar'];*/?>" style="
    width: 110px;
"> 
<b>	Время:</b> <input class="htext-add" type="time" id="ntime"  value="<?php/* echo $schet['datacartime'];*/?>">
	<script>
		$('#datacar').click(function () {
			$.ajax({
				type: "GET",
				url: "pusya.php",
				data: "tel="+document.getElementById("datacar").value+"&tip=datacar&rand=<?php/* echo $_GET['rand'];*/ ?>",
				success: function(msg){
				}
			});
		});
	</script>
</p>--!>


        <?php /*
$q47 = "SELECT * FROM schet WHERE del = '0' AND rand =".$_GET['rand'];
$result47 = mysql_query($q47);
$person47 = mysql_fetch_array($result47);
if($person47['oplachenks'] == 0 && $person47['oplachen'] == 0 && $person47['otl3'] == 0){
	echo '<a id="otl3">Отложить на 3 дня</a>';
}*/
        ?>
        <script>
            $('#otl3').click(function () {
                $.ajax({
                    type: "GET",
                    url: "pusya.php",
                    data: "tip=otl3&rand=<?php echo $_GET['rand']; ?>",
                    success: function(msg){
                        document.getElementById("otl3").style.display="none";
                    }
                });
            });
        </script>
    </div>
    <div class="col-md-9" id="zv">
        <?php
        $currentCommentHtml = isset($peissetkomment['komment']) ? trim($peissetkomment['komment']) : '';
        echo '<div class="komnete-current-comment">
    <div class="komnete-current-comment-header">
        <span>Комментарий:</span>
        <button type="button" class="komnete-comment-edit" data-editor-id="editor'.htmlspecialchars($_GET['rand'], ENT_QUOTES, 'UTF-8').'">Редактировать</button>
    </div>
    <div class="komnete-current-comment-body">';
        if($currentCommentHtml !== ''){
            echo $currentCommentHtml;
        } else {
            echo '<p class="komnete-comment-empty">Комментария пока нет.</p>';
        }
        echo '</div>
</div>';
        ?>
        <form class="komnete-comment-form is-collapsed" method="post">
            <?php
            echo '
<textarea name="editor'.$_GET['rand'].'" id="editor'.$_GET['rand'].'" rows="4">';

            echo $peissetkomment['komment'];

            echo'</textarea>
<input class="btn btn-success col-md-12" name="submit'.$_GET['rand'].'" type="submit" value="Сохранить" style="
    margin-top: -28px;
    margin-bottom: 10px;
    color: #545454;
    font-size: 15px;
    font-weight: bold;
    position: relative;
    border-color: #B6B6B6;
    border-top: 1px solid #bfbfbf;
    -moz-box-shadow: 0 1px 0 #fff inset;
    -webkit-box-shadow: 0 1px 0 #fff inset;
    box-shadow: 0 1px 0 #fff inset;
    background: #cfd1cf;
    background-image: -webkit-gradient(linear,left top,left bottom,from(#ebebeb),to(#cfd1cf));
    background-image: -moz-linear-gradient(top,#ebebeb,#cfd1cf);
    background-image: -webkit-linear-gradient(top,#ebebeb,#cfd1cf);
    background-image: -o-linear-gradient(top,#ebebeb,#cfd1cf);
    background-image: -ms-linear-gradient(top,#ebebeb,#cfd1cf);
    background-image: linear-gradient(top,#ebebeb,#cfd1cf);
    filter: progid:DXImageTransform.Microsoft.gradi
">
</form>';
            echo '<div class="komnete-comments-history is-collapsed">
    <div class="komnete-section-title">
        <span>История комментариев:</span>
        <button type="button" class="komnete-comments-toggle" aria-expanded="false">Показать</button>
    </div>
    <div class="komnete-section-body">';
            $commentsFound = false;
            $wequery = mysql_query("SELECT * FROM schetoldkomment WHERE schet ='".$_GET['rand']."' ORDER BY id DESC");
            while($rowzw = mysql_fetch_array($wequery)) {
                $commentsFound = true;
                $zktolgenerac = "SELECT * FROM users WHERE users_id =".$rowzw['kto'];
                $zktorgenerac = mysql_query($zktolgenerac);
                $zktopgenerac = mysql_fetch_array($zktorgenerac);
                $zkto = $zktopgenerac['f_name'];
                echo '<div class="komnete-comment-item"><span class="komnete-comment-meta">'.$rowzw['data'].' / '.mb_substr($zkto,0,1,'UTF-8').'. '.$zktopgenerac['l_name'].'</span><div class="komnete-comment-text">'.$rowzw['komment'].'</div></div>';
            }
            if(!$commentsFound){
                echo '<p class="komnete-comment-empty">Комментариев пока нет.</p>';
            }
            echo '</div>
<script type="text/javascript">
$(function(){
    $(".komnete-comments-toggle").off("click.komneteComments").on("click.komneteComments", function(){
        var comments = $(this).closest(".komnete-comments-history");
        var willOpen = comments.hasClass("is-collapsed");
        comments.toggleClass("is-collapsed", !willOpen);
        $(this).attr("aria-expanded", willOpen ? "true" : "false").text(willOpen ? "Скрыть" : "Показать");
    });
});
</script>
</div>
</div>';?>
            <div class="col-md-9" id="vs" style="display:none;min-height:100px;">




                <table class="table" style="border: 2px solid #8BC08B;">
                    <thead>
                    <tr>
                        <th>Дата/Время</th>
                        <th>Задача</th>
                        <th>Описание</th>
                        <th style="width: 1px;" ><span class="glyphicon glyphicon-share"></span></th>
                        <th style="width: 1px;" ><span class="glyphicon glyphicon-eye-open"></span></th>
                        <th style="width: 1px;" ><span class="glyphicon glyphicon-folder-open"></span></th>
                        <th style="width: 1px;" ><span class="glyphicon glyphicon-ok-circle"></span></th>
                    </tr>
                    </thead>
                    <?php
                    $query = mysql_query("SELECT * from napomin WHERE `yes` = '0' AND `produrl` = '$_GET[kli]'");
                    while($row = mysql_fetch_array($query)) {
                        $dmg = $row['gr'].$row['mr'].$row['dr'];
                        $dmg2 = date("Ymd");
                        if ($dmg < $dmg2) {
                            echo '<tr id="'.$dmg.'/'.$dmg2.'" title="Задача не выполненна в срок" class="alert alert-danger" style="border-left: 5px #D50000 solid;"><td>';
                        } else {
                            echo '<tr id="'.$dmg.'/'.$dmg2.'"><td>';
                        }echo $row['dr'],".";
                        echo $row['mr'],".";
                        echo $row['gr'];
                        echo ' ';
                        echo $row['chr'],":";
                        echo $row['mir'];
                        echo '</td>';
                        echo '<td>';
                        if ($row['tipz'] == 'zv') {
                            echo "Звонок: ",$row['tel'];
                        } if ($row['tipz'] == 'vv') {
                            echo "Выставить счет";
                        } if ($row['tipz'] == 'ssd') {
                            $aaqiq = "SELECT * FROM produkti WHERE id ='".$row['prod']."'";
                            $aaqresiult = mysql_query($aaqiq);
                            $aaqoigrn = mysql_fetch_array($aaqresiult);
                            echo "Действия по продукту: ".$aaqoigrn['name'];
                        } if ($row['tipz'] == 'vs') {
                            echo "Выезд к клиенту: ";
                            if ($row['gor'] == '1') {
                                echo "Пятигорск";
                            } if ($row['gor'] == '2') {
                                echo "Ставрополь";
                            } if ($row['gor'] == '3') {
                                echo "Ессентуки";
                            } if ($row['gor'] == '4') {
                                echo "Мин-Воды";
                            } if ($row['gor'] == '5') {
                                echo "Юца";
                            } if ($row['gor'] == '6') {
                                echo "Кисловодск";
                            } if ($row['gor'] == '7') {
                                echo "ст. Ессентукская";
                            } if ($row['gor'] == '8') {
                                echo "Иноземцево";
                            } if ($row['gor'] == '9') {
                                echo "Лермонтов";
                            } if ($row['gor'] == '10') {
                                echo "Георгиевск";
                            } if ($row['gor'] == '11') {
                                echo "Железноводск";
                            } if ($row['gor'] == '12') {
                                echo "Горячеводск";
                            } if ($row['gor'] == '13') {
                                echo "Суворовская";
                            } if ($row['gor'] == '14') {
                                echo "Черкеск";
                            } if ($row['gor'] == '15') {
                                echo "КБР";
                            }
                            echo " ",$row['mestvs'];
                        } if ($row['tipz'] == 'vsv') {
                            echo "Встреча в офисе";
                        }
                        echo '</td>';
                        echo '<td>';
                        echo $row['opis'];
                        echo '</td>';
                        echo '<td>';
                        echo '<a style="width: 1px;" title="Отложить" href="./otlojitnapomin.php?id=' .$row['id']. '"><span class="glyphicon glyphicon-share"></span></a>';
                        echo '</td>';
                        echo '<td>';
                        echo '<a style="width: 1px;" title="Сделать общим" href="./eessobsh.php?id=' .$row['id']. '"><span class="glyphicon glyphicon-eye-open"></span></a>';
                        echo '</td>';
                        echo '<td>';
                        if($row['produrl'] > 0){
                            echo '<a style="width: 1px;" title="Открыть" href=".'.$row['tip'].$row['produrl'].'"><span class="glyphicon glyphicon-folder-open"></span></a>';
                        }else{
                            echo '<span class="glyphicon glyphicon-folder-close"></span>';
                        }
                        echo '</td>';
                        echo '<td>';

                        if ($dmg < $dmg2) {
                            echo '<a style="color: #CE0101; width: 1px;" title="Исполнитель" href="./eess.php?id=' .$row['id']. '"><span class="glyphicon glyphicon-ok-circle"></span></a>';
                        } else {
                            echo '<a style="width: 1px;"  title="Исполнитель" href="./eess.php?id=' .$row['id']. '"><span class="glyphicon glyphicon-ok-circle"></span></a>';
                        }

                        echo '</td></tr>';}

                    ?>
                </table>










            </div>

            <div class="col-md-9 komnete-extra-column">
                <div id="vladelec" style="background: #1590d2;padding: 2px 10px;color: #fff;font-size: 18px;border: 1px solid #1590d2;">Электронная цифровая подпись (ЭЦП):</div>
                <div class="komnete-extra-panel" style="    background: #fff;
    padding: 5px;
    font-size: 18px;
    border: 1px solid #1590d2;">

                    <div class="form-group komnete-extra-row">
                        <label class="col-sm-3 control-label">Владелец сертификата:</label>
                        <div class="col-sm-9 komnete-extra-field">
                            <?php
                            $currentVladelec = intval($schet['vladelec']);
                            echo '<select id="vladele" name="vladele" class="form-control">';
                            echo '<option value="0"'.($currentVladelec === 0 ? ' selected' : '').'></option>';
                            $query2 = mysql_query("SELECT * from klient_ogrn WHERE idkli = '".$_GET['kli']."' ORDER BY id DESC");
                            while($row2 = mysql_fetch_array($query2)) {
                                $query3 = mysql_query("SELECT * from klient WHERE id = '".$row2['klient']."' ORDER BY id DESC");
                                while($row3 = mysql_fetch_array($query3)) {
                                    $selected = intval($row3['id']) === $currentVladelec ? ' selected' : '';
                                    echo '<option value="'.intval($row3['id']).'"'.$selected.'>';
                                    echo htmlspecialchars($row3['fio'], ENT_QUOTES, 'UTF-8')," (",htmlspecialchars($row3['dol'], ENT_QUOTES, 'UTF-8'),":",htmlspecialchars($row3['tel'], ENT_QUOTES, 'UTF-8'),")";
                                    echo '</option>';
                                }
                            }
                            echo '</select>';
                            ?>
                            <span id="invoice-owner-status" class="komnete-autosave-status" role="status" aria-live="polite"></span>
                        </div>
                    </div>

                    <!------------------------------------------------- ---------------------------------------------------->


                    <div class="form-group komnete-extra-row">
                        <label class="col-sm-3 control-label">Фактический адрес:</label>
                        <div class="col-sm-9 komnete-extra-field">
                            <textarea id="fadres" class="form-control" name="fadres" rows="2" maxlength="1366" aria-label="Фактический адрес"><?php echo htmlspecialchars($schet['fadress'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                            <span id="invoice-address-status" class="komnete-autosave-status" role="status" aria-live="polite"></span>

                        </div>
                    </div>
                    <!------------------------------------------------- ---------------------------------------------------->
                    <!------------------------------------------------- ---------------------------------------------------->
                    <?php if ($agencyHeader) {
                        voovi_agency_assets();
                        voovi_agency_render_standalone($schet['rand'], $agencyHeader, $userdata);
                    } ?>

                </div>
            </div>

            <?php
            echo'
<script  type="text/javascript">
(function () {
    var editorId = "editor'.$_GET['rand'].'";
    var toolbarGroups = [
        { name: "tools" },
        { name: "others" },
        { name: "basicstyles", groups: [ "basicstyles", "cleanup" ]},
        { name: "colors" }
    ];
    function initCommentEditor() {
        if (!window.CKEDITOR || !document.getElementById(editorId)) {
            return null;
        }
        if (CKEDITOR.instances[editorId]) {
            return CKEDITOR.instances[editorId];
        }
        return CKEDITOR.replace(editorId, {
            toolbarGroups: toolbarGroups
        });
    }
    $(function(){
        $(".komnete-comment-edit[data-editor-id=\'" + editorId + "\']").off("click.komneteCommentEdit").on("click.komneteCommentEdit", function(){
            var commentBlock = $(this).closest("#zv");
            commentBlock.find(".komnete-current-comment").hide();
            commentBlock.find(".komnete-comment-form").removeClass("is-collapsed");
            var editor = initCommentEditor();
            if (editor) {
                if (editor.status === "ready") {
                    editor.focus();
                } else {
                    editor.on("instanceReady", function(){
                        editor.focus();
                    });
                }
            }
        });
    });
})();
</script>
';

            if(isset($_POST['submit'.$_GET['rand']])){
                $editorValue = isset($_POST["editor".$_GET['rand']]) ? $_POST["editor".$_GET['rand']] : '';
                $kolOpisValue = isset($_POST["kol_opis"]) ? $_POST["kol_opis"] : '';
                $editorSql = mysql_real_escape_string($editorValue);
                $kolOpisSql = mysql_real_escape_string($kolOpisValue);
                $randSql = mysql_real_escape_string($_GET['rand']);
                $userNameSql = mysql_real_escape_string($userdata['f_name']." ".$userdata['l_name']);
                $koment = "UPDATE schet SET `koment`='".$editorSql." (".$userNameSql.")' WHERE rand ='".$randSql."' ";
                mysql_query($koment) or die(mysql_error($link));
                $komentk = "UPDATE schet SET `kol_opis`='".$kolOpisSql."' WHERE rand ='".$randSql."' ";
                mysql_query($komentk) or die(mysql_error($link));
                echo'<script type="text/javascript">document.location.href = '.json_encode($_SERVER['REQUEST_URI']).';</script>';
                $oldkomment = "INSERT INTO `schetoldkomment` (`schet`,`komment`,`kto`,`data`) VALUES ('".$randSql."','".$editorSql."','".intval($userdata['users_id'])."','".date("d.m.Y; H:i")."')";
                mysql_query($oldkomment) or die(mysql_error($linkoldkoment));
                $aktivn = "INSERT INTO `aktivn` (`data`,`deistvie`,`users`) VALUES ('".date("d.m.Y; H:i:s")."','Изменен коментарий счета','".$userdata['users_id']."')";
                mysql_query($aktivn) or die(mysql_error($link));
            }

            ?>

            <hr>


    </div>







    <script src="js/bootstrap.min.js"></script>
    <!--<script src="js/jquery.ba-throttle-debounce.min.js"></script>
    <script src="js/jquery.stickyheader.js"></script>-->

    <script>

        $('#sos_opis<?php echo $_GET['rand']; ?>').click(function () {
            var sos_opis = document.getElementById("sos_opis<?php echo $_GET['rand']; ?>").value;
            $.ajax({
                type: "GET",
                url: "pusya.php",
                data: "tel="+document.getElementById("sos_opis<?php echo $_GET['rand']; ?>").value+"&tip=sos_opis&kol="+document.getElementById("kol_opis").value+"&rand=<?php echo $_GET['rand']; ?>",
                success: function(msg){
                }
            });
        });
        $('#callt').click(function () {
            document.getElementById("allmadalc").style.display = 'block';
            document.getElementById("allct").style.display = 'block';
            document.getElementById("allct").style.height = 'auto';
            document.getElementById("allct").style.display = 'block';
            document.getElementById("down_oncess").style.display = 'none';
            document.getElementById("kew").style.display = 'block';
            document.getElementById("allct").style.background = 'white';
            document.getElementById("allctscrool").style.display = 'none';
            document.getElementById("numberscrool").value = "";
            document.getElementById("replay").style.display = 'none';
            //document.getElementById("header").style.display = 'block';
            document.getElementById("call_incomings").style.display='none';
            let display = document.querySelector('.display');
            let numb=document.getElementById("tele").innerHTML.substring(0,17);
            numb=numb.split("(").join("").split(")").join("").split("-").join("").split(" ").join("");
            display.value=numb;
        });
        $('#allmadalc').click(function () {
            document.getElementById("allmadalc").style.display = 'none';
            document.getElementById("allct").style.display = 'none';
        });
        let key = document.querySelectorAll('.key');
        let display = document.querySelector('.display');
        let numb="";
        let a="";
        <?if($old !=""){?>
        numb=<?echo $old;?>;
        <?}?>
        display.value=numb;
        let clear = document.querySelector('.clear');
        let clear_ownce = document.querySelector('.clear_once');
        let reg = new RegExp('^\\d+$');
        for(let k of key){
            k.onclick = function(){
                display.value += k.textContent;
            }
        }


        clear.onclick = function(evt){
            evt.preventDefault();
            display.value = '';
        }
        clear_ownce.onclick=function (evt)
        {
            evt.preventDefault();
            display.value=display.value.substring(0, display.value.length - 1);
        }
        $('#down_oncess').click(function (){
            document.getElementById("allct").style.height = 'auto';
            // document.getElementById("replay").style.display = 'block';
            if ( document.getElementById("replay").style.display  == "none")
            { document.getElementById("replay").style.display  = "block"}
            else
            { document.getElementById("replay").style.display  = "none"}

        })
        $('#mute_voice').click(function ()
        {
            chanell = readCookiess('chanel');

            function readCookiess(name) {
                var matches = document.cookie.match(new RegExp(
                    "(?:^|; )" + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + "=([^;]*)"
                ));
                return matches ? decodeURIComponent(matches[1]) : undefined;
            }
            let cl=document.getElementById("mute_voice").className;

            if(cl=="glyphicon glyphicon-volume-off") {
                let stat ='mute_voice';
                document.getElementById("mute_voice").className="glyphicon glyphicon-volume-up";
                document.getElementById("mute_voice").style.background="white";
                //alert(cl);
                $.ajax({
                    url: "iptel.php",
                    cache: false,
                    data: "chanell=" + chanell + "&stat=" + stat + "&whomute=<?echo rawurlencode($userdata['iptel']); ?>",
                    success: function (html) {

                    }
                })
            }
            else {
                let stat ='un_voice';
                document.getElementById("mute_voice").className = "glyphicon glyphicon-volume-off";
                document.getElementById("mute_voice").style.background="red";
                $.ajax({
                    url: "iptel.php",
                    cache: false,
                    data: "chanell=" + chanell + "&stat=" + stat + "&whomute=<?echo rawurlencode($userdata['iptel']); ?>",
                    success: function (html) {

                    }
                })
            }
        })
        $('#replay_once').click(function ()
        {
            //statzvonk(replaynumber,"isxod");
            document.getElementById('modal-shadowkube').style.display = "block";
            document.getElementById('kube').style.display = "block";
            chanell = readCookiess('chanel');

            function readCookiess(name) {
                var matches = document.cookie.match(new RegExp(
                    "(?:^|; )" + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + "=([^;]*)"
                ));
                return matches ? decodeURIComponent(matches[1]) : undefined;
            }

            let stat = "perevod";
            let replaynumber = document.getElementById("replaynumber").value;
            let chynnel = chanell;
            let whoreplay="<?echo rawurlencode($userdata['iptel']); ?>";
            $.ajax({

                type: "GET",
                url: "iptel.php",
                data: "stat=" + stat + "&chanell=" + chynnel + "&replaynumber=" + replaynumber + "&whoreplay=" + whoreplay + "",
                success: function (response) {
                    console.log(response);
                    document.getElementById('modal-shadowkube').style.display = "none";
                    document.getElementById('kube').style.display = "none";
                    writeCookie('chanel2', response, 30);

                    function writeCookie(name, val, expires) {
                        let date = new Date;
                        date.setDate(date.getDate() + expires);
                        document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                    }
                    writeCookiess('repnumber', replaynumber, 30);

                    function writeCookiess(name, val, expires) {
                        let date = new Date;
                        date.setDate(date.getDate() + expires);
                        document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                    }
                }
            });
        });
        $('#callphone').click(function () {
            let naim="<?php  echo htmlspecialchars($person['naim']); ?>";
            document.getElementById("allmadalc").style.display = 'none';
            document.getElementById("allct").style.height = 60+'px';
            document.getElementById("allctscrool").style.width = 700+'px';
            document.getElementById("allct").style.display = 'none';
            document.getElementById("allct").style.padding = 10+'px';
            document.getElementById("allct").style.background = '#d3d3d3';
            document.getElementById("down_oncess").style.display = 'block';
            // document.getElementById("header").style.display = 'none';
            document.getElementById("kew").style.display = 'none';
            document.getElementById("allctscrool").style.display = 'block';
            document.getElementById("inn_call").innerHTML=<?php echo json_encode($person['inn']); ?>;
            document.getElementById("naim_call").innerHTML=naim.split("").join("").substr(0,50)+"....";
            document.getElementById("call_incomings").style.display='block';
            writeCookie('naim', naim.split("").join("").substr(0,50)+"....", 30);

            function writeCookie(name, val, expires) {
                let date = new Date;
                date.setDate(date.getDate() + expires);
                document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
            }
            writeCookie('inn', <?php echo json_encode($person['inn']); ?>, 30);

            function writeCookie(name, val, expires) {
                let date = new Date;
                date.setDate(date.getDate() + expires);
                document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
            }
            if(reg.test(display.value))
            {
                writeCookie('call', 'active', 30);

                function writeCookie(name, val, expires) {
                    let date = new Date;
                    date.setDate(date.getDate() + expires);
                    document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                }
                let number=display.value;
                document.getElementById("numberscrool").value = number;
                let d = new Date();
                var dd=d.getDate();
                if (dd < 10)
                {
                    dd = '0' + dd;
                }
                var mm=d.getMonth()+1;
                if (mm < 10)
                {
                    mm = '0' + mm;
                }
                let stat="call";
                var yy=d.getFullYear();
                var hh=d.getHours();
                var mi=d.getMinutes();
                var ss=d.getSeconds();
                var newdate=dd+"."+mm+"."+yy+": "+hh+": "+mi+": "+ss;

                $.ajax({
                    type: "GET",
                    url: "iptel.php",
                    data: "stat="+stat+"&nuberzvon="+number+"&idkli=<?echo $_GET["kli"];?>&rand=<?echo $_GET["rand"];?>&who=<?echo $userdata['iptel'];?>&date_call="+newdate+"&id=<?echo $userdata["users_id"];?>",
                    success: function(msg){
                        display.value=msg;
                        a=msg;
                        writeCookiess('chanel', msg, 30);

                        function writeCookiess(name, val, expires) {
                            let date = new Date;
                            date.setDate(date.getDate() + expires);
                            document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                        }
                        writeCookies('number', number, 30);

                        function writeCookies(name, val, expires) {
                            let date = new Date;
                            date.setDate(date.getDate() + expires);
                            document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                        }
                    }
                });
            }
            else
            {
                alert("Некоректный ввод номер, повторите ввод");
                display.value = '';
                document.getElementById("allmadalc").style.display = 'none';
                document.getElementById("allct").style.display = 'none';

            }
        });
        $('#number_sot').change(function (){
            let numbet_sot=document.getElementById("number_sot").value;
            document.getElementById("replaynumber").value=numbet_sot.substr(0,3);
        })
        $('#hangup').click(function () {
            document.getElementById("allmadalc").style.display = 'block';
            document.getElementById('modal-shadowkube').style.display="block";
            document.getElementById('kube').style.display="block";
            if(a!='') {
                let stat = "hangup";
                let chynnel = a;
                $.ajax({

                    type: "GET",
                    url: "iptel.php",
                    data: "stat=" + stat + "&chanell=" + a + "",
                    success: function (msg) {
                        document.getElementById("allmadalc").style.display = 'none';
                        document.getElementById("allct").style.display = 'none';
                        a="";
                        writeCookie('call', 'disactiv', 30);

                        function writeCookie(name, val, expires) {
                            let date = new Date;
                            date.setDate(date.getDate() + expires);
                            document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                        }
                        document.getElementById('modal-shadowkube').style.display="none";
                        document.getElementById('kube').style.display="none";
                    }
                });
            }
            else
            {
                alert("Нет активных звонков");
                document.getElementById("allmadalc").style.display = 'none';
                document.getElementById("allct").style.display = 'none';
                writeCookie('call', 'disactiv', 30);

                function writeCookie(name, val, expires) {
                    let date = new Date;
                    date.setDate(date.getDate() + expires);
                    document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                }
                document.getElementById('modal-shadowkube').style.display="none";
                document.getElementById('kube').style.display="none";
            }
        });
        $('#hangupall').click(function () {
            if(a!='') {
                document.getElementById('modal-shadowkube').style.display="block";
                document.getElementById('kube').style.display="block";
                let stat = "hangup";
                let chynnel = a;
                $.ajax({

                    type: "GET",
                    url: "iptel.php",
                    data: "stat=" + stat + "&chanell=" + a + "",
                    success: function (msg) {
                        document.getElementById("allmadalc").style.display = 'none';
                        document.getElementById("allct").style.display = 'none';
                        a="";
                        writeCookie('call', 'disactiv', 30);

                        function writeCookie(name, val, expires) {
                            let date = new Date;
                            date.setDate(date.getDate() + expires);
                            document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                        }
                        document.getElementById('modal-shadowkube').style.display="none";
                        document.getElementById('kube').style.display="none";
                        document.getElementById("call_incomings").style.display='none';
                    }

                });
            }
            else
            {
                alert("Нет активных звонков");
                document.getElementById("call_incomings").style.display='none';
                document.getElementById("allmadalc").style.display = 'none';
                document.getElementById("allct").style.display = 'none';
                writeCookie('call', 'disactiv', 30);

                function writeCookie(name, val, expires) {
                    let date = new Date;
                    date.setDate(date.getDate() + expires);
                    document.cookie = name+"="+val+"; path=/; expires=" + date.toUTCString();
                }
            }
        })
        function fn(el) {
            document.getElementById("allct").style.height = 'auto';
            document.getElementById("allct").style.display = 'block';
            document.getElementById("allct").style.width = 35+'%';
            document.getElementById("allct").style.padding = 30+'px';
            document.getElementById("down_oncess").style.display = 'none';
            document.getElementById("kew").style.display = 'block';
            document.getElementById("allct").style.background = 'white';
            document.getElementById("allctscrool").style.display = 'none';
            document.getElementById("numberscrool").value = "";
            document.getElementById("replay").style.display = 'none';
            //document.getElementById("header").style.display = 'block';
            document.getElementById("call_incoming").style.display='none';
            let gh=el.id.substring(5,16);
            display.value=gh;
        }
    </script>
<?php
$invoiceFieldInitial = array('owner'=>array(), 'address'=>array());
$invoiceFieldRows = mysql_query("SELECT DISTINCT vladelec,fadress FROM schet WHERE del='0' AND rand='".$komneteRandSql."'");
while ($invoiceFieldRows && ($invoiceFieldRow=mysql_fetch_assoc($invoiceFieldRows))) {
    $invoiceFieldInitial['owner'][]=(string)$invoiceFieldRow['vladelec'];
    $invoiceFieldInitial['address'][]=(string)$invoiceFieldRow['fadress'];
}
foreach ($invoiceFieldInitial as $field=>$values) $invoiceFieldInitial[$field]=array_values(array_unique($values));
?>
<script type="application/json" id="invoice-fields-config"><?php echo json_encode(array(
    'rand'=>(string)$schet['rand'], 'user'=>(string)$userdata['users_id'],
    'token'=>voovi_schet_form_token('invoice-fields:'.$schet['rand'],$userdata), 'initial'=>$invoiceFieldInitial
),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?></script>
<script src="js/invoice-fields-autosave.js?v=1"></script>
<?php include __DIR__.'/invoice_manager_modal.php'; ?>
</body>
</html>
