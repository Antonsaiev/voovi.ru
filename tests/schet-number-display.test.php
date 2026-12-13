<?php
namespace VooviInvoiceNumberTest;
// Проверяем реальные фрагменты отображения без подключения к БД и генерации документов.
define('VOOVI_DOC_URL', 'https://documents.example.test');
require_once dirname(__DIR__).'/product_icon.php';

function require_display($condition, $message) {
    if (!$condition) { throw new \RuntimeException($message); }
}

function mysql_query($query) {
    throw new \RuntimeException('Отображение номера попыталось изменить или прочитать БД');
}

function komnete_h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function render_number_fragment($code, $schet, $row) {
    ob_start();
    eval('namespace '.__NAMESPACE__.'; '.$code);
    return ob_get_clean();
}

$root = dirname(__DIR__);
$files = array('call.php', 'divoplata.php', 'docpage.php', 'inctoha.php', 'kartklients.php',
    'komnete.php', 'leha.php', 'regkartkli.php', 'schet.php', 'schetdataedit.php', 'searchschet.php',
    'setschet.php', 'specifik.php', 'toha.php', 'tohha.php', 'tovarnaklad.php', 'uliya.php', 'vika.php');
$derived = '/\$\w+\[\'god\'\]\s*[.,]\s*\$\w+\[\'(?:kto|filial)\'\].*?\[\'(?:kolichschet|nomerschet)\'\]/';
foreach ($files as $file) {
    $source = file_get_contents($root.'/'.$file);
    require_display(!preg_match($derived, $source), 'Номер снова составляется из изменяемых полей: '.$file);
    require_display(!preg_match('/UPDATE\s+`?schet`?\s+SET\s+`?ns`?\s*=/i', $source), 'Чтение страницы меняет ns: '.$file);
}

$header = file_get_contents($root.'/komnete.php');
require_display(preg_match('~<b>Счет</b><span><\?php(.*?)\?></span></span>~s', $header, $match), 'Не найдено отображение номера карточки');
$headerCode = $match[1];
$table = file_get_contents($root.'/inctoha.php');
require_display(preg_match('/if\(\$row\[\'nomerschet\'\] != \'В КС\'\)\{(.*?)\}else\{/s', $table, $match), 'Не найдено отображение номера списка');
$tableCode = $match[1];
$stored = '263A21840';
foreach (array('3', '97') as $manager) {
    $invoice = array('ns'=>$stored, 'kto'=>$manager, 'god'=>'99', 'otdel'=>'ZZ', 'kolichschet'=>'999',
        'nomerschet'=>'1', 'nomerschetks'=>'', 'oferta'=>'0');
    $headerHtml = render_number_fragment($headerCode, $invoice, $invoice);
    $tableHtml = render_number_fragment($tableCode, $invoice, $invoice);
    require_display(strpos($headerHtml, '/payments/EditTarifSchet?n_schet='.$stored.'"') !== false &&
        strpos($headerHtml, '>S_'.$stored.'</a>') !== false, 'Номер карточки не ведёт в редактор сохранённого счёта');
    require_display(strpos($tableHtml, '?ns='.$stored.'"') !== false && strpos($tableHtml, '>'.$stored.'</a>') !== false, 'Список использует изменённого менеджера');
}
// Не формируем ссылку, пока нет сохранённого номера.
$empty = $invoice;
$empty['ns'] = '0';
require_display(render_number_fragment($headerCode, $empty, $empty) === '&mdash;', 'Пустой номер был пересчитан');
echo "Stored Voovi invoice number: manager-independent displays, links and read-only rendering — OK\n";
