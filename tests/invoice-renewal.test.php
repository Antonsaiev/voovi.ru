<?php
require dirname(__DIR__).'/invoice_renewal.php';
foreach (array(
    array('Нет','','',true,'Нет'),
    array('Поставка','2026-01-01','',true,'Поставка'),
    array('','2026-01-01','2026-02-01',false,'Сер/Пос'),
    array('','2026-01-01','',false,'Сертификат'),
    array('','','2026-02-01',true,'Поставка'),
    array('','','',true,'Сертификат'),
    array('','0000-00-00','0',false,'Поставка'),
) as $case) {
    $row=array('tipprod'=>$case[0],'dataprod'=>$case[1],'datasert'=>$case[2]);
    if (voovi_invoice_renewal_type($row,$case[3])!==$case[4]) throw new RuntimeException('Wrong renewal default');
    if ($row['tipprod']!==$case[0]) throw new RuntimeException('Stored type modified');
}
echo "Renewal defaults: saved type, existing dates, generation flag, empty dates — OK\n";

$periodDefaults = array('produkt'=>12, 'previous_number'=>'', 'certificate'=>'', 'delivery'=>'',
    'has_renewal_type'=>false, 'refused'=>false, 'paid'=>true, 'last_line'=>1,
    'refusal_date'=>null, 'refusal_reason'=>null);
$periods = voovi_savoir_renewal_periods(array(
    array('rand'=>'9', 'ns'=>'OLDER-REFUSAL', 'previous_number'=>'EXPIRED', 'refused'=>true,
        'has_refusal'=>true, 'refusal_date'=>'2026-10-01', 'refusal_reason'=>'Дорого') + $periodDefaults,
    array('rand'=>'8', 'ns'=>'REFUSED', 'previous_number'=>'EXPIRED', 'refused'=>true,
        'has_refusal'=>true, 'refusal_date'=>'2026-11-15', 'refusal_reason'=>'Перешли к конкуренту') + $periodDefaults,
    array('rand'=>'7', 'ns'=>'PENDING', 'previous_number'=>'1234567890', 'paid'=>false, 'delivery'=>'2027-05-01') + $periodDefaults,
    array('rand'=>'6', 'ns'=>'PAID', 'previous_number'=>'CURRENT', 'delivery'=>'2027-06-01', 'has_refusal'=>true) + $periodDefaults,
    array('rand'=>'5', 'ns'=>'OTHER', 'produkt'=>13, 'previous_number'=>'EXPIRED') + $periodDefaults,
    array('rand'=>'4', 'ns'=>'CURRENT', 'certificate'=>'2025-12-01', 'delivery'=>'2026-12-01') + $periodDefaults,
    array('rand'=>'3', 'ns'=>'1234567890-WAITING', 'delivery'=>'2026-04-04', 'has_refusal'=>true) + $periodDefaults,
    array('rand'=>'2', 'ns'=>'EXPIRED', 'certificate'=>'2026-05-05') + $periodDefaults,
    array('rand'=>'1', 'ns'=>'UNDATED', 'delivery'=>'0000-00-00', 'has_renewal_type'=>true) + $periodDefaults,
), '2026-12-01');
if (array_column($periods['current'], 'ns') !== array('CURRENT', 'PAID') ||
    array_column($periods['expired'], 'ns') !== array('EXPIRED', '1234567890-WAITING', 'UNDATED') ||
    array_values($periods['current'][0]['dates']) !== array('2025-12-01', '2026-12-01') ||
    $periods['current'][0]['successor']['ns'] !== 'PAID' ||
    $periods['current'][0]['renewal_refused'] ||
    !$periods['current'][1]['renewal_refused'] ||
    $periods['expired'][0]['successor'] !== null ||
    !$periods['expired'][0]['renewal_refused'] ||
    $periods['expired'][0]['refusal_reason'] !== 'Перешли к конкуренту' ||
    $periods['expired'][1]['successor']['ns'] !== 'PENDING' ||
    $periods['expired'][1]['renewal_refused'] ||
    $periods['expired'][1]['successor']['paid'] ||
    $periods['expired'][2]['dates']) {
    throw new RuntimeException('Unexpected Savoir period or renewal status');
}
echo "Savoir periods: both dates, cutoff, paid, pending, refused and undated — OK\n";

