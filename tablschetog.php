<?
include 'conf.php';
require_once 'company_invoice_filters.php';
list($_GET['datas'], $_GET['dataf']) = company_invoice_period(isset($_GET['datas']) ? $_GET['datas'] : '', isset($_GET['dataf']) ? $_GET['dataf'] : '');
$_GET['tip'] = isset($_GET['tip']) && in_array($_GET['tip'], array('1', '2', 'all'), true) ? $_GET['tip'] : '2';
$showAll = $_GET['tip'] === 'all';
$_GET['ogrn'] = isset($_GET['ogrn']) ? (string)(int)$_GET['ogrn'] : '0';
$manfss=date("m", strtotime($_GET['datas']));
$yearss=date("Y", strtotime($_GET['datas']));
$days=date("d", strtotime($_GET['datas']));
$manff=date("m", strtotime($_GET['dataf']));
$yearf=date("Y", strtotime($_GET['dataf']));
$dayf=date("d", strtotime($_GET['dataf']));
$ds= $yearss."-".$manfss."-".$days;
$df= $yearf."-".$manff."-".$dayf;
$manf=date("m", strtotime($_GET['datas']));
$year=date("Y", strtotime($_GET['datas']));
$manfs=date("m", strtotime($_GET['dataf']));
$years=date("Y", strtotime($_GET['dataf']));
$renewalQueue = $_GET['tip'] === '2' && isset($_GET['queue']) && $_GET['queue'] === '1';
$page = min(100000, max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1));
$renewalQueueBatch = $renewalQueue && $page > 1 && isset($_GET['after']) && is_string($_GET['after']);
if (!$renewalQueueBatch) {
    session_start();
    $_SESSION['ogrn']=$_GET['ogrn'];
    $_SESSION['ds']=$ds;
    $_SESSION['df']=$df;
    $_SESSION['tip']=$_GET['tip'];
    session_write_close();
    setcookie('ogrn',$_GET['ogrn'],time()+60*60*24*30, "/", VOOVI_COOKIE_DOMAIN);
    setcookie('tip',$_GET['tip'],time()+60*60*24*30, "/", VOOVI_COOKIE_DOMAIN);
    setcookie('datas',$_GET['datas'],time()+60*60*24*30, "/", VOOVI_COOKIE_DOMAIN);
    setcookie('dataf',$_GET['dataf'],time()+60*60*24*30, "/", VOOVI_COOKIE_DOMAIN);
    setcookie('manfs',$manfs,time()+60*60*24*30, "/", VOOVI_COOKIE_DOMAIN);
}
if ($renewalQueue) {
    $renewalQueuePage = $page;
    $_GET['tip'] = 'prod';
    $_GET['tipi'] = '2';
    $_GET['ds'] = $ds;
    $_GET['df'] = $df;
    $_GET['ogr'] = $_GET['ogrn'];
    require __DIR__.'/tablschetosn.php';
    return;
}
if($_GET['ogrn']=="0")
{
	$uslugiogrn="";
}
if($_GET['ogrn']!="0")
{
	$uslugiogrn="uslugi.id='".$_GET['ogrn']."' and";
}
$dataproms=$ds;
$datapromf=$df;
$resi = $reso = $respos = $resyv = $resna = $resatk = $resotk = $rescher = $resvoz = $respere = $resallschet = 0;
$categoryProgressFilter = "AND (schet.prodlenks='0' OR schet.prodlen='0')";

if ($_GET['tip'] === '2') {
    $pendingWhere = company_pending_renewals_sql($ds, $df);
    $r = mysql_query("SELECT schet.rand FROM schet LEFT JOIN produkti ON schet.produkt=produkti.id LEFT JOIN uslugi ON produkti.parent=uslugi.id WHERE $uslugiogrn $pendingWhere GROUP BY schet.rand");
    $res = mysql_num_rows($r);
}

