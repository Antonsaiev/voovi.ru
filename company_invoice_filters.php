<?php
// Общие правила выборки для счётчика, списка и статистики. Без записи в БД.
const COMPANY_LEGACY_EMPTY_REFUSAL_DATE = '1941-06-22';

function company_invoice_date($value, $fallback)
{
    if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts) ||
        !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) { return $fallback; }
    return $value;
}

function company_invoice_period($from, $to)
{
    $from = company_invoice_date($from, date('Y-m-01'));
    $to = company_invoice_date($to, date('Y-m-t'));
    return $from <= $to ? array($from, $to) : array(date('Y-m-01'), date('Y-m-t'));
}

function company_invoice_has_recorded_refusal($invoice)
{
    $date = (string)$invoice['dateotkaz'];
    if ($date === COMPANY_LEGACY_EMPTY_REFUSAL_DATE) {
        return (int)$invoice['ktootkaz'] > 0 || (int)$invoice['prichotk'] > 0;
    }

    return !in_array($date, array('', '0', '0000-00-00'), true);
}

function company_invoice_without_recorded_refusal_sql()
{
    return "(schet.dateotkaz IS NULL OR schet.dateotkaz IN ('','0000-00-00') OR " .
        "(schet.dateotkaz='".COMPANY_LEGACY_EMPTY_REFUSAL_DATE."' AND COALESCE(schet.ktootkaz,0)<=0 AND COALESCE(schet.prichotk,0)<=0))";
}

function company_invoice_refusal_sql()
{
    return "(schet.cher = '1' OR NOT ".company_invoice_without_recorded_refusal_sql().")";
}

function company_savoir_renewal_source_blocked_sql()
{
    // У отгруженного счёта дата отказа относится к следующему периоду.
    // Сам отказ оформляется отдельным счётом с cher=1.
    return "(COALESCE(schet.otk,'0')='1' OR COALESCE(schet.cher,'0')='1' OR " .
        "(COALESCE(schet.akt,'0')<>'1' AND NOT ".company_invoice_without_recorded_refusal_sql()."))";
}

function company_pending_renewals_sql($from, $to)
{
    list($from, $to) = company_invoice_period($from, $to);
    return "schet.del='0' AND schet.cher='0' AND schet.otk='0' AND schet.prodlens='0' AND schet.prodlenks='0' AND " .
        company_invoice_without_recorded_refusal_sql()." AND " .
        "((schet.tipprod IN ('Сертификат','Сер/Пос') AND schet.prodlens='0' AND schet.dataprod BETWEEN '$from' AND '$to') OR " .
        "(schet.tipprod IN ('Поставка','Сер/Пос') AND schet.prodlenks='0' AND schet.datasert BETWEEN '$from' AND '$to')) AND " .
        // A new bill already closes the source's waiting-for-renewal stage,
        // regardless of payment or the date of that new bill. Refusal clones
        // also carry shetold. Drafts and deleted bills do not close this stage.
        "NOT EXISTS (SELECT 1 FROM schet AS renewal WHERE renewal.idkli=schet.idkli " .
        "AND renewal.del='0' AND renewal.otk='0' AND renewal.shetold=schet.ns AND renewal.rand<>schet.rand)";
}

function company_pending_parts($row, $from, $to)
{
    // Current business rule for all three types: either completed flag closes
    // the whole source invoice, even if the other component is still pending.
    if (!isset($row['prodlens'], $row['prodlenks']) ||
        (string)$row['prodlens'] !== '0' || (string)$row['prodlenks'] !== '0') { return array(); }
    list($from, $to) = company_invoice_period($from, $to);
    $parts = array();
    foreach (array('dataprod'=>array('prodlens','Сертификат'), 'datasert'=>array('prodlenks','Поставка')) as $date=>$part) {
        $value = isset($row[$date]) ? $row[$date] : '';
        $type = isset($row['tipprod']) ? $row['tipprod'] : '';
        if (($type === $part[1] || $type === 'Сер/Пос') && isset($row[$part[0]]) &&
            (string)$row[$part[0]] === '0' && $value >= $from && $value <= $to) {
            $parts[$part[1]] = $value;
        }
    }
    return $parts;
}

