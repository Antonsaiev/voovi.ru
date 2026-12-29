<?php
require_once __DIR__.'/invoice_number_links.php';

/** Read-only shipment statistics. Legacy invoices can share a rand. */
function period_report_departments($department)
{
    $maps = array(
        12 => array('gd'=>array(1,'ждём документы'),'nap'=>array(2,'на проверке'),'otkl'=>array(3,'отклонён'),
            'prov'=>array(4,'проверен'),'pos'=>array(5,'поставка'),'kkt'=>array(6,'ожидание ККТ'),
            'kktk'=>array(7,'ожидание ККТ клиента'),'vie'=>array(16,'выезд'),'ust'=>array(17,'установка в офисе'),
            'vust'=>array(18,'выехали на установку'),'pol'=>array(19,'получение в ЛК'),
            'polo'=>array(20,'получение в офисе'),'voz'=>array(23,'возврат'),
            'cha'=>array(21,'частично на отгрузке'),'naa'=>array(65,'на отгрузке'),
            'prou'=>array(161,'производится установка'),'pere'=>array(12354,'переплата')),
        24 => array('gd'=>array(44,'оплата ТС'),'nap'=>array(45,'ждем ККТ'),'otkl'=>array(47,'товар получен'),
            'prov'=>array(48,'товар получен без ФН'),'pos'=>array(49,'на продлении'),
            'kkt'=>array(50,'установка в офисе'),'kktk'=>array(51,'выезд'),'vie'=>array(52,'выдали'),
            'ust'=>array(53,'ждем закрывающие документы'),'voz'=>array(12356,'возврат'),
            'naa'=>array(60,'на отгрузке'),'pere'=>array(12355,'переплата')),
        23 => array('gd'=>array(1017,'отбор фото'),'nap'=>array(1018,'в обработке'),
            'prov'=>array(1019,'на согласовании'),'pos'=>array(1020,'вёрстка'),'vie'=>array(1023,'выдача')),
        25 => array('polo'=>array(20,'получение в офисе')),
        22 => array('gd'=>array(35,'заявка'),'nap'=>array(36,'регистрация и настройка'),
            'otkl'=>array(37,'ждем опись'),'prov'=>array(38,'опись принята'),
            'pos'=>array(39,'опись передана менеджеру'),'kkt'=>array(40,'отправить в ГС1'),
            'kktk'=>array(41,'ждем КИЗ'),'vie'=>array(42,'маркировка КИЗ без оборудования'),
            'ust'=>array(43,'маркировка КИЗ с оборудованием'),'naa'=>array(77,'на отгрузке'))
    );
    return isset($maps[$department]) ? $maps[$department] : array();
}

function period_report_keys()
{
    return array('total','active','open','shipped','refused','draft','unknown','unpaid','paid',
        'gd','nap','otkl','prov','pos','kkt','kktk','vie','ust','vust','pol','polo','voz','cha',
        'naa','prou','pere','work','debt_docs','debt_pay');
}

function period_report_bucket()
{
    $bucket = array('counts'=>array(), 'sums'=>array(), 'money_valid'=>array(), 'closed_at'=>'');
    foreach (period_report_keys() as $key) {
        $bucket['counts'][$key] = 0;
        $bucket['sums'][$key] = array(0.0, 0.0);
        $bucket['money_valid'][$key] = array(true, true);
    }
    return $bucket;
}

function period_report_value($row, $name, $default = '')
{
    return isset($row[$name]) ? trim((string)$row[$name]) : $default;
}

function period_report_amount($value)
{
    $value = trim(str_replace(array(' ', "\xc2\xa0"), '', (string)$value));
    $value = str_replace(',', '.', $value);
    $number=$value === '' ? 0.0 : (is_numeric($value) ? (float)$value : null);
    return $number !== null && is_finite($number) ? $number : null;
}

function period_report_row_key($row)
{
    $rand = period_report_value($row, 'rand');
    return $rand !== '' ? 'rand:'.$rand : 'row:'.period_report_value($row, 'id');
}

