<?php
// php -n tests/period-report-audit.php /private/snapshot.json
// Compares a SELECT-only consistent snapshot with independent SQL aggregates.
date_default_timezone_set('Europe/Moscow');
error_reporting(E_ALL);
set_error_handler(function($level,$message,$file,$line) { throw new ErrorException($message,0,$level,$file,$line); });
if (extension_loaded('mysql')) throw new RuntimeException('Run with php -n; no database connection is used');
require dirname(__DIR__).'/period_report.php';
require dirname(__DIR__).'/schet_identity.php';
define('VOOVI_COOKIE_DOMAIN','');
define('VOOVI_MAIN_URL','');
if ($argc!==2) throw new InvalidArgumentException('Expected private JSON snapshot path');
$snapshot=json_decode(file_get_contents($argv[1]),true);
if (!is_array($snapshot) || empty($snapshot['read_only']) || empty($snapshot['reports'])) throw new RuntimeException('Invalid snapshot');
$checks=0; $messages=array(); $auditRows=array(); $year=period_report_year($snapshot['year']);
$_COOKIE=array('id'=>'1','hash'=>'test-session');
function audit_check($condition,$message) {
    global $checks; ++$checks;
    if (!$condition) throw new RuntimeException($message);
}
function audit_equal($actual,$expected,$message) {
    audit_check($actual===$expected,$message.': '.var_export($actual,true).' != '.var_export($expected,true));
}
class AuditResult { public $rows; public $offset=0; function __construct($rows){$this->rows=$rows;} }
function mysql_query($sql) {
    global $auditRows;
    if ($sql==='SELECT * FROM users WHERE users_id=1 LIMIT 1') {
        return new AuditResult(array(array('users_id'=>'1','users_hash'=>'test-session','del_users'=>'0','uvl'=>'0','tip'=>'1')));
    }
    audit_check((bool)preg_match("/s.y='([0-9]{4})'/",$sql,$year),'SELECT year');
    audit_check((bool)preg_match("/p.parent='([0-9]+)'/",$sql,$department),'SELECT department');
    audit_check($sql===period_report_sql($year[1],$department[1]) || $sql===period_report_sql($year[1],$department[1],true),'Only the exact shared SELECT may execute');
    $key=$year[1].':'.$department[1];
    return new AuditResult(isset($auditRows[$key]) ? $auditRows[$key] : array());
}
function mysql_fetch_assoc($result) { return isset($result->rows[$result->offset]) ? $result->rows[$result->offset++] : false; }
function mysql_free_result($result) { $result->rows=array(); }
function audit_render($file,$get) {
    $_GET=$get;
    $source=str_replace(array("include 'conf.php';","require_once __DIR__.'/period_report.php';","require_once __DIR__.'/schet_identity.php';"),'',file_get_contents(dirname(__DIR__).'/'.$file));
    ob_start();
    try { eval('?>'.$source); return ob_get_clean(); }
    catch(Exception $error) { ob_end_clean(); throw $error; }
}
function audit_cell($html,$period,$key) {
    audit_check((bool)preg_match('/<tr data-period="'.$period.'"[^>]*>(.*?)<\/tr>/s',$html,$row),'Rendered period '.$period);
    audit_check((bool)preg_match('/<td[^>]*data-metric="'.$key.'"[^>]*>(.*?)<\/td>/s',$row[1],$cell),'Rendered metric '.$key);
    return trim(strip_tags($cell[1]));
}
// These are the export's raw predicates, independent of the report classifier.
function audit_metrics($row) {
    static $stages=array(
        12=>array(1=>'gd',2=>'nap',3=>'otkl',4=>'prov',5=>'pos',6=>'kkt',7=>'kktk',16=>'vie',17=>'ust',
            18=>'vust',19=>'pol',20=>'polo',21=>'cha',23=>'voz',65=>'naa',161=>'prou',12354=>'pere'),
        22=>array(35=>'gd',36=>'nap',37=>'otkl',38=>'prov',39=>'pos',40=>'kkt',41=>'kktk',42=>'vie',43=>'ust',77=>'naa'),
        24=>array(44=>'gd',45=>'nap',47=>'otkl',48=>'prov',49=>'pos',50=>'kkt',51=>'kktk',52=>'vie',
            53=>'ust',60=>'naa',12355=>'pere',12356=>'voz')
    );
    if ((string)$row['otk']==='1') return array('total','draft');
    if ((string)$row['cher']==='1') return array('total','refused');
    if ((string)$row['akt']==='1') return array('total','active','shipped');
    $dept=(int)$row['report_department'];
    $status=(string)$row['status'];
    if ($status==='' || $status==='0') {
        $stage=(int)$row['gotov'] ? 'naa' : ((int)$row['oplachen'] || (int)$row['oplachenks'] ? 'paid' : 'unpaid');
    } else {
        $stage=isset($stages[$dept][$status]) ? $stages[$dept][$status] : 'unknown';
    }
    return array('total','active','open',$stage);
}
function audit_identity($rand,$number,$client) {
    return serialize(array((string)$rand,(string)$number,(string)$client));
}
function audit_open_key($row) {
    return serialize(array((string)$row['rand'],(string)$row['ns'],(int)$row['m']));
}
function audit_size($sets,$metric) {
    return isset($sets[$metric]) ? count($sets[$metric]) : 0;
}
foreach($snapshot['reports'] as $fixture) $auditRows[$year.':'.$fixture['department']]=$fixture['rows'];
$legacyAliases=null;
foreach($snapshot['reports'] as $fixture) {
    $department=(int)$fixture['department'];
    $before=serialize($fixture['rows']);
    $buckets=array('year'=>$fixture['reference']['totals']);
    foreach($fixture['reference']['months'] as $month) {
        $number=(int)$month['month']; unset($month['month']); $buckets[$number]=$month;
    }
    // The archived SQL counted DISTINCT rand. Reproduce that result first, then
    // count distinct invoices using the full identities in the same source rows.
    $byRand=$byInvoice=array_fill_keys(array_keys($buckets),array());
    $identities=$openSource=$invoiceNumbers=array();
    $months=array_fill(0,13,0);
    foreach($fixture['rows'] as $row) {
        $rand=(string)$row['rand'];
        $identity=audit_identity($rand,$row['ns'],$row['idkli']);
        $identities[$rand][$identity]=true;
        $metrics=audit_metrics($row);
        if (in_array('open',$metrics,true)) {
            $openSource[audit_open_key($row)]=true;
            if (!isset($invoiceNumbers[$identity])) {
                $invoiceNumbers[$identity]=period_report_escape($row['ns']);
                $month=(int)$row['m'];
                ++$months[$month>=1 && $month<=12 ? $month : 0];
            }
        }
        foreach(array('year',(int)$row['m']) as $period) {
            foreach($metrics as $metric) {
                $byRand[$period][$metric][$rand]=true;
                $byInvoice[$period][$metric][$identity]=true;
            }
        }
    }
    foreach($buckets as $period=>$reference) {
        // The original export swapped refusal and draft labels. Detect its format once from the source flags.
        $refused=audit_size($byRand[$period],'refused');
        $draft=audit_size($byRand[$period],'draft');
        if ($legacyAliases===null && $refused!==$draft) {
            $legacyAliases=$refused===(int)$reference['draft'] && $draft===(int)$reference['refused'];
            if ($legacyAliases) $messages[]='Legacy SQL labels detected from raw flags: draft=cher, refused=otk.';
        }
        if ($legacyAliases) {
            list($reference['refused'],$reference['draft'])=array($reference['draft'],$reference['refused']);
        }
        foreach($reference as $key=>$expected) {
            audit_equal(audit_size($byRand[$period],$key),(int)$expected,'Original SQL by rand '.$department.'/'.$period.'/'.$key);
        }
    }
    $openSql=array();
    foreach($fixture['reference']['open_invoices'] as $invoice) $openSql[audit_open_key($invoice)]=true;
    ksort($openSource,SORT_STRING); ksort($openSql,SORT_STRING);
    audit_equal($openSource,$openSql,'Exact unresolved SQL numbers, groups and months '.$department);

    $report=period_report_load($year,$department);
    audit_check(serialize($auditRows[$year.':'.$department])===$before,'Source data unchanged');
    foreach($buckets as $period=>$reference) {
        $bucket=$period==='year' ? $report['totals'] : $report['months'][$period];
        foreach(array_keys($reference) as $key) {
            audit_equal($bucket['counts'][$key],audit_size($byInvoice[$period],$key),'Distinct invoices '.$department.'/'.$period.'/'.$key);
        }
    }
    $messages[]='Department '.$department.': SQL groups='.audit_size($byRand['year'],'total').
        ', distinct invoices='.audit_size($byInvoice['year'],'total');
    foreach(period_report_keys() as $key) {
        $sum=0; foreach($report['months'] as $bucket) $sum+=$bucket['counts'][$key];
        audit_equal($sum,$report['totals']['counts'][$key],'Year/month reconciliation '.$department.'/'.$key);
    }
    $counts=$report['totals']['counts'];
    audit_equal($counts['shipped']+$counts['open'],$counts['active'],'Active partition');
    audit_equal($counts['active']+$counts['refused']+$counts['draft'],$counts['total'],'Invoice partition');
    $actualOpen=array();
    foreach($report['open_invoices'] as $invoice) $actualOpen[]=audit_identity($invoice['rand'],$invoice['ns'],$invoice['client_id']);
    $expectedOpen=isset($byInvoice['year']['open']) ? array_keys($byInvoice['year']['open']) : array();
    sort($actualOpen,SORT_STRING); sort($expectedOpen,SORT_STRING);
    audit_equal($actualOpen,$expectedOpen,'Exact unresolved invoice list '.$department);
    $html=audit_render('periodtabl.php',array('y'=>(string)$year,'orgn'=>(string)$department));
    audit_equal(strpos($html,'id="diagnostics'.$year.'"')!==false,$report['diagnostic_count']>0,'Diagnostic panel visibility');
    audit_check(strpos($html,'Необработанные счета за '.$year.' год ('.$counts['open'].')')!==false,'Annual list counter '.$department);
    $details=audit_render('neobchet.php',array('yn'=>(string)$year,'orgnn'=>(string)$department,'view'=>'open'));
    $listed=preg_match_all('/<tr data-invoice="([^"]*)"/',$details,$matches);
    audit_equal($listed,$counts['open'],'Annual list count '.$department);
    sort($invoiceNumbers,SORT_STRING); sort($matches[1],SORT_STRING);
    audit_equal($matches[1],$invoiceNumbers,'Annual list matches distinct invoice numbers '.$department);
    foreach($months as $month=>$count) {
        audit_equal($count,$report['months'][$month]['counts']['open'],'Annual list by month '.$department.'/'.$month);
    }
    $diagnostics=audit_render('neobchet.php',array('yn'=>(string)$year,'orgnn'=>(string)$department,'view'=>'diagnostics'));
    audit_equal(substr_count($diagnostics,'<tr data-invoice='),$report['diagnostic_count'],'Diagnostic table count '.$department);
    $collisions=$diagnosticNumbers=array();
    foreach($identities as $group) if (count($group)>1) $collisions+=$group;
    foreach($report['diagnostics'] as $invoice) {
        $diagnosticNumbers[]=period_report_escape($invoice['ns']);
        audit_check(strpos($diagnostics,'data-invoice="'.period_report_escape($invoice['ns']).'"')!==false,'Missing diagnostic invoice '.$invoice['ns']);
        $identity=audit_identity($invoice['rand'],$invoice['ns'],$invoice['client_id']);
        if (isset($collisions[$identity])) {
            audit_check(!$invoice['invoice_card_ready'] && $invoice['supplier_url']==='','Unsafe links for a shared rand');
            audit_check(isset($byInvoice['year'][$invoice['category']][$identity]),'Diagnostic category for a shared rand');
            unset($collisions[$identity]);
        }
        foreach(array('refused'=>'отказ','draft'=>'черновик') as $kind=>$label) {
            if (!isset($byInvoice['year'][$kind][$identity])) continue;
            $number=preg_quote(period_report_escape($invoice['ns']),'~');
            audit_check(preg_match('~<tr data-invoice="'.$number.'">(?:(?!</tr>).)*?<span class="period-stage"[^>]*>\s*'.$label.'</span>~s',$diagnostics),
                'Diagnostic stage '.$department.'/'.$invoice['ns'].' '.$kind);
        }
    }
    audit_equal(count($collisions),0,'All invoices sharing a rand are diagnosed '.$department);
    preg_match_all('/<tr data-invoice="([^"]*)"/',$diagnostics,$matches);
    sort($diagnosticNumbers,SORT_STRING); sort($matches[1],SORT_STRING);
    audit_equal($matches[1],$diagnosticNumbers,'All diagnostic numbers including repeated numbers '.$department);
    foreach(array_merge(range(1,12),array('year')) as $month) {
        $bucket=$month==='year' ? $report['totals'] : $report['months'][$month];
        $period=$month==='year' ? 'year' : sprintf('%02d',$month);
        foreach(period_report_columns($department)+array('open'=>'','debt_docs'=>'','debt_pay'=>'') as $key=>$label) {
            audit_equal(audit_cell($html,$period,$key),(string)$bucket['counts'][$key],'Rendered table '.$department.'/'.$period.'/'.$key);
        }
        audit_equal(audit_cell($html,$period,'progress'),period_report_progress($bucket)['text'],'Rendered progress');
        audit_equal(period_report_progress($bucket)['closed'],$bucket['counts']['active']>0 && $bucket['counts']['open']===0,'True 100% only');
    }
    foreach(period_report_columns($department)+array('open'=>'') as $key=>$label) {
        $graph=audit_render('periodgrafick.php',array('yg'=>(string)$year,'orgng'=>(string)$department,'status'=>$key));
        audit_check((bool)preg_match('/data:(\[[0-9,]+\])/',$graph,$match),'Chart JSON '.$key);
        audit_equal(json_decode($match[1],true),period_report_series($report,$key),'Chart/table '.$department.'/'.$key);
    }
    $header=audit_render('periodschet.php',array('orgn'=>(string)$department));
    audit_check(strpos($header,'data-period-year="'.$year.'" data-open="'.$counts['open'].'"')!==false,'Header/year');
    foreach(range(1,12) as $month) {
        $open=$report['months'][$month]['counts']['open'];
        audit_check(strpos($header,'data-period-month="'.$year.'-'.sprintf('%02d',$month).'" data-open="'.$open.'"')!==false,'Header/month');
    }
    $messages[]='Department '.$department.': '.count($fixture['rows']).' positions; '.json_encode(array_intersect_key($counts,array_flip(array('total','active','shipped','open','draft','refused','paid','prou','unknown')))).'; '.period_report_progress($report['totals'])['text'].'; diagnostics='.$report['diagnostic_count'];
    foreach($report['open_invoices'] as $invoice) $messages[]='  '.$invoice['ns'].' / '.sprintf('%02d',$invoice['month']).' / '.$invoice['category'];
    if ($report['diagnostic_count']) {
        $issues=array(); foreach($report['diagnostics'] as $invoice) foreach($invoice['issues'] as $issue) $issues[$issue]=true;
        $messages[]='  Diagnostic types: '.implode('; ',array_keys($issues));
    }
}
echo 'Snapshot: '.$snapshot['captured_at']."; SELECT + rollback; no database used by this runner\n";
echo implode("\n",$messages)."\n";
echo 'Production snapshot reconciliation: '.$checks." checks passed, including real templates/charts/drilldown\n";
