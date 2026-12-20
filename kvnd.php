<?php
include 'conf.php'; 
include 'invoice_action.php';
require_once __DIR__.'/invoice_print.php';
$rand = isset($_GET['id']) && is_scalar($_GET['id']) ? (string)$_GET['id'] : '';
if (!preg_match('/^[0-9]{1,366}$/D', $rand)) {
    http_response_code(400);
    exit('Некорректный идентификатор счёта.');
}
$kli  = isset($_GET['kli']) ? (int)$_GET['kli'] : 0;
$pav = "SELECT * FROM schet WHERE del = '0' AND rand = '".mysql_real_escape_string((string)$_GET['id'])."' ORDER BY id LIMIT 1";
$pavresult = mysql_query($pav);
$pavoir = mysql_fetch_array($pavresult);

$sch = "SELECT DISTINCT nomerschet,kolichschet,oferta,prodlen,generac,name,lico,rand,otdel,filial,god,nomerdog,data,produkt,price,kto,inn,kpp,koment,ogrn,skidka,d,m,y FROM schet WHERE del = '0' AND rand ='".mysql_real_escape_string($rand)."'  ORDER BY id DESC";
$schetresult = mysql_query($sch);
$schet = mysql_fetch_array($schetresult);

$kli = "SELECT * FROM ogrn WHERE id =".$kli;
$kliresult = mysql_query($kli);
$klient = mysql_fetch_array($kliresult);

$sav1 = "SELECT * FROM produkti WHERE id = '".$schet['produkt']."' ORDER BY id DESC";
$savresult1 = mysql_query($sav1);
$savoir1 = mysql_fetch_array($savresult1);

$sav = "SELECT * FROM uslugi WHERE id = '".$savoir1['parent']."' ORDER BY id DESC";
$savresult = mysql_query($sav);
$savoir = mysql_fetch_array($savresult);
// Ставка на дату счёта.
$nds_info = nds_parse(isset($pavoir['nds']) ? $pavoir['nds'] : '');
$invoiceAmounts = voovi_print_amounts($_GET['id'], $pavoir, $nds_info['rate']);


$fsdhhgf = "SELECT * FROM ogrn WHERE ogrn =".$pavoir['ogrn'];
$rfsdhhgf = mysql_query($fsdhhgf);
$pfsdhhgf = mysql_fetch_array($rfsdhhgf);

$fsdhhgf1 = "SELECT * FROM users WHERE users_id =".$pavoir['kto'];
$rfsdhhgf1 = mysql_query($fsdhhgf1);
$pfsdhhgf1 = mysql_fetch_array($rfsdhhgf1);


$qr = "SELECT * FROM kvobop WHERE schet='".mysql_real_escape_string($rand)."'";
$queryk = mysql_query($qr);
$res = mysql_fetch_array($queryk);
$dd = getDateDocuments($rand);
$date = new DateTime($dd['d_bill']);
?>

<html>

<head>
<meta http-equiv=Content-Type content="text/html; charset=utf-8">
<meta name=Generator content="Microsoft Excel 14 (filtered)">

<style>
<!--
 /* Font Definitions */
 @font-face
	{font-family:Times;
	panose-1:2 2 6 3 5 4 5 2 3 4;}
 /* Style Definitions */
 p.MsoNormal, li.MsoNormal, div.MsoNormal
	{margin-top:0cm;
	margin-right:0cm;
	margin-bottom:10.0pt;
	margin-left:0cm;
	line-height:115%;
	font-size:11.0pt;
	font-family:"Calibri","sans-serif";}
.MsoChpDefault
	{font-size:11.0pt;}
.MsoPapDefault
	{margin-bottom:10.0pt;
	line-height:115%;}
 /* Page Definitions */
 @page WordSection1
	{size:595.25pt 841.85pt;
	margin:31.15pt 31.15pt 31.15pt 45.35pt;}
div.WordSection1
	{page:WordSection1;}
-->
</style>
 