function period_report_category($row)
{
    // otkazschet.php records a refusal on cher, including copies of shipped invoices.
    $refused = period_report_value($row, 'cher');
    $draft = period_report_value($row, 'otk');
    // A draft takes precedence when both flags are set. Keep invalid flags unclassified.
    if ($draft === '1' && ($refused === '0' || $refused === '1')) return 'draft';
    if ($refused === '1' && $draft === '0') return 'refused';
    if ($draft !== '0' || $refused !== '0') return 'unknown';
    $archived = period_report_value($row, 'akt');
    if ($archived === '1') return 'shipped';
    if ($archived !== '0') return 'unknown';
    $status = period_report_value($row, 'status');
    if ($status === '' || $status === '0') {
        if (period_report_value($row, 'gotov') === '1') return 'naa';
        if (period_report_value($row, 'gotov') !== '0') return 'unknown';
        foreach (array('oplachen','oplachenks') as $field) {
            if (period_report_value($row, $field) === '1') return 'paid';
        }
        return period_report_value($row, 'oplachen') === '0' &&
            period_report_value($row, 'oplachenks') === '0' ? 'unpaid' : 'unknown';
    }
    $map = period_report_departments((int)period_report_value($row, 'report_department'));
    foreach ($map as $category => $definition) {
        if ($status === (string)$definition[0]) return $category;
    }
    return 'unknown';
}

// An old renewal refusal could assign different numbers to tariff lines in a single
// operation. A missing client on a line is not evidence of another invoice.
function period_report_split($rows)
{
    if (count($rows)<2) return array($rows);
    $numbers=array(); $clients=array(); $lines=array();
    foreach ($rows as $index=>$row) {
        $number=period_report_value($row,'ns');
        $client=period_report_value($row,'idkli');
        if ($number) $numbers[$number]=true;
        if ($client) $clients[$client]=true;
        $lines[$index]=array($number,$client);
    }
    if (count($numbers)<=1 && count($clients)<=1) return array($rows);
    $events=array();
    foreach ($rows as $index=>$row) {
        $source=period_report_value($row,'shetold');
        $stamp=period_report_value($row,'data');
        if ($source && $stamp && period_report_category($row)==='refused') {
            $event=serialize(array($source,$stamp,period_report_value($row,'dateotkaz'),
                period_report_value($row,'ktootkaz'),period_report_value($row,'prichotk')));
            $events[$event][$index]=$lines[$index];
        }
    }
    foreach ($events as $eventLines) {
        $eventClients=array_unique(array_filter(array_column($eventLines,1)));
        $eventNumbers=array_filter(array_column($eventLines,0));
        if (count($eventClients)!==1 || !$eventNumbers) continue;
        foreach (array_keys($eventLines) as $index) $lines[$index]=array(reset($eventNumbers),reset($eventClients));
    }
    // Match partial lines only when there is exactly one possible owner.
    $owners=array();
    foreach ($lines as $line) {
        list($number,$client)=$line;
        if (!$number && count($numbers)===1) $number=key($numbers);
        if (!$client && count($clients)===1) $client=key($clients);
        if ($number && $client) $owners[serialize(array((string)$number,(string)$client))]=array($number,$client);
    }
    $parts=array();
    foreach ($rows as $index=>$row) {
        list($number,$client)=$lines[$index];
        $matches=array();
        foreach ($owners as $key=>$owner) {
            if ((!$number || $number===(string)$owner[0]) && (!$client || $client===(string)$owner[1])) $matches[]=$key;
        }
        if (count($matches)>1) return array($rows);
        $parts[$matches ? $matches[0] : serialize(array($number,$client))][]=$row;
    }
    return array_values($parts);
}

