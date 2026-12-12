<?php
include 'conf.php';
require_once 'tarif_identity.php';
# проверка авторизации
if (isset($_COOKIE['id']) and isset($_COOKIE['hash'])) 
{    
    $userdata = mysql_fetch_assoc(mysql_query("SELECT * FROM users WHERE users_id = '".intval($_COOKIE['id'])."' LIMIT 1"));

    if(($userdata['users_hash'] !== $_COOKIE['hash']) or ($userdata['users_id'] !== $_COOKIE['id'])) 
    { 
        setcookie('id', '', time() - 60*24*30*12, '/'); 
        setcookie('hash', '', time() - 60*24*30*12, '/');
    setcookie('errors', '1', time() + 60*24*30*12, '/'); 
    header('Location: index.php'); exit();
    } 
} 
else 
{ 
  setcookie('errors', '2', time() + 60*24*30*12, '/');
  header('Location: index.php'); exit();
}



if($_GET['tip'] == 'konttakt'){
if(isset($_GET['lico'])){
$lico = intval($_GET['lico']);
$rand = mysql_real_escape_string($_GET['rand']);
$koment = "UPDATE schet SET `lico`='".$lico."' WHERE rand='".$rand."'";
mysql_query($koment) or die(mysql_error($link));
$lis = "SELECT * FROM klient WHERE id =".$lico;
$resultlis = mysql_query($lis);
$personlis = mysql_fetch_array($resultlis);
$fio = isset($personlis['fio']) ? $personlis['fio'] : '';
$tel = isset($personlis['tel']) ? $personlis['tel'] : '';
$dol = isset($personlis['dol']) ? $personlis['dol'] : '';
$email = isset($personlis['email']) ? $personlis['email'] : '';
$pol = isset($personlis['pol']) ? $personlis['pol'] : '';

setcookie("fio", $fio, time()+60*60*24*30);
setcookie("tel", $tel, time()+60*60*24*30);
setcookie("email", $email, time()+60*60*24*30);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(array(
    'id' => $lico,
    'fio' => $fio,
    'tel' => $tel,
    'dol' => $dol,
    'email' => $email,
    'pol' => $pol
));
exit();

}
}

if($_GET['tip'] == 'kontaktupdate'){
if(isset($_GET['lico'])){
$lico = intval($_GET['lico']);
$fio = mysql_real_escape_string(isset($_GET['fio']) ? $_GET['fio'] : '');
$dol = mysql_real_escape_string(isset($_GET['dol']) ? $_GET['dol'] : '');
$tel = mysql_real_escape_string(isset($_GET['tel']) ? $_GET['tel'] : '');
$email = mysql_real_escape_string(isset($_GET['email']) ? $_GET['email'] : '');
$pol = mysql_real_escape_string(isset($_GET['pol']) ? $_GET['pol'] : '');
$koment = "UPDATE klient SET `fio`='".$fio."', `dol`='".$dol."', `tel`='".$tel."', `email`='".$email."', `pol`='".$pol."' WHERE id='".$lico."'";
mysql_query($koment) or die(mysql_error($link));
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array(
    'id' => $lico,
    'fio' => isset($_GET['fio']) ? $_GET['fio'] : '',
    'tel' => isset($_GET['tel']) ? $_GET['tel'] : '',
    'dol' => isset($_GET['dol']) ? $_GET['dol'] : '',
    'email' => isset($_GET['email']) ? $_GET['email'] : '',
    'pol' => isset($_GET['pol']) ? $_GET['pol'] : ''
));
exit();
}
}

if($_GET['tip'] == 'kontaktphones'){
if(isset($_GET['lico'])){
$lico = intval($_GET['lico']);
$tel = mysql_real_escape_string($_GET['tel']);
$koment = "UPDATE klient SET `tel`='".$tel."' WHERE id='".$lico."'";
mysql_query($koment) or die(mysql_error($link));
echo $tel;
exit();
}
}




