<?php
# подключаем конфиг
include 'conf.php';  
require_once 'schet_identity.php';
require_once 'tarif_identity.php';
require_once 'invoice_money.php';
require_once __DIR__.'/invoice_agency_form.php';
require_once __DIR__.'/company_invoice_filters.php';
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

$qestar = "SELECT DISTINCT ns,nomerschet,ogrn,prodlen,generac,name,kolichschet,lico,rand,otdel,filial,god,nomerdog,data,produkt,price,kto,inn,kpp,idkli,koment,oplachen,oplachenks,doljen,gotov,akt,url,groupi,gr,gen,kvo,prod,kvogorod,goroddd,skidka,priceks,d,m,y,time,oferta,del FROM schet WHERE del = '0' AND rand ='".$_GET['rand']."'";
$restar = mysql_query($qestar);
$pestar = mysql_fetch_array($restar);

$qestar2 = "SELECT * FROM schet WHERE rand ='".$_GET['rand']."'";
$restar2 = mysql_query($qestar2);
$pestar2 = mysql_fetch_array($restar2);
$schetLoadingVisible = isset($_POST['submitsch']) || isset($_POST['submitsave']);
$schetLoadingTitle = isset($_POST['submitsave']) ? 'Сохраняем счет' : 'Создаем счет';