function period_report_invoice($rows, $sharedRand=false)
{
    $first = reset($rows);
    $sets = array();
    $products=array();
    $issues = array();
    $draftAndRefusal = false;
    $allArchived = true;
    $closedAt = '';
    $debtDocs=false; $debtPay=false;
    foreach ($rows as $row) {
        if (period_report_value($row,'akt')!=='1') $allArchived=false;
        $product=period_report_value($row,'product_name');
        if ($product!=='') $products[$product]=true;
        $debtDocs=$debtDocs || period_report_value($row,'doljen')==='1';
        $debtPay=$debtPay || period_report_value($row,'doljenop')==='1';
        $month = period_report_value($row, 'm');
        $validMonth = preg_match('/^(0?[1-9]|1[0-2])$/D', $month) ? (int)$month : 0;
        $values = array('month'=>(string)$validMonth, 'ns'=>period_report_value($row,'ns'),
            'client'=>period_report_value($row,'idkli'),
            'department'=>period_report_value($row,'report_department'),
            'category'=>period_report_category($row));
        if ($values['category'] === 'draft' && period_report_value($row,'cher') === '1') $draftAndRefusal = true;
        foreach ($values as $key => $value) $sets[$key]['v:'.$value] = $value;
        foreach (array('price','priceks') as $key) {
            $amount = period_report_amount(period_report_value($row,$key));
            $sets[$key][$amount === null ? 'invalid' : sprintf('%.8F',$amount)] = $amount;
        }
        $date = period_report_value($row,'akt_date');
        if (preg_match('/^\d{2}(0[1-9]|1[0-2])$/D', $date) && strcmp($date,$closedAt)>0) $closedAt=$date;
    }
    $month = count($sets['month']) === 1 ? (int)reset($sets['month']) : 0;
    if (!$month) $issues[] = 'Неоднозначный или отсутствующий месяц';
    if (count($sets['ns']) !== 1 || period_report_value($first,'ns') === '') $issues[]='Разные или отсутствующие номера счёта';
    if (count($sets['client']) !== 1) $issues[]='Разные организации в позициях счёта';
    if (count($sets['department']) !== 1 || period_report_value($first,'report_department') === '') $issues[]='Не определён единый отдел';
    if (period_report_value($first,'rand') === '') $issues[]='Не задана группа счёта';
    if ($draftAndRefusal) $issues[]='Одновременно отмечены черновик и отказ';
    if ($sharedRand) $issues[]='У разных счетов совпадает внутренний идентификатор';
    if (isset($first['legacy_year'])) $issues[]='Год определён по дате записи отказа';
    if (count($sets['category']) !== 1) $issues[]='Противоречивые состояния позиций';
    // Metadata inconsistencies need review but do not undo a consistent shipment state.
    $category = count($sets['category']) === 1 && period_report_value($first,'rand') !== '' ? reset($sets['category']) : 'unknown';
    if ($allArchived && count($sets['category'])===2 && isset($sets['category']['v:shipped'],$sets['category']['v:refused'])
        && count($sets['ns'])===1 && count($sets['client'])===1 && period_report_value($first,'rand')!==''
        && period_report_value($first,'ns') && (int)period_report_value($first,'idkli')>0) {
        $category='shipped';
    }
    if ($category === 'unknown' && count($sets['category']) === 1) {
        $issues[]=period_report_value($first,'status')==='22' && !$allArchived
            ? 'Этап «Акт отгружен» без отметки отгрузки' : 'Неизвестный этап или противоречивые отметки';
    }
    $amounts = array();
    foreach (array('price'=>'Савоир','priceks'=>'Контур') as $key=>$source) {
        $amounts[] = count($sets[$key]) === 1 ? reset($sets[$key]) : null;
        if (array_key_exists('invalid',$sets[$key])) $issues[]='Некорректная сумма «'.$source.'»';
        elseif (count($sets[$key])>1) $issues[]='В позициях указаны разные итоги счёта «'.$source.'»';
    }
    $card=array();
    foreach(array('rand','ns','idkli','ogrn','lico','gr','produkt','inn') as $key) $card[$key]=period_report_value($first,$key);
    $singleClient=count($sets['client'])===1;
    $clientReady=$singleClient && ctype_digit($card['idkli']) && (int)$card['idkli']>0;
    $invoiceReady=!$sharedRand && empty($first['shared_rand']) && $clientReady && $card['rand']!=='' && count($sets['ns'])===1 && $card['ns']!=='' && $card['ns']!=='0';
    // Use the same Savoir payments as the client card, once per invoice. A payment is not a shipment.
    if ($category==='unpaid' && $invoiceReady && $amounts[0]>0 && isset($first['savoir_paid'])
        && round((float)$first['savoir_paid'],2)>=round($amounts[0],2)) $category='paid';
    // Keep the single supplier number and URL together on the same first line (lowest schet.id).
    $supplierNumber=$supplierUrl='';
    if ($invoiceReady && (isset($first['nomerschetks']) || isset($first['url']))) {
        list($supplierNumber,$supplierUrl)=company_invoice_supplier_reference(
            period_report_value($first,'nomerschetks'),period_report_value($first,'url'),true
        );
    }
    return array('rand'=>period_report_value($first,'rand'),'ns'=>period_report_value($first,'ns'),
        'month'=>$month,'day'=>(int)period_report_value($first,'d'),
        'date'=>period_report_value($first,'d').'.'.period_report_value($first,'m').'.'.period_report_value($first,'y'),
        'client_id'=>$singleClient ? $card['idkli'] : '', 'client_name'=>$singleClient ? period_report_value($first,'client_name') : 'Разные организации',
        'inn'=>$singleClient ? $card['inn'] : '—','kpp'=>$singleClient ? period_report_value($first,'kpp') : '—',
        'products'=>implode('; ',array_keys($products)),'issued_by'=>period_report_value($first,'issued_by'),
        'card'=>$card,'card_ready'=>$clientReady,'invoice_card_ready'=>$invoiceReady,
        'supplier_number'=>$supplierNumber,'supplier_url'=>$supplierUrl,
        'category'=>$category,'department'=>(int)period_report_value($first,'report_department'),
        'amounts'=>$amounts,'issues'=>$issues,'closed_at'=>$closedAt,
        'debt_docs'=>$debtDocs,'debt_pay'=>$debtPay);
}

