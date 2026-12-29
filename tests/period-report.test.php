<?php
// php -n tests/period-report.test.php — SQL is replaced, no application config is loaded.
date_default_timezone_set('Europe/Moscow');
error_reporting(E_ALL);
set_error_handler(function($level,$message,$file,$line) { throw new ErrorException($message,0,$level,$file,$line); });
if (extension_loaded('mysql')) throw new RuntimeException('Run with php -n');
define('VOOVI_COOKIE_DOMAIN','');
define('VOOVI_MAIN_URL','');
require dirname(__DIR__).'/period_report.php';
require dirname(__DIR__).'/schet_identity.php';
$checks=0;
function period_check($condition,$message) {
    global $checks; ++$checks;
    if (!$condition) throw new RuntimeException($message);
}
function period_row($rand,$fields=array()) {
    static $id=0;
    return $fields+array('id'=>++$id,'rand'=>$rand,'ns'=>'NS-'.$rand,'idkli'=>'42','client_name'=>'Тестовая организация',
        'y'=>'2025','m'=>'08','d'=>'01','report_department'=>'12','del'=>'0',
        'akt'=>'0','otk'=>'0','cher'=>'0','gotov'=>'0','status'=>'161','oplachen'=>'0','oplachenks'=>'0',
        'doljen'=>'0','doljenop'=>'0','akt_date'=>'2508','price'=>'100.00','priceks'=>'120');
}
function period_assert_partition($report) {
    $keys=array('shipped','draft','refused','unknown','unpaid','paid','gd','nap','otkl','prov','pos',
        'kkt','kktk','vie','ust','vust','pol','polo','voz','cha','naa','prou','pere');
    $counts=$report['totals']['counts'];
    $sum=0; foreach ($keys as $key) $sum+=$counts[$key];
    period_check($sum===$counts['total'],'Invoice categories overlap or lose an invoice');
    period_check($counts['shipped']+$counts['open']===$counts['active'],'Active partition');
    foreach (period_report_keys() as $key) {
        $sum=0; foreach ($report['months'] as $bucket) $sum+=$bucket['counts'][$key];
        period_check($sum===$counts[$key],'Year/month reconciliation: '.$key);
    }
}

$rows=array(period_row('closed',array('akt'=>'1','doljen'=>'1')),period_row('closed',array('akt'=>'1','doljen'=>'0')),
    period_row('open'),period_row('refused',array('cher'=>'1','akt'=>'1','price'=>'800')),
    period_row('refused',array('cher'=>'1','akt'=>'0','price'=>'800')),period_row('draft',array('otk'=>'1','akt'=>'1','price'=>'300')));
$before=serialize($rows);
$report=period_report_build($rows,2025,12);
$counts=$report['totals']['counts'];
period_check($counts['total']===4 && $counts['active']===2 && $counts['shipped']===1 && $counts['open']===1,'False 100% counterexample');
period_check($counts['draft']===1 && $counts['refused']===1 && $counts['prou']===1,'Draft/refusal precedence');
period_check(period_report_money($report['totals'],'refused',0)==='800' && period_report_money($report['totals'],'draft',0)==='300',
    'Refusal and draft amounts follow the stored flags even with an archived position');
period_check(period_report_category(period_row('original',array('akt'=>'1','dateotkaz'=>'2026-10-28')))==='shipped',
    'A renewal refusal does not reclassify the original shipment');
period_check($counts['debt_docs']===1 && $report['totals']['sums']['shipped'][0]===100.0,'Multi-line invoice and debt counted once');
period_check(period_report_progress($report['months'][8])['text']==='50%','Pending invoice must not be 100%');
period_check(serialize($rows)===$before,'Input invoice data was modified');
period_assert_partition($report);

$august=array();
for($i=0;$i<392;++$i) $august[]=period_row('closed-'.sprintf('%03d',$i),array('akt'=>'1'));
$august[]=period_row('august-open',array('ns'=>'AUGUST-OPEN'));
for($i=0;$i<205;++$i) $august[]=period_row('refused-'.sprintf('%03d',$i),array('cher'=>'1','akt'=>$i===0 ? '1' : '0'));
$august[]=period_row('draft',array('otk'=>'1'));
$report=period_report_build(array_reverse($august),2025,12);
period_check($report['totals']['counts']['total']===599,'August total includes each draft/refusal once');
period_check($report['months'][8]['counts']['refused']===205 && $report['months'][8]['counts']['draft']===1,
    'August: cher marks refusals and otk marks drafts');
