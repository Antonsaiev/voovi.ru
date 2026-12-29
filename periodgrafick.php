<?php
include 'conf.php';
require_once __DIR__.'/period_report.php';
require_once __DIR__.'/schet_identity.php';
voovi_schet_authenticated_user();
try {
    $year=period_report_year(isset($_GET['yg']) ? $_GET['yg'] : date('Y'));
    $department=period_report_department(isset($_GET['orgng']) ? $_GET['orgng'] : '0');
    $report=period_report_load($year,$department,false);
} catch (InvalidArgumentException $error) { http_response_code(400); exit('Некорректный период или отдел'); }
catch (RuntimeException $error) { http_response_code(500); exit('Не удалось загрузить график. Повторите попытку.'); }
$key=period_report_selector(isset($_GET['status']) ? (string)$_GET['status'] : 'all',$department);
$columns=period_report_columns($department)+array('open'=>'остаток активных');
$names=period_report_month_names();
$labels=array_slice(array_values($names),0,period_report_visible_months($report));
$values=array_slice(period_report_series($report,$key),0,count($labels));
if ($report['months'][0]['counts']['total']) { $labels[]='Не указан месяц'; $values[]=$report['months'][0]['counts'][$key]; }
$label=isset($columns[$key]) ? $columns[$key] : 'Не распределено';
?>
<div class="period-bars">
    <canvas id="myCharti<?php echo $year; ?>" width="1000" height="360"></canvas>
</div>
<script>
(function(){
    var id='myCharti<?php echo $year; ?>';
    window.vooviPeriodCharts=window.vooviPeriodCharts||{};
    if(window.vooviPeriodCharts[id])window.vooviPeriodCharts[id].destroy();
    window.vooviPeriodCharts[id]=new Chart(document.getElementById(id).getContext('2d'),{
        type:'bar',data:{labels:<?php echo period_report_json($labels); ?>,datasets:[{
            label:<?php echo period_report_json($label); ?>,
            backgroundColor:<?php echo period_report_json(period_report_color($key)); ?>,
            data:<?php echo period_report_json($values); ?>
        }]},options:{responsive:true,maintainAspectRatio:false,
            legend:{labels:{boxWidth:10,fontColor:'#435b70'}},
            scales:{xAxes:[{gridLines:{display:false}}],yAxes:[{gridLines:{color:'#e4ebf1'},ticks:{beginAtZero:true,precision:0}}]}}
    });
})();
</script>
