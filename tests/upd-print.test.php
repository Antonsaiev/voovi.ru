<?php
// Реальная шапка и вкладки docpage.php, без MySQL; запуск: php -n tests/upd-print.test.php.
error_reporting(E_ERROR | E_PARSE);
if (extension_loaded('mysql')) {
    throw new RuntimeException('Run this test with php -n');
}
function mysql_query($query) {
    global $fixtureDepartment, $fixtureVat;
    if (strpos($query, 'FROM ogrn') !== false) { return array('budjet_ogrn' => '0'); }
    if (strpos($query, 'FROM produkti') !== false) { return array('id' => $fixtureDepartment, 'parent' => $fixtureDepartment); }
    if (strpos($query, 'FROM schet') !== false) { return array('nds' => $fixtureVat); }
    throw new RuntimeException('Unexpected SQL');
}
function mysql_fetch_array($result) { return $result; }
$source = file_get_contents(dirname(__DIR__).'/docpage.php');
$source = preg_replace('/require_once __DIR__\..*?;/', '', $source, 1);
$header = substr($source, 0, strpos($source, '<div class="tab-content">'));
$_GET = array('kli' => 'fixture', 'produkt' => 'fixture', 'rand' => 'fixture');
// Оба ИП во всех текущих отделах; прежние ограничения остальных отделов сохраняются.
$cases = array();
foreach (array(10, 12, 21, 22, 24, 25, 26) as $department) {
    foreach (array(null, '', 'none', 'vat0', 'vat5', 'vat7', 'vat10', 'vat20', 'vat22') as $vat) {
        $cases[] = array($department, $vat);
    }
}
foreach ($cases as $case) {
    $fixtureDepartment = $case[0];
    $fixtureVat = $case[1];
    ob_start();
    eval('?>'.$header);
    $html = ob_get_clean();
    if ((strpos($html, 'href="#upd"') !== false) !== ($fixtureDepartment === 24)) {
        throw new RuntimeException('Wrong UPD tab visibility');
    }
    $waybillExpected = !in_array($fixtureDepartment, array(4, 21, 25), true);
    if ((strpos($html, 'href="#tn"') !== false) !== $waybillExpected) {
        throw new RuntimeException('Changed existing waybill tab visibility');
    }
    $actExpected = $fixtureDepartment !== 26 || in_array($fixtureVat, array(null, '', 'vat0'), true);
    if ((strpos($html, 'href="#akti"') !== false) !== $actExpected) {
        throw new RuntimeException('Wrong act tab visibility for department '.$fixtureDepartment.' / '.$fixtureVat);
    }
}
echo "UPD and act print tabs for both IPs and all current departments: OK\n";