period_check($report['months'][8]['counts']['active']===393 && $report['months'][8]['counts']['shipped']===392,'August active/shipped');
period_check($report['months'][8]['counts']['prou']===1 && period_report_progress($report['months'][8])['text']==='99,75%','August hidden installation');
period_check(count($report['open_invoices'])===1 && $report['open_invoices'][0]['ns']==='AUGUST-OPEN','August drilldown');
period_assert_partition($report);

$rows=array(period_row('zero-paid',array('status'=>'0','oplachenks'=>'1')),
    period_row('local-paid',array('status'=>'','oplachen'=>'1')),period_row('unpaid',array('status'=>'')),
    period_row('ready',array('status'=>'0','gotov'=>'1')),period_row('unknown',array('status'=>'999')),
    period_row('mixed',array('status'=>'1')),period_row('mixed',array('status'=>'2')),
    period_row('mixed-archive',array('akt'=>'1')),period_row('mixed-archive'),
    period_row('invalid-flag',array('cher'=>'2','otk'=>'1')));
$report=period_report_build($rows,2025,12);
period_check($report['totals']['counts']['paid']===2 && $report['totals']['counts']['unpaid']===1 && $report['totals']['counts']['naa']===1,'Empty/zero status, either payment flag, ready');
period_check($report['totals']['counts']['unknown']===4 && $report['diagnostic_count']===4,'Unknown/mixed states must remain visible');
period_assert_partition($report);

$bothFlags=array('y'=>'2020','m'=>'11','status'=>'','cher'=>'1','otk'=>'1','price'=>'3000');
$november=array(period_row('both',$bothFlags),period_row('both',$bothFlags+array('akt'=>'1')),
    period_row('nov-shipped',array('y'=>'2020','m'=>'11','akt'=>'1')));
$report=period_report_build($november,2020,12);
$counts=$report['totals']['counts'];
period_check($counts['draft']===1 && $counts['refused']===0 && $counts['unknown']===0,
    'Draft takes priority over refusal, including archived positions');
period_check($counts['total']===2 && $counts['active']===1 && $counts['open']===0 && !$report['open_invoices'],
    'Dual flags count once and do not leave an invoice open');
period_check($report['totals']['sums']['draft'][0]===3000.0 && $report['totals']['sums']['refused'][0]===0.0,
    'Dual flags add the invoice amount only to drafts');
period_check($report['diagnostic_count']===1 && $report['diagnostics'][0]['category']==='draft'
    && $report['diagnostics'][0]['issues']===array('Одновременно отмечены черновик и отказ'),
    'Dual flags keep one diagnostic per invoice');
period_assert_partition($report);

$rows=array(period_row('dates',array('m'=>'06')),period_row('dates',array('m'=>'07')),
    period_row('bad-month',array('m'=>'00')),period_row('different-client',array('idkli'=>'1')),
    period_row('different-client',array('idkli'=>'2')),period_row('',array('ns'=>'MISSING-1')),
    period_row('',array('ns'=>'MISSING-2')));
$report=period_report_build($rows,2025,12);
period_check($report['months'][0]['counts']['total']===2,'Ambiguous month must not be assigned arbitrarily');
period_check($report['totals']['counts']['unknown']===2 && $report['totals']['counts']['open']===6 && $report['diagnostic_count']===6,
    'Different clients remain separate, and missing group identifiers stay unresolved');
period_assert_partition($report);

$report=period_report_build(array(period_row('closed-clients',array('akt'=>'1','idkli'=>'1')),
    period_row('closed-clients',array('akt'=>'1','idkli'=>'2'))),2025,12);
period_check($report['totals']['counts']['shipped']===2 && $report['totals']['counts']['open']===0 && $report['diagnostic_count']===2,
    'Same number assigned to two clients counts as two shipments under review');

// A historical rand can identify multiple invoices. Their own positions still count only once.
$shared=array('y'=>'2022','m'=>'11','akt'=>'1','url'=>'https://supplier.example/ambiguous','nomerschetks'=>'UNSAFE');
$collision=array(
    period_row('shared',array('ns'=>'SALE','idkli'=>'7','price'=>'550','product_name'=>'Тариф')+$shared),
    period_row('shared',array('ns'=>'REFUSAL','idkli'=>'8','cher'=>'1','price'=>'0','priceks'=>'2500')+$shared),
    period_row('shared',array('ns'=>'SALE','idkli'=>'7','price'=>'550','product_name'=>'Дополнение')+$shared));
$before=serialize($collision);
$report=period_report_build($collision,2022,12);
$counts=$report['totals']['counts'];
period_check($counts['total']===2 && $counts['active']===1 && $counts['shipped']===1 && $counts['refused']===1
    && $counts['open']===0 && $counts['unknown']===0 && !$report['open_invoices'],'Separate unrelated shipment and refusal');
