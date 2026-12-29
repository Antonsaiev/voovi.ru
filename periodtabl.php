<?php
include 'conf.php';
require_once __DIR__.'/period_report.php';
require_once __DIR__.'/schet_identity.php';
voovi_schet_authenticated_user();
try {
    $year=period_report_year(isset($_GET['y']) ? $_GET['y'] : date('Y'));
    $department=period_report_department(isset($_GET['orgn']) ? $_GET['orgn'] : '0');
    $report=period_report_load($year,$department,false);
} catch (InvalidArgumentException $error) { http_response_code(400); exit('Некорректный период или отдел'); }
catch (RuntimeException $error) { http_response_code(500); exit('Не удалось загрузить отчёт. Повторите попытку.'); }
setcookie('y',(string)$year,time()+60*60*24*30,'/',VOOVI_COOKIE_DOMAIN);
$columns=period_report_columns($department);
$tableColumns=array('total'=>$columns['total'],'shipped'=>$columns['shipped'],'open'=>'остаток','progress'=>'закрыто')+$columns;
$months=period_report_month_names();
$lastMonth=period_report_visible_months($report);
$visibleMonths=range(1,$lastMonth);
if ($report['months'][0]['counts']['total']) $visibleMonths[]=0;
$totals=$report['totals'];
$closedMonths=0;
foreach ($report['months'] as $month=>$bucket) if ($month && period_report_progress($bucket)['closed']) ++$closedMonths;
$summary=array('unpaid'=>'неоплачен','work'=>'в работе','shipped'=>'отгружен','refused'=>'отказ',
    'draft'=>'черновик','voz'=>'возврат','pere'=>'переплата','unknown'=>'не распределено');
$pieLabels=array_values($summary);
$pieValues=array(); $pieColors=array();
foreach ($summary as $key=>$label) { $pieValues[]=$totals['counts'][$key]; $pieColors[]=period_report_color($key); }
?>
<div class="period-detail-heading">
    <h3>Движение счетов за <?php echo $year; ?> год</h3>
    <div class="period-stats">
        <span>Активных <strong><?php echo $totals['counts']['active']; ?></strong></span>
        <span>Отгружено <strong><?php echo $totals['counts']['shipped']; ?></strong></span>
        <span>Осталось <strong><?php echo $totals['counts']['open']; ?></strong></span>
    </div>
</div>
<p class="period-report-note">Процент закрытия учитывает только активные счета. Отказы и черновики показаны отдельно.</p>
<div class="period-table-scroll" tabindex="0" role="region" aria-label="Движение счетов по месяцам за <?php echo $year; ?> год">
<table class="period-table period-movement" data-shipment-year="<?php echo $year; ?>">
    <thead><tr>
        <th scope="col">Месяц</th>
        <?php foreach ($tableColumns as $key=>$label): ?>
        <th scope="col" data-metric="<?php echo $key; ?>"><?php echo period_report_escape($label); ?></th>
        <?php endforeach; ?>
        <th scope="col">Месяц последней отгрузки</th><th scope="col">Долги по документам (отгр.)</th><th scope="col">Долги по оплате (отгр.)</th>
    </tr></thead>
    <tbody>
    <?php foreach (array_merge($visibleMonths,array('year')) as $month):
        $isYear=$month==='year';
        $bucket=$isYear ? $totals : $report['months'][$month];
        $progress=period_report_progress($bucket);
        $label=$isYear ? 'Итого' : ($month ? $months[$month] : 'Не указан месяц');
    ?>
    <tr data-period="<?php echo $isYear ? 'year' : sprintf('%02d',$month); ?>" data-open="<?php echo $bucket['counts']['open']; ?>"
        class="<?php echo $bucket['counts']['active'] ? ($progress['closed'] ? 'period-closed' : 'period-open') : 'period-empty'; ?>">
        <th scope="row"><?php echo $label; ?></th>
        <?php foreach ($tableColumns as $key=>$heading): ?>
        <?php if ($key==='progress'): ?>
        <td data-metric="progress"><span><?php echo $progress['text']; ?></span></td>
        <?php else: ?>
        <td data-metric="<?php echo $key; ?>" class="<?php echo $bucket['counts'][$key] ? 'has-value' : 'is-zero'; ?>"><?php echo $bucket['counts'][$key]; ?></td>
        <?php endif; ?>
        <?php endforeach; ?>
        <td><?php
            if ($isYear) echo 'Закрыто месяцев: '.$closedMonths;
            elseif ($bucket['closed_at']!=='') {
                $date=$bucket['closed_at']; echo '20'.substr($date,0,2).' '.$months[(int)substr($date,2,2)];
            } else echo '—';
        ?></td>
        <td data-metric="debt_docs"><?php echo $bucket['counts']['debt_docs']; ?></td>
        <td data-metric="debt_pay"><?php echo $bucket['counts']['debt_pay']; ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php if ($report['diagnostic_count']): ?>
<details class="period-invoice-panel period-report-diagnostics" id="diagnostics<?php echo $year; ?>">
    <summary>Расхождения в данных счетов (<?php echo $report['diagnostic_count']; ?>)</summary>
    <p>Причина расхождения указана в столбце «Этап». Если итог счёта определить нельзя, вместо суммы стоит «н/д».
        Само расхождение не увеличивает остаток.</p>
    <div class="period-invoice-list" aria-live="polite"></div>