if($_GET['tip'] == 'bl'){
	$lis = "SELECT * FROM ogrn WHERE id =".$_GET['ogrn'];
	$resultlis = mysql_query($lis);
	$personlis = mysql_fetch_array($resultlis);
	if($personlis['bl'] == 0){
		$koment = "UPDATE ogrn SET `bl`='1' WHERE id='".$_GET['ogrn']."'";
		mysql_query($koment) or die(mysql_error($link));
		echo '1';
	}else{
		$koment = "UPDATE ogrn SET `bl`='0' WHERE id='".$_GET['ogrn']."'";
		mysql_query($koment) or die(mysql_error($link));
		echo '0';
	}
}


if($_GET['tip'] == 'delcoll'){
$koment = "DELETE FROM `call_center` WHERE `id`='".$_GET['id']."'";
mysql_query($koment) or die(mysql_error($link));
}

if($_GET['tip'] == 'agentich'){
$agent = mysql_real_escape_string(isset($_GET['tel']) ? $_GET['tel'] : '');
$rand = mysql_real_escape_string($_GET['rand']);
$koment = "UPDATE schet SET `agent`='".$agent."' WHERE rand='".$rand."'";
mysql_query($koment) or die(mysql_error($link));
}
if($_GET['tip'] == 'sos_opis'){
    $koment = "UPDATE schet SET `sos_opis`='".$_GET['tel']."' WHERE rand='".$_GET['rand']."'";
    mysql_query($koment) or die(mysql_error($link));
    $komenti = "UPDATE schet SET `kol_opis`='".$_GET['kol']."' WHERE rand='".$_GET['rand']."'";
    mysql_query($komenti) or die(mysql_error($link));
}



if($_GET['tip'] == 'tellich'){
$koment = "UPDATE schet SET `tell`='".$_GET['tel']."' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
}

if($_GET['tip'] == 'otl3'){


$qrand = "SELECT * FROM `schet` ORDER BY sortir DESC";
					$resultrand = mysql_query($qrand);
					$personrand = mysql_fetch_array($resultrand);
					
echo $personrand['sortir'];
$var = $personrand['sortir'] + 1;
	
	
	
$koment = "UPDATE schet SET `otl3`='".date('Ymd')."', `sortir`='".$var."' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
}

if ($_GET['tip'] === 'tipprod') {
    $type = isset($_GET['tel']) ? $_GET['tel'] : null;
    if (!in_array($type, array('', 'Нет', 'Сертификат', 'Поставка', 'Сер/Пос'), true)) {
        http_response_code(400);
        exit('Некорректный тип продления');
    }

    $rand = mysql_real_escape_string($_GET['rand']);
    $typeSql = mysql_real_escape_string($type);
    $clearDatesSql = $type === '' ? ", `dataprod`='', `datasert`=''" : '';
    if (!mysql_query("UPDATE schet SET `tipprod`='$typeSql'$clearDatesSql WHERE rand='$rand'")) {
        http_response_code(500);
        exit('Не удалось сохранить тип продления');
    }
}

if($_GET['tip'] == 'issetprod'){
$koment = "UPDATE schet SET `issetprod`='1' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
}

if($_GET['tip'] == 'issetprodno'){
$koment = "UPDATE schet SET `issetprod`='0' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
}