if ($showAll || $_GET['tip'] === "1")
{
	$ri = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id  WHERE $uslugiogrn schet.del!='1'AND schet.oplachenks!= '1' and schet.oplachen != '1' and schet.shetold=''  AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resi += mysql_num_rows($ri) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$ri = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id  WHERE $uslugiogrn schet.del!='1'AND schet.oplachenks!= '1' and schet.oplachen != '1' and schet.shetold!='' AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resi += mysql_num_rows($ri) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$status = company_invoice_stage_status_sql('oplachen');
	$ro = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0' and $status AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $reso += mysql_num_rows($ro) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$status = company_invoice_stage_status_sql('oplachen');
	$ro = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' and $status AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $reso += mysql_num_rows($ro) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$rpos = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0' and schet.status = '5' AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $respos += mysql_num_rows($rpos) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$rpos = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' and schet.status = '5' AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $respos += mysql_num_rows($rpos) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$status = company_invoice_stage_status_sql('ystanovka');
	$ryv = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0' and  $status AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resyv += mysql_num_rows($ryv) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$status = company_invoice_stage_status_sql('ystanovka');
	$ryv = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' and $status AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resyv += mysql_num_rows($ryv) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$status = company_invoice_stage_status_sql('naatk');
	$rna = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0' and  $status AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resna += mysql_num_rows($rna) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$status = company_invoice_stage_status_sql('naatk');
	$rna = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' and $status AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resna += mysql_num_rows($rna) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$ratk = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0'   AND schet.akt = '1' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resatk += mysql_num_rows($ratk) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$ratk = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' AND schet.akt = '1' AND schet.cher = '0' AND schet.otk='0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resatk += mysql_num_rows($ratk) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$rotk = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0'   AND schet.otk = '0'  AND schet.cher = '1' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resotk += mysql_num_rows($rotk) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$rotk = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' AND schet.otk = '0'  AND schet.cher = '1' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resotk += mysql_num_rows($rotk) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$rcher = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0'   AND schet.otk = '1'  AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $rescher += mysql_num_rows($rcher) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$rcher = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' AND schet.otk = '1'  AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $rescher += mysql_num_rows($rcher) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$status = company_invoice_stage_status_sql('vozvrat');
	$rvoz = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0' and $status AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resvoz += mysql_num_rows($rvoz) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$status = company_invoice_stage_status_sql('vozvrat');
	$rvoz = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' and $status  AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $resvoz += mysql_num_rows($rvoz) ;
}
if ($showAll || $_GET['tip'] === "1")
{
	$status = company_invoice_stage_status_sql('pereplata');
	$rpere = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold='' and schet.del = '0' and $status   AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $respere += mysql_num_rows($rpere) ;
}
if ($showAll || $_GET['tip'] === "2")
{
	$status = company_invoice_stage_status_sql('pereplata');
	$rpere = mysql_query("SELECT schet.ns,COUNT(*) as count FROM `schet` left join produkti on schet.produkt=produkti.id left join uslugi on produkti.parent=uslugi.id WHERE $uslugiogrn schet.shetold!='' and schet.del = '0' and $status  AND schet.oplachenks = '1'AND schet.gotov = '0' AND schet.akt = '0'  AND schet.otk = '0' AND schet.cher = '0' $categoryProgressFilter and CONCAT(schet.y,'-',schet.m,'-',schet.d) between '".$dataproms."' and '".$datapromf."' group by schet.ns");
    $respere += mysql_num_rows($rpere) ;
}
if ($showAll || $_GET['tip'] === '1') {
    $primaryWhere = "schet.del='0' AND schet.shetold='' AND CONCAT(schet.y,'-',schet.m,'-',schet.d) BETWEEN '$ds' AND '$df'";
    $missingRenewalHaving = company_invoice_missing_renewal_having_sql();
    $primaryList = "SELECT schet.ns FROM schet LEFT JOIN produkti ON schet.produkt=produkti.id LEFT JOIN uslugi ON produkti.parent=uslugi.id WHERE $uslugiogrn $primaryWhere GROUP BY schet.ns";
    $rPrimary = mysql_query($primaryList);
    $resallschet = mysql_num_rows($rPrimary);
    $rMissingRenewal = mysql_query($primaryList.$missingRenewalHaving);
    $resMissingRenewal = mysql_num_rows($rMissingRenewal);
    if ($showAll) {
        $renewalWhere = company_issued_renewals_sql($ds, $df);
        $renewalList = "SELECT schet.rand FROM schet LEFT JOIN produkti ON schet.produkt=produkti.id LEFT JOIN uslugi ON produkti.parent=uslugi.id WHERE $uslugiogrn $renewalWhere GROUP BY schet.rand";
        $rRenewals = mysql_query($renewalList);
        $resallschet += mysql_num_rows($rRenewals);
        $rMissingRenewal = mysql_query($renewalList.$missingRenewalHaving);
        $resMissingRenewal += mysql_num_rows($rMissingRenewal);
    }
} elseif ($_GET['tip'] === '2') {
    $openRenewalsWhere = company_open_renewals_sql($ds, $df);
    $rallschet = mysql_query("SELECT schet.rand FROM schet LEFT JOIN produkti ON schet.produkt=produkti.id LEFT JOIN uslugi ON produkti.parent=uslugi.id WHERE $uslugiogrn $openRenewalsWhere GROUP BY schet.rand");
    $resallschet = mysql_num_rows($rallschet);
}
?>