</details>
<?php endif; ?>
<details class="period-invoice-panel period-report-open" id="neobs<?php echo $year; ?>">
    <summary>Необработанные счета за <?php echo $year; ?> год (<?php echo $totals['counts']['open']; ?>)</summary>
    <div class="period-invoice-list" aria-live="polite"></div>
</details>
<script>
(function() {
    function bindInvoicePanel(id,view) {
        var panel=document.getElementById(id);
        if(!panel)return;
        var list=$(panel).find('.period-invoice-list');
        var requested=false;
        panel.addEventListener('toggle',function(){
            if(!panel.open || requested)return;
            requested=true;
            list.text('Загрузка счетов…').attr('aria-busy','true');
            $.ajax({
                type:'GET',url:'neobchet.php',
                data:{orgnn:<?php echo $department; ?>,yn:<?php echo $year; ?>,view:view},
                success:function(html){
                    list.html(html);
                    if(window.initPeriodTableDragScroll)window.initPeriodTableDragScroll();
                },
                error:function(){
                    requested=false;
                    list.text('Не удалось загрузить счета. Сверните и снова раскройте список, чтобы повторить попытку.');
                },
                complete:function(){list.removeAttr('aria-busy');}
            });
        });
    }
    bindInvoicePanel('diagnostics<?php echo $year; ?>','diagnostics');
    bindInvoicePanel('neobs<?php echo $year; ?>','open');
})();
</script>
<h3 class="period-summary-title">Сводка по этапам</h3>
<div class="period-summary-chart-wrap">
    <div class="period-table-scroll" tabindex="0" role="region" aria-label="Сводка за <?php echo $year; ?> год">
    <table class="period-table period-summary">
        <thead><tr><th>Этап</th><th>Счетов</th><th>Доля</th><th>Савоир, ₽</th><th>Контур, ₽</th></tr></thead>
        <tbody>
        <?php foreach ($summary+array('total'=>'итого','debt_docs'=>'долги по документам (отгруженные)','debt_pay'=>'долги по оплате (отгруженные)') as $key=>$label): ?>
        <tr data-summary="<?php echo $key; ?>">
            <th scope="row"<?php if (isset($summary[$key])): ?> style="--slice:<?php echo period_report_color($key); ?>"<?php endif; ?>><?php echo $label; ?></th>
            <td><?php echo $totals['counts'][$key]; ?></td>
            <td><?php echo $totals['counts']['total'] ? round($totals['counts'][$key]*100/$totals['counts']['total'],2).'%' : '—'; ?></td>
            <td><?php echo period_report_money($totals,$key,0); ?></td>
            <td><?php echo period_report_money($totals,$key,1); ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="period-summary-chart-diag"><canvas id="myChart<?php echo $year; ?>" width="440" height="320"></canvas></div>
</div>
<div class="period-selection">
    <label for="showgrafic<?php echo $year; ?>">График за <?php echo $year; ?> год</label>
    <select id="showgrafic<?php echo $year; ?>">
        <option value="">Выберите показатель</option>
        <?php foreach ($columns+array('open'=>'остаток активных') as $key=>$label): ?>
            <option value="<?php echo $key; ?>"><?php echo period_report_escape($label); ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div id="grafick<?php echo $year; ?>"></div>
<script>
(function() {
    var chartId='myChart<?php echo $year; ?>';
    window.vooviPeriodCharts=window.vooviPeriodCharts||{};
    if(window.vooviPeriodCharts[chartId])window.vooviPeriodCharts[chartId].destroy();
    window.vooviPeriodCharts[chartId]=new Chart(document.getElementById(chartId).getContext('2d'),{
        type:'pie',data:{labels:<?php echo period_report_json($pieLabels); ?>,
            datasets:[{data:<?php echo period_report_json($pieValues); ?>,backgroundColor:<?php echo period_report_json($pieColors); ?>,borderWidth:0.5}]},
        options:{maintainAspectRatio:false,legend:{display:true,position:'bottom',labels:{boxWidth:10,padding:12,fontColor:'#435b70'}},plugins:{datalabels:{formatter:function(value,ctx){
            var total=ctx.dataset.data.reduce(function(sum,item){return sum+item;},0);
            return value&&total ? (value*100/total).toFixed(2)+'%' : '';
        }}}}
    });
    var graph=$('#grafick<?php echo $year; ?>');
    var graphRequest;
    $('#showgrafic<?php echo $year; ?>').off('change.period').on('change.period',function(){
        if(graphRequest)graphRequest.abort();
        if(!this.value){graph.empty();return;}
        graph.text('Загрузка графика…');
        graphRequest=$.ajax({
            type:'GET',url:'periodgrafick.php',
            data:{orgng:<?php echo $department; ?>,yg:<?php echo $year; ?>,status:this.value},
            success:function(html){graph.html(html);},
            error:function(xhr,status){if(status!=='abort')graph.text('Не удалось загрузить график. Повторите попытку.');}
        });
    });
})();
</script>