period_check($report['diagnostic_count']===2 && count($report['diagnostics'])===2,'Each invoice sharing a rand stays in diagnostics');
foreach($report['diagnostics'] as $entry) {
    period_check($entry['issues'] && !$entry['invoice_card_ready'] && $entry['supplier_url']==='',
        'Ambiguous rand cannot open an invoice or supplier card');
}
period_check(period_report_money($report['totals'],'shipped',0)==='550'
    && period_report_money($report['totals'],'refused',1)==='2 500'
    && period_report_money($report['totals'],'total',1)==='2 620','Totals use one amount per distinct invoice');
period_check(serialize($collision)===$before,'Resolving a collision must not modify source records');
period_assert_partition($report);

$rows=array(period_row('two-numbers',array('ns'=>'A','idkli'=>'','m'=>'01','akt'=>'1')),
    period_row('two-numbers',array('ns'=>'B','m'=>'02')),
    period_row('two-numbers',array('ns'=>'A','m'=>'01','akt'=>'1')));
foreach(array($rows,array_reverse($rows)) as $input) {
    $report=period_report_build($input,2025,12);
    period_check($report['totals']['counts']['total']===2 && $report['months'][1]['counts']['shipped']===1
        && $report['months'][2]['counts']['open']===1 && array_column($report['open_invoices'],'ns')===array('B'),
        'Split different numbers for one client, matching an incomplete line by number in either order');
    period_check(!$report['open_invoices'][0]['invoice_card_ready'],'An open invoice from a shared rand has no unsafe card link');
}
$across=array(period_row('cross-dept',array('ns'=>'D21','report_department'=>'21','akt'=>'1')),
    period_row('cross-dept',array('ns'=>'D12','report_department'=>'12','idkli'=>'7','cher'=>'1','akt'=>'1')));
$report=period_report_build($across,2025,0);
period_check($report['totals']['counts']['shipped']===1 && $report['totals']['counts']['refused']===1
    && $report['totals']['counts']['open']===0 && $report['diagnostic_count']===2,
    'Combined report separates the two departments sharing a rand');
period_check(period_report_build($across,2025,21)['totals']['counts']['shipped']===1
    && period_report_build($across,2025,12)['totals']['counts']['refused']===1,'Department selection preserves the correct invoice');

$shipped=period_row('archived',array('akt'=>'1','price'=>'1800'));
$refused=period_row('archived',array('akt'=>'1','cher'=>'1','price'=>'900'));
$report=period_report_build(array($refused,$shipped,period_row('archived',array('akt'=>'1','price'=>'1800'))),2025,12);
period_check($report['totals']['counts']['shipped']===1 && $report['totals']['counts']['refused']===0
    && !$report['open_invoices'] && $report['diagnostic_count']===1 && $report['diagnostics'][0]['category']==='shipped'
    && period_report_money($report['totals'],'shipped',0)==='н/д',
    'A partial refusal on an otherwise archived invoice keeps the shipment and the amount discrepancy');
$report=period_report_build(array($shipped,period_row('archived',array('akt'=>'1','cher'=>'1','price'=>'1800'))),2025,12);
period_check($report['diagnostic_count']===1 && $report['diagnostics'][0]['category']==='shipped',
    'An archived refusal on the last line is diagnosed even with matching amounts');
$allRefused=array($refused,period_row('archived',array('akt'=>'1','cher'=>'1','price'=>'900')));
foreach (array(array('ns'=>''),array('ns'=>'0'),array('idkli'=>'0'),array('idkli'=>'')) as $missing) {
    $report=period_report_build(array($missing+$refused,$missing+$shipped),2025,12);
    period_check($report['totals']['counts']['unknown']===1,'An incomplete identity cannot confirm a partial refusal');
}
period_check(period_report_build($allRefused,2025,12)['totals']['counts']['refused']===1,
    'A fully refused invoice remains refused even when archived');
foreach(array(array('cher'=>'1','akt'=>'0'),array('otk'=>'1','akt'=>'1'),array('akt'=>'0')) as $conflict) {
    $report=period_report_build(array($shipped,period_row('archived',$conflict)),2025,12);
    period_check($report['totals']['counts']['unknown']===1 && count($report['open_invoices'])===1,
        'Do not infer shipment from a mixed draft or a line that has not been archived');
}

$historical=array('cher'=>'1','shetold'=>'OLD','data'=>'21.06.22 в 15:32','ktootkaz'=>'26','prichotk'=>'18');
$sameEvent=array(period_row('one-refusal',array('ns'=>'A')+$historical),
    period_row('one-refusal',array('ns'=>'B','idkli'=>'')+$historical));
$report=period_report_build($sameEvent,2025,12);
period_check($report['totals']['counts']['refused']===1 && $report['diagnostic_count']===1,
    'Different historical tariff numbers in one refusal must not inflate counts');