// В новой карточке дата сохраняется вместе с выбранным типом; старые формы не меняются.
$renewalTypeSql = '';
if (in_array(isset($_GET['tip']) ? $_GET['tip'] : '', array('dataprod','datasert'), true) && isset($_GET['renewal_type'])) {
    if (!is_string($_GET['renewal_type']) || !in_array($_GET['renewal_type'], array('','Нет','Сертификат','Поставка','Сер/Пос'), true)) {
        http_response_code(400); exit('Некорректный тип продления');
    }
    $renewalTypeSql = ", `tipprod`='".mysql_real_escape_string($_GET['renewal_type'])."'";

    if (isset($_GET['renewal_expected'])) {
        $date = isset($_GET['tel']) ? $_GET['tel'] : null;
        $expected = is_string($_GET['renewal_expected']) ? json_decode($_GET['renewal_expected'], true) : null;
        $rand = isset($_GET['rand']) ? $_GET['rand'] : null;
        if (!is_string($rand) || !preg_match('/^[0-9]{1,366}$/D', $rand) ||
            !is_string($date) || ($date !== '' && (!preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts) ||
                !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]))) ||
            !is_array($expected) || !$expected) {
            http_response_code(400); exit('Некорректная дата продления');
        }

        $lockName = 'voovi.renewal.'.substr(hash('sha256', $rand), 0, 48);
        $lock = mysql_query("SELECT GET_LOCK('$lockName', 5)");
        if (!$lock || (int)mysql_result($lock, 0) !== 1) {
            http_response_code(503); exit('Не удалось сохранить дату продления');
        }
        // Блокировка сохраняется до завершения запроса, включая обновление списка продлений.
        $safeRand = mysql_real_escape_string($rand);
        $column = $_GET['tip'] === 'dataprod' ? 'dataprod' : 'datasert';
        $previousDates = mysql_query("SELECT DISTINCT `$column`, tipprod FROM schet WHERE rand='$safeRand' AND del='0'");
        if (!$previousDates || mysql_num_rows($previousDates) === 0) {
            http_response_code(404); exit('Счёт не найден');
        }
        $needsUpdate = false;
        while ($row = mysql_fetch_assoc($previousDates)) {
            $stored = (string)$row[$column];
            if ($stored === '0000-00-00') $stored = '';
            if ($stored !== $date && !in_array($stored, $expected, true)) {
                http_response_code(409); exit('Дата продления уже изменилась');
            }
            if ($stored !== $date || $row['tipprod'] !== $_GET['renewal_type']) $needsUpdate = true;
        }
        if (!$needsUpdate) {
            http_response_code(204); exit;
        }
    }
}

if($_GET['tip'] == 'dataprod'){

$koment = "UPDATE schet SET `dataprod`='".$_GET['tel']."'".$renewalTypeSql." WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
    $pav = "SELECT * FROM schet WHERE del = '0' AND rand = $_GET[rand]";
    $pavresult = mysql_query($pav);
    $pavoir = mysql_fetch_array($pavresult);
    $pavs = mysql_query("SELECT COUNT(*) as coun FROM kol_prodlen WHERE randkol = '".$_GET['rand']."'");
    $res =  mysql_fetch_array($pavs) ;
    if($res['coun']==0) {
        $komentu = "INSERT INTO `kol_prodlen`(`ns`, `kol`,`tip`,`date_prodleni`, `randkol`,`status`) VALUES ('" .$pavoir['ns']. "','1','Сертификат','" . $pavoir['dataprod']. "','" . $_GET['rand'] . "','schet')";
        mysql_query($komentu) or die(mysql_error($link));
    }
    else
    {
        $koments = "UPDATE kol_prodlen SET `date_prodleni`='".$_GET['tel']."' WHERE randkol='".$_GET['rand']."' and status='schet'";
        mysql_query($koments) or die(mysql_error($link));
    }

}
if($_GET['tip'] == 'datasert'){

$koment = "UPDATE schet SET `datasert`='".$_GET['tel']."'".$renewalTypeSql." WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
    $pav = "SELECT * FROM schet WHERE del = '0' AND rand = $_GET[rand]";
    $pavresult = mysql_query($pav);
    $pavoir = mysql_fetch_array($pavresult);
    $pavs = mysql_query("SELECT COUNT(*) as coun FROM kol_prodlen WHERE randkol = '".$_GET['rand']."'");
    $res =  mysql_fetch_array($pavs) ;
    if($res['coun']==0) {
        $komentu = "INSERT INTO `kol_prodlen`(`ns`, `kol`,`tip`,`date_prodleni`, `randkol`,`status`) VALUES ('" .$pavoir['ns']. "','1','Поставка','" .  $pavoir['dataprod'] . "','" . $_GET['rand'] . "','schet')";
        mysql_query($komentu) or die(mysql_error($link));
    }
    else
    {
        $koments = "UPDATE kol_prodlen SET `date_prodleni`='".$_GET['tel']."' WHERE randkol='".$_GET['rand']."' and status='schet'";
        mysql_query($koments) or die(mysql_error($link));
    }
}
if($_GET['tip'] == 'datacar'){

$koment = "UPDATE schet SET `datacar`='".$_GET['tel']."' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));

 

$qrand = "SELECT * FROM `schet` ORDER BY sortir DESC";
					$resultrand = mysql_query($qrand);
					$personrand = mysql_fetch_array($resultrand);
					
echo $personrand['sortir'];
$var = $personrand['sortir'] + 1;

$komentq = "UPDATE `schet` SET `sortir` =  '".$var."' WHERE rand='".$_GET['rand']."'";
mysql_query($komentq) or die(mysql_error($linkq));

}