$ambiguous = voovi_savoir_renewal_periods(array(
    array('rand'=>'3', 'ns'=>'PAID', 'previous_number'=>'1234567890') + $periodDefaults,
    array('rand'=>'2', 'ns'=>'1234567890-A', 'delivery'=>'2026-01-01') + $periodDefaults,
    array('rand'=>'1', 'ns'=>'1234567890-B', 'delivery'=>'2026-02-01') + $periodDefaults,
), '2026-12-01');
if (array_column($ambiguous['expired'], 'successor') !== array(null, null)) {
    throw new RuntimeException('An ambiguous legacy reference was assigned to a source invoice');
}

// Проверяем действительный фрагмент pusya.php на временной таблице отдельной тестовой базы.
if (getenv('DB_HOST')) {
    mysql_connect(getenv('DB_HOST'),getenv('DB_LOGIN'),getenv('DB_PASSWORD')) or die('No DB');
    if (!mysql_select_db('voovi_invoice_manager_test')) die('Isolated test DB required');
    mysql_query('SET NAMES utf8');
    mysql_query('CREATE TEMPORARY TABLE schet (rand VARCHAR(40),tipprod VARCHAR(50),dataprod VARCHAR(40),datasert VARCHAR(40),del INT DEFAULT 0,ns VARCHAR(40))');
    mysql_query("INSERT INTO schet (rand,tipprod,dataprod,datasert,ns) VALUES ('111','Нет','','','TEST')");
    mysql_query('CREATE TEMPORARY TABLE kol_prodlen (ns VARCHAR(40),kol INT,tip VARCHAR(50),date_prodleni VARCHAR(40),randkol VARCHAR(40),status VARCHAR(20))');
    $source=file_get_contents(dirname(__DIR__).'/pusya.php');
    $start=strpos($source,"\$renewalTypeSql = '';");
    $end=strpos($source,"if(\$_GET['tip'] == 'datacar')",$start);
    $_GET=array('tip'=>'datasert','tel'=>'2027-11-04','rand'=>'111');
    eval(substr($source,$start,$end-$start));
    if (mysql_result(mysql_query("SELECT tipprod FROM schet WHERE rand='111'"),0)!=='Нет') throw new RuntimeException('Legacy form changed renewal type');
    $_GET['renewal_type']='Поставка';
    eval(substr($source,$start,$end-$start));
    $row=mysql_fetch_assoc(mysql_query("SELECT tipprod,datasert FROM schet WHERE rand='111'"));
    if ($row['tipprod']!=='Поставка' || $row['datasert']!=='2027-11-04') throw new RuntimeException('Date and default not saved together');
    mysql_query("UPDATE schet SET dataprod='2027-11-03' WHERE rand='111'");
    $start=strpos($source,"if (\$_GET['tip'] === 'tipprod')");
    $end=strpos($source,"if(\$_GET['tip'] == 'issetprod')",$start);
    $_GET=array('tip'=>'tipprod','tel'=>'Сер/Пос','rand'=>'111');
    eval(substr($source,$start,$end-$start));
    $row=mysql_fetch_assoc(mysql_query("SELECT tipprod,dataprod,datasert FROM schet WHERE rand='111'"));
    if ($row!==array('tipprod'=>'Сер/Пос','dataprod'=>'2027-11-03','datasert'=>'2027-11-04')) throw new RuntimeException('Changing type cleared existing dates');
    $_GET['tel']='';
    eval(substr($source,$start,$end-$start));
    $row=mysql_fetch_assoc(mysql_query("SELECT tipprod,dataprod,datasert FROM schet WHERE rand='111'"));
    if ($row!==array('tipprod'=>'','dataprod'=>'','datasert'=>'')) throw new RuntimeException('Clearing type did not clear both renewal dates');
    echo "Renewal date save: default persisted, legacy form preserved, both dates cleared on reset — OK\n";

    $start=strpos($source,"\$renewalTypeSql = '';");
    $end=strpos($source,"if(\$_GET['tip'] == 'datacar')",$start);
    $_GET=array('tip'=>'datasert','tel'=>'2028-06-17','rand'=>'111',
        'renewal_type'=>'Сер/Пос','renewal_expected'=>'[""]');
    eval(substr($source,$start,$end-$start));
    $_GET=array('tip'=>'dataprod','tel'=>'2027-11-24','rand'=>'111',
        'renewal_type'=>'Сер/Пос','renewal_expected'=>'[""]');
    eval(substr($source,$start,$end-$start));
    $row=mysql_fetch_assoc(mysql_query("SELECT tipprod,dataprod,datasert FROM schet WHERE rand='111'"));
    if ($row!==array('tipprod'=>'Сер/Пос','dataprod'=>'2027-11-24','datasert'=>'2028-06-17')) {
        throw new RuntimeException('Close-time date requests lost a date or its type');
    }
    echo "Renewal date save: both close-time requests persisted — OK\n";
}
