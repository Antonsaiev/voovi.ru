<?php
require_once __DIR__.'/company_invoice_filters.php';

const VOOVI_LEGACY_RENEWAL_NUMBER_LENGTH = 10;

// Только предложение для интерфейса: просмотр не изменяет сохранённые реквизиты.
function voovi_invoice_renewal_type($invoice, $hasGeneration)
{
    $stored=isset($invoice['tipprod']) ? trim((string)$invoice['tipprod']) : '';
    if ($stored!=='') return $stored;
    $certificate=isset($invoice['dataprod']) && !in_array(trim((string)$invoice['dataprod']),array('','0','0000-00-00'),true);
    $delivery=isset($invoice['datasert']) && !in_array(trim((string)$invoice['datasert']),array('','0','0000-00-00'),true);
    if ($certificate && $delivery) return 'Сер/Пос';
    if ($certificate) return 'Сертификат';
    if ($delivery) return 'Поставка';
    return $hasGeneration ? 'Сертификат' : 'Поставка';
}

function voovi_savoir_renewal_rows($clientId)
{
    $result = mysql_query(
        "SELECT schet.rand, schet.ns, schet.produkt, p.name, p.icon, p.tel, p.parent AS direction,
                (p.del='0' AND u.schet='1') AS can_renew,
                MAX(NULLIF(schet.shetold,'0')) AS previous_number,
                MAX(schet.oplachen='1' OR schet.oplachenks='1') AS paid,
                MAX(".company_savoir_renewal_source_blocked_sql().") AS refused,
                MAX(NOT ".company_invoice_without_recorded_refusal_sql()." OR COALESCE(schet.prichotk,0)>0) AS has_refusal,
                MAX(CASE WHEN NOT ".company_invoice_without_recorded_refusal_sql()." THEN schet.dateotkaz END) AS refusal_date,
                MAX(NULLIF(TRIM(reason.value),'')) AS refusal_reason,
                MAX(schet.tipprod IN ('Сертификат','Поставка','Сер/Пос')) AS has_renewal_type,
                MAX(CASE WHEN COALESCE(schet.tipprod,'') IN ('','Сертификат','Сер/Пос') THEN schet.dataprod END) AS certificate,
                MAX(CASE WHEN COALESCE(schet.tipprod,'') IN ('','Поставка','Сер/Пос') THEN schet.datasert END) AS delivery,
                MAX(schet.id) AS last_line
         FROM schet
         JOIN produkti p ON p.id=schet.produkt
         JOIN uslugi u ON u.id=p.parent
         LEFT JOIN prichotk reason ON reason.id=schet.prichotk
         WHERE schet.idkli=".(int)$clientId." AND schet.del='0'
           AND schet.ns NOT IN ('','0') AND schet.rand NOT IN ('','0') AND p.parent=12
         GROUP BY schet.rand, schet.ns, schet.produkt, p.name, p.icon, p.tel, p.parent, p.del, u.schet
         ORDER BY last_line DESC"
    );
    if (!$result) return null;

    $rows = array();
    while ($row = mysql_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return voovi_savoir_renewal_periods($rows, date('Y-m-d'));
}

function voovi_savoir_renewal_periods($invoices, $today)
{
    $periods = array('current' => array(), 'expired' => array());
    $sources = $prefixes = $successors = $refusedRenewals = array();
    foreach ($invoices as $invoice) {
        $product = $invoice['produkt'];
        $number = $invoice['ns'];
        $sources[$product][$number] = $invoice;
        if (strlen($number) <= VOOVI_LEGACY_RENEWAL_NUMBER_LENGTH) continue;

        $prefix = substr($number, 0, VOOVI_LEGACY_RENEWAL_NUMBER_LENGTH);
        if (!isset($prefixes[$product][$prefix])) {
            $prefixes[$product][$prefix] = $number;
        } elseif ($prefixes[$product][$prefix] !== $number) {
            $prefixes[$product][$prefix] = false;
        }
    }

    foreach ($invoices as $index => $invoice) {
        $product = $invoice['produkt'];
        $previous = trim((string)$invoice['previous_number']);
        // Legacy schet.shetold held only the first ten characters of a long number.
        if (!isset($sources[$product][$previous]) && isset($prefixes[$product][$previous])) {
            $previous = $prefixes[$product][$previous];
        }
        $invoices[$index]['previous_number'] = $previous;
        if (!$previous || $previous === $invoice['ns']) continue;
        if ($invoice['refused']) {
            if (!empty($invoice['has_refusal']) && (!isset($refusedRenewals[$product][$previous]) ||
                $invoice['refusal_date'] > $refusedRenewals[$product][$previous]['refusal_date'])) {
                $refusedRenewals[$product][$previous] = $invoice;
            }
            continue;
        }
        // The input is newest first. A paid successor takes precedence over an unpaid one.
        if (!isset($successors[$product][$previous]) ||
            (!$successors[$product][$previous]['paid'] && $invoice['paid'])) {
            $successors[$product][$previous] = $invoice;
        }
    }

    foreach ($invoices as $invoice) {
        if ($invoice['refused']) continue;
        $product = $invoice['produkt'];
        $number = $invoice['ns'];
        $previous = trim((string)$invoice['previous_number']);
        $hasSource = isset($sources[$product][$previous]) && !$sources[$product][$previous]['refused'] &&
            $sources[$product][$previous]['rand'] !== $invoice['rand'];
        $successor = isset($successors[$product][$number]) ? $successors[$product][$number] : null;
        $refusedRenewal = isset($refusedRenewals[$product][$number]) ? $refusedRenewals[$product][$number] : null;
        $renewalRefused = !$successor && (!empty($invoice['has_refusal']) || $refusedRenewal);
        if (!$invoice['paid'] && $hasSource && !$successor && !$renewalRefused) continue;

        $invoice['dates'] = array_filter(array(
            'Сертификат' => company_invoice_date($invoice['certificate'], ''),
            'Поставка' => company_invoice_date($invoice['delivery'], ''),
        ));
        if (!$invoice['dates'] && !$invoice['has_renewal_type'] && !$hasSource && !$successor && !$renewalRefused) continue;

        $invoice['end_date'] = $invoice['dates'] ? max($invoice['dates']) : '';
        $invoice['successor'] = $successor;
        $invoice['renewal_refused'] = $renewalRefused;
        // У отгруженного счёта причина часто записана только на связанном отказе.
        if ($renewalRefused && $refusedRenewal &&
            (empty($invoice['has_refusal']) || $refusedRenewal['refusal_date'] > $invoice['refusal_date'] ||
                ($refusedRenewal['refusal_date'] === $invoice['refusal_date'] && $refusedRenewal['refusal_reason']))) {
            $invoice['refusal_reason'] = $refusedRenewal['refusal_reason'];
        }
        $periods[$invoice['end_date'] >= $today ? 'current' : 'expired'][] = $invoice;
    }

    usort($periods['current'], function ($first, $second) {
        return strcmp($first['end_date'], $second['end_date']) ?: $second['last_line'] - $first['last_line'];
    });
    usort($periods['expired'], function ($first, $second) {
        return strcmp($second['end_date'], $first['end_date']) ?: $second['last_line'] - $first['last_line'];
    });
    return $periods;
}
