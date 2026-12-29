<?php
include 'conf.php';
require_once __DIR__.'/period_report.php';
require_once __DIR__.'/schet_identity.php';
voovi_schet_authenticated_user();
try {
    $year=period_report_year(isset($_GET['yn']) ? $_GET['yn'] : date('Y'));
    $department=period_report_department(isset($_GET['orgnn']) ? $_GET['orgnn'] : '0');
    $diagnostics=isset($_GET['view']) && $_GET['view']==='diagnostics';
    $report=period_report_load($year,$department);
} catch (InvalidArgumentException $error) { http_response_code(400); exit('Некорректный период или отдел'); }
catch (RuntimeException $error) { http_response_code(500); exit('Не удалось загрузить счета. Повторите попытку.'); }
$labels=period_report_columns($department)+array('paid'=>'оплата','unpaid'=>'без оплаты','unknown'=>'не распределено');
if ($diagnostics) {
    $entries=$report['diagnostics'];
    $tableLabel='Расхождения в данных счетов за '.$year.' год';
} else {
    $tableLabel='Необработанные счета за '.$year.' год';
    $entries=$report['open_invoices'];
    // Keep invoices without a definite month at the end of the annual list.
    usort($entries,function($a,$b) {
        $monthOrder=($a['month'] ?: 13)-($b['month'] ?: 13);
        if ($monthOrder) return $monthOrder;
        $dayOrder=$a['day']-$b['day'];
        return $dayOrder ?: strnatcmp($a['ns'],$b['ns']);
    });
}
?>
<?php if (!$entries): ?>
<p class="period-report-note"><?php echo $diagnostics ? 'Расхождений не найдено.' : 'За '.$year.' год необработанных счетов нет.'; ?></p>
<?php else: ?>
<div class="period-table-scroll" tabindex="0" role="region" aria-label="<?php echo period_report_escape($tableLabel); ?>">
<table class="period-table period-invoices">
    <thead><tr><th scope="col">№ п/п</th><th scope="col">№ счёта</th><th>Дата</th><th>ИНН</th><th>КПП</th><th>Организация</th><th>Продукт</th><th>Савоир</th><th>Контур</th><th>Этап</th><th>Выставил</th></tr></thead>
    <tbody><?php foreach ($entries as $index=>$invoice):
        $stages=period_report_departments($invoice['department']);
        $stage=$invoice['category'];
        $stageLabel=isset($stages[$stage]) ? $stages[$stage][1] : (isset($labels[$stage]) ? $labels[$stage] : 'В работе');
    ?>
    <tr data-invoice="<?php echo period_report_escape($invoice['ns']); ?>">
        <td><?php echo $index+1; ?></td>
        <th scope="row" class="invoice-number-cell">
            <?php if ($invoice['ns']): ?>
                <?php company_invoice_number_line($invoice['ns'], $invoice['invoice_card_ready'] ? voovi_schet_card_url($invoice['card']) : '', 'Карточка счёта Voovi'); ?>
            <?php else: ?>
                Без номера
            <?php endif; ?>
            <?php company_invoice_number_line($invoice['supplier_number'], $invoice['supplier_url'], 'Счёт поставщика'); ?>
        </th>
        <td><?php echo period_report_escape($invoice['date']); ?></td>
        <td><?php echo period_report_escape($invoice['inn']); ?></td>
        <td><?php echo period_report_escape($invoice['kpp']); ?></td>
        <td>
            <?php if ($invoice['card_ready']): ?>
            <a class="period-client-link" href="/kartklient.php?id=<?php echo rawurlencode($invoice['client_id']); ?>"
               target="_blank" rel="noopener" title="Открыть карточку клиента">
                <img src="/css/client-card.svg" width="20" height="20" alt="">
                <span><?php echo period_report_escape($invoice['client_name'] ?: 'Карточка клиента'); ?></span>
            </a>
            <?php else: echo period_report_escape($invoice['client_name']); endif; ?>
        </td>
        <td><?php echo period_report_escape($invoice['products']); ?></td>
        <?php foreach ($invoice['amounts'] as $amount): ?><td class="period-amount"><?php echo $amount===null ? 'н/д' : number_format($amount,2,'.',' '); ?></td><?php endforeach; ?>
        <td><span class="period-stage" style="--slice:<?php echo period_report_color($invoice['category']); ?>">
            <?php echo period_report_escape($stageLabel); ?></span>
            <?php foreach ($invoice['issues'] as $issue): ?>
            <span class="period-issue"><?php echo period_report_escape($issue); ?></span>
            <?php endforeach; ?>
        </td>
        <td><?php echo period_report_escape($invoice['issued_by']); ?></td>
    </tr>
    <?php endforeach; ?></tbody>
</table>
</div>
<?php endif; ?>