</head>

<body lang=RU style='text-justify-trim:punctuation'>

<div class=WordSection1>
<p class="MsoNormal" align="center" style="margin-bottom:5.65pt;text-align:center;
line-height:normal;text-autospace:none"><b><span style="font-size: 16pt;
font-family:&quot;Times&quot;,&quot;serif&quot;;color:black">КВИТАНЦИЯ НА ПОЛУЧЕНИЕ  ДОКУМЕНТОВ ПРИНЯТЫХ ПО ЗАЯВКЕ № <?php echo $res['nschet'].''.$res['id'];?> от&nbsp;<?php echo $date->format('d.m.Y');?></span></b></p>
<table class="container"style="
    width: 100%;
    font-size: 12px;
">
</table>
<table class="container"style="
    width: 100%;
    font-size: 12px;
">
 <tr style='page-break-inside:avoid'>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <b>ОТ <?php echo $klient['naim'];?></b> <b>ИНН:</b> <?php echo $klient['inn'];?></b>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <b>В  для обработки приняты следующие документы:</b>
  </td>
 </tr>
</table>
 
<table class=MsoNormalTable border=0 cellspacing=0 cellpadding=0
 style='margin-left:2.8pt;border-collapse:collapse'>
 <thead>
  <tr>
   <td width=26 style='width:19.8pt;border:solid black 1.0pt;padding:1.4pt 2.8pt 1.4pt 2.8pt'>
   <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
   text-align:center;line-height:normal;text-autospace:none'><b><span
   style='font-size:10.0pt;font-family:"Times","serif";color:black'>№</span></b></p>
   </td>
   <td width=340 style='width:255.1pt;border:solid black 1.0pt;border-left:
   none;padding:1.4pt 2.8pt 1.4pt 2.8pt'>
   <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
   text-align:center;line-height:normal;text-autospace:none'><b><span
   style='font-size:10.0pt;font-family:"Times","serif";color:black'>Наименование</span></b></p>
   </td>
   <td width=34 style='width:25.5pt;border:solid black 1.0pt;border-left:none;
   padding:1.4pt 2.8pt 1.4pt 2.8pt'>
   <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
   text-align:center;line-height:normal;text-autospace:none'><b><span
   style='font-size:10.0pt;font-family:"Times","serif";color:black'>Ед.</span></b></p>
   </td>
   <td width=53 style='width:39.65pt;border:solid black 1.0pt;border-left:none;
   padding:1.4pt 2.8pt 1.4pt 2.8pt'>
   <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
   text-align:center;line-height:normal;text-autospace:none'><b><span
   style='font-size:10.0pt;font-family:"Times","serif";color:black'>Кол-во</span></b></p>
   </td>
   <td width=76 style='width:56.65pt;border:solid black 1.0pt;border-left:none;
   padding:1.4pt 2.8pt 1.4pt 2.8pt'>
   <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
   text-align:center;line-height:normal;text-autospace:none'><b><span
   style='font-size:10.0pt;font-family:"Times","serif";color:black'>Цена</span></b></p>
   </td>
   <td width=76 style='width:56.65pt;border:solid black 1.0pt;border-left:none;
   padding:1.4pt 2.8pt 1.4pt 2.8pt'>
   <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
   text-align:center;line-height:normal;text-autospace:none'><b><span
   style='font-size:10.0pt;font-family:"Times","serif";color:black'>В т.ч. НДС</span></b></p>
   </td>
   <td width=76 style='width:56.65pt;border:solid black 1.0pt;border-left:none;
   padding:1.4pt 2.8pt 1.4pt 2.8pt'>
   <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
   text-align:center;line-height:normal;text-autospace:none'><b><span
   style='font-size:10.0pt;font-family:"Times","serif";color:black'>Сумма</span></b></p>
   </td>
  </tr>
 </thead>