$sameEventWithSale=array_merge($sameEvent,array(period_row('one-refusal',array('ns'=>'C','idkli'=>'7','akt'=>'1'))));
$withSale=period_report_build($sameEventWithSale,2025,12);
period_check($withSale['totals']['counts']['refused']===1 && $withSale['totals']['counts']['shipped']===1,
    'One old refusal and a separate shipment can share a rand');
$sameEvent[1]['shetold']='OTHER';
period_check(period_report_build($sameEvent,2025,12)['totals']['counts']['refused']===2,
    'Independent refusal sources are not merged');

$payment=period_row('received',array('status'=>'','price'=>'150.00','savoir_paid'=>'150.00'));
$report=period_report_build(array($payment,$payment),2025,12);
period_check($report['totals']['counts']['paid']===1 && $report['totals']['counts']['open']===1
    && $report['totals']['sums']['paid'][0]===150.0,'A matched Savoir payment changes the stage only once');
foreach(array(array('savoir_paid'=>'149.99'),array('price'=>'0'),array('shared_rand'=>1),
    array('savoir_paid'=>null),array('idkli'=>'')) as $change) {
    period_check(period_report_invoice(array($change+$payment))['category']==='unpaid','Unverified/partial payment does not promote an invoice');
}
period_check(period_report_invoice(array(array('status'=>'161')+$payment))['category']==='prou','A payment keeps the assigned workflow stage');
$ambiguous=period_report_build(array($payment,array('idkli'=>'7')+$payment),2025,12);
period_check($ambiguous['totals']['counts']['unpaid']===2,'A shared payment cannot be applied to multiple clients');

$old=period_row('twenty',array('y'=>'20','m'=>'11','d'=>'25','data'=>'25.11.20 в 15:21','cher'=>'1'));
$oldRows=array($old,array('y'=>'202020','rand'=>'long')+$old,array('rand'=>'missing','data'=>'')+$old,
    array('rand'=>'wrong-long-year','data'=>'25.11.2021 в 15:21')+$old,
    array('rand'=>'wrong','data'=>'25.11.21 в 15:21')+$old,array('rand'=>'not-refused','cher'=>'0')+$old);
$report=period_report_build($oldRows,2020,12);
period_check($report['totals']['counts']['total']===2 && $report['months'][11]['counts']['refused']===2
    && $report['diagnostic_count']===2 && !$report['open_invoices'],'Recover malformed refusal years only with a matching stored date');
period_check(period_report_build($oldRows,2021,12)['totals']['counts']['total']===0,'No duplicate year');
period_check(period_report_category(period_row('missing-act',array('report_department'=>'25','status'=>'22')))==='unknown',
    'A stage name alone cannot close an unshipped invoice');
foreach(array(12,22,23,24,25) as $department) {
    foreach(period_report_departments($department) as $key=>$definition) {
        $rows=array(period_row('department',array('report_department'=>(string)$department,'status'=>(string)$definition[0])));
        $report=period_report_build($rows,2025,$department);
        period_check($report['totals']['counts'][$key]===1,'Department status: '.$department.'/'.$definition[0]);
        period_check(period_report_selector((string)$definition[0],$department)===$key,'Legacy chart selector');
        period_check(period_report_build($rows,2025,$department===12 ? 24 : 12)['totals']['counts']['total']===0,'Other department leaked');
        period_assert_partition($report);
    }
}
$report=period_report_build(array(period_row('a'),period_row('b',array('report_department'=>'24','status'=>'53')),
    period_row('c',array('report_department'=>'22','status'=>'43')),period_row('deleted',array('del'=>'1')),
    period_row('other-year',array('y'=>'2024'))),2025,0);
period_check($report['totals']['counts']['total']===3 && $report['totals']['counts']['open']===3,'All departments / deletion / year');
period_assert_partition($report);

$report=period_report_build(array(period_row('money',array('akt'=>'1','price'=>'1 234,50')),
    period_row('money',array('akt'=>'1','price'=>'1234.50'))),2025,12);
period_check(period_report_money($report['totals'],'shipped',0)==='1 234.5','Saved invoice price parsed and counted once');
$report=period_report_build(array(period_row('money',array('akt'=>'1','price'=>'100')),
    period_row('money',array('akt'=>'1','price'=>'101'))),2025,12);
period_check($report['totals']['counts']['shipped']===1 && period_report_money($report['totals'],'total',0)==='н/д','Ambiguous money is not invented');
period_check(strpos(implode(' ',$report['diagnostics'][0]['issues']),'Савоир')!==false
    && period_report_money($report['totals'],'total',1)==='120' && $report['totals']['counts']['open']===0,
    'A Savoir total discrepancy leaves the Kontur total and shipment state intact');