function company_open_renewals_sql($from, $to)
{
    list($from, $to) = company_invoice_period($from, $to);
    $pending = company_pending_renewals_sql($from, $to);
    return "(($pending) OR (schet.del='0' AND schet.shetold<>'' AND schet.akt<>'1' " .
        "AND schet.cher='0' AND schet.otk='0' AND CONCAT(schet.y,'-',schet.m,'-',schet.d) BETWEEN '$from' AND '$to'))";
}

function company_issued_renewals_sql($from, $to)
{
    list($from, $to) = company_invoice_period($from, $to);
    return "schet.del='0' AND schet.shetold<>'' AND CONCAT(schet.y,'-',schet.m,'-',schet.d) BETWEEN '$from' AND '$to'";
}

function company_invoice_missing_renewal_having_sql()
{
    return " HAVING MAX(CASE WHEN TRIM(COALESCE(schet.tipprod,'')) <> '' " .
        "OR TRIM(COALESCE(schet.dataprod,'')) NOT IN ('','0','0000-00-00') " .
        "OR TRIM(COALESCE(schet.datasert,'')) NOT IN ('','0','0000-00-00') THEN 1 ELSE 0 END) = 0";
}

function company_invoice_stage_status_sql($stage)
{
    $statuses = array(
        'oplachen' => array(
            "'' ,'1','2','3','4','6','7','16','19','20'",
            "'' ,'35','37','38','39','40','41','42','43'",
            "'' ,'44','45','47','48','49'",
        ),
        'ystanovka' => array("'17','18','161'", "'36'", "'50','51'"),
        'naatk' => array("'21','65'", "'77'", "'52','53','60'"),
        'vozvrat' => array("'23'", "'23'", "'12356'"),
        'pereplata' => array("'12354'", "'12354'", "'12355'"),
    );
    list($common, $org22, $org24) = $statuses[$stage];
    return "((COALESCE(uslugi.id,0) NOT IN (22,24) AND schet.status IN ($common))" .
        " OR (uslugi.id=22 AND schet.status IN ($org22))" .
        " OR (uslugi.id=24 AND schet.status IN ($org24)))";
}

function company_refusal_statistics_sql($organization, $type, $from, $to)
{
    list($from, $to) = company_invoice_period($from, $to);
    $org = (int)$organization;
    $organizationSql = $org ? " AND produkti.parent=$org" : '';
    $old = $type === 'all' ? '' : ' AND schet.shetold'.((string)$type === '2' ? "<>''" : "=''");
    // price/priceks содержат итог счёта, повторённый в строках его тарифов.
    return "SELECT prichotk.id, prichotk.value, prichotk.col, COUNT(invoices.rand) AS coun, " .
        "COALESCE(SUM(invoices.price),0) AS kolsum, COALESCE(SUM(invoices.priceks),0) AS kolsumka " .
        "FROM prichotk LEFT JOIN (SELECT schet.rand, MAX(schet.prichotk) AS reason, " .
        "MAX(CAST(NULLIF(schet.price,'') AS DECIMAL(18,2))) AS price, " .
        "MAX(CAST(NULLIF(schet.priceks,'') AS DECIMAL(18,2))) AS priceks " .
        "FROM schet JOIN produkti ON produkti.id=schet.produkt WHERE schet.del='0' AND schet.cher='1' " .
        "AND schet.prichotk<>'0'$old AND " .
        "CONCAT(schet.y,'-',schet.m,'-',schet.d) BETWEEN '$from' AND '$to'$organizationSql " .
        "GROUP BY schet.rand) invoices ON invoices.reason=prichotk.id " .
        "GROUP BY prichotk.id, prichotk.value, prichotk.col ORDER BY prichotk.id";
}
