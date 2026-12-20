<?php
require_once __DIR__.'/invoice_money.php';
require_once __DIR__.'/nds.php';

function voovi_print_amounts($rand, $invoice, $rate)
{
    if (!$invoice) {
        http_response_code(404);
        exit('Счёт не найден.');
    }
    try {
        return voovi_invoice_document_amounts($rand, $invoice, $rate);
    } catch (RuntimeException $error) {
        http_response_code(422);
        exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
}

// Одна таблица для счёта, акта, спецификации и квитанций в HTML и Word.
function voovi_invoice_print_rows($amounts, $invoice, $nds, $separator = ' ')
{
    $hasTax = $nds['code'] !== 'none';
    $cell = 'border:solid black 1pt;border-top:none;padding:1.4pt 2.8pt;font:8pt Times,serif;color:black;';
    $align = array('center', 'left', 'center', 'center', 'right', 'right', 'right');
    $html = '';
    $number = 1;
    foreach ($amounts['items'] as $line) {
        $cells = array(
            $number++, $line['name'], $line['shtuk'], $line['quantity'],
            voovi_money_format($line['price'], $separator),
            $hasTax ? voovi_money_format($line['vat'], $separator) : 'Без НДС',
            voovi_money_format($line['gross'], $separator)
        );
        $html .= '<tr>';
        foreach ($cells as $column=>$value) {
            $html .= '<td style="'.$cell.'text-align:'.$align[$column].'">'.
                htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8').'</td>';
        }
        $html .= '</tr>';
    }

    $summary = array();
    if ($invoice['skidka'] > 0) {
        $summary['Скидка (учтена в позициях)'] = voovi_money_format($invoice['skidka'], $separator).' %';
    }
    $summary['Итого'] = voovi_money_format($amounts['gross'], $separator);
    if ($hasTax) {
        $summary['В т.ч. НДС '.$nds['rate'].'%'] = voovi_money_format($amounts['vat'], $separator);
    }
    foreach ($summary as $label=>$value) {
        $html .= '<tr><td colspan="6" style="'.$cell.'text-align:right"><b>'.$label.':</b></td>'.
            '<td style="'.$cell.'text-align:right">'.$value.'</td></tr>';
    }
    return $html;
}