if (!function_exists('newschet_h')) {
    function newschet_h($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('newschet_icon_url')) {
    function newschet_icon_url($value)
    {
        $value = trim((string)$value);
        if ($value === '' || $value === '0' || $value === '1') {
            return '/img/product_icons_20x20.png';
        }
        if (preg_match('/^url\((["\']?)(.*?)\1\)$/', $value, $matches)) {
            $value = trim($matches[2]);
        }
        if ($value === '') {
            return '/img/product_icons_20x20.png';
        }
        if ($value[0] !== '/') {
            $value = '/'.ltrim($value, '/');
        }
        if (strpos($value, '/img/') !== 0) {
            return '/img/product_icons_20x20.png';
        }

        return $value;
    }
}

$newschetEmbedded = isset($_GET['rand']) || (isset($_GET['head']) && $_GET['head'] == 1);
$newschetClientId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$newschetProductId = isset($_GET['parent']) ? intval($_GET['parent']) : 0;
$newschetTipId = isset($_GET['tip']) ? intval($_GET['tip']) : 0;
$newschetProduct = mysql_fetch_assoc(mysql_query("SELECT * FROM `produkti` WHERE id = ".$newschetProductId));
$fromSavoirProducts = isset($_GET['from']) && $_GET['from'] === 'savoir-products' && $newschetTipId === 12 &&
    isset($newschetProduct['parent']) && (int)$newschetProduct['parent'] === 12;
$savoirProductsUrl = '/kartklient.php?id='.$newschetClientId.'&products=savoir';
if ($fromSavoirProducts) require_once __DIR__.'/invoice_renewal.php';
$newschetService = mysql_fetch_assoc(mysql_query("SELECT * FROM `uslugi` WHERE id = ".$newschetTipId));
$newschetClient = mysql_fetch_assoc(mysql_query("SELECT * FROM `ogrn` WHERE id = ".$newschetClientId));
$newschetIconValue = isset($newschetProduct['icon']) && $newschetProduct['icon'] !== '' ? $newschetProduct['icon'] : (isset($newschetProduct['tel']) ? $newschetProduct['tel'] : '');
$newschetIconUrl = newschet_icon_url($newschetIconValue);
$newschetIconIsSprite = $newschetIconUrl === '/img/product_icons_20x20.png';
$newschetBackParams = array(
    'id' => isset($_GET['id']) ? $_GET['id'] : '',
    'ogrn' => isset($_GET['ogrn']) ? $_GET['ogrn'] : '',
    'parent' => isset($_GET['tip']) ? $_GET['tip'] : ''
);
if (isset($_GET['inn'])) {
    $newschetBackParams['inn'] = $_GET['inn'];
}
if (isset($_GET['kpp'])) {
    $newschetBackParams['kpp'] = $_GET['kpp'];
}
if (isset($_GET['head'])) {
    $newschetBackParams['head'] = $_GET['head'];
}
if (isset($_GET['rand'])) {
    $newschetBackParams['rand'] = $_GET['rand'];
}
require_once __DIR__.'/kontur_package_action.php';
$konturPackageAction = voovi_kontur_package_action($_GET);
if ($konturPackageAction && isset($_POST['submitsch']) && session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$newschetBackHref = $fromSavoirProducts ? $savoirProductsUrl : '/newusluga.php?'.http_build_query($newschetBackParams + $konturPackageAction);
$schetFormScope = basename(__FILE__).':'.$newschetClientId.':'.$newschetProductId;
if ($konturPackageAction) {
    $schetFormScope .= ':'.implode(':', $konturPackageAction);
}
$schetFormToken = voovi_schet_form_token($schetFormScope, $userdata);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="ru" lang="ru">
<head>
<title></title>
<meta http-equiv="content-type" content="text/html" charset="utf-8" />
<meta http-equiv="Content-Style-Type" content="text/css" />
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="css/bootstrap.min.css" rel="stylesheet">
<link href="/css/schet-number-check.css?v=2" rel="stylesheet">
    <script src="/js/cdnjs.cloudflare.com_ajax_libs_decimal.js_9.0.0_decimal.min.js"></script>
<style type="text/css">
.schet-loading-overlay {
    display: none;
    position: fixed;
    top: 0;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 99999;
    background: rgba(15, 23, 42, 0.55);
    text-align: center;
}
.schet-loading-overlay.is-visible {
    display: block;
}
.schet-loading-overlay:before {
    content: "";
    display: inline-block;
    height: 100%;
    vertical-align: middle;
}
.schet-loading-card {
    display: inline-block;
    width: 340px;
    max-width: 86%;
    padding: 28px 24px;
    vertical-align: middle;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 18px 54px rgba(0, 0, 0, 0.26);
    font-family: Arial, Helvetica, sans-serif;
}
.schet-loading-spinner {
    width: 56px;
    height: 56px;
    margin: 0 auto 18px;
    border: 4px solid #e7edf3;
    border-top-color: #26BB84;
    border-right-color: #3f77ae;
    border-radius: 50%;
    animation: schet-loading-spin 0.8s linear infinite;
}
.schet-loading-title {
    margin-bottom: 8px;
    color: #1f2937;
    font-size: 20px;
    font-weight: bold;
}
.schet-loading-text {
    color: #64748b;
    font-size: 14px;
    line-height: 1.45;
}
@keyframes schet-loading-spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
body.newschet-modern {
    margin: 0;
    background: #f3f6f8;
    color: #26313d;
    font-family: "Helvetica Neue", Arial, sans-serif;
}
.newschet-modern *,
.newschet-modern *:before,
.newschet-modern *:after {
    box-sizing: border-box;
}
.newschet-page {
    width: 100%;
    max-width: 1180px;
    margin: 74px auto 34px;
    padding: 0 16px;
}
.newschet-page.is-embedded {
    margin-top: 18px;
}
.newschet-main {
    float: none;
    width: 100%;
    padding: 0;
}
.newschet-titlebar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 14px;
    padding: 18px 20px;
    border: 1px solid #dfe6ec;
    border-radius: 8px;
    background: #fff;
    box-shadow: 0 8px 22px rgba(31, 45, 58, 0.06);
}
.newschet-title-main {
    display: flex;
    align-items: center;
    min-width: 0;
    gap: 13px;
}
.newschet-product-icon {
    flex: 0 0 42px;
    width: 42px;
    height: 42px;
    border: 1px solid #dfe6ec;
    border-radius: 8px;
    background-color: #fff;
    background-repeat: no-repeat;
    background-position: center;
    background-size: contain;
}
.newschet-product-icon.is-sprite {
    background-size: auto;
}
.newschet-eyebrow {
    margin-bottom: 4px;
    color: #526170;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.2;
    text-transform: uppercase;
}
.newschet-titlebar h1 {
    margin: 0;
    color: #26313d;
    font-size: 24px;
    font-weight: 700;
    line-height: 1.25;
    overflow-wrap: anywhere;
}
.newschet-client {
    margin-top: 5px;
    color: #526170;
    font-size: 14px;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.newschet-back {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 36px;
    padding: 8px 13px;
    border: 1px solid #cfd8e3;
    border-radius: 6px;
    background: #fff;
    color: #26313d;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.2;
    text-decoration: none;
    white-space: nowrap;
}
.newschet-back:hover,
.newschet-back:focus {
    border-color: #2f7fb8;
    color: #2f7fb8;
    text-decoration: none;
    outline: 0;
}
.newschet-card {
    padding: 16px;
    border: 1px solid #dfe6ec;
    border-radius: 8px;
    background: #fff;
    box-shadow: 0 8px 22px rgba(31, 45, 58, 0.05);
}
.newschet-card form {
    margin: 0;
}
.newschet-card table.table {
    margin-bottom: 12px;
    border: 1px solid #edf1f5;
    border-radius: 8px;
    background: #fff;
    overflow: hidden;
}
.newschet-card table.table > tbody > tr > td,
.newschet-card table.table > thead > tr > th {
    border-color: #edf1f5;
    padding: 10px !important;
    vertical-align: middle;
}
.newschet-card table.table > thead > tr > th {
    background: #eef3f7;
    color: #52616f;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
}
.newschet-card input[type="text"],
.newschet-card input[type="number"],
.newschet-card input[type="date"],
.newschet-card select,
.newschet-card textarea,
.newschet-card .form-control {
    min-height: 36px;
    border: 1px solid #cfd8e3;
    border-radius: 6px;
    box-shadow: none;
    color: #26313d;
    font-size: 14px;
}
.newschet-card input[type="checkbox"] {
    width: 18px;
    height: 18px;
    margin: 0;
}
.newschet-card input[type="submit"] {
    width: 100%;
    min-height: 42px;
    margin-top: 8px;
    border: 0;
    border-radius: 8px;
    background: #2f86c1;
    color: #fff;
    font-size: 16px;
    font-weight: 700;
}
.newschet-card input[type="submit"]:hover,
.newschet-card input[type="submit"]:focus {
    background: #2876aa;
    outline: 0;
}
.newschet-card #prodkschet {
    overflow-x: auto;
}
.newschet-card #tab {
    min-width: 560px;
    font-size: 13px;
}
.newschet-card #tab > tbody > tr > td,
.newschet-card #tab > thead > tr > th {
    padding: 5px 7px !important;
    line-height: 1.2;
}
.newschet-card #tab > thead > tr > th {
    font-size: 11px;
}
.newschet-card #tab .newschet-tarif-check {
    width: 28px;
    text-align: center;
}
.newschet-card #tab .newschet-tarif-price,
.newschet-card #tab .newschet-tarif-sum {
    width: 84px;
}
.newschet-card #tab .newschet-tarif-qty {
    width: 62px;
}
.newschet-card #tab input[type="checkbox"] {
    width: 16px;
    height: 16px;
}
.newschet-card #tab .newschet-qty-input {
    width: 56px !important;
    min-height: 28px;
    height: 28px;
    padding: 2px 5px;
    font-size: 13px;
}
.newschet-card #tab .newschet-total-sum {
    font-size: 14px;
}
.newschet-card #oldns {
    float: none !important;
    width: 100% !important;
    margin: 12px 0;
    padding: 12px;
    border: 1px solid #dfe6ec;
    border-radius: 8px;
    background: #f8fafb;
}
.newschet-card #oldns > div:first-child {
    float: none !important;
    width: auto !important;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.newschet-mode-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
}
.newschet-mode-label {
    margin: 0;
    color: #526170;
    font-size: 13px;
    font-weight: 700;
}
.newschet-mode-switch {
    display: inline-flex;
    padding: 3px;
    gap: 3px;
    border: 1px solid #d6dfe8;
    border-radius: 8px;
    background: #eef2f6;
}
.newschet-mode-button {
    min-width: 110px;
    padding: 8px 16px;
    border: 0;
    border-radius: 5px;
    background: transparent;
    color: #526170;
    font-size: 14px;
    font-weight: 600;
}
.newschet-mode-button[aria-pressed="true"] {
    background: #2f7fb8;
    color: #fff;
    box-shadow: 0 1px 3px #26313d26;
}
.newschet-mode-button:focus-visible { outline: 2px solid #236b9d; outline-offset: 2px; }
.newschet-old-input-row {
    display: flex;
    align-items: flex-end;
    gap: 12px;
    flex-wrap: wrap;
}
.newschet-old-input {
    flex: 1 1 260px;
    min-width: 220px;
}
.newschet-old-input label {
    display: block;
    margin: 0 0 6px;
    color: #526170;
    font-size: 13px;
    font-weight: 700;
}
.newschet-old-input input {
    width: 100%;
}
.newschet-old-status {
    flex: 1 1 320px;
    min-width: 240px;
    padding: 8px 0;
    color: #526170;
    font-size: 13px;
}
.newschet-create-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    width: 100%;
    margin: 16px 0;
}
.newschet-create-actions .btn {
    flex: 1 1 300px;
    min-height: 54px;
    padding: 14px 20px;
    font-size: 16px;
    font-weight: 600;
    white-space: normal;
}
.newschet-old-suggestions {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 8px;
    margin-top: 12px;
}
.newschet-old-card {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 10px;
    border: 1px solid #cfd8e3;
    border-radius: 8px;
    background: #fff;
}
.newschet-old-details { flex: 1; min-width: 0; }
.newschet-old-details summary {
    position: relative;
    padding-left: 18px;
    cursor: pointer;
    list-style: none;
    -webkit-user-select: none;
    user-select: none;
    font-size: 13px;
    color: #26313d;
}
/* Номера и суммы идут в одну строку, пока хватает ширины карточки. */
.newschet-old-details summary {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px 10px;
    min-height: 30px;
}
.newschet-old-details summary::-webkit-details-marker { display: none; }
.newschet-old-details summary::before {
    content: "";
    position: absolute;
    left: 2px;
    top: 11px;
    width: 6px;
    height: 6px;
    border-right: 2px solid #526170;
    border-bottom: 2px solid #526170;
    transform: rotate(-45deg);
}
.newschet-old-details[open] summary::before { transform: rotate(45deg); }
.newschet-old-details span {
    display: block;
    margin-top: 6px;
    color: #526170;
    overflow-wrap: anywhere;
}
.newschet-old-details summary span { margin-top: 0; }
.newschet-old-details summary .newschet-invoice-pair,
.newschet-old-details summary .newschet-old-date {
    display: inline-flex;
    align-items: center;
    min-height: 30px;
    padding: 5px 9px;
    border: 1px solid transparent;
    border-radius: 5px;
}
.newschet-old-details summary .newschet-invoice-pair {
    flex-wrap: wrap;
    gap: 4px 16px;
    background: #edf3fa;
    color: #274c72;
}
.newschet-old-details summary .newschet-old-date {
    border-color: #d7e0e9;
    background: #f3f6fa;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.newschet-old-details summary .newschet-invoice-kontur,
.newschet-old-details summary .newschet-old-shipment-date {
    background: #edf6f3;
    color: #286556;
}
.newschet-old-details summary .newschet-old-shipment-date { border-color: #b7d4cb; }
.newschet-old-details summary .newschet-invoice-amount {
    display: inline;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
    color: inherit;
}
.newschet-old-details summary .newschet-invoice-number { white-space: nowrap; }
.newschet-old-details summary .newschet-old-product {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    color: #26313d;
}
.newschet-old-product img,
.newschet-old-details summary .newschet-old-product-sprite {
    flex: 0 0 20px;
    width: 20px;
    height: 20px;
    object-fit: contain;
}
.newschet-old-product-sprite { background: url('/img/product_icons_20x20.png') 0 -300px no-repeat; }

.newschet-old-detail-body { padding: 8px 0 0 18px; font-size: 13px; }
.newschet-old-detail-section {
    margin-top: 10px;
    overflow: hidden;
    border: 1px solid #e3e9ef;
    border-radius: 6px;
}
.newschet-old-detail-section-title {
    display: block;
    padding: 6px 10px;
    background: #f3f6fa;
}
.newschet-old-tariff-list { margin: 0; padding: 0; list-style: none; }
.newschet-old-tariff { padding: 7px 10px; border-top: 1px solid #e3e9ef; }
.newschet-old-detail-body .newschet-old-tariff span { margin-top: 3px; }
.newschet-old-comment p {
    margin: 0;
    padding: 7px 10px;
    border-top: 1px solid #e3e9ef;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.newschet-old-card-actions {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    align-items: stretch;
    align-self: stretch;
    gap: 6px;
}
.newschet-old-details:not([open]) + .newschet-old-card-actions .newschet-old-open { display: none; }
.newschet-old-option,
.newschet-old-card-actions .newschet-old-open {
    padding: 5px 9px;
    border: 1px solid #cfd8e3;
    border-radius: 5px;
    background: #fff;
    color: #236b9d;
    font-size: 13px;
    text-align: center;
}
.newschet-old-option { flex: 0 0 auto; }
.newschet-old-option:hover,
.newschet-old-option:focus,
.newschet-old-card-actions .newschet-old-open:hover,
.newschet-old-card-actions .newschet-old-open:focus,
.newschet-old-option[aria-pressed="true"] { background: #edf6fc; border-color: #2f7fb8; }
.newschet-old-open { text-decoration: none; }
.newschet-old-open:hover, .newschet-old-open:focus { text-decoration: none; }
.newschet-tarif-row {
    transition: background 0.15s ease, box-shadow 0.15s ease;
}
.newschet-tarif-row.is-selected {
    background: #f3f9fd;
    box-shadow: inset 3px 0 0 #2f86c1;
}
.newschet-tarif-name {
    font-weight: 700;
}
.newschet-tarif-price,
.newschet-tarif-sum {
    white-space: nowrap;
}
.newschet-qty-input,
.newschet-discount-input {
    width: 74px !important;
    max-width: 100%;
    text-align: center;
}
.newschet-total-table {
    background: #f8fafb !important;
}
.newschet-total-row td {
    background: #eaf3f9;
    font-size: 15px;
}
.newschet-total-label {
    color: #26313d;
    font-size: 16px;
    font-weight: 800;
}
.newschet-discount-cell {
    white-space: nowrap;
}
.newschet-discount-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.newschet-total-sum {
    margin: 0;
    color: #1f6f9d;
    font-size: 18px;
    font-weight: 800;
    white-space: nowrap;
}
.newschet-card .av {
    margin-top: 12px;
    clear: both;
}
.newschet-card .av .form-control,
.newschet-card .newschet-av-panel {
    float: none !important;
    width: 100% !important;
    height: auto !important;
    min-height: 0;
    margin-bottom: 12px;
    padding: 12px;
}
.newschet-card .av label {
    color: #526170;
    font-size: 13px;
    line-height: 1.35;
}
.newschet-card .av select {
    max-width: 100%;
}
.newschet-av-panel {
    border: 1px solid #edf1f5;
    border-radius: 8px;
    background: #fff;
}
.newschet-av-row,
.newschet-dp-row {
    display: flex !important;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    width: 100% !important;
    min-height: 0 !important;
    height: auto !important;
    float: none !important;
    overflow: visible;
}
#dobp.newschet-av-panel {
    display: grid !important;
    gap: 8px;
    overflow: visible;
}
.newschet-dp-row {
    display: grid !important;
    grid-template-columns: minmax(250px, 1.35fr) minmax(190px, 0.8fr) auto;
    padding: 7px 8px !important;
    border: 1px solid #edf1f5;
    border-radius: 8px;
    background: #f8fafb;
}
.newschet-av-product,
.newschet-av-field {
    display: inline-flex !important;
    align-items: center;
    gap: 7px;
    width: auto !important;
    height: auto !important;
    min-height: 32px;
    float: none !important;
    margin: 0 !important;
    padding: 0 !important;
}
.newschet-av-product {
    flex: 1 1 330px;
    min-width: 230px;
    color: #26313d;
    font-weight: 800;
}
.newschet-av-product span {
    color: #526170;
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
}
.newschet-av-product strong {
    display: inline-block;
    min-width: 0;
    overflow-wrap: anywhere;
}
.newschet-av-field label {
    width: auto !important;
    margin: 0 !important;
    padding: 0 !important;
    color: #26313d !important;
    font-size: 12px !important;
    font-weight: 800;
    white-space: nowrap;
}
.newschet-av-field select,
.newschet-av-field input {
    width: auto !important;
    min-width: 0;
    min-height: 32px !important;
    height: 32px !important;
    margin: 0 !important;
    padding: 4px 8px !important;
    font-size: 13px !important;
}
.newschet-av-type {
    flex: 0 0 280px;
}
.newschet-dp-product {
    display: grid !important;
    grid-template-columns: auto auto minmax(150px, 1fr);
    flex: 1 1 320px;
    min-width: 0;
}
.newschet-dp-select-wrap {
    min-width: 0;
}
.newschet-dp-select-wrap select {
    width: 100% !important;
}
.newschet-dp-type {
    display: grid !important;
    grid-template-columns: auto minmax(130px, 1fr);
    flex: 0 0 220px;
    min-width: 0;
}
.newschet-av-services {
    flex: 1 1 100%;
    width: 100% !important;
    margin-top: 4px !important;
    padding-top: 8px !important;
    border-top: 1px solid #edf1f5;
}
.newschet-dp-services {
    grid-column: 1 / -1;
}
.newschet-av-services > div {
    flex: 1 1 220px;
}
.newschet-av-services select {
    width: 100% !important;
}
.newschet-av-sht,
.newschet-dp-sht {
    flex: 0 0 auto;
    display: grid !important;
    grid-template-columns: auto 56px;
    min-width: 0;
}
.newschet-av-sht input,
.newschet-dp-sht input {
    width: 56px !important;
    min-width: 56px;
    text-align: center;
}
.newschet-add-dp-button {
    min-height: 32px;
    padding: 5px 9px;
    border: 1px solid #cfd8e3;
    border-radius: 6px;
    background: #fff;
    color: #2f7fb8;
    font-size: 13px;
    font-weight: 800;
    line-height: 1;
}
.newschet-is-hidden {
    display: none !important;
}
.newschet-card #countdisplay {
    display: none !important;
}
@media (max-width: 860px) {
    .newschet-page {
        margin-top: 64px;
        padding: 0 10px;
    }
    .newschet-page.is-embedded {
        margin-top: 10px;
    }
    .newschet-titlebar {
        align-items: flex-start;
        flex-direction: column;
        padding: 14px;
    }
    .newschet-back {
        width: 100%;
    }
    .newschet-card {
        padding: 12px;
    }
    .newschet-mode-row,
    .newschet-old-input-row {
        align-items: stretch;
        flex-direction: column;
    }
    .newschet-mode-switch,
    .newschet-old-input,
    .newschet-old-status {
        width: 100%;
        min-width: 0;
    }
    .newschet-card .av [style*="float: left"] {
        float: none !important;
        width: 100% !important;
        height: auto !important;
        margin-left: 0 !important;
        padding-left: 0 !important;
    }
    .newschet-card .av select[style],
    .newschet-card .av input[style] {
        width: 100% !important;
        margin-left: 0 !important;
    }
    .newschet-av-row,
    .newschet-dp-row {
        flex-wrap: wrap;
        grid-template-columns: 1fr;
        overflow: visible;
    }
    .newschet-av-product,
    .newschet-av-type,
    .newschet-dp-product,
    .newschet-dp-type {
        flex: 1 1 100%;
        min-width: 0;
    }
}
@media (max-width: 560px) {
    .newschet-title-main {
        align-items: flex-start;
    }
    .newschet-titlebar h1 {
        font-size: 20px;
    }
    .newschet-card table.table > tbody > tr > td {
        display: block;
        width: 100% !important;
    }
    .newschet-card #tab > tbody > tr > td,
    .newschet-card #tab > thead > tr > th,
    .newschet-card .newschet-total-table > tbody > tr > td {
        display: table-cell;
        width: auto !important;
    }
}
</style>
</head>
<body class="newschet-modern">
<div id="schetLoadingOverlay" class="schet-loading-overlay<?php if ($schetLoadingVisible) { echo ' is-visible'; } ?>">
    <div class="schet-loading-card">
        <div class="schet-loading-spinner"></div>
        <div id="schetLoadingTitle" class="schet-loading-title"><?php echo $schetLoadingTitle; ?></div>
        <div class="schet-loading-text">Пожалуйста, подождите. Анкета откроется автоматически.</div>
    </div>
</div>
<?php
if ($schetLoadingVisible) {
    echo str_repeat(' ', 2048);
    @ob_flush();
    @flush();
}
?>
<?php
if($newschetEmbedded){
    echo '<script src="/js/jquery-1.11.0.min.js"></script><script src="/js/jquery-live-compat.js?v=1"></script>';
}else{
    include 'header.php';
}
?>
<div class="container newschet-page<?php if ($newschetEmbedded) { echo ' is-embedded'; } ?>">
<div class="row">

<?php
if(isset($_GET['rand'])){
    echo '<div class="col-md-12 newschet-main">';
}else{
    echo '<div class="col-md-8 newschet-main">';
}
?>

<div class="newschet-titlebar">
    <div class="newschet-title-main">
        <span class="newschet-product-icon<?php if ($newschetIconIsSprite) { echo ' is-sprite'; } ?>" style="background-image: url('<?php echo newschet_h($newschetIconUrl); ?>'); background-position: <?php echo $newschetIconIsSprite ? '7px -300px' : 'center'; ?>;"></span>
        <div>
            <div class="newschet-eyebrow">Выставление счета</div>
            <h1><?php echo newschet_h(isset($newschetProduct['name']) ? $newschetProduct['name'] : ''); ?></h1>
            <div class="newschet-client"><?php echo newschet_h(isset($newschetClient['naim']) ? $newschetClient['naim'] : ''); ?><?php if (!empty($newschetService['name'])) { ?> · <?php echo newschet_h($newschetService['name']); ?><?php } ?></div>
        </div>
    </div>
    <a class="newschet-back" href="<?php echo newschet_h($newschetBackHref); ?>"><span class="glyphicon glyphicon-chevron-left" aria-hidden="true"></span>&nbsp;Назад к продуктам</a>
</div>

<div class="bs-example newschet-card">
<?php
$id = (int)$_GET['parent']; // приводим к int
$person = $newschetProduct ? $newschetProduct : mysql_fetch_assoc(mysql_query("SELECT * FROM `produkti` WHERE id = $id"));

// tip → uslugi
$tip    = isset($_GET['tip']) ? (int)$_GET['tip'] : 0;
$usluga = $newschetService ? $newschetService : mysql_fetch_assoc(mysql_query("SELECT * FROM `uslugi` WHERE `id` = $tip"));

if ($usluga && $usluga['nds'] !== '' && $usluga['nds'] !== 'none' && $usluga['nds'] !== null) {
    $nds = "'" . mysql_real_escape_string($usluga['nds']) . "'";
} else {
    // в базе будет именно NULL
    $nds = "NULL";
}

?>
<?php
if(isset($_GET['rand'])){
$shetrand = $_GET['rand'];
}else{
$shetrand = '';
}
$sujmdfhsd = '';
$schetNs = '';

$qs = mysql_query("SELECT count(*) FROM schet WHERE idkli = '".$_GET['id']."' AND produkt = '".$_GET['parent']."'");
$newschetExistingCount = mysql_result($qs, 0);
$qs = mysql_query("SELECT * FROM schet WHERE idkli = '".$_GET['id']."' ORDER BY id DESC LIMIT 1");
$ps = mysql_fetch_array($qs);
$zs = $ps['nomerschet'] + 1;

$qre = "SELECT * FROM `produkti` WHERE id =$_GET[parent]";
$resultre = mysql_query($qre);
$personre = mysql_fetch_array($resultre);

function newschet_redirect_after_save($url, $userId, $previousSchetRand)
{
    echo '<script>';
    if ($previousSchetRand !== null) {
        $storageKey = json_encode('voovi:invoice-renewal-saved:'.(int)$userId);
        echo 'try { window.localStorage.setItem('.$storageKey.', Date.now()+":"+Math.random()); } catch (error) {}';
    }
    echo 'window.location.href='.json_encode($url).';</script>';
}

try {
if(isset($_POST['submitsch'])){
    $creatingKonturInvoice = $_POST['submitsch'] === 'kontur' || !empty($konturPackageAction);
    if ($creatingKonturInvoice) {
        $_POST['url'] = $_POST['priceks'] = $_POST['nomerschetks'] = '';
        $_POST['agency_payload'] = '[]';
        unset($_POST['agency_confirmed'], $_POST['agency_cancel_intent'], $_POST['agency_other_supplier']);
    }
    $validatedTariffs = voovi_validate_schet_tariffs($_GET['parent'], '', $_POST);
    $_POST['skidka'] = voovi_invoice_discount_for_storage(isset($_POST['skidka']) ? $_POST['skidka'] : '0');
    $_POST['aallsumm'] = voovi_invoice_form_total($validatedTariffs, $_POST);
    $rowazaza = $validatedTariffs[0];
    $isNewSchet = isset($_POST['schet_mode']) && $_POST['schet_mode'] === '1';
    $_POST['nsold'] = !$isNewSchet && isset($_POST['nsold']) ? $_POST['nsold'] : '';
    voovi_schet_previous_rand($_POST['nsold'], $newschetClientId, $newschetProductId, $fromSavoirProducts);

	//if($_GET['parent']==319&&$_POST['kol_opis']==""||$_GET['parent']==400&&$_POST['kol_opis']=="" ||$_GET['parent']==391&&$_POST['kol_opis']==""&&$_GET['parent']==319)
    if (in_array($_GET['parent'], [319, 400, 391, 426, 428, 427]) && $_POST['kol_opis'] == "")
	{
		throw new VooviSchetException('Укажите количество строк в описи.');
	}
		else
		{
        $schetIdentity = voovi_begin_schet_creation(isset($_POST['creation_token']) ? $_POST['creation_token'] : '', $schetFormScope, $userdata, $newschetClientId);
        if (!empty($konturPackageAction)) {
            $_SESSION['kontur_pending_package'][$schetIdentity['rand']] = $konturPackageAction;
            session_write_close();
        }
        // Форму Контура открываем только после успешного сохранения счёта Voovi.
        $newschetAfterCreateUrl = $creatingKonturInvoice
            ? '/kontur_invoice.php?'.http_build_query(array('rand'=>$schetIdentity['rand']))
            : ($fromSavoirProducts ? $savoirProductsUrl : '/kartklient.php?id='.$newschetClientId);
        if ($schetIdentity['reused']) {
            echo '<script>window.location.href='.json_encode($newschetAfterCreateUrl).';</script>';
            exit;
        }
        $previousSchetRand = voovi_schet_previous_rand($_POST['nsold'], $newschetClientId, $newschetProductId, $fromSavoirProducts);
        if ($fromSavoirProducts && $previousSchetRand !== null) {
            $number = mysql_real_escape_string($_POST['nsold']);
            $prefix = mysql_real_escape_string(substr($_POST['nsold'], 0, VOOVI_LEGACY_RENEWAL_NUMBER_LENGTH));
            $length = VOOVI_LEGACY_RENEWAL_NUMBER_LENGTH;
            if ($prefix !== $number) {
                $matchingPrefix = voovi_schet_query(
                    "SELECT ns FROM schet WHERE idkli=".$newschetClientId." AND produkt=".$newschetProductId."
                       AND del='0' AND LEFT(ns,".$length.")='".$prefix."' AND ns<>'".$number."' LIMIT 1 FOR UPDATE"
                );
                if (mysql_fetch_row($matchingPrefix)) {
                    throw new VooviSchetException('У нескольких счетов совпадает начало номера. Система не может однозначно связать продление с этим счётом.');
                }
            }
            $savoirSuccessors = voovi_schet_query(
                "SELECT rand FROM schet WHERE idkli=".$newschetClientId." AND produkt=".$newschetProductId."
                   AND del='0' AND shetold IN ('".$number."', '".$prefix."')
                   AND ns NOT IN ('','0') AND rand NOT IN ('','0','".mysql_real_escape_string($previousSchetRand)."')
                 GROUP BY rand HAVING MAX(".company_savoir_renewal_source_blocked_sql().")=0 LIMIT 1 FOR UPDATE"
            );
            if (mysql_fetch_row($savoirSuccessors)) {
                throw new VooviSchetException('На продление этого счёта уже выставлен новый счёт. Проверьте его статус в карте продуктов.');
            }
        }
        $serviceType = $previousSchetRand !== null ? '1' : '0';
        $shetrand = $schetIdentity['rand'];
        $sujmdfhsd = $schetIdentity['kolichschet'];
        $schetNs = $schetIdentity['ns'];
        $_POST['shetrand'] = $shetrand;
	if($_POST['dog'] == 2){
		if(!empty($_POST['checkl']))
		{
			$checkl=1;
		}
		else
		{
			$checkl=0;
		}
		if($_GET['parent']==319||$_GET['parent']==400||$_GET['parent']==391)
		{
			$sos_opis=$_POST['sos_opis'];
			$kol_opis=$_POST['kol_opis'];
		}
		else
		{
			$sos_opis=0;
			$kol_opis=0;
		}
		if($_POST['nsold']!=""&&$_POST['nsold']!="0")
		{
			if($_POST['priceks']!=""&&$_POST['priceks']!="0")
			{
					$komenti = "UPDATE schet SET `prodlenks`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
		            voovi_schet_query($komenti);
			}
			if($_POST['aallsumm']!=""&&$_POST['aallsumm']!="0")
			{
			    if($_POST['skidka']=="100")
                {
                    $komentis = "UPDATE schet SET `prodlens`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
                    voovi_schet_query($komentis);
                }
			        $komenti = "UPDATE schet SET `prodlens`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
		            voovi_schet_query($komenti);
			}
		}
		$agent=htmlspecialchars($_POST["agent"]);
		$ogrn = "SELECT * FROM ogrn WHERE inn ='".$_GET['inn']."' AND kpp ='".$_GET['kpp']."' ";
		$rogrn = voovi_schet_query($ogrn);
		$pogrn = mysql_fetch_array($rogrn);
		$inn = $pogrn['inn'];
		$kpp = $pogrn['kpp'];
		$naim = $pogrn['naim'];
			$qrand = "SELECT sortir FROM `schet` ORDER BY sortir DESC LIMIT 1";
		$resultrand = voovi_schet_query($qrand);
		$personrand = mysql_fetch_array($resultrand);		
		echo $personrand['sortir'];
		$var = $personrand['sortir'] + 1;
		$qs = "SELECT count(*) FROM schet WHERE idkli = '".$_GET['id']."' AND produkt = '".$_GET['parent']."'";
		$rs = voovi_schet_query($qs);
		$ps = mysql_result($rs, 0);
		$zs = $ps['nomerchet']+ 1;
			$azaza = "INSERT INTO `schet` (
            `ns`,
			`shetold`,
				`idkli`,
			`sortir`,
			`otdel`,
			`filial`,
			`god`,
			`nomerdog`,
			`nomerschet`,
			`kolichschet`,
			`nomerschetks`,
			`kvo`,
			`prod`,
			`goroddd`,
			`prodlen`,
			`skidka`,
			`priceks`,
			`ogrn`,
			`name`,
			`inn`,
			`kpp`,
			`produkt`,
			`kto`,
			`data`,
			`d`,
			`m`,
			`y`,
			`time`,
			`rand`,
			`oferta`,
			`tell`,
			`url`,
			`agent`,
			`Lagent`,
			`sos_opis`,
			`kol_opis`,
		    `nds`
			) VALUES (
            '".$schetNs."',
			'$_POST[nsold]',
				'".$_GET['id']."',
			'".$var."',
			'".$userdata['otdel']."',
			'".$userdata['filial']."',
			'".date("y")."',
			'В КС',
			'В КС',
			'".$sujmdfhsd."',
			'$_POST[nomerschetks]',
			'".$_POST["input".$rowazaza['id']]."',
			'".$rowazaza['id']."',
			'$_POST[goroddd]',
			'".$serviceType."',
			'$_POST[skidka]',
			'$_POST[priceks]',
			'".$_GET['ogrn']."',
			'".$naim."',
			'".$_GET['inn']."',
			'".$_GET['kpp']."',
			'$_GET[parent]',
			'".$userdata['users_id']."',
			'".date("d.m.y в H:i")."',
			'".date("d")."',
			'".date("m")."',
			'".date("Y")."',
			'".date("H:i")."',
			'$_POST[shetrand]',
			'$_POST[dog]',
			'$_POST[tel]',
			'$_POST[url]',
			'$agent',
			'$checkl',
			'$_POST[sos_opis]',
			'$_POST[kol_opis]',
            $nds
		)";
		voovi_schet_query($azaza);
        $data_documents_str = "INSERT INTO `document_data` (
		`rand`,
		`d_bill`,
		`d_contract`,
		`d_specification`,
		`d_act`,
		`d_tn`
		) VALUES (
		'$_POST[shetrand]',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."'
		)";
        voovi_schet_query($data_documents_str);
        $messaeLog = ' Пользователь ' . $userdata['users_id'] . ' GET[rand] ' . $_GET['rand'] . ' $shetrand ' . $shetrand . ' $_POST[shetrand] ' . $_POST['shetrand']
            . ' kolichschet ' . $sujmdfhsd . ' $zs ' . $zs . ' $_POST[submitsch] ' . $_POST['submitsch'] . ' $_POST[dog] '
            . $_POST['dog'];
        error_log(date('Y-m-d H:i:s') . $messaeLog . PHP_EOL, 3, 'log/voovi.log');
            voovi_capture_invoice_prices($shetrand, $validatedTariffs);
			voovi_agency_save_from_form($shetrand, $newschetProductId, $_POST, $userdata['users_id'], null);
        voovi_schet_commit($shetrand);
        newschet_redirect_after_save($newschetAfterCreateUrl, $userdata['users_id'], $previousSchetRand);
	}
    else{
		$aktivn = "INSERT INTO `aktivn` (`data`,`deistvie`,`users`,`gmd`,`tip`) VALUES ('". date("d.m.Y; H:i:s") ."','Новый счет','".$userdata['users_id']."','".date("Ymd")."','')";
		voovi_schet_query($aktivn);

		$qe = "SELECT * FROM dogovor ORDER BY nomer DESC LIMIT 1";
		$re = voovi_schet_query($qe);
		$pe = mysql_fetch_array($re);
		$ze = $pe['nomer']+ 1;

		$qrand = "SELECT sortir FROM `schet` ORDER BY sortir DESC LIMIT 1";
		$resultrand = voovi_schet_query($qrand);
		$personrand = mysql_fetch_array($resultrand);
							
		echo $personrand['sortir'];
		$var = $personrand['sortir'] + 1;

		$ogrn = "SELECT * FROM ogrn WHERE id =".$_GET['id'];
		$rogrn = voovi_schet_query($ogrn);
		$pogrn = mysql_fetch_array($rogrn);
		$inn = $pogrn['inn'];
		$kpp = $pogrn['kpp'];
		$naim = $pogrn['naim'];

		if($_POST['dog'] == 0){
		$u = "INSERT INTO `dogovor` (
		`god`,
		`filial`,
		`otdel`,
		`nomer`,
		`ogrn`
		) VALUES (
		'".date("Y")."',
		'".$userdata['filial']."',
		'".$userdata['otdel']."',
		'".$ze."',
		'".$_GET['id']."'
		)";
		voovi_schet_query($u);
		}
		$qazaza = voovi_schet_query(voovi_tarif_schet_query($_GET['parent'], isset($_GET['rand']) ? $_GET['rand'] : ''));
		while($rowazaza = mysql_fetch_array($qazaza)) {
		if($_POST[$rowazaza['id']] == 1){
			
		if(!empty($_POST['checkl']))
		{
			$checkl=1;
		}
		else
		{
			$checkl=0;
		}
		if($_GET['parent']==319||$_GET['parent']==400||$_GET['parent']==391)
		{
			$sos_opis=$_POST['sos_opis'];
			$kol_opis=$_POST['kol_opis'];
		}
		else
		{
			$sos_opis=0;
			$kol_opis=0;
		}
		if($_POST['nsold']!=""&&$_POST['nsold']!="0")
		{
		if($_POST['priceks']!=""&&$_POST['priceks']!="0")
			{
					$koment = "UPDATE schet SET `prodlens`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
		            voovi_schet_query($koment);
			}
        if($_POST['aallsumm']!=""&&$_POST['aallsumm']!="0")
			{
                if($_POST['skidka']=="100")
                {
                    $komentis = "UPDATE schet SET `prodlens`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
                    voovi_schet_query($komentis);
                }
			$komenti = "UPDATE schet SET `prodlenks`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
		            voovi_schet_query($komenti);
			}
		}
		$pkvo = $rowazaza;
        $agent=htmlspecialchars($_POST["agent"]);
			$azaza = "INSERT INTO `schet` (
            `ns`,
			`shetold`,
			`gen`,
		`idkli`,
		`sortir`,
		`otdel`,
		`filial`,
		`god`,
		`nomerdog`,
		`nomerschet`,
		`kolichschet`,
		`nomerschetks`,
		`kvo`,
		`prod`,
		`kvogorod`,
		`goroddd`,
		`prodlen`,
		`skidka`,
		`price`,
		`priceks`,
		`ogrn`,
		`name`,
		`inn`,
		`kpp`,
		`produkt`,
		`kto`,
		`data`,
		`d`,
		`m`,
		`y`,
		`time`,
		`rand`,
		`oferta`,
		`tell`,
		`url`,
		`agent`,
		`Lagent`,
		`sos_opis`,
		`kol_opis`,
		`nds`
			) VALUES (
            '".$schetNs."',
			'$_POST[nsold]',
			'".$pkvo['gen']."',
		'$_GET[id]',
		'".$var."',
		'".$userdata['otdel']."',
		'".$userdata['filial']."',
		'".date("y")."',
		'".$ze."',
		'".$zs."',
		'".$sujmdfhsd."',
		'$_POST[nomerschetks]',
		'".$_POST["input".$rowazaza['id']]."',
		'".$rowazaza['id']."',
		'$_POST[kvogorod]',
		'$_POST[goroddd]',
		'".$serviceType."',
		'$_POST[skidka]',
		'$_POST[aallsumm]',
		'$_POST[priceks]',
		'".$_GET['ogrn']."',
		'".$naim."',
		'".$inn."',
		'".$kpp."',
		'$_GET[parent]',
		'".$userdata['users_id']."',
		'".date("d.m.y в H:i")."',
		'".date("d")."',
		'".date("m")."',
		'".date("Y")."',
		'".date("H:i")."',
		'$_POST[shetrand]',
		'$_POST[dog]',
		'$_POST[tel]',
		'$_POST[url]',
		'$agent',
		'$checkl',
		'$_POST[sos_opis]',
        '$_POST[kol_opis]',
        $nds
		)";
		voovi_schet_query($azaza);


		}
		}

        $data_documents_str = "INSERT INTO `document_data` (
		`rand`,
		`d_bill`,
		`d_contract`,
		`d_specification`,
		`d_act`,
		`d_tn`
		) VALUES (
		'$_POST[shetrand]',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."'
		)";
        voovi_schet_query($data_documents_str);
        $messaeLog = ' Пользователь ' . $userdata['users_id'] . ' GET[rand] ' . $_GET['rand'] . ' $shetrand ' . $shetrand . ' $_POST[shetrand] ' . $_POST['shetrand']
            . ' kolichschet ' . $sujmdfhsd . ' $zs ' . $zs . ' $_POST[submitsch] ' . $_POST['submitsch'] . ' $_POST[dog] '
            . $_POST['dog'];
        error_log(date('Y-m-d H:i:s') . $messaeLog . PHP_EOL, 3, 'log/voovi.log');
        voovi_capture_invoice_prices($shetrand, $validatedTariffs);
        voovi_agency_save_from_form($shetrand, $newschetProductId, $_POST, $userdata['users_id'], null);
        voovi_schet_commit($shetrand);
        newschet_redirect_after_save($newschetAfterCreateUrl, $userdata['users_id'], $previousSchetRand);

		$mamba = voovi_tarif_schet_query($_GET['parent'], isset($_GET['rand']) ? $_GET['rand'] : '');
		$rmamba = voovi_schet_query($mamba);
		$pmamba = mysql_fetch_array($rmamba);
		$pkvo = $pmamba;
		$agent=htmlspecialchars($_POST["agent"]);
		if($_POST[$pmamba['id']] != 1){
		if(!empty($_POST['goroddd'])){
			if(!empty($_POST['checkl']))
		{
			$checkl=1;
		}
		    else
		{
			$checkl=0;
		}
			if($_GET['parent']==319||$_GET['parent']==400||$_GET['parent']==391)
		{
			$sos_opis=$_POST['sos_opis'];
			$kol_opis=$_POST['kol_opis'];
		}
		    else
		{
			$sos_opis=0;
			$kol_opis=0;
		}	
		if($_POST['nsold']!=""&&$_POST['nsold']!="0")
		{
			if($_POST['priceks']!=""&&$_POST['priceks']!="0")
			{
					$koment = "UPDATE schet SET `prodlens`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
		            voovi_schet_query($koment);
			}
			if($_POST['aallsumm']!=""&&$_POST['aallsumm']!="0")
			{
                if($_POST['skidka']=="100")
                {
                    $komentis = "UPDATE schet SET `prodlens`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
                    voovi_schet_query($komentis);
                }
			$komenti = "UPDATE schet SET `prodlenks`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
		            voovi_schet_query($komenti);
			}
		}
		//------------------------------------------------------------------------
			$azazai = "INSERT INTO `schet` (
            `ns`,
			`shetold`,
			`gen`,
		`idkli`,
		`sortir`,
		`otdel`,
		`filial`,
		`god`,
		`nomerdog`,
		`nomerschet`,
		`kolichschet`,
		`nomerschetks`,
		`kvo`,
		`prod`,
		`kvogorod`,
		`goroddd`,
		`prodlen`,
		`skidka`,
		`price`,
		`priceks`,
		`ogrn`,
		`name`,
		`inn`,
		`kpp`,
		`produkt`,
		`kto`,
		`data`,
		`d`,
		`m`,
		`y`,
		`time`,
		`rand`,
		`oferta`,
		`tell`,
		`url`,
		`agent`,
		`Lagent`,
		`sos_opis`,
		`kol_opis`,
		`nds`
			) VALUES (
            '".$schetNs."',
			'$_POST[nsold]',
			'".$pkvo['gen']."',
		'$_GET[id]',
		'".$var."',
		'".$userdata['otdel']."',
		'".$userdata['filial']."',
		'".date("y")."',
		'".$ze."',
		'".$zs."',
		'".$sujmdfhsd."',
		'$_POST[nomerschetks]',
		'".$_POST["input".$rowazaza['id']]."',
		'".$rowazaza['id']."',
		'$_POST[kvogorod]',
		'$_POST[goroddd]',
		'".$serviceType."',
		'$_POST[skidka]',
		'$_POST[aallsumm]',
		'$_POST[priceks]',
		'".$_GET['ogrn']."',
		'".$naim."',
		'".$inn."',
		'".$kpp."',
		'$_GET[parent]',
		'".$userdata['users_id']."',
		'".date("d.m.y в H:i")."',
		'".date("d")."',
		'".date("m")."',
		'".date("Y")."',
		'".date("H:i")."',
		'$_POST[shetrand]',
		'$_POST[dog]',
		'$_POST[tel]',
		'$_POST[url]',
		'$agent',
		'$chekl',
		'$_POST[sos_opis]',
	    '$_POST[kol_opis]',
        $nds
		)";
		voovi_schet_query($azazai);

        $data_documents_str = "INSERT INTO `document_data` (
		`rand`,
		`d_bill`,
		`d_contract`,
		`d_specification`,
		`d_act`,
		`d_tn`
		) VALUES (
		'$_POST[shetrand]',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."',
		'".date("y-m-d")."'
		)";
        voovi_schet_query($data_documents_str);
            $messaeLog = ' Пользователь ' . $userdata['users_id'] . ' GET[rand] ' . $_GET['rand'] . ' $shetrand ' . $shetrand . ' $_POST[shetrand] ' . $_POST['shetrand']
                . ' kolichschet ' . $sujmdfhsd . ' $zs ' . $zs . ' $_POST[submitsch] ' . $_POST['submitsch'] . ' $_POST[dog] '
                . $_POST['dog'];
            error_log(date('Y-m-d H:i:s') . $messaeLog . PHP_EOL, 3, 'log/voovi.log');
            voovi_capture_invoice_prices($shetrand, $validatedTariffs);
            voovi_agency_save_from_form($shetrand, $newschetProductId, $_POST, $userdata['users_id'], null);
        voovi_schet_commit($shetrand);
        newschet_redirect_after_save($newschetAfterCreateUrl, $userdata['users_id'], $previousSchetRand);
		//---------------------------------------------------------------------------
		}
		}



	}

	}
}