if($_GET['tip'] == 'fadress'){
if(isset($_GET['vlad'])){
$vlad = mysql_real_escape_string($_GET['vlad']);
$rand = mysql_real_escape_string($_GET['rand']);
$koment = "UPDATE schet SET `fadress`='".$vlad."' WHERE rand='".$rand."'";
mysql_query($koment) or die(mysql_error($link));
echo $_GET['vlad'];
exit();
}
}

if($_GET['tip'] == 'vladelec'){
if(isset($_GET['vlad'])){
$vlad = intval($_GET['vlad']);
$rand = mysql_real_escape_string($_GET['rand']);
$koment = "UPDATE schet SET `vladelec`='".$vlad."' WHERE rand='".$rand."'";
mysql_query($koment) or die(mysql_error($link));
$lis = "SELECT * FROM klient WHERE id =".$vlad;
$resultlis = mysql_query($lis);
$personlis = mysql_fetch_array($resultlis);

if($vlad > 0 && $personlis){
echo $personlis['fio'];
echo ' ';
echo $personlis['tel'];
echo ' ';
echo $personlis['email'];
}
exit();
}
}

if($_GET['tip'] == 'scheton'){
$koment = "UPDATE schet SET `scheton`='".$_GET['scheton']."' WHERE id='".$_GET['id']."'";
mysql_query($koment) or die(mysql_error($link));
}

if($_GET['tip'] == '2doc'){
$koment = "INSERT INTO `dokstamp` (`doki`, `ogrn`, `status`, `schet`) VALUES ('".$_GET['prod']."', '".$_GET['kli']."', '".$_GET['doc']."', '".$_GET['rand']."');";
mysql_query($koment) or die(mysql_error($link));
}else{
$koment = "DELETE FROM `dokstamp` WHERE `doki`='".$_GET['prod']."' AND `ogrn`='".$_GET['kli']."' AND `status`='".$_GET['doc']."' AND `schet`='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
}

if($_GET['tip'] == 'ogrnus'){
$koment = "UPDATE users SET `inogrn`='".$_GET['rand']."' WHERE `users_id`='".$userdata['users_id']."'";
mysql_query($koment) or die(mysql_error($link));
} 

if($_GET['tip'] == 'telprod'){
	if($_GET['id']==1){mysql_query("UPDATE produkti SET `tel`='1' WHERE id='".$_GET['rand']."'") or die(mysql_error($link));}
	if($_GET['id']==0){mysql_query("UPDATE produkti SET `tel`='0' WHERE id='".$_GET['rand']."'") or die(mysql_error($link));}	
}

if($_GET['tip'] == 'genprod'){
	$tarifVersion = voovi_tarif_set_gen_by_tarif_id($_GET['rand'], $_GET['id']==1 ? 1 : 0);
	echo $tarifVersion['tarif_id'];
}

