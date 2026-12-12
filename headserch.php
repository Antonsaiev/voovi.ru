<?php
# подключаем конфиг
include 'conf.php';  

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
if (isset($_GET['mode']) && $_GET['mode'] === 'invoice') {
    require __DIR__.'/header/invoice_search.php';
    exit;
}
?>
<div class="header-search-results">
<?php

$search_slovo = $_GET['naim'];
$search_slovo1 = $_GET['inn'];
$search_slovo2 = $_GET['kpp'];
$search_slovo4 = $_GET['ogrn'];
$search_slovo3 = $_GET['email'];
$search_slovo4 = $_GET['ns'];
$search_slovo5 = $_GET['nsinn'];
$search_slovo6 = $_GET['vns'];
$search_slovo7 = $_GET['vnsinn'];

if (is_string($search_slovo1)) {
    require __DIR__.'/header/organization_search.php';
}
if ((isset($search_slovo4))) {
$search_name= mysql_query("SELECT * FROM `schet` WHERE ns LIKE '%$search_slovo4%' and idkli='".$_GET["idkli"]."' LIMIT 1");
if (mysql_num_rows($search_name) != 0) {
while ($row = mysql_fetch_assoc($search_name)) {
    echo'<div style="width: 400px; padding: 10px;">';
    echo '<span style="float: left;margin-right: 10px;">'.$row["ns"].'</span>';
    echo '<span style="float: left;margin-right: 10px;">'.$row["inn"].'</span>';
    echo '<span style="float: left;margin-right: 10px;">'.$row["kpp"].'</span>';
    echo '<span style="float: left;margin-right: 10px;">'.$row["name"].'</span>';
    echo'<div >';
    echo '<button id="schet'.$_GET["id"].'" value="'.$row["ns"].'" type="button" style="float: left;margin-bottom: 10px; margin-right: 10px;position: relative;left: 35%;margin-top: 20px;">Привязать</button>';
    echo'</div>';
    echo'</div>';
}
}
}
if ((isset($search_slovo5))) {
    $search_name= mysql_query("SELECT * FROM `ogrn` WHERE CONCAT(naim,' ',inn) LIKE '%$search_slovo5%' LIMIT 4");
    if (mysql_num_rows($search_name) != 0) {
        while ($row = mysql_fetch_assoc($search_name)) {
            echo'<div style="width: 400px; padding: 10px;">';
            echo '<span style="float: left;margin-right: 10px;">'.$row["inn"].'</span>';
            echo '<span style="float: left;margin-right: 10px;">'.$row["kpp"].'</span>';
            echo '<span style="float: left;margin-right: 10px;">'.$row["naim"].'</span>';
            echo'<div >';
            echo '<button id="schet'.$_GET["id"].'" value="'.$row["id"].'" type="button" style="float: left;margin-bottom: 10px; margin-right: 10px;position: relative;right: 45%;margin-top: 30px;">Привязать</button>';
            echo'</div>';
            echo'</div>';
        }
    }
}
if ((isset($search_slovo6))) {
    if($_GET["innv"]!="")
    {
      $datainn='and inn='.$_GET["innv"].'';
    }
    else
    {
        $datainn='';
    }
    $search_name= mysql_query("SELECT * FROM `schet` WHERE ns LIKE '%$search_slovo6%' $datainn LIMIT 4");
    if (mysql_num_rows($search_name) != 0) {
        while ($row = mysql_fetch_assoc($search_name)) {
            echo'<div style="width: 400px;padding: 10px;height: 50px;float: left;">';
            echo '<span style="float: left;margin-right: 10px;">'.$row["ns"].'</span>';
            echo '<span style="float: left;margin-right: 10px;">'.$row["inn"].'</span>';
            echo '<span style="float: left;margin-right: 10px;">'.$row["kpp"].'</span>';
            echo '<span style="float: left;margin-right: 10px;">'.$row["name"].'</span>';
            echo'<div >';
            echo '<button id="schetnsv" value="'.$row["ns"].$row["idkli"].'" type="button">Привязать</button>';
            echo'</div>';
            echo'</div>';
        }
    }
}
if ((isset($search_slovo7))) {
    if($_GET["vnsid"]!="")
    {
        $dataid='and id='.$_GET["vnsid"].'';
    }
    else
    {
        $dataid='';
    }
    $search_name= mysql_query("SELECT * FROM `ogrn` WHERE CONCAT(naim,' ',inn) LIKE '%$search_slovo7%' $dataid LIMIT 4");
    if (mysql_num_rows($search_name) != 0) {
        while ($row = mysql_fetch_assoc($search_name)) {
            echo'<div style="width: 100%;padding: 10px;height: 50px;float: left;">';
            echo '<span style="float: left;margin-right: 10px;">'.$row["inn"].'</span>';
            echo '<span style="float: left;margin-right: 10px;">'.$row["kpp"].'</span>';
            echo '<span style="float: left;margin-right: 10px;"id="naim">'.$row["naim"].'</span>';
            echo'<div >';
            echo '<button id="schetinn" value="'.$row["inn"].'" type="button">Привязать</button>';
            echo'</div>';
            echo'</div>';
        }
    }
}
?>
</div>