if(isset($_POST['submitsave'])){

    $validatedTariffs = voovi_validate_schet_tariffs($_GET['parent'], $pestar['rand'], $_POST);
    $_POST['skidka'] = voovi_invoice_discount_for_storage(isset($_POST['skidka']) ? $_POST['skidka'] : '0');
    $_POST['aallsumm'] = voovi_invoice_form_total($validatedTariffs, $_POST);
    $shetrand = $pestar['rand'];
    $sujmdfhsd = $pestar['kolichschet'];
    voovi_schet_request_key(isset($_POST['creation_token']) ? $_POST['creation_token'] : '', $schetFormScope, $userdata);
    $schetNs = voovi_begin_schet_edit($shetrand);
    $previousSchetRand = voovi_schet_previous_rand(isset($_POST['nsold']) ? $_POST['nsold'] : '', $newschetClientId, $newschetProductId);
    $_POST['shetrand'] = $shetrand;

	$aktivn = "INSERT INTO `aktivn` (`data`,`deistvie`,`users`,`gmd`,`tip`) VALUES ('". date("d.m.Y; H:i:s") ."','Счет изменен','".$userdata['users_id']."','".date("Ymd")."','')";
voovi_schet_query($aktivn);

if (voovi_schet_has_registered_goods($shetrand)) { throw new VooviSchetException('К счёту привязаны товары. Сначала отвяжите их в рег. карте.'); }
$previousAgency = null;
if (isset($_POST['agency_payload'])) {
    $previousAgencyHeader = voovi_agency_invoice_header($shetrand);
    $previousAgency = voovi_agency_context($shetrand, $previousAgencyHeader['inn'],
        $previousAgencyHeader['nomerschetks'], $previousAgencyHeader['url']);
    $previousAgency['requisites'] = $previousAgencyHeader;
}

$ogrn = "SELECT * FROM ogrn WHERE id =".$_GET['id'];
$rogrn = voovi_schet_query($ogrn);
$pogrn = mysql_fetch_array($rogrn);
$inn = $pogrn['inn'];
$kpp = $pogrn['kpp'];
$naim = $pogrn['naim'];
if($_POST['nsold']!=""&&$_POST['nsold']!="0")
		{
			if($_POST['priceks']!=""&&$_POST['priceks']!="0")
			{
					$koment = "UPDATE schet SET `prodlens`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
		            voovi_schet_query($koment);
			}
			if($_POST['aallsumm']!=""&&$_POST['aallsumm']!="0")
			{
			$komenti = "UPDATE schet SET `prodlenks`='1' WHERE rand='".mysql_real_escape_string($previousSchetRand)."'";
		            voovi_schet_query($komenti);
			}
		}
$changes = array('produkt'=>(string)$newschetProductId);
foreach (array('nsold'=>'shetold','kvogorod'=>'kvogorod','goroddd'=>'goroddd','skidka'=>'skidka',
    'aallsumm'=>'price','priceks'=>'priceks','nomerschetks'=>'nomerschetks','tel'=>'tell','url'=>'url','agent'=>'agent') as $input=>$field) {
    if (isset($_POST[$input]) && is_string($_POST[$input])) { $changes[$field] = $_POST[$input]; }
}
foreach ($validatedTariffs as &$tariff) { $tariff['quantity'] = str_replace(',', '.', $_POST['input'.$tariff['id']]); }
unset($tariff);
voovi_replace_schet_tariffs($shetrand, $validatedTariffs, $changes);
    $messaeLog = ' Пользователь ' . $userdata['users_id'] . ' GET[rand] ' . $_GET['rand'] . ' $shetrand ' . $shetrand . ' $_POST[shetrand] ' . $_POST['shetrand']
        . ' kolichschet ' . $sujmdfhsd . ' $zs ' . $zs . ' $_POST[submitsch] ' . $_POST['submitsch'] . ' $_POST[dog] '
        . $_POST['dog'];
    error_log(date('Y-m-d H:i:s') . ' ' . $messaeLog . PHP_EOL, 3, 'log/voovi.log');
voovi_capture_invoice_prices($shetrand, $validatedTariffs);
voovi_agency_save_from_form($shetrand, $newschetProductId, $_POST, $userdata['users_id'], $previousAgency);
voovi_schet_commit($shetrand);
newschet_redirect_after_save('/kartklient.php?id='.$newschetClientId, $userdata['users_id'], $previousSchetRand);


}
} catch (Exception $error) {
    voovi_schet_render_error($error);
}