if($_GET['tip'] == 'prodlenacp'){
$koment = "UPDATE schet SET `prodlen_acp`='".$_GET['vlad']."' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
}
if($_GET['tip'] == 'regkoment'){
$koment = "UPDATE schet SET `regkoment`='".$_GET['vlad']."' WHERE id='".$_GET['idprod']."'";
mysql_query($koment) or die(mysql_error($link));
}
if($_GET['tip'] == 'startacp'){
$koment = "UPDATE schet SET `start_acp`='".$_GET['vlad']."' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
}
if($_GET['tip'] == 'endacp'){
$koment = "UPDATE schet SET `end_acp`='".$_GET['vlad']."' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
}
if($_GET['tip'] == 'ktoprodu'){
$aaqiq = "SELECT * FROM produkti WHERE id ='".$_GET['id']."'";
$aaqresiult = mysql_query($aaqiq);
$aaqoigrn = mysql_fetch_array($aaqresiult);

$result = mysql_query("SELECT COUNT(*) FROM ogtrnprod WHERE prod ='".$_GET['prod']."' AND idkli ='".$_GET['idkli']."'");
$class = mysql_result($result, 0);
	
if ($class != 0) {
$aktivn = "UPDATE `ogtrnprod` SET `kto`='".$_GET['lico']."' WHERE prod ='".$_GET['prod']."' AND idkli ='".$_GET['idkli']."'";
mysql_query($aktivn) or die(mysql_error($link));
$aaqiqq = "SELECT * FROM users WHERE users_id ='".$_GET['lico']."'";
$aaqresiultq = mysql_query($aaqiqq);
$aaqoigrnq = mysql_fetch_array($aaqresiultq);
echo $aaqoigrnq['f_name']," ",$aaqoigrnq['l_name'];
}
}

if($_GET['tip'] == 'addkontakt'){
$fio = mysql_real_escape_string(isset($_GET['fio']) ? $_GET['fio'] : '');
$dol = mysql_real_escape_string(isset($_GET['dol']) ? $_GET['dol'] : '');
$tel = mysql_real_escape_string(isset($_GET['tel']) ? $_GET['tel'] : '');
$email = mysql_real_escape_string(isset($_GET['email']) ? $_GET['email'] : '');
$pol = mysql_real_escape_string(isset($_GET['pol']) ? $_GET['pol'] : '');
$kli = intval(isset($_GET['kli']) ? $_GET['kli'] : 0);
$rand = mysql_real_escape_string(isset($_GET['rand']) ? $_GET['rand'] : '');
$lico = "INSERT INTO `klient`(`fio`, `dol`, `tel`, `email`, `pol`) VALUES ('".$fio."', '".$dol."', '".$tel."', '".$email."', '".$pol."')";
mysql_query($lico) or die(mysql_error($links));
$url2 = mysql_insert_id();
$ogrnlico = "INSERT INTO `klient_ogrn`(`idkli`, `klient`)  VALUES ('".$kli."', '".$url2."')";
mysql_query($ogrnlico) or die(mysql_error($links));
if($rand !== ''){
    $schetlico = "UPDATE schet SET `lico`='".$url2."' WHERE rand='".$rand."'";
    mysql_query($schetlico) or die(mysql_error($links));
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array(
    'id' => $url2,
    'fio' => isset($_GET['fio']) ? $_GET['fio'] : '',
    'tel' => isset($_GET['tel']) ? $_GET['tel'] : '',
    'dol' => isset($_GET['dol']) ? $_GET['dol'] : '',
    'email' => isset($_GET['email']) ? $_GET['email'] : '',
    'pol' => isset($_GET['pol']) ? $_GET['pol'] : ''
));
exit();
}

if($_GET['tip'] == 'regtkoment'){
$koment = "UPDATE dokstampzabr SET `text`='".$_GET['vlad']."' WHERE doki = '".$_GET['doki']."' AND schet = '".$_GET['schet']."' AND idkli =".$_GET['idkli'];
mysql_query($koment) or die(mysql_error($link));
}

if(isset($_GET['date_schet'])){
$y = strstr($_GET['date_schet'],"-", true);
$m = mb_substr(strstr($_GET['date_schet'],"-"),1,2,'UTF-8');
$d = mb_substr(strstr($_GET['date_schet'],"-"),4,2,'UTF-8');
$koment = "UPDATE schet SET `d`='".$d."',`m`='".$m."',`y`='".$y."' WHERE rand='".$_GET['rand']."'";
mysql_query($koment) or die(mysql_error($link));
$lis = "SELECT * FROM schet WHERE rand =".$_GET['rand'];
$resultlis = mysql_query($lis);
$personlis = mysql_fetch_array($resultlis);
echo $d.".".$m.".".$y;
}

?>
