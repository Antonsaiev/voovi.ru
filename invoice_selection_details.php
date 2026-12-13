<?php

function invoice_selection_details($invoices, $clientId, $productId)
{
    $details = array();
    $rands = array();
    foreach ($invoices as $invoice) {
        $details[$invoice['rand']] = array('tariffs' => array(), 'comment' => $invoice['koment']);
        $rands[] = "'".mysql_real_escape_string($invoice['rand'])."'";
    }
    if (!$rands) { return $details; }

    $randSql = implode(',', $rands);
    $lines = mysql_query("SELECT s.rand, s.kvo, s.datasert, s.dataprod, t.name AS tariff_name
        FROM schet s LEFT JOIN tarif t ON t.id = s.prod
        WHERE s.del='0' AND s.idkli=".(int)$clientId." AND s.produkt=".(int)$productId."
          AND s.rand IN ($randSql) ORDER BY s.id");
    while ($lines && ($line = mysql_fetch_assoc($lines))) {
        $details[$line['rand']]['tariffs'][] = $line;
    }
    $comments = mysql_query("SELECT c.schet, c.komment FROM schetoldkomment c
        INNER JOIN (
            SELECT MAX(id) AS max_id FROM schetoldkomment WHERE schet IN ($randSql) GROUP BY schet
        ) latest ON latest.max_id = c.id");
    while ($comments && ($comment = mysql_fetch_assoc($comments))) {
        $details[$comment['schet']]['comment'] = isset($comment['komment'])
            ? $comment['komment'] : $details[$comment['schet']]['comment'];
    }
    foreach ($details as &$detail) {
        $comment = preg_replace('~<br\s*/?>|</(?:p|div)>~i', "\n", (string)$detail['comment']);
        $detail['comment'] = trim(html_entity_decode(strip_tags($comment), ENT_QUOTES, 'UTF-8'));
    }
    unset($detail);
    return $details;
}

function invoice_selection_issue_date($invoice)
{
    $year = (int)$invoice['y'];
    if ($year > 0 && $year < 100) { $year += 2000; }
    return checkdate((int)$invoice['m'], (int)$invoice['d'], $year)
        ? sprintf('%02d.%02d.%04d', $invoice['d'], $invoice['m'], $year) : $invoice['data'];
}

function invoice_selection_shipment_month($value)
{
    $months = array(1 => 'январь', 'февраль', 'март', 'апрель', 'май', 'июнь',
        'июль', 'август', 'сентябрь', 'октябрь', 'ноябрь', 'декабрь');
    return preg_match('/^(\d{2})(0[1-9]|1[0-2])$/D', (string)$value, $parts)
        ? $months[(int)$parts[2]].' 20'.$parts[1] : '';
}

function invoice_selection_renewal_dates($line)
{
    $dates = array();
    foreach (array('dataprod' => 'Дата сертификата', 'datasert' => 'Дата поставки') as $field => $label) {
        $date = $line[$field];
        if ($date && $date !== '0000-00-00') {
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts)) {
                $date = $parts[3].'.'.$parts[2].'.'.$parts[1];
            }
            $dates[$label] = $date;
        }
    }
    return $dates;
}