$depo = "SELECT * FROM schet WHERE del = '0' AND rand ='".$_GET['rand']."'";
$rdepo = mysql_query($depo);
$pdepo = mysql_fetch_array($rdepo);

$newschetOldSchetOptions = array();
$newschetRefusal = company_invoice_refusal_sql();
$newschetOldSchetQuery = mysql_query(
    "SELECT s.ns, s.nomerschetks, s.data, s.d, s.m, s.y, s.akt_date, s.koment, s.price, s.priceks, s.rand,
            TRIM(CONCAT_WS(' ', u.f_name, u.l_name, u.o_name)) AS manager_name
     FROM schet s
     LEFT JOIN users u ON u.users_id = s.kto
     INNER JOIN (
         SELECT MAX(id) AS max_id
         FROM schet
         WHERE del = '0'
           AND idkli = '".$newschetClientId."'
           AND produkt = '".$newschetProductId."'
           AND ns IS NOT NULL
           AND ns != ''
         GROUP BY ns
         HAVING MAX(CASE WHEN prodlens = '1' OR prodlenks = '1' THEN 1 ELSE 0 END) = 0
            AND MAX(CASE WHEN ".$newschetRefusal." THEN 1 ELSE 0 END) = 0
     ) last_schet ON last_schet.max_id = s.id
     ORDER BY s.id DESC
     LIMIT 20"
);
if ($newschetOldSchetQuery) {
    while ($newschetOldSchet = mysql_fetch_assoc($newschetOldSchetQuery)) {
        $newschetOldSchetOptions[] = $newschetOldSchet;
    }
}
$newschetOldSchetLines = array();
$newschetOldLatestComments = array();
if (count($newschetOldSchetOptions) > 0) {
    $newschetOldRands = array();
    foreach ($newschetOldSchetOptions as $newschetOldSchet) {
        $newschetOldRands[] = "'".mysql_real_escape_string($newschetOldSchet['rand'])."'";
    }
    $newschetOldRandSql = implode(',', $newschetOldRands);
    $newschetOldLinesQuery = mysql_query(
        "SELECT s.rand, s.kvo, s.datasert, s.dataprod, t.name AS tariff_name
         FROM schet s LEFT JOIN tarif t ON t.id = s.prod
         WHERE s.`del` = '0' AND s.idkli = '".$newschetClientId."'
           AND s.produkt = '".$newschetProductId."'
           AND s.rand IN (".$newschetOldRandSql.") ORDER BY s.id"
    );
    if ($newschetOldLinesQuery) {
        while ($newschetOldLine = mysql_fetch_assoc($newschetOldLinesQuery)) {
            $newschetOldSchetLines[$newschetOldLine['rand']][] = $newschetOldLine;
        }
    }
    $newschetOldCommentsQuery = mysql_query(
        "SELECT c.schet, c.komment FROM schetoldkomment c
         INNER JOIN (
             SELECT schet, MAX(id) AS max_id FROM schetoldkomment
             WHERE schet IN (".$newschetOldRandSql.") GROUP BY schet
         ) latest ON latest.max_id = c.id"
    );
    if ($newschetOldCommentsQuery) {
        while ($newschetOldComment = mysql_fetch_assoc($newschetOldCommentsQuery)) {
            $newschetOldLatestComments[$newschetOldComment['schet']] = $newschetOldComment['komment'];
        }
    }
}