function period_report_add(&$bucket, $invoice)
{
    $category = $invoice['category'];
    $keys = array('total',$category);
    if ($category !== 'draft' && $category !== 'refused') {
        $keys[]='active';
        if ($category !== 'shipped') $keys[]='open';
        if (!in_array($category,array('shipped','unpaid','voz','pere','unknown'),true)) $keys[]='work';
    }
    if ($category === 'shipped') {
        foreach (array('debt_docs','debt_pay') as $key) if ($invoice[$key]) $keys[]=$key;
        if (strcmp($invoice['closed_at'],$bucket['closed_at'])>0) $bucket['closed_at']=$invoice['closed_at'];
    }
    foreach ($keys as $key) {
        ++$bucket['counts'][$key];
        foreach ($invoice['amounts'] as $index => $amount) {
            if ($amount === null) $bucket['money_valid'][$key][$index]=false;
            else $bucket['sums'][$key][$index]+=$amount;
        }
    }
}

function period_report_build($rows, $year, $department, $withDetails = true)
{
    $report = array('year'=>(int)$year,'department'=>(int)$department,'totals'=>period_report_bucket(),
        'months'=>array(),'open_invoices'=>array(),'diagnostics'=>array(),'diagnostic_count'=>0);
    for ($month=0;$month<=12;++$month) $report['months'][$month]=period_report_bucket();
    // Database rows are ordered by rand/id; array input also supports unsorted fixtures.
    if (is_array($rows)) usort($rows,function($a,$b) { return strcmp(period_report_row_key($a),period_report_row_key($b)); });
    $currentKey=null;
    $current=array();
    $add=function($invoice) use (&$report,$withDetails) {
        period_report_add($report['totals'],$invoice);
        period_report_add($report['months'][$invoice['month']],$invoice);
        if ($withDetails && !in_array($invoice['category'],array('shipped','draft','refused'),true)) $report['open_invoices'][]=$invoice;
        if ($invoice['issues']) {
            ++$report['diagnostic_count'];
            if ($withDetails) $report['diagnostics'][]=$invoice;
        }
    };
    $flush=function($group) use ($add) {
        if (!$group) return;
        $parts=period_report_split($group);
        foreach ($parts as $part) $add(period_report_invoice($part,count($parts)>1));
    };
    foreach ($rows as $row) {
        if (period_report_value($row,'del')==='1') continue;
        if (period_report_value($row,'y')!==(string)(int)$year) {
            // Only recover malformed legacy refusal years when the recorded date agrees.
            if ($year<2000 || !in_array(period_report_value($row,'y'),array(substr((string)$year,2),'20'.$year),true)
                || period_report_category($row)!=='refused') continue;
            $day=(int)period_report_value($row,'d'); $month=(int)period_report_value($row,'m');
            $date=sprintf('%02d.%02d.%02d',$day,$month,$year%100);
            $stamp=period_report_value($row,'data');
            if (!checkdate($month,$day,$year) || !preg_match('/^'.preg_quote($date,'/').'(?:\s|$)/u',$stamp)) continue;
            $row['legacy_year']=$row['y'];
            $row['y']=$year;
        }
        if ($department && (int)period_report_value($row,'report_department')!==(int)$department) continue;
        $key=period_report_row_key($row);
        if ($currentKey!==null && $key!==$currentKey) { $flush($current); $current=array(); }
        $currentKey=$key;
        $current[]=$row;
    }
    $flush($current);
    return $report;
}