$bucket=period_report_bucket();
period_check(!period_report_progress($bucket)['closed'],'Empty period must not be closed');
$bucket['counts']['total']=1000000; $bucket['counts']['active']=1000000;
$bucket['counts']['shipped']=999999; $bucket['counts']['open']=1;
period_check(period_report_progress($bucket)['text']!=='100%' && !period_report_progress($bucket)['closed'],'Near-100 rounding');
foreach(array(0,25,50,75) as $percent) {
    $bucket['counts']['active']=100; $bucket['counts']['shipped']=$percent; $bucket['counts']['open']=100-$percent;
    period_check(period_report_progress($bucket)['color']!=='#6FCF97','Boundary color: '.$percent);
}
$bucket['counts']['shipped']=100; $bucket['counts']['open']=0;
period_check(period_report_progress($bucket)['closed'] && period_report_progress($bucket)['text']==='100%','Genuine closed period');
foreach(array('2025 OR 1=1','',array()) as $invalid) {
    try { period_report_year($invalid); period_check(false,'Invalid year accepted'); } catch(InvalidArgumentException $expected) {}
}
foreach(array('-1','12 OR 1=1',array()) as $invalid) {
    try { period_report_department($invalid); period_check(false,'Invalid department accepted'); } catch(InvalidArgumentException $expected) {}
}

// Render the real four consumers. Any accidental write is rejected by this SQL adapter.
$_COOKIE=array('id'=>'1','hash'=>'test-session');
$periodQueries=array();
$fixtureRows=array_merge($august,$november,$collision,array(
    period_row('closed-000',array('akt'=>'1','priceks'=>'450','idkli'=>'7','url'=>'https://supplier.example/ambiguous')),
    period_row('refused-000',array('cher'=>'1','price'=>'300','product_name'=>'Тариф <1>')),
    period_row('feb-return',array('m'=>'02','status'=>'23','nomerschetks'=>'Счёт № SUP-01','url'=>'https://supplier.example/first')),
    period_row('feb-return',array('m'=>'02','status'=>'23','nomerschetks'=>'SUP-02','url'=>'https://supplier.example/second')),
    period_row('feb-closed',array('m'=>'02','status'=>'4','akt'=>'1')),
    period_row('june-zero',array('ns'=>'JUNE-ZERO','m'=>'06','status'=>'0','oplachenks'=>'1','client_name'=>'<img src=x onerror=alert(1)>',
        'inn'=>'1234567890','kpp'=>'123456789','ogrn'=>'11','lico'=>'2','gr'=>'3','produkt'=>'4',
        'product_name'=>'Тестовый продукт','issued_by'=>'Тестовый менеджер','url'=>'https://supplier.example/invoice')),
    period_row('october-a',array('ns'=>'OCT-A','m'=>'10','nomerschetks'=>'OCT-ONLY','url'=>'javascript:alert(1)')),
    period_row('october-b',array('ns'=>'OCT-B','m'=>'10')),
    period_row('october-b',array('ns'=>'OCT-B','m'=>'10')),
    period_row('other-closed',array('report_department'=>'22','akt'=>'1')),
    period_row('missing-month',array('report_department'=>'22','y'=>'2024','m'=>'00','status'=>'35')),
    period_row('graph-polo',array('y'=>'2024','m'=>'03','status'=>'20')),
    period_row('graph-kktk',array('y'=>'2024','m'=>'04','status'=>'7')),
    period_row('graph-vust',array('y'=>'2024','m'=>'05','status'=>'18')),
    period_row('graph-pol',array('y'=>'2024','m'=>'06','status'=>'19'))));