?>




<form method="post" id="schetForm">
<input type="hidden" name="creation_token" value="<?php echo newschet_h($schetFormToken); ?>">
<?php if ($konturPackageAction) { ?>
<p class="alert alert-info"><?php echo newschet_h(voovi_kontur_package_action_label($konturPackageAction['kontur_action'])); ?> пакет Контура. Выберите тарифы Savoir для нового счёта.</p>
<?php } ?>

<div class="newschet-mode-row">
<span class="newschet-mode-label" id="newschet-mode-label">Режим счёта</span>
<?php
$fromRenewal = isset($_GET['oldns']) && is_string($_GET['oldns']) && trim($_GET['oldns']) !== '';
$editingRenewal = isset($_GET['rand'], $pestar['prodlen']) && (string)$pestar['prodlen'] === '1';
$konturRenewal = !empty($konturPackageAction) &&
    in_array($konturPackageAction['kontur_action'], array('renew', 'early_renew'), true);
$newschetInitialMode = $fromRenewal || $editingRenewal || $konturRenewal ? '2' : '1';
?>
<input type="hidden" id="idprodkschet" name="schet_mode" value="<?php echo $newschetInitialMode; ?>">
<div class="newschet-mode-switch" role="group" aria-labelledby="newschet-mode-label">
    <button type="button" class="newschet-mode-button" data-mode="1" aria-pressed="<?php echo $newschetInitialMode === '1' ? 'true' : 'false'; ?>">Новый</button>
    <button type="button" class="newschet-mode-button" data-mode="2" aria-pressed="<?php echo $newschetInitialMode === '2' ? 'true' : 'false'; ?>">Продление</button>
