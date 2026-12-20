<?php
// Только арифметические SELECT: тест не читает и не меняет рабочие таблицы.
require_once dirname(__DIR__).'/invoice_money.php';
mysql_connect(getenv('DB_HOST'), getenv('DB_LOGIN'), getenv('DB_PASSWORD')) or die('No local MySQL connection');

function money_test_equal($actual, $expected, $message)
{
    if ($actual !== $expected) { throw new RuntimeException($message.': '.json_encode(array($actual,$expected))); }
}

money_test_equal(voovi_money_round('0,005'), '0.01', 'HALF_UP');
$discount = voovi_invoice_discount_for_storage('75,8620689655172413793103448276');
money_test_equal($discount, '75.862068965517241379', 'Точность скидки для кассы');
money_test_equal(voovi_invoice_form_total(array(array('id'=>1,'price'=>'2900')),
    array('input1'=>'1','skidka'=>$discount)), '700.00', 'Итог после округления скидки');
money_test_equal(voovi_money_round(' 1 234,565 '), '1234.57', 'Нормализация');
money_test_equal(array(voovi_decimal('.5'),voovi_decimal('1.'),voovi_decimal('+1')),array('0.5','1','1'),'Прежние форматы дробного количества');
money_test_equal(voovi_invoice_form_total(array(array('id'=>1,'price'=>'120')),
    array('input1'=>'1.01','skidka'=>'1.25')), '119.69', 'Точный новый итог');
money_test_equal(voovi_invoice_form_total(array(array('id'=>1,'price'=>'100')),
    array('input1'=>'2','skidka'=>'10','goroddd'=>'450','kvogorod'=>'2')), '990.00', 'Выезд и единичная скидка');
money_test_equal(voovi_invoice_form_total(array(array('id'=>1,'price'=>'100')),
    array('input1'=>'2','skidka'=>'10','goroddd'=>'162534.00','kvogorod'=>'2')), '180.00', 'Служебное значение без выезда');

$result = voovi_invoice_amounts(array(array('price'=>'0.005','quantity'=>1),array('price'=>'0.005','quantity'=>1)), '0.01', 0);
money_test_equal(array_column($result['lines'],'gross'), array('0.01','0.00'), 'Распределение копейки');
$legacy = array();
foreach (array(2500,1000,3400,1500,7000,2500) as $index=>$price) {
    $legacy[] = array('quantity'=>'1', 'price'=>$price,
        'discount'=>$index >= 3 ? '37.2727272727272727272727272727' : '0');
}
$result = voovi_invoice_amounts($legacy, '6900', 0);
money_test_equal(array_column($result['lines'], 'gross'),
    array('1250.00','500.00','1700.00','470.46','2195.45','784.09'), 'Порядок строк при равных остатках');
$result = voovi_invoice_amounts(array(array('price'=>100,'quantity'=>1),array('price'=>200,'quantity'=>1)), '500.00', 20);
money_test_equal(array_column($result['lines'],'gross'), array('166.67','333.33'), 'Сохранённый исторический итог');
money_test_equal(array($result['gross'],$result['vat'],$result['net']), array('500.00','83.33','416.67'), 'Итоговый НДС');
$result = voovi_invoice_amounts(array(array('price'=>'999','quantity'=>1,'amount'=>'30'),
    array('price'=>'1','quantity'=>1,'amount'=>'70')), '100.00', 20);
money_test_equal(array_column($result['lines'],'gross'), array('30.00','70.00'), 'Сохранённые суммы строк важнее каталога');
$result = voovi_invoice_amounts(array_fill(0,100,array('price'=>'0.01','quantity'=>1)), '1.00', 22);
money_test_equal($result['vat'], '0.18', 'НДС мелких строк');
$gross = $vat = $net = 0;
foreach ($result['lines'] as $line) {
    $gross += voovi_money_cents($line['gross']);
    $vat += voovi_money_cents($line['vat']);
    $net += voovi_money_cents($line['net']);
    if (voovi_money_cents($line['net']) < 0) { throw new RuntimeException('Отрицательная сумма без НДС'); }
}
money_test_equal(array($gross,$vat,$net),array(100,0,100),'НДС копеечных строк не подгоняется под итог');

$lines = array();
foreach (array('300', '400', '1250', '800') as $value) {
    $lines[] = array('price'=>$value, 'quantity'=>'1');
}
$result = voovi_invoice_amounts($lines, '2750.00', 5);
money_test_equal(array_column($result['lines'], 'vat'), array('14.29','19.05','59.52','38.10'), 'Налог каждой позиции');
money_test_equal(array($result['gross'],$result['vat'],$result['net']),
    array('2750.00','130.95','2619.05'), 'НДС от итога округляется один раз');
foreach (array(0=>'0.00',5=>'314.29',7=>'431.78',10=>'600.00',20=>'1100.00',22=>'1190.16') as $rate=>$vat) {
    $result = voovi_invoice_amounts(array(array('price'=>'2200','quantity'=>'3')), '6600', $rate);
    money_test_equal(count($result['lines']), 1, 'По одной позиции на тариф');
    money_test_equal(array($result['lines'][0]['price'],$result['lines'][0]['vat'],$result['vat']),
        array('2200.00',$vat,$vat), 'Цена с налогом и НДС '.$rate.'%');
}
$result = voovi_invoice_amounts(array(array('price'=>'100','quantity'=>'3','amount'=>'100')), '100.00', 20);
money_test_equal($result['lines'][0], array('quantity'=>'3','gross'=>'100.00','vat'=>'16.67',
    'net'=>'83.33','price'=>'33.33','unit_net'=>'27.78'), 'Копейка не дробит позицию');
$total = voovi_invoice_form_total(array(array('id'=>1,'price'=>'8')), array('input1'=>'219','skidka'=>'42.9'));
$result = voovi_invoice_amounts(array(array('price'=>'8','quantity'=>'219','discount'=>'42.9')), $total,0);
money_test_equal(array($result['lines'][0]['quantity'],$result['lines'][0]['price'],$result['gross']),
    array('219','4.57','1000.39'), 'Скидка и сумма строки не меняются при округлении цены');
foreach (array(array('1.5','1.00','0.67'),array('0.125','1.00','8.00'),array('0.003','0.01','3.33'),
        array('7','1.00','0.14'),array('12345678901234','100.00','0.00')) as $case) {
    $result = voovi_invoice_amounts(array(array('quantity'=>$case[0],'amount'=>$case[1])), $case[1],20);
    money_test_equal(count($result['lines']),1,'Количество не делится');
    $line = $result['lines'][0];
    money_test_equal(array($line['quantity'],$line['gross'],$line['price']),$case,'Точность количества и стоимости');
}
echo "PHP invoice money: totals, discounts, VAT and unit prices — OK\n";
