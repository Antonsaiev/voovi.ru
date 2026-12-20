<?php
include 'conf.php'; 
include 'invoice_action.php';
require_once __DIR__.'/invoice_print.php';


$pav = "SELECT * FROM schet WHERE del = '0' AND rand = '".mysql_real_escape_string((string)$_GET['id'])."' ORDER BY id LIMIT 1";
$pavresult = mysql_query($pav);
$pavoir = mysql_fetch_array($pavresult);

$fsdhhgf = "SELECT * FROM ogrn WHERE ogrn =".$pavoir['ogrn'];
$rfsdhhgf = mysql_query($fsdhhgf);
$pfsdhhgf = mysql_fetch_array($rfsdhhgf);

$sch = "SELECT DISTINCT ns,nomerschet,kolichschet,prodlen,generac,name,lico,rand,otdel,filial,god,nomerdog,data,produkt,price,kto,inn,kpp,koment,ogrn,skidka,podpisant,d,m,y FROM schet WHERE del = '0' AND rand ='".mysql_real_escape_string((string)$_GET['id'])."'  ORDER BY id DESC";
$schetresult = mysql_query($sch);
$schet = mysql_fetch_array($schetresult);

$kli = "SELECT * FROM ogrn WHERE id =".$_GET['kli'];
$kliresult = mysql_query($kli);
$klient = mysql_fetch_array($kliresult);

$sav1 = "SELECT * FROM produkti WHERE id = '".$schet['produkt']."' ORDER BY id DESC";
$savresult1 = mysql_query($sav1);
$savoir1 = mysql_fetch_array($savresult1);

$sav = "SELECT * FROM uslugi WHERE id = '".$savoir1['parent']."' ORDER BY id DESC";
$savresult = mysql_query($sav);
$savoir = mysql_fetch_array($savresult);
$date = new DateTime(getDateDocuments($_GET['id'])['d_act']);

// --- НДС из счета ---
$nds_info = nds_parse(isset($pavoir['nds']) ? $pavoir['nds'] : '');
$invoiceAmounts = voovi_print_amounts($_GET['id'], $pavoir, $nds_info['rate']);


?>
<html>

<head>
    <meta http-equiv=Content-Type content="text/html; charset=utf8">
<meta name=Generator content="Microsoft Word 14 (filtered)">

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
line-height:normal;text-autospace:none"><b><span style="font-size: 22pt;
font-family:&quot;Times&quot;,&quot;serif&quot;;color:black"><?php echo $savoir['name'];?></span></b></p>
<p class=MsoNormal align=center style='margin-bottom:5.65pt;text-align:center;
line-height:normal;text-autospace:none'><b><span style='font-size:10.0pt;
font-family:"Times","serif";color:black'>ТЕЛЕФОН СЕРВИСНОГО ЦЕНТРА&nbsp;<?php echo $savoir['tel'];?></span></b></p>