<?php
$categories = array(
    array('tips', 'schet', 'Ожидают оплаты', $resi),
    array('tipo', 'oplachen', 'Оплата и работа', $reso),
    array('tippos', 'postavka', 'Поставки', $respos),
    array('tipyv', 'ystanovka', 'Установки и выезды', $resyv),
    array('tipna', 'naatk', 'На отгрузке', $resna),
    array('tipatk', 'atk', 'Отгруженные', $resatk),
    array('tipot', 'otk', 'Отказ', $resotk),
    array('tipcher', 'cher', 'Черновик', $rescher),
    array('tipvoz', 'vozvrat', 'Возврат', $resvoz),
    array('tippere', 'pereplata', 'Переплата', $respere),
);
if ($_GET['tip'] === '2') {
    array_unshift($categories, array('tipp', 'prod', 'Продления', $res));
} else {
    $categories[] = array('tipmissingrenewal', 'missing_renewal', 'Продление не указано', $resMissingRenewal);
}
$categories[] = array('tipallschet', 'schetall', 'Все счета', $resallschet);
$detailFilters = array(
    'na' => $manf,
    'ogr' => $_GET['ogrn'],
    'id' => (int)$_GET['users'],
    'tipi' => $_GET['tip'],
    'ds' => $ds,
    'df' => $df,
);
$monthFilters = array(
    'ms' => $manfss,
    'mf' => $manff,
    'ys' => $yearss,
    'yf' => $yearf,
    'dayys' => $days,
    'dayyf' => $dayf,
);
$renewalMonths = array('nay' => $year, 'naf' => $manfs, 'nayf' => $years);
$categoryFilters = array(
    'prod' => $renewalMonths + array('ms' => $ds, 'mf' => $df),
    'schetall' => $renewalMonths + $monthFilters,
    'missing_renewal' => $renewalMonths + $monthFilters,
);
?>
<div class="company-invoice-categories" role="group" aria-label="Категории счетов">
    <?php foreach ($categories as list($id, $category, $label, $count)): ?>
        <button type="button" class="company-invoice-category" id="<?php echo $id; ?>" data-invoice-category="<?php echo $category; ?>" aria-controls="tablosn" aria-pressed="false">
            <span class="company-invoice-category-label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="company-invoice-category-metric"><?php echo number_format((int)$count, 0, ',', ' '); ?></span>
        </button>
    <?php endforeach; ?>
</div>
<script>
(function ($) {
    var filters = <?php echo json_encode($detailFilters); ?>;
    var monthFilters = <?php echo json_encode($monthFilters); ?>;
    var categoryFilters = <?php echo json_encode($categoryFilters); ?>;
    var $cards = $('#tablschetog .company-invoice-category');
    var $details = $('#tablosn');

    $cards.on('click', function () {
        var category = this.dataset.invoiceCategory;
        $cards.attr('aria-pressed', 'false');
        this.setAttribute('aria-pressed', 'true');
        $('#modal-shadowkube, #kube').show();

        $.ajax({
            url: 'tablschetosn.php',
            cache: false,
            data: $.extend({tip: category}, filters, categoryFilters[category] || monthFilters),
            success: function (html) { $details.html(html); },
            error: function (_, status) {
                if (status !== 'abort') {
                    $details.text('Не удалось загрузить список счетов. Нажмите на карточку ещё раз.');
                }
            }
        });
    });
}(jQuery));
</script>