class PeriodResult { public $rows; public $offset=0; function __construct($rows){$this->rows=$rows;} }
function mysql_query($sql) {
    global $fixtureRows,$periodQueries;
    period_check(strpos($sql,'SELECT ')===0 && strpos($sql,'GROUP BY')===false,'Read-only deterministic query');
    if ($sql==='SELECT * FROM users WHERE users_id=1 LIMIT 1') {
        return new PeriodResult(array(array('users_id'=>'1','users_hash'=>'test-session','del_users'=>'0','uvl'=>'0','tip'=>'1')));
    }
    $periodQueries[]=$sql;
    $rows=$fixtureRows;
    usort($rows,function($a,$b){return strcmp(period_report_row_key($a),period_report_row_key($b)) ?: $a['id']-$b['id'];});
    return new PeriodResult($rows);
}
function mysql_fetch_assoc($result) { return isset($result->rows[$result->offset]) ? $result->rows[$result->offset++] : false; }
function mysql_free_result($result) { $result->rows=array(); }
function period_render($file,$get) {
    $_GET=$get;
    $source=file_get_contents(dirname(__DIR__).'/'.$file);
    $source=str_replace(array("include 'conf.php';","require_once __DIR__.'/period_report.php';","require_once __DIR__.'/schet_identity.php';"),'',$source);
    ob_start();
    try { eval('?>'.$source); return ob_get_clean(); }
    catch(Exception $error) { ob_end_clean(); throw $error; }
}
function period_cell($html,$period,$key) {
    period_check((bool)preg_match('/<tr data-period="'.$period.'"[^>]*>(.*?)<\/tr>/s',$html,$row),'Missing period '.$period);
    period_check((bool)preg_match('/<td[^>]*data-metric="'.$key.'"[^>]*>(.*?)<\/td>/s',$row[1],$cell),'Missing metric '.$key);
    return trim(strip_tags($cell[1]));
}
function period_invoice_numbers($html) {
    preg_match_all('/<tr data-invoice="([^"]*)"/',$html,$matches);
    sort($matches[1],SORT_STRING);
    return $matches[1];
}
$html=period_render('periodtabl.php',array('y'=>'2025','orgn'=>'12'));
period_check(period_cell($html,'08','total')==='600' && period_cell($html,'08','prou')==='1','Rendered August installation and separate clients');
period_check(period_cell($html,'06','paid')==='1' && period_cell($html,'year','open')==='5','Rendered zero status/year residual');
period_check(period_cell($html,'year','shipped')==='394','Shipped includes incomplete months and different clients sharing a number');
foreach (array('refused'=>array('отказ','otk',205),'draft'=>array('черновик','cher',1)) as $key=>$expected) {
    list($label,$legacy,$count)=$expected;
    period_check(period_cell($html,'08',$key)===(string)$count && period_cell($html,'year',$key)===(string)$count,
        'Rendered August and annual counts for '.$key);
    period_check(preg_match('~<tr data-summary="'.$key.'">\s*<th[^>]*>'.$label.'</th>\s*<td>'.$count.'</td>~',$html),
        'Summary label and count for '.$key);
    foreach(array($key,$legacy) as $selector) {
        $graph=period_render('periodgrafick.php',array('yg'=>'2025','orgng'=>'12','status'=>$selector));
        period_check(strpos($graph,'label:"'.$label.'"')!==false && preg_match('/data:(\[[0-9,]+\])/',$graph,$match)
            && json_decode($match[1],true)[7]===$count,'Chart label and August count for '.$selector);
    }
}
period_check(strpos($html,'<details class="period-invoice-panel period-report-diagnostics" id="diagnostics2025">')!==false
    && strpos($html,'Расхождения в данных счетов (3)')!==false && strpos($html,'<tr data-invoice=')===false,
    'Year shows the collapsed diagnostic count without loading any invoice details');
$markup=preg_replace('~<script\b[^>]*>.*?</script>~s','',$html);
period_check((bool)preg_match('~</details>\s*<details class="period-invoice-panel period-report-open" id="neobs2025">\s*<summary>Необработанные счета за 2025 год \(5\)</summary>.*?</details>\s*<h3 class="period-summary-title">~s',$markup),
    'Collapsed annual list immediately follows diagnostics and precedes the summary');
period_check(substr_count($html,'<select ')===1 && strpos($html,'<select id="showgrafic2025"')!==false
    && strpos($html,'Выберите месяц')===false && strpos($html,'mothn')===false,
    'Only the chart keeps a selector and no request sends a month');
foreach(array('20'=>3,'18'=>5,'19'=>6) as $selector=>$month) {
    $graph=period_render('periodgrafick.php',array('yg'=>'2024','orgng'=>'12','status'=>(string)$selector));
    period_check((bool)preg_match('/data:(\[[0-9,]+\])/',$graph,$match),'Chart JSON');
    $values=json_decode($match[1],true);
    period_check($values[$month-1]===1 && $values[3]===0,'Chart incorrectly copies waiting-for-KKT values');
}
$header=period_render('periodschet.php',array('orgn'=>'12'));
period_check(strpos($header,'data-period-year="2025" data-open="5"')!==false,'Header/year residual');
period_check((bool)preg_match('/data-period-month="2025-08" data-open="1"[^>]*style="[^"]*#FFB366/s',$header),'August header must not be green');
period_check(count($periodQueries)===(int)date('Y')-2018+1,'One cached summary query per year/department across table, header and charts');
$annual=array('yn'=>'2025','orgnn'=>'12');
$details=period_render('neobchet.php',$annual+array('view'=>'open'));
$expectedNumbers=array('AUGUST-OPEN','JUNE-ZERO','NS-feb-return','OCT-A','OCT-B');
period_check(period_invoice_numbers($details)===$expectedNumbers && strpos($details,'aria-label="Необработанные счета за 2025 год"')!==false,
    'Annual list shows all open invoices once, including the February return and both October installations');