</div>
</div>
<div id="oldns"<?php if ($newschetInitialMode !== '2') { ?> style="display:none;"<?php } ?>>
    <?php if ($konturRenewal && !$newschetOldSchetOptions) { ?>
        <p>В списке нет счетов по этой услуге. Введите номер предыдущего счёта или выберите «Новый».</p>
    <?php } ?>
    <div class="newschet-old-input-row">
        <div class="newschet-old-input">
            <label for="nsold"><?php echo $konturRenewal ? 'Предыдущий счёт Savoir' : 'Предыдущий счёт'; ?></label>
            <input id="nsold" name="nsold" class="form-control" type="text" list="newschetOldSchetList" autocomplete="off" value="<?php echo isset($_GET['oldns']) ? newschet_h($_GET['oldns']) : (isset($pdepo['shetold']) ? newschet_h($pdepo['shetold']) : ''); ?>" placeholder="Введите номер или выберите из подсказок" />
            <datalist id="newschetOldSchetList">
                <?php foreach ($newschetOldSchetOptions as $newschetOldSchet) { ?>
                    <option value="<?php echo newschet_h($newschetOldSchet['ns']); ?>"><?php echo newschet_h('от '.$newschetOldSchet['data'].' · Савоир: '.number_format((float)$newschetOldSchet['price'], 2, ',', ' ').' ₽ · '.$newschetOldSchet['manager_name']); ?></option>
                <?php } ?>
            </datalist>
        </div>
        <div id="oldschet" class="newschet-old-status" role="status"></div>
    </div>
    <?php if (count($newschetOldSchetOptions) > 0) { ?>
        <div class="newschet-old-suggestions">
            <?php
            $newschetOldProductIcon = invoice_product_icon($newschetProduct);
            $shipmentMonthNames = array(1=>'январь', 'февраль', 'март', 'апрель', 'май', 'июнь',
                'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь');
            foreach ($newschetOldSchetOptions as $newschetOldSchet) {
                $issueYear = (int)$newschetOldSchet['y'];
                if ($issueYear > 0 && $issueYear < 100) { $issueYear += 2000; }
                $issueMonth = (int)$newschetOldSchet['m'];
                $issueDay = (int)$newschetOldSchet['d'];
                $issueDate = checkdate($issueMonth, $issueDay, $issueYear)
                    ? sprintf('%02d.%02d.%04d', $issueDay, $issueMonth, $issueYear)
                    : $newschetOldSchet['data'];
                $shipmentMonth = '—';
                if (preg_match('/^(\d{2})(0[1-9]|1[0-2])$/D', (string)$newschetOldSchet['akt_date'], $shipmentParts)) {
                    $shipmentMonth = $shipmentMonthNames[(int)$shipmentParts[2]].' 20'.$shipmentParts[1];
                }
                $oldRand = $newschetOldSchet['rand'];
                $comment = isset($newschetOldLatestComments[$oldRand])
                    ? $newschetOldLatestComments[$oldRand] : $newschetOldSchet['koment'];
                $comment = trim(html_entity_decode(strip_tags(preg_replace('~<br\s*/?>|</(?:p|div)>~i', "\n", (string)$comment)), ENT_QUOTES, 'UTF-8'));
                ?>
                <div class="newschet-old-card">
                    <details class="newschet-old-details">
                        <summary>
                            <span class="newschet-invoice-pair newschet-invoice-savoir" title="Счёт Савоира" aria-label="Счёт Савоира">
                                <strong class="newschet-invoice-number">S <?php echo newschet_h($newschetOldSchet['ns']); ?></strong>
                                <span class="newschet-invoice-amount"><?php echo newschet_h(number_format((float)$newschetOldSchet['price'], 2, ',', ' ')); ?> ₽</span>
                            </span>
                            <?php if (trim($newschetOldSchet['nomerschetks']) !== '' || ($newschetOldSchet['priceks'] !== null && $newschetOldSchet['priceks'] !== '')) { ?>
                                <span class="newschet-invoice-pair newschet-invoice-kontur" title="Счёт Контура" aria-label="Счёт Контура">
                                    <?php if (trim($newschetOldSchet['nomerschetks']) !== '') { ?><strong class="newschet-invoice-number">K <?php echo newschet_h($newschetOldSchet['nomerschetks']); ?></strong><?php } ?>
                                    <?php if ($newschetOldSchet['priceks'] !== null && $newschetOldSchet['priceks'] !== '') { ?><span class="newschet-invoice-amount"><?php echo newschet_h(number_format((float)$newschetOldSchet['priceks'], 2, ',', ' ')); ?> ₽</span><?php } ?>
                                </span>
                            <?php } ?>
                            <span class="newschet-old-date" title="Дата выставления счёта"><span class="sr-only">Дата выставления счёта </span><?php echo newschet_h($issueDate ?: '—'); ?></span>
                            <span class="newschet-old-date newschet-old-shipment-date" title="Месяц и год отгрузки"><span class="sr-only">Месяц и год отгрузки </span><?php echo newschet_h($shipmentMonth); ?></span>
                            <?php if (!empty($newschetProduct['name'])) { ?>
                                <span class="newschet-old-product">
                                    <?php if ($newschetOldProductIcon !== '') { echo $newschetOldProductIcon; } else { ?>
                                        <span class="newschet-old-product-sprite" aria-hidden="true"></span>
                                    <?php } ?>
                                    <?php echo newschet_h($newschetProduct['name']); ?>
                                </span>
                            <?php } ?>
                        </summary>
                        <div class="newschet-old-detail-body">
                            <?php if (trim($newschetOldSchet['manager_name']) !== '') { ?>
                                <span>Менеджер: <?php echo newschet_h($newschetOldSchet['manager_name']); ?></span>
                            <?php } ?>
                            <?php if ($comment !== '') { ?>
                                <div class="newschet-old-detail-section newschet-old-comment">
                                    <strong class="newschet-old-detail-section-title">Комментарий</strong>
                                    <p><?php echo newschet_h($comment); ?></p>
                                </div>
                            <?php } ?>
                            <?php if (!empty($newschetOldSchetLines[$oldRand])) { ?>
                                <div class="newschet-old-detail-section newschet-old-tariffs">
                                    <strong class="newschet-old-detail-section-title">Тарифы счёта</strong>
                                    <ul class="newschet-old-tariff-list">
                                        <?php foreach ($newschetOldSchetLines[$oldRand] as $newschetOldLine) { ?>
                                            <li class="newschet-old-tariff">
                                                <strong><?php echo newschet_h($newschetOldLine['tariff_name'] ?: 'Тариф не указан'); ?></strong>
                                                · <?php echo newschet_h($newschetOldLine['kvo']); ?> шт.
                                                <?php
                                                foreach (array('dataprod'=>'Продление поставки', 'datasert'=>'Продление сертификата') as $dateField=>$dateLabel) {
                                                    $renewalDate = $newschetOldLine[$dateField];
                                                    if ($renewalDate && $renewalDate !== '0000-00-00') {
                                                        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $renewalDate, $dateParts)) {
                                                            $renewalDate = $dateParts[3].'.'.$dateParts[2].'.'.$dateParts[1];
                                                        }
                                                        ?><span><?php echo newschet_h($dateLabel.': '.$renewalDate); ?></span><?php
                                                    }
                                                }
                                                ?>
                                            </li>
                                        <?php } ?>
                                    </ul>
                                </div>
                            <?php } ?>
                        </div>
                    </details>
                    <div class="newschet-old-card-actions">
                        <button type="button" class="newschet-old-option" aria-pressed="false" data-ns="<?php echo newschet_h($newschetOldSchet['ns']); ?>" aria-label="<?php echo newschet_h('Выбрать счёт '.$newschetOldSchet['ns']); ?>">Выбрать</button>
                        <a class="newschet-old-open" href="komnete.php?<?php echo newschet_h(http_build_query(array('rand'=>$oldRand, 'kli'=>$newschetClientId, 'produkt'=>$newschetProductId))); ?>" target="_blank" rel="noopener">Открыть счёт</a>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</div>