<table class=MsoNormalTable border=0 cellspacing=0 cellpadding=0
 style='border-collapse:collapse'>
 <tr style='page-break-inside:avoid'>
  <td width=280 colspan=3 valign=top style='width:209.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>ИСПОЛНИТЕЛЬ:</span></b></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=393 colspan=3 valign=top style='width:294.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>ЗАКАЗЧИК:</span></b></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>ИНН:</span></b></p>
  </td>
  <td width=234 colspan=2 valign=top style='width:175.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $savoir['inn'];?></span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>ИНН:</span></b></p>
  </td>
  <td width=348 colspan=2 valign=top style='width:260.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $klient['inn'];?></span></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'><td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b>
  <?php 
  if ($savoir['kpp'] > 0){
  echo "<span style='font-size:10.0pt;font-family:
  Times;color:black'>КПП:</span>";
  }
  ?>
  </b></p></td>
  <td width=234 colspan=2 valign=top style='width:175.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $savoir['kpp'];?></span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>КПП:</span></b></p>
  </td>
  <td width=348 colspan=2 valign=top style='width:260.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $klient['kpp'];?></span></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=280 colspan=3 valign=top style='width:209.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'><?php echo $savoir['full_name'];?></span></b></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=393 colspan=3 valign=top style='width:294.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'><?php echo $klient['naim'];?></span></b></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Адрес:</span></b></p>
  </td>
  <td width=234 colspan=2 valign=top style='width:175.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $savoir['adres'];?></span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Адрес:</span></b></p>
  </td>
  <td width=348 colspan=2 valign=top style='width:260.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $klient['uridadress'];?></span></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=280 colspan=3 valign=top style='width:209.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=72 colspan=2 valign=top style='width:53.8pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Телефон:</span></b></p>
  </td>
  <td width=321 valign=top style='width:240.9pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $klient['tel'];?></span></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=280 colspan=3 valign=top style='width:209.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=72 colspan=2 valign=top style='width:53.8pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Факс:</span></b></p>
  </td>
  <td width=321 valign=top style='width:240.9pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=280 colspan=3 valign=top style='width:209.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Реквизиты для расчетов:</span></b></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=393 colspan=3 valign=top style='width:294.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Реквизиты для расчетов:</span></b></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=72 colspan=2 valign=top style='width:53.8pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Рс. счет:</span></b></p>
  </td>
  <td width=208 valign=top style='width:155.9pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $savoir['r_schet'];?></span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=72 colspan=2 valign=top style='width:53.8pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Рс. счет:</span></b></p>
  </td>
  <td width=321 valign=top style='width:240.9pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $klient['r_schet'];?></span></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=72 colspan=2 valign=top style='width:53.8pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Корр. счет:</span></b></p>
  </td>
  <td width=208 valign=top style='width:155.9pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $savoir['k_schet'];?></span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=72 colspan=2 valign=top style='width:53.8pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>Корр. счет:</span></b></p>
  </td>
  <td width=321 valign=top style='width:240.9pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $klient['k_schet'];?></span></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=280 colspan=3 valign=top style='width:209.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $savoir['bank'];?></span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=393 colspan=3 valign=top style='width:294.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $klient['bank'];?></span></p>
  </td>
 </tr>
 <tr style='page-break-inside:avoid'>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>БИК:</span></b></p>
  </td>
  <td width=234 colspan=2 valign=top style='width:175.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $savoir['bik'];?></span></p>
  </td>
  <td width=8 valign=top style='width:5.65pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=45 valign=top style='width:34.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><b><span style='font-size:10.0pt;font-family:
  "Times","serif";color:black'>БИК:</span></b></p>
  </td>
  <td width=348 colspan=2 valign=top style='width:260.7pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $klient['bik'];?></span></p>
  </td>
 </tr>
 <tr height=0>
  <td width=45 style='border:none'></td>
  <td width=26 style='border:none'></td>
  <td width=208 style='border:none'></td>
  <td width=8 style='border:none'></td>
  <td width=45 style='border:none'></td>
  <td width=26 style='border:none'></td>
  <td width=321 style='border:none'></td>
 </tr>
</table>

<p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
normal;text-autospace:none'><span style='font-size:5.0pt;font-family:"Times","serif";
color:black'>&nbsp;</span></p>

<p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
text-align:center;line-height:normal;text-autospace:none'><b><span
style='font-size:10.0pt;font-family:"Times","serif";color:black'>АКТ&nbsp;№&nbsp;<?php echo $schet['ns'];?></span></b></p>
 
<p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
text-align:center;line-height:normal;text-autospace:none'><b><span
style='font-size:10.0pt;font-family:"Times","serif";color:black'>от&nbsp;<?php echo $date->format('d.m.Y');?></span></b></p>

<p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
normal;text-autospace:none'><span style='font-size:5.0pt;font-family:"Times","serif";
color:black'>&nbsp;</span></p>
<p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
normal;text-autospace:none'>
Мы, нижеподписавшиеся: 						
представитель Заказчика в лице <?php 
$lis = "SELECT * FROM klient WHERE id =".$schet['podpisant'];
$resultlis = mysql_query($lis);
$personlis = mysql_fetch_array($resultlis);
if($schet['podpisant']!=="")
{
echo strstr($personlis['fio']," ", true);
echo mb_substr(strstr($personlis['fio']," "),0,2,'UTF-8');
echo ".";
}
else
{
	echo strstr($personlis['fio']," ", true);
echo mb_substr(strstr($personlis['fio']," "),0,2,'UTF-8');
echo "___________________";
}
if($schet['podpisant']!=="")
{
$ssser = mb_substr(strstr($personlis['fio']," "),1,99,'UTF-8');
$srachnah = strstr($ssser," ");
echo mb_substr(strstr($srachnah," "),0,2,'UTF-8');
echo ".";
}
else
{
	echo strstr($personlis['fio']," ", true);
echo mb_substr(strstr($personlis['fio']," "),0,2,'UTF-8');
echo "___________________";
}

 ?> с одной стороны и представитель Исполнителя в лице <?php echo $savoir['fio'];?> с другой стороны, составили	настоящий акт в том, что Исполнитель выполнил, а Заказчик принял следующие работы(услуги) по указанному договору (счету):						
</p>
<br>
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
<br>
<p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
normal;text-autospace:none'>
Настоящим Актом Стороны подтверждают, что Исполнитель выполнил свои обязательства в полном объеме и в установленные сроки, а Заказчик принял выполненную работу и претензий к Исполнителю не имеет.								
Настоящий Акт составлен в 2 (двух) экземплярах, по одному для каждой из Сторон								
</p>
<br>