function period_report_sql($year, $department, $withDetails = false)
{
    $year=period_report_year($year);
    $department=period_report_department($department);
    $scope=$department ? " AND p.parent='".(int)$department."'" : '';
    $period="s.y='".$year."'";
    if ($year>=2000) $period="(".$period." OR (s.y IN ('".substr((string)$year,2)."','20".$year."') AND s.cher='1'))";
    $shared="EXISTS(SELECT 1 FROM schet z WHERE z.rand=s.rand AND (NOT (BINARY z.ns <=> BINARY s.ns) OR NOT (z.idkli <=> s.idkli)))";
    $paid="CASE WHEN s.akt='0' AND s.cher='0' AND s.otk='0' AND s.gotov='0' AND s.status IN ('','0') ".
        "AND s.oplachen='0' AND s.oplachenks='0' AND s.rand<>'' AND s.ns NOT IN ('','0') AND s.idkli NOT IN ('','0') ".
        "AND NOT ".$shared." THEN (SELECT SUM(k.summa) FROM kvobop k WHERE k.schet=s.rand) END AS savoir_paid";
    $details=$withDetails ? ",s.inn,s.kpp,s.ogrn,s.lico,s.gr,s.produkt,s.nomerschetks,s.url,p.name AS product_name,".
        "TRIM(CONCAT_WS(' ',u.f_name,u.l_name,u.o_name)) AS issued_by,".$shared." AS shared_rand" : '';
    $join=$withDetails ? ' LEFT JOIN users u ON u.users_id=s.kto' : '';
    $sql="SELECT s.id,s.rand,s.ns,s.idkli,s.name AS client_name,s.y,s.m,s.d,s.status,s.akt,s.otk,s.cher,s.`del`,s.gotov,".
        "s.oplachen,s.oplachenks,s.doljen,s.doljenop,s.akt_date,s.price,s.priceks,s.shetold,s.data,s.ktootkaz,s.prichotk,s.dateotkaz,".
        $paid.",p.parent AS report_department".$details." ".
        "FROM schet s LEFT JOIN produkti p ON p.id=s.produkt".$join." WHERE s.`del`!='1' AND ".$period.$scope.
        " ORDER BY BINARY s.rand,s.id";
    return $sql;
}

function period_report_query_rows($year, $department, $withDetails = false)
{
    $result=mysql_query(period_report_sql($year,$department,$withDetails));
    if ($result===false) throw new RuntimeException('Shipment report SELECT failed');
    try { while ($row=mysql_fetch_assoc($result)) yield $row; }
    finally { mysql_free_result($result); }
}

function period_report_load($year, $department, $withDetails = true)
{
    static $cache=array();
    $year=period_report_year($year);
    $department=period_report_department($department);
    $key=$year.':'.$department.':'.(int)$withDetails;
    if (!isset($cache[$key])) $cache[$key]=period_report_build(period_report_query_rows($year,$department,$withDetails),$year,$department,$withDetails);
    return $cache[$key];
}

function period_report_year($year)
{
    if (!is_scalar($year) || !preg_match('/^(19|20)\d{2}$/D',(string)$year)) throw new InvalidArgumentException('Invalid report year');
    return (int)$year;
}

function period_report_department($department)
{
    if (!is_scalar($department) || !preg_match('/^\d{1,9}$/D',(string)$department)) throw new InvalidArgumentException('Invalid report department');
    return (int)$department;
}

