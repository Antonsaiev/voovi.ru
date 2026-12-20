<?php
require_once dirname(__DIR__).'/invoice_print.php';
// Вызываем реальный шаблон каждого документа, без записи файлов и HTTP.
$renderTravel = function($file, $invoice, $amounts) {
    $template = file_get_contents(dirname(__DIR__).'/'.$file);
    $start = strpos($template, 'voovi_invoice_print_rows(');
    identity_test_require($start !== false, 'Не найдена таблица документа '.$file);
    $end = strpos($template, ';', $start);
    $pavoir = $invoice;
    $nds_info = nds_parse(isset($invoice['nds']) ? $invoice['nds'] : 'none');
    $invoiceAmounts = array('items'=>array(), 'gross'=>'0.00', 'vat'=>'0.00');
    if ($amounts !== null) {
        $invoiceAmounts['items']['travel'] = $amounts + array('name'=>voovi_invoice_travel_name($invoice), 'shtuk'=>'выезд');
        $invoiceAmounts['gross'] = $amounts['gross'];
        $invoiceAmounts['vat'] = $amounts['vat'];
    }
    $html = eval('return '.substr($template, $start, $end-$start+1));
    preg_match_all('/<tr>(.*?)<\/tr>/s', $html, $rows);
    $result = array();
    foreach ($rows[1] as $row) {
        preg_match_all('/<td\b[^>]*>(.*?)<\/td>/s', $row, $cells);
        if (count($cells[1]) === 7) {
            $result = array_merge($result,array_map('strip_tags',$cells[1]));
        }
    }
    return $result;
};
$forms = array('schet.php','specifik.php','vika.php','kvnd.php','kvitanc.php','kvitancb.php','uliya.php');
foreach (array(
    array('230','1','0','330.00','Выезд: 10 км'),
    array('230','2','10','504.00','Выезд: 10 км'),
    array('450','2','10','900.00','Выезд: Пятигорск'),
    array('750','2','0','1600.00','Выезд: КМВ'),
    array('1500','1','0','1600.00','Выезд: Георгиевск'),
) as $case) {
    $invoice = array('goroddd'=>$case[0], 'kvogorod'=>$case[1], 'skidka'=>$case[2]);
    $amounts = voovi_invoice_amounts(array(
        array('price'=>'100','quantity'=>'1','discount'=>$case[2]),
        array('price'=>$case[0],'quantity'=>$case[1],'discount'=>$case[2]),
    ), $case[3], 0);
    identity_test_require($amounts['gross'] === $case[3], 'Выезд изменил сохранённый итог');
    foreach ($forms as $file) {
        $cells = $renderTravel($file, $invoice, $amounts['lines'][1]);
        identity_test_require(count($cells) === 7 && $cells[1] === $case[4] && $cells[2] === 'выезд' && $cells[3] === $case[1],
            'Шаблон смешивает километры, город и количество поездок: '.$file);
        identity_test_require(str_replace(array(',',' '),'',$cells[4]) === $amounts['lines'][1]['price'] &&
            str_replace(array(',',' '),'',$cells[6]) === $amounts['lines'][1]['gross'],
            'Цена или сумма строки не соответствует сохранённому итогу: '.$file);
    }
}
$invoice = array('goroddd'=>'450','kvogorod'=>'3','skidka'=>'0');
$amounts = voovi_invoice_amounts(array(array('price'=>'450','quantity'=>'3')), '100.00', 0);
$taxCases = array('none'=>'Без НДС', 'vat0'=>'0.00', 'vat5'=>'314.29', 'vat7'=>'431.78',
    'vat10'=>'600.00', 'vat20'=>'1100.00', 'vat22'=>'1190.16');
foreach ($forms as $file) {
    $rows = array_chunk($renderTravel($file, $invoice, $amounts['lines'][0]), 7);
    identity_test_require($rows === array(array('1','Выезд: Пятигорск','выезд','3','33.33','Без НДС','100.00')),
        'Выезд не должен дробиться при округлении цены: '.$file);
    foreach ($taxCases as $code=>$expectedVat) {
        $taxed = voovi_invoice_amounts(array(array('price'=>'2200','quantity'=>'3')), '6600.00', nds_parse($code)['rate']);
        $cells = $renderTravel($file, $invoice + array('nds'=>$code), $taxed['lines'][0]);
        identity_test_require(count($cells) === 7 &&
            ($code === 'none' ? $cells[5] : str_replace(array(',', ' '), '', $cells[5])) === $expectedVat,
            'Неверный НДС выезда: '.$file.' '.$code);
    }
}
foreach (array(array('450','0'), array('450',''), array('162534','2'), array('162534.00','2')) as $case) {
    $invoice = array('goroddd'=>$case[0], 'kvogorod'=>$case[1], 'skidka'=>'0');
    foreach ($forms as $file) {
        identity_test_require($renderTravel($file, $invoice, null) === array(),
            'Шаблон напечатал отсутствующий выезд или вызвал предупреждение: '.$file);
    }
}
$template = file_get_contents(dirname(__DIR__).'/tovarnaklad.php');
$start = strpos($template, "foreach (\$invoiceAmounts['items'] as \$lineAmounts)");
$end = strpos($template, '$total_gross = ', $start);
identity_test_require($start !== false && $end !== false, 'Не найдена печатная строка накладной');
foreach (array_keys($taxCases) as $code) {
    $nds_code = $code;
    $nds_rate = nds_parse($code)['rate'];
    $invoiceAmounts = voovi_invoice_amounts(array(array('price'=>'100','quantity'=>'3','amount'=>'100')), '100.00', $nds_rate);
    $invoiceAmounts['items'] = array($invoiceAmounts['lines'][0] + array('name'=>'Прежний тариф', 'shtuk'=>'шт'));
    $str = ''; $i = 1; $summ = 0;
    eval(substr($template, $start, $end-$start));
    preg_match_all('/<td\b[^>]*>(.*?)<\/td>/s', $str, $matches);
    $cells = array_map(function($value) { return trim(strip_tags($value)); }, $matches[1]);
    identity_test_require(count($cells) === 15 && $cells[1] === 'Прежний тариф' && $cells[9] === '3' &&
        $cells[10] === '33.33' && $cells[11] === $invoiceAmounts['net'] &&
        $cells[12] === ($code === 'none' ? 'Без НДС' : (string)$nds_rate) &&
        $cells[13] === ($code === 'none' ? '&nbsp;' : $invoiceAmounts['vat']) && $cells[14] === '100.00',
        'Накладная не сохранила количество, цену и НДС');
}
echo "Legacy print: trip units, kilometres/cities, discounts, saved totals and VAT — OK\n";