<div id="prodkschet" style="display:none;">



<table id="tab" class="table">
<thead>
<tr>
<th style="width:1px;"></th>
<th style="padding: 5px;">Продукты </th>
  <th  style="width: 120px; padding: 5px;">Цена 1 шт.</th>
  <th  style="width: 10px; padding: 5px;">Кол-во</th>
  <th  style="width: 10px; padding: 5px;">Сумма</th>
</tr>
</thead>
<?php
$int = 1;
$query = mysql_query(voovi_tarif_schet_query($_GET['parent'], isset($_GET['rand']) ? $_GET['rand'] : ''));
while($row = mysql_fetch_array($query)) {
echo '<tr class="newschet-tarif-row"><td class="newschet-tarif-check">
<input id="check'.$row['id'].'" name="'.$row['id'].'" type="checkbox" value="1" onclick="validate'.$row['id'].'()"';

if(isset($_GET['rand'])){
$dopschet = "SELECT * FROM schet WHERE del = '0' AND rand ='".$_GET['rand']."' AND prod = '".$row['id']."'";
$rdopschet = mysql_query($dopschet);
$pdopschet = mysql_fetch_array($rdopschet);
if($pdopschet['prod'] == $row['id']){
echo 'checked';
}
}

echo'>';
echo '</td>';
echo '<td class="newschet-tarif-name">';
echo $row['name'];
echo '</td>';
echo '<td class="newschet-tarif-price">';
$vowels = array(" "," ");
$price = voovi_decimal($row['price']);
echo $price;

echo '</td>';
echo '<td class="newschet-tarif-qty">';
echo '<input id="input'.$row['id'].'" name="input'.$row['id'].'" class="newschet-qty-input" data-agency-generation="'.(int)($row['gen'] == '1').'" type="number" min="0" step="any" inputmode="decimal" value="';
if(isset($_GET['rand'])){
$dopschet = "SELECT * FROM schet WHERE del = '0' AND rand ='".$_GET['rand']."' AND prod = '".$row['id']."'";
$rdopschet = mysql_query($dopschet);
$pdopschet = mysql_fetch_array($rdopschet);
if ($pdopschet['kvo'] > 0){
echo $pdopschet['kvo'];
}else{
echo '0';
}
}else{
echo '0';
}

echo'">';
echo '</td>';
echo '<td class="newschet-tarif-sum">';
echo '<p id="summ'.$row['id'].'" name="summ'.$row['id'].'" class="newschet-total-sum">';
if(isset($_GET['rand'])){
$dopschet = "SELECT * FROM schet WHERE del = '0' AND rand ='".$_GET['rand']."' AND prod = '".$row['id']."'";
$rdopschet = mysql_query($dopschet);
$pdopschet = mysql_fetch_array($rdopschet);

$linePreview = voovi_money_sql('CAST(ROUND('.voovi_decimal($pdopschet['kvo']).'*'.$price.',2) AS DECIMAL(20,2))');
echo $linePreview[0];

}else{
echo '0';
}
echo'</p>
<script >
$(function() {
$("input[id=input'.$row['id'].']").keyup(function input'.$row['id'].'(){
  if($("#input'.$row['id'].'").val() > 0){
	$("#check'.$row['id'].'").prop("checked", true);
  }else{
	$("#check'.$row['id'].'").prop("checked", false);
  }

price = new Decimal("'.$price.'").times($("#input'.$row['id'].'").val() || "0").toFixed(2);
document.getElementById("summ'.$row['id'].'").innerHTML = '.price.';
});

$( "#input'.$row['id'].'" ).click(function() {
  $( "#input'.$row['id'].'" ).keyup();
  if($("#input'.$row['id'].'").val() == 0){
	$("input[id=check'.$row['id'].']").prop("checked", false);
  }if($("#input'.$row['id'].'").val() > 0){
	$("#check'.$row['id'].'").prop("checked", true);
  }
});
});
function validate'.$row['id'].'(){
if (check'.$row['id'].'.checked == 1){
$("#input'.$row['id'].'").val("1");
price = new Decimal("'.$price.'").times($("#input'.$row['id'].'").val() || "0").toFixed(2);
document.getElementById("summ'.$row['id'].'").innerHTML = '.price.';
} else {
$("#input'.$row['id'].'").val("0"); 
price = new Decimal("'.$price.'").times($("#input'.$row['id'].'").val() || "0").toFixed(2);
document.getElementById("summ'.$row['id'].'").innerHTML = '.price.';
}
}
</script>'; 
echo '</td></tr>';
}
?>
</table>

<table class="table newschet-total-table">
<tr  style="display:none"><td style="width:20px;">
</td>
<td style="padding: 5px;">
Выезд
</td>
<td style="width: 120px; padding: 5px;">
<select id="gorod" onchange="gorod()" type="text" name="gorod" style="font-size: 15px;">
<?php 
if($pdepo['goroddd'] > 0){
if(isset($_GET['rand'])){ echo '<option value="'.$pdepo['goroddd'].'">';
if($pdepo['goroddd'] == 450){
	echo 'Пятигорск';
}if($pdepo['goroddd'] == 750){
	echo 'КМВ';
}if($pdepo['goroddd'] == 1500){
	echo 'Георгиевск';
}if($pdepo['goroddd'] == 23){
	echo 'Километр';
}if($pdepo['goroddd'] == 162534){
	echo 'Связанная';
}
echo'</option>';
}
}
?>
<option value="0" style="background: #DDD;">Без выезда</option>
<option value="450">Пятигорск</option>
<option value="750">КМВ</option>
<option value="1500">Георгиевск</option>
<option value="23">Километр</option>
<option value="162534">Связанная</option>
</select>
</td>



<td style="width: 57px;">
<input id="kmgorod" type="text" value="" style="width: 50px; display: none;">
<input id="kvogorod" name="kvogorod" type="text" min="0" max="100" step="1" value="<?php echo newschet_h(isset($pdepo['kvogorod']) ? $pdepo['kvogorod'] : '1'); ?>" style="width: 50px;">
</td>
<td style="width: 5px;">
<p id="gorodd">0</p>
<input type="text" style="display: none;" name="goroddd" id="goroddd">
</td>
</tr>


<tr class="newschet-total-row"><td style="width:1px;">
</td>
<td style="padding: 5px;">
<strong class="newschet-total-label">Итого:</strong>
</td>
<td class="newschet-discount-cell">
<span>Скидка</span>
</td>
<td  style="width: 58px; ">
<span class="newschet-discount-wrap"><input id="skidka" name="skidka" class="newschet-discount-input" type="number" min="0" max="100" step="1" value="<?php echo newschet_h(isset($pdepo['skidka']) ? $pdepo['skidka'] : '0'); ?>"><span>%</span></span>
</td>
<td style="width: 50px;">
<p id="allsumm" class="newschet-total-sum"></p>
<input type="text" style="display: none;" name="aallsumm" id="aallsumm">
</td></tr>
</table>

<table class="table">
<?php
if ($person['tel'] == 1) {
echo '
<tr><td style="width:150px;">
<span class="glyphicon glyphicon-earphone" aria-hidden="true"></span> Номер телефона:
</td>
<td style="padding: 5px;">
<input id="tel" name="tel" class="form-control" type="text" value="';
if(isset($_GET['rand'])){ echo $pdepo['tell'];}
echo'" style="width:100%;">
</td>
</tr>';
}
?>
<?if ($_GET['parent']!=319){
$supplierFields = array();
foreach (array('url', 'priceks', 'nomerschetks') as $field) {
    $supplierFields[$field] = isset($_POST[$field]) && is_string($_POST[$field]) ? $_POST[$field] :
        (isset($_GET['rand'], $pdepo[$field]) ? $pdepo[$field] : '');
}
?>
<tr><td style="width:20px;">
<span class="glyphicon glyphicon-link" aria-hidden="true"></span> Ссылка
</td>
<td style="padding: 5px;">
<input id="url" name="url" class="form-control" type="text" value="<?php echo newschet_h($supplierFields['url']); ?>" style="width:100%;">
</td>
</tr>
<tr><td style="width:1px;">
<span class="glyphicon glyphicon-ruble" aria-hidden="true"></span> Сумма:
</td>
<td  style="padding: 5px;">
<input type="text" class="form-control" name="priceks" id="priceks" value="<?php echo newschet_h($supplierFields['priceks']); ?>">
</td></tr>
<tr><td style="width:1px;">
<span class="glyphicon glyphicon-tag" aria-hidden="true"></span> Номер счета:
</td>
<td  style="padding: 5px;">
<input type="text" class="form-control" name="nomerschetks" id="nomerschetks" aria-describedby="schet-number-warning" data-exclude-rand="<?php echo isset($_GET['rand']) ? newschet_h($_GET['rand']) : ''; ?>" value="<?php echo newschet_h($supplierFields['nomerschetks']); ?>">
<div id="schet-number-warning" role="status" aria-live="polite" style="display:none;"></div>
</td></tr>
<tr><td style="width:1px;">
<span class="glyphicon glyphicon-user" aria-hidden="true"></span> Агент:
</td>
<td  style="padding: 5px;">
<select name="agent" class="form-control">
  <option value="0">Выберите агента</option>
  <?$r=mysql_query("SELECT * from agent ");
   while($res = mysql_fetch_assoc($r)) :?>	  
  <option value="<?php echo $res['id'];?>"<?php if (isset($pdepo['agent']) && (string)$pdepo['agent'] === (string)$res['id']) { echo ' selected'; } ?>><?php echo htmlspecialchars($res['name']);?></option>
    <?php endwhile; ?>
  </select>
</td></tr>
<?}?>