<?php echo voovi_invoice_print_rows($invoiceAmounts, $pavoir, $nds_info); ?>
</table>
<table  class=MsoNormalTable border=0 cellspacing=0 cellpadding=0
 style='margin-left:2.8pt;border-collapse:collapse'>
<tr>
<td>
<img src="/img/13.jpg" style="
    width: 709px;
    border: 1px solid;
    margin-top: 1px;
">
</td>
</tr>
</table>

<br>

<table class=MsoNormalTable border=0 cellspacing=0 cellpadding=0
 style='border-collapse:collapse;float: left; margin-left:2.8pt;
width: 100%;'>
 <tr>
  <td width=333 colspan=2 valign=top style="width:249.4pt;padding:0cm 0cm 0cm 0cm">
  <p class=MsoNormal style="margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none"><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>Менеджер:<span style="border-bottom: 1px solid;">&nbsp;<?php echo $pfsdhhgf1['f_name'].'&nbsp;'.$pfsdhhgf1['l_name'].'&nbsp;'.$pfsdhhgf1['o_name'];?></span><span>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span style="border-bottom: 1px solid;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span></span></span></p>
  </td>
 </tr>
  </td>
 </tr>
 <tr height=0>
  <td width=162 style='border:none'></td>
  <td width=170 style='border:none'></td>
  <td width=162 style='border:none'></td>
  <td width=166 style='border:none'></td>
 </tr>

</table>


  <table  class=MsoNormalTable border=0 cellspacing=0 cellpadding=0
 style='margin-left:2.8pt;border-collapse:collapse'>
<tr>
<td>
<img src="/img/14.jpg" style="
    border: 1px solid;
    margin-top: 50px;
	height:250px;
">
</td>
<td>
<td  valign=top style='width:100%;padding:0cm 0cm 0cm 0cm'>
<div style="    width: 100%;
    margin-top: 50px;
    text-align: left;
	margin-left:5px;">
  <b>Доверенность на представление интересов Заказчика в</b><br>
  <b style="font-style: normal; font-weight: 100;">Заказчик:&nbsp;&nbsp;<?php echo $klient['naim'];?></b><br>
  <b style="font-style: normal; font-weight: 100;">ИНН/КПП: &nbsp;&nbsp;<?php echo $klient['inn'];?></b><br>
  <img src="/img/16.jpg" style="
	height:200px;
">
  </div>
  </td>
</td>
</tr>
<tr>
<td>
<img src="/img/15.jpg" style="
    border: 1px solid;
    margin-top: 10px;
	height:450px;
">
</td>
<td>
<td  valign=top style='width:100%;padding:0cm 0cm 0cm 0cm'>
<div style="    width: 100%;
    margin-top: 10px;
    text-align: left;
	margin-left:5px;">
  <b>Расписка о получении возвратных экземпляров</b><br>
  <b style="font-style: normal; font-weight: 100;">Настоящим Стороны подтверждают, что Исполнитель выполнил свои обязательства в  _____ полном объеме и в установленные сроки, а Заказчик принял выполненную работу и претензий к Исполнителю не имеет.</b><br>
  <b style="font-style: normal; font-weight: 100;">Возвратные экземпляры Документов, сформированные в соответствии с Заявкой №<?php echo $res['nschet'].''.$res['id'];?> от&nbsp;<?php echo $date->format('d.m.Y');?></b><br>
  <img src="/img/17.jpg" style="
	height:125px;
	margin-top:10px;
">
  </div>
  <div style="    width: 100%;
    margin-top: 10px;
    text-align: left;
	margin-left:5px;">
  <b>Расписка о выдачи возвратных экземпляров</b><br>
  <b style="font-style: normal; font-weight: 100;">Возвратные экземпляры Документов на основании Заявки № <?php echo $res['nschet'].''.$res['id'];?> от&nbsp;<?php echo $date->format('d.m.Y');?></b><br>
  <img src="/img/18.jpg" style="
	height:170px;
	margin-top:10px;
">
  </div>
  </td>
</td>
</tr>
</table>
</div>


</body>

</html>