function period_report_progress($bucket)
{
    $counts=$bucket['counts'];
    if (!$counts['active']) return array('text'=>$counts['total'] ? 'Нет активных' : 'Нет счетов','color'=>'#F3F4F6','closed'=>false);
    if (!$counts['open']) return array('text'=>'100%','color'=>'#6FCF97','closed'=>true);
    $percent=min(99.99,round($counts['shipped']*100/$counts['active'],2));
    return array('text'=>rtrim(rtrim(number_format($percent,2,',',''),'0'),',').'%',
        'color'=>$percent<25 ? '#D9512C' : ($percent<50 ? '#EA682A' : ($percent<75 ? '#F58E3D' : '#FFB366')),'closed'=>false);
}

function period_report_month_names()
{
    return array(1=>'Январь',2=>'Февраль',3=>'Март',4=>'Апрель',5=>'Май',6=>'Июнь',7=>'Июль',8=>'Август',9=>'Сентябрь',10=>'Октябрь',11=>'Ноябрь',12=>'Декабрь');
}

function period_report_color($key)
{
    $colors=array('total'=>'#327FB6','unpaid'=>'#7BA8D1','shipped'=>'#45AC88','refused'=>'#DC7075',
        'draft'=>'#A1B3C6','unknown'=>'#766E88','voz'=>'#C387B2','pere'=>'#52B7C7',
        'work'=>'#EBA24B','open'=>'#EBA24B','pos'=>'#9087C6','naa'=>'#9087C6','cha'=>'#9087C6',
        'kkt'=>'#43A5A9','kktk'=>'#43A5A9','ust'=>'#EBA24B','vust'=>'#EBA24B','prou'=>'#EBA24B');
    return isset($colors[$key]) ? $colors[$key] : '#4389BB';
}

function period_report_columns($department)
{
    if (!period_report_departments($department)) return array('total'=>'всего счетов','unpaid'=>'без оплаты',
        'work'=>'в работе','voz'=>'возврат','pere'=>'переплата','shipped'=>'отгружен',
        'refused'=>'отказ','draft'=>'черновик','unknown'=>'не распределено');
    $columns=array('total'=>'всего счетов','unpaid'=>'без оплаты','paid'=>'оплата');
    foreach (period_report_departments($department) as $key=>$definition) {
        if (!in_array($key,array('naa','prou','pere'),true)) $columns[$key]=$definition[1];
    }
    $columns['naa']='на отгрузке';
    if ((int)$department===12) $columns['prou']='производится установка';
    $columns['shipped']='отгружен';
    if ((int)$department!==22) $columns['pere']='переплата';
    $columns['refused']='отказ';
    $columns['draft']='черновик';
    $columns['unknown']='не распределено';
    return $columns;
}

function period_report_selector($selector, $department)
{
    // Legacy chart options used Russian abbreviations, opposite to the database field names.
    $aliases=array(''=>'total','all'=>'total','dol'=>'unpaid','opl'=>'paid','atk'=>'shipped','otk'=>'refused','cher'=>'draft');
    if (isset($aliases[$selector])) return $aliases[$selector];
    if (in_array($selector,period_report_keys(),true)) return $selector;
    foreach (period_report_departments($department) as $key=>$definition) if ((string)$definition[0]===(string)$selector) return $key;
    return 'unknown';
}

function period_report_series($report, $key)
{
    $values=array();
    for ($month=1;$month<=12;++$month) $values[]=$report['months'][$month]['counts'][$key];
    return $values;
}

function period_report_escape($value)
{
    return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
}

function period_report_json($value)
{
    return json_encode($value,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
}

function period_report_visible_months($report)
{
    if ($report['year']!==(int)date('Y')) return 12;
    $last=(int)date('n');
    for ($month=$last+1;$month<=12;++$month) if ($report['months'][$month]['counts']['total']) $last=$month;
    return $last;
}

function period_report_money($bucket, $key, $currency)
{
    if (!$bucket['money_valid'][$key][$currency]) return 'н/д';
    return rtrim(rtrim(number_format($bucket['sums'][$key][$currency],2,'.',' '),'0'),'.');
}