period_check(strpos($details,'<img src=x')===false && strpos($details,'&lt;img')!==false,'Client content must be escaped');
period_check(strpos($details,'/komnete.php?')!==false && strpos($details,'rand=june-zero')!==false && strpos($details,'kli=42')!==false,'Invoice card link preserved');
period_check(strpos($details,'1234567890')!==false && strpos($details,'Тестовый продукт')!==false && strpos($details,'Тестовый менеджер')!==false,'Invoice details preserved');
period_check(strpos($details,'<th>Карточки</th>')===false && substr_count($details,'class="period-client-link"')===5
    && strpos($details,'href="/kartklient.php?id=42"')!==false && strpos($details,'/css/client-card.svg')!==false,
    'Organization opens the client card directly');
period_check(strpos($details,'data-copy-invoice-number="JUNE-ZERO"')!==false
    && strpos($details,'href="https://supplier.example/invoice"')!==false && strpos($details,'>Счёт поставщика</a>')!==false,
    'Internal number can be copied and a supplier link without a number stays accessible');
period_check(substr_count($details,'href="https://supplier.example/first"')===1 && strpos($details,'>SUP-01</a>')!==false
    && strpos($details,'data-copy-invoice-number="SUP-01"')!==false && strpos($details,'supplier.example/second')===false
    && strpos($details,'SUP-02')===false,'Multi-line invoice uses only the first supplier number and URL as a pair');
period_check(strpos($details,'javascript:')===false && strpos($details,'data-copy-invoice-number="OCT-ONLY"')!==false,
    'Number without a safe supplier URL stays copyable without a link');
period_check(company_invoice_supplier_reference('№ 44','/bills/44',true)===array('44','/bills/44')
    && company_invoice_supplier_reference('0','//external.example',true)===array('','')
    && company_invoice_supplier_reference('','/\\external.example',true)===array('',''),'Allow only local paths and HTTP(S) supplier URLs');
period_check(count($periodQueries)===(int)date('Y')-2018+2,'Drilldown loads invoice details once');
// Legacy query parameters must not turn the annual list back into a filtered subset.
period_check(period_cell($html,'02','open')==='1' && period_cell($html,'02','voz')==='1','February has one open return');
foreach (array(array(),array('tip'=>'prov'),array('status'=>'shipped'),array('mothn'=>'02'),
    array('view'=>'open','mothn'=>'10','tip'=>'paid','status'=>'prov')) as $filters) {
    $list=period_render('neobchet.php',$annual+$filters);
    period_check(period_invoice_numbers($list)===$expectedNumbers,'Annual list must ignore month and chart filters');
}
$issues=period_render('neobchet.php',$annual+array('view'=>'diagnostics','mothn'=>'02','tip'=>'prov'));
foreach (array($details, $issues) as $table) {
    period_check(strpos($table,'<th scope="col">№ п/п</th><th scope="col">№ счёта</th>')!==false,'Row number precedes invoice number');
    preg_match_all('~<tr data-invoice="[^"]*">\s*<td>(\d+)</td>\s*<th scope="row" class="invoice-number-cell">~',$table,$positions);
    period_check(array_map('intval',$positions[1])===range(1,substr_count($table,'<tr data-invoice=')),'Sequential first column in each invoice list');
}
period_check(count($periodQueries)===(int)date('Y')-2018+2,'Both annual lists reuse the same detailed report');
period_check(preg_match('/<thead>.*?<\/thead>/s',$details,$head) && strpos($issues,$head[0])!==false
    && strpos($issues,'aria-label="Расхождения в данных счетов за 2025 год"')!==false
    && strpos($issues,'Незавершённых счетов')===false,'Both annual lists share the same table headings');
period_check(substr_count($issues,'<tr data-invoice=')===3 && strpos($issues,'AUGUST-OPEN')===false
    && strpos($issues,'NS-feb-return')===false,'Diagnostics show only affected invoices once, independently of chart and month');
period_check(strpos($issues,'data-invoice="NS-refused-000"')!==false && strpos($issues,'отказ')!==false && strpos($issues,'черновик')===false
    && strpos($issues,'rand=refused-000')!==false && strpos($issues,'Тариф &lt;1&gt;')!==false
    && strpos($issues,'data-copy-invoice-number="NS-refused-000"')!==false && strpos($issues,'class="period-client-link"')!==false
    && strpos($issues,'разные итоги счёта «Савоир»')!==false,'Refusal keeps product, link and issue');