<?if (in_array($_GET['parent'], [319, 400, 391, 426, 428, 427, 434, 435])) {?>
<div style="
    padding-top: 20px;
    font-size: 12pt;
">
<b style="font-size: 15px;">Количество строк в описе:</b>
<input name="kol_opis" type="text" style="width:50px;" value=''>
    <br><b style="font-size: 15px;">Кто составил опись:</b>
    <select name="sos_opis" class="htext-add">
    <option  value='4113' selected>Коневец Татьяна</option>
         <option value="4113">Коневец Татьяна</option>;
</div>
<?}?>

</table>
<script >
setInterval(gorod, 500)
function gorod(){
    var selector = document.getElementById("gorod");
    if (!selector) return;
    var travel = new Decimal(selector.value || "0"), amount = new Decimal(0);
    if (!travel.equals(162534)) {
        if (travel.equals(23)) travel = travel.times($("#kmgorod").val() || "0");
        amount = travel.times($("#kvogorod").val() || "0");
    }
    $("#goroddd").val(travel.toString());
    document.getElementById("gorodd").innerHTML = amount.toFixed(2);
    document.getElementById("kmgorod").style.display = selector.value === "23" ? "block" : "none";
}
setInterval(alsum, 500)
function alsum(){
    Decimal.config({ precision: 50, rounding: Decimal.ROUND_HALF_UP });
    var total = new Decimal(0);
<?php
$query1 = mysql_query(voovi_tarif_schet_query($_GET['parent'], isset($_GET['rand']) ? $_GET['rand'] : ''));
while ($row1 = mysql_fetch_array($query1)) {
    echo 'total = total.plus(new Decimal("'.voovi_decimal($row1['price']).'").times($("#input'.$row1['id'].'").val() || "0"));'."\n";
}
?>
    var travel = new Decimal($("#goroddd").val() || "0");
    if (!travel.equals(162534)) total = total.plus(travel.times($("#kvogorod").val() || "0"));
    var amount = total.times(new Decimal(100).minus($("#skidka").val() || "0")).dividedBy(100).toFixed(2);
    document.getElementById('allsumm').innerHTML = amount;
    $("#aallsumm").val(amount);
}
</script>
<?php
voovi_agency_assets();
voovi_agency_render(isset($_GET['rand']) ? (string)$pestar['rand'] : '', $newschetProductId,
    $newschetClientId, $newschetClient['inn'], isset($pdepo['nomerschetks']) ? $pdepo['nomerschetks'] : '',
    isset($pdepo['url']) ? $pdepo['url'] : '', $userdata, true);
?>
<?php 


 
//echo '<div>
//<br>
//<table class="table">
//<tr>
//<td colspan="2">
//<select id="dog" class="form-control" type="text" name="dog" style="font-size: 15px;">';
//if(!isset($_GET['rand'])){
//
//}else{
//	echo'<option value="'.$pdepo['oferta'].'" style="background: #ccc;">';
//	if($pdepo['oferta'] == 1){
//		echo 'Договор оферты';
//	}if($pdepo['oferta'] == 2){
//		echo 'Контур';
//	}if($pdepo['oferta'] == 0){
//		echo 'Новый договор';
//	}
//	echo'</option>';
//}
//echo'<option value="1">Договор оферты</option>';
///*<option value="2">Контур</option>*/
//echo'<option value="0">Новый договор</option>';
//$query1 = mysql_query("SELECT * from dogovor WHERE ogrn = $_GET[ogrn]");
//while($row1 = mysql_fetch_array($query1)) {
//echo "<option value='".$row1['god'].$row1['filial'].$row1['otdel'].$row1['nomer']."'>Договор №: ".$row1['god'].$row1['filial'].$row1['otdel'].$row1['nomer']."</option>";
//}
//if(isset($_GET['rand'])){
//}else{
//echo '<div class="col-md-4" style="padding-bottom: 10px;">';
//include 'docmyogrn.php';
//echo '</div>';
//}
//echo '</select>
//</td>
//</tr>
//</table>
//</div>';

if(!isset($_GET['rand'])){ 
echo '
<input type="text" style="display:none;" name="shetrand" id="shetrand" value="'.$shetrand.'"><br>
<div class="newschet-create-actions">';
if (!$konturPackageAction) {
    echo '<button type="submit" name="submitsch" value="save" class="btn btn-default">Сохранить счёт</button>';
}
echo '<button type="submit" name="submitsch" value="kontur" class="btn btn-success">Сохранить и создать счёт Контура</button>
</div>';
}else{
echo '
<input type="text" style="display:none;" name="shetrand" id="shetrand" value="'.$shetrand.'"><br>
<input type="submit" name="submitsave" value="Сохранить" class="btn btn-success col-md-12" /><br>';
}
?>


</form>
</div>




<script>
(function () {
    var oldCheckTimer = null;
    var oldCheckVersion = 0;

    function newschetShow(block) {
        $(block).removeClass("newschet-is-hidden").show();
    }

    function newschetHide(block) {
        $(block).addClass("newschet-is-hidden").hide();
    }

    function newschetSetMode() {
        var mode = $("#idprodkschet").val();
        $(".newschet-mode-button").each(function () {
            $(this).attr("aria-pressed", $(this).attr("data-mode") === mode ? "true" : "false");
        });
        if (mode === "1") {
            $("#prodkschet").show();
            $("#oldns").hide();
        } else {
            $("#oldns").show();
            if ($.trim($("#nsold").val()) === "") {
                $("#prodkschet").hide();
            }
        }
    }

    function newschetSetOldResult(error) {
        $("#nsold")[0].setCustomValidity(error || "");
        $("#oldschet").text(error || "Счет подходит для продления, можно выбрать тарифы ниже.")
            .css("color", error ? "#c9413b" : "#16803a");
        $("#prodkschet").toggle(!error);
    }

    function newschetCheckOldSchet() {
        window.clearTimeout(oldCheckTimer);
        var version = ++oldCheckVersion;
        var field = $("#nsold");
        if ($("#idprodkschet").val() !== "2") {
            field[0].setCustomValidity("");
            return;
        }
        var ns = $.trim(field.val());
        $(".newschet-old-option").each(function () {
            $(this).attr("aria-pressed", $(this).attr("data-ns") === ns ? "true" : "false");
        });
        $("#prodkschet").hide();
        if (ns === "") {
            field[0].setCustomValidity("");
            $("#oldschet").text("");
            return;
        }

        field[0].setCustomValidity("Дождитесь проверки предыдущего счёта.");
        $("#oldschet").text("Проверяем предыдущий счёт…").css("color", "");
        var checkFailed = "Не удалось проверить предыдущий счёт. Повторите попытку.";
        $.ajax({
            type: "GET",
            url: "oldschet.php",
            dataType: "json",
            data: {nsold: ns, idkli: <?php echo $newschetClientId; ?>, parent: <?php echo $newschetProductId; ?>,
                from: <?php echo json_encode($fromSavoirProducts ? 'savoir-products' : ''); ?>},
            success: function (result) {
                if (version === oldCheckVersion) newschetSetOldResult(result.ok === true ? "" : result.error || checkFailed);
            },
            error: function () {
                if (version === oldCheckVersion) newschetSetOldResult(checkFailed);
            }
        });
    }

    function newschetRefreshTarifRows() {
        $("#tab .newschet-tarif-row").each(function () {
            var row = $(this);
            var checked = row.find('input[type="checkbox"]').prop("checked");
            var qty = parseFloat(row.find(".newschet-qty-input").val()) || 0;
            row.toggleClass("is-selected", checked || qty > 0);
        });
    }

    $(document).ready(function () {
        newschetSetMode();
        newschetRefreshTarifRows();

        $(".newschet-mode-button").on("click", function () {
            var mode = $(this).attr("data-mode");
            if ($("#idprodkschet").val() !== mode) {
                $("#idprodkschet").val(mode).trigger("change");
                document.getElementById("idprodkschet").dispatchEvent(new Event("input", {bubbles: true}));
            }
        });

        $("#idprodkschet").on("change", function () {
            newschetSetMode();
            newschetCheckOldSchet();
        });

        $("#nsold").on("input", function () {
            window.clearTimeout(oldCheckTimer);
            oldCheckVersion++;
            this.setCustomValidity("Дождитесь проверки предыдущего счёта.");
            $("#oldschet").text("");
            $("#prodkschet").hide();
            oldCheckTimer = window.setTimeout(newschetCheckOldSchet, 350);
        }).on("change", newschetCheckOldSchet);

        $(".newschet-old-option").on("click", function () {
            $("#nsold").val($(this).data("ns"));
            newschetCheckOldSchet();
        });

        $(document).on("keyup change click", "#tab input", newschetRefreshTarifRows);
        $(document).on("input change", ".newschet-qty-input", function () {
            $(this).trigger("keyup");
        });

        if ($.trim($("#nsold").val()) !== "") {
            newschetCheckOldSchet();
        }

    });
})();
</script>

<?php
$messaeLog = ' Пользователь ' . $userdata['users_id'] . ' GET[rand] ' . $_GET['rand'] . ' $shetrand ' . $shetrand . ' $_POST[shetrand] ' . $_POST['shetrand']
    . ' kolichschet ' . $sujmdfhsd . ' $zs ' . $zs . ' $_POST[submitsch] ' . $_POST['submitsch'] . ' $_POST[dog] '
    . $_POST['dog'];
error_log(date('Y-m-d H:i:s') . ' ' . $messaeLog . PHP_EOL, 3, 'log/voovi.log');
?>

<script src="/js/jquery-1.11.0.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="/js/schet-number-check.js?v=3"></script>
<script type="text/javascript">
(function () {
    function onReady(fn) {
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            window.setTimeout(fn, 0);
        } else if (document.addEventListener) {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            window.attachEvent('onload', fn);
        }
    }

    onReady(function () {
        var form = document.getElementById('schetForm');
        var overlay = document.getElementById('schetLoadingOverlay');
        var title = document.getElementById('schetLoadingTitle');
        var submittedBy = '';

        if (!form || !overlay) {
            return;
        }

        var inputs = form.getElementsByTagName('input');
        for (var i = 0; i < inputs.length; i++) {
            if (inputs[i].type === 'submit') {
                inputs[i].onclick = function () {
                    submittedBy = this.name || '';
                };
            }
        }

        form.onsubmit = function () {
            if (form.schetNumberCanSubmit && !form.schetNumberCanSubmit()) {
                return false;
            }

            if (form.getAttribute('data-loading') === '1') {
                return false;
            }

            if (form.checkValidity && !form.checkValidity()) {
                if (form.reportValidity) {
                    form.reportValidity();
                }
                return false;
            }

            form.setAttribute('data-loading', '1');
            if (!submittedBy && form.elements['submitsave']) {
                submittedBy = 'submitsave';
            }
            if (title) {
                title.innerHTML = submittedBy === 'submitsave' ? 'Сохраняем счет' : 'Создаем счет';
            }
            if (overlay.className.indexOf('is-visible') === -1) {
                overlay.className += ' is-visible';
            }

            return true;
        };
    });
}());
</script>
</body>
</html>