<table class=MsoNormalTable border=0 cellspacing=0 cellpadding=0
 style='border-collapse:collapse;float: left;
width: 50%;'>
 <tr>
  <td width=333 colspan=2 valign=top style='width:249.4pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php echo $savoir['office'];?></span></p>
  </td>
 </tr>
 <tr>
  <td width=162 valign=top style='width:121.85pt;border:none;border-bottom:
  solid black 1.0pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;</span></p>
  </td>
  <td width=200 valign=bottom style='160.55pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'>&nbsp;<?php echo $savoir['fio'];?></span></p>
  </td>
  </td>
 </tr>
 <tr>
  <td width=162 valign=top style='width:121.85pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
  text-align:center;line-height:normal;text-autospace:none'><span
  style='font-size:8.0pt;font-family:"Times","serif";color:black'>МП</span></p><?php 
if($_GET['p']==0){
echo '<img src="/img/'.$savoir['mp'].'" style="
    width: 150px;
    position: relative;
    margin-bottom: -90px;
    top: -100px;
">
<img src="/img/'.$savoir['pc'].'" style="
    width: 101px;
    position: relative;
    margin-left: 35px;
    top: -141px;
">';
}
?>
  </td>
  <td style='border:none;padding:0cm 0cm 0cm 0cm' width=499 colspan=3><p class='MsoNormal'>&nbsp;</td>
 </tr>
 <tr height=0>
  <td width=162 style='border:none'></td>
  <td width=170 style='border:none'></td>
  <td width=162 style='border:none'></td>
  <td width=166 style='border:none'></td>
 </tr>
</table><table class=MsoNormalTable border=0 cellspacing=0 cellpadding=0
 style='border-collapse:collapse;float: left;
width: 50%;'>
 <tr>
  <td width=333 colspan=2 valign=top style='width:249.4pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black'><?php 
$lis = "SELECT * FROM klient WHERE id =".$schet['podpisant'];
$resultlis = mysql_query($lis);
$personlis = mysql_fetch_array($resultlis);
echo $personlis['dol'];
 ?></span></p>
  </td>
 </tr>
 <tr>
  <td width="162" valign="top" style="width: 270.85pt;border:none;border-bottom:
  solid black 1.0pt;padding:0cm 0cm 0cm 0cm">
  <p class="MsoNormal" style="margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none"><span style="font-size:10.0pt;font-family:&quot;Times&quot;,&quot;serif&quot;;
  color:black">&nbsp;</span></p>
  </td>
  <td width=170 valign=bottom style='width:127.55pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal style='margin-bottom:0cm;margin-bottom:.0001pt;line-height:
  normal;text-autospace:none'><span style='font-size:10.0pt;font-family:"Times","serif";
  color:black;padding-top: 1px;'>&nbsp;<?php 
$lis = "SELECT * FROM klient WHERE id =".$schet['podpisant'];
$resultlis = mysql_query($lis);
$personlis = mysql_fetch_array($resultlis);
if($schet['podpisant']!=="")
{


echo strstr($personlis['fio']," ", true);
echo mb_substr(strstr($personlis['fio']," "),0,2,'UTF-8');
echo ".";
}
else
{
	echo strstr($personlis['fio']," ", true);
echo mb_substr(strstr($personlis['fio']," "),0,2,'UTF-8');
echo "___________________";
}
if($schet['podpisant']!=="")
{
$ssser = mb_substr(strstr($personlis['fio']," "),1,99,'UTF-8');
$srachnah = strstr($ssser," ");
echo mb_substr(strstr($srachnah," "),0,2,'UTF-8');
echo ".";
}
else
{
	echo strstr($personlis['fio']," ", true);
echo mb_substr(strstr($personlis['fio']," "),0,2,'UTF-8');
echo "___________________";
}

 ?></span></p>
  </td>
  </td>
 </tr>
 <tr>
  <td width=162 valign=top style='width:121.85pt;padding:0cm 0cm 0cm 0cm'>
  <p class=MsoNormal align=center style='margin-bottom:0cm;margin-bottom:.0001pt;
  text-align:center;line-height:normal;text-autospace:none'><span
  style='font-size:8.0pt;font-family:"Times","serif";color:black'>МП</span></p>
  </td>
  <td style='border:none;padding:0cm 0cm 0cm 0cm' width=499 colspan=3><p class='MsoNormal'>&nbsp;</td>
 </tr>
 <tr height=0>
  <td width=162 style='border:none'></td>
  <td width=170 style='border:none'></td>
  <td width=162 style='border:none'></td>
  <td width=166 style='border:none'></td>
 </tr>
</table>



</div>

</body>

</html>