period_check(substr_count($issues,'data-invoice="NS-closed-000"')===2 && substr_count($issues,'отгружен</span>')===2
    && strpos($issues,'rand=closed-000')===false && strpos($issues,'supplier.example/ambiguous')===false
    && strpos($issues,'>450.00</td>')!==false && substr_count($issues,'>н/д</td>')===1,
    'Different clients sharing a number retain separate amounts and no ambiguous invoice or supplier link');
$collisionTable=period_render('periodtabl.php',array('y'=>'2022','orgn'=>'12'));
foreach(array('11','year') as $period) {
    period_check(period_cell($collisionTable,$period,'total')==='2' && period_cell($collisionTable,$period,'shipped')==='1'
        && period_cell($collisionTable,$period,'refused')==='1' && period_cell($collisionTable,$period,'progress')==='100%',
        'Rendered collision counts and progress for '.$period);
}
foreach(array('shipped'=>1,'refused'=>1,'unknown'=>0,'open'=>0) as $metric=>$count) {
    $graph=period_render('periodgrafick.php',array('yg'=>'2022','orgng'=>'12','status'=>$metric));
    period_check(preg_match('/data:(\[[0-9,]+\])/',$graph,$match) && json_decode($match[1],true)[10]===$count,
        'November collision in chart '.$metric);
}
$year2022=array('yn'=>'2022','orgnn'=>'12');
$collisionIssues=period_render('neobchet.php',$year2022+array('view'=>'diagnostics'));
period_check(period_invoice_numbers($collisionIssues)===array('REFUSAL','SALE') && strpos($collisionIssues,'отгружен</span>')!==false
    && strpos($collisionIssues,'отказ</span>')!==false && strpos($collisionIssues,'/komnete.php?')===false
    && strpos($collisionIssues,'supplier.example/ambiguous')===false && strpos($collisionIssues,'data-copy-invoice-number="SALE"')!==false,
    'Both invoice numbers appear with their own stages and no unsafe links');
period_check(!period_invoice_numbers(period_render('neobchet.php',$year2022+array('view'=>'open'))),
    'A collision alone cannot leave a residual open invoice');
period_check(strpos(period_render('neobchet.php',array('yn'=>'2024','orgnn'=>'12','view'=>'diagnostics')),
    'Расхождений не найдено')!==false,'Empty diagnostics');
$novemberTable=period_render('periodtabl.php',array('y'=>'2020','orgn'=>'12'));
foreach(array('11','year') as $period) {
    period_check(period_cell($novemberTable,$period,'draft')==='1' && period_cell($novemberTable,$period,'refused')==='0'
        && period_cell($novemberTable,$period,'progress')==='100%','Draft priority in the monthly and annual table');
}
$year2020=array('yn'=>'2020','orgnn'=>'12');
$draftIssues=period_render('neobchet.php',$year2020+array('view'=>'diagnostics'));
period_check(period_invoice_numbers($draftIssues)===array('NS-both') && strpos($draftIssues,'черновик</span>')!==false
    && substr_count($draftIssues,'Одновременно отмечены черновик и отказ')===1,'Draft reason visible once in diagnostics');
period_check(!period_invoice_numbers(period_render('neobchet.php',$year2020+array('view'=>'open'))),
    'Dual flags excluded from the annual open list');
$emptyYear=period_render('periodtabl.php',array('y'=>'2025','orgn'=>'22'));
$emptyList=period_render('neobchet.php',array('yn'=>'2025','orgnn'=>'22','view'=>'open'));
period_check(strpos($emptyYear,'Необработанные счета за 2025 год (0)')!==false && strpos($emptyYear,'id="diagnostics2025"')===false
    && trim(strip_tags($emptyList))!=='' && strpos($emptyList,'<table')===false,'Closed year retains a zero-count panel with an empty state');
$missingMonth=period_render('neobchet.php',array('yn'=>'2024','orgnn'=>'22','view'=>'open'));
period_check(period_invoice_numbers($missingMonth)===array('NS-missing-month'),'Annual list includes open invoices without a valid month');
for ($i=0;$i<51;++$i) $fixtureRows[]=period_row('issue-'.$i,array('report_department'=>'24','status'=>'999'));
$issues=period_render('neobchet.php',array('yn'=>'2025','orgnn'=>'24','view'=>'diagnostics'));
period_check(substr_count($issues,'<tr data-invoice=')===51 && strpos($issues,'NS-refused-000')===false,
    'All diagnostics for the selected department are available beyond the old 50-row limit');
echo 'Shipment report: '.$checks." checks passed; counts, all departments, money, progress, real templates/charts/drilldown; no database used\n";
