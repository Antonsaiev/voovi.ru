<?php
if (empty($person['id'])) return;
require_once __DIR__.'/invoice_renewal_icons.php';

$savoirPeriods = voovi_savoir_renewal_rows($person['id']);
$savoirToday = date('Y-m-d');
$savoirCardUrl = '/komnete.php?'.http_build_query(array(
    'id' => 1,
    'p' => 0,
    'kli' => $person['id'],
    'ogrn' => $person['ogrn'],
    'inn' => $person['inn'],
));
?>
<section id="savoir-client-periods" aria-labelledby="savoir-periods-title">
    <h4 id="savoir-periods-title">Сроки и продления Savoir</h4>
    <?php if ($savoirPeriods === null) { ?>
        <p role="status">Не удалось загрузить сроки. Обновите страницу, чтобы повторить.</p>
    <?php } else { ?>
        <div class="kartklient-product-tabs kartklient-period-tabs" role="tablist" aria-labelledby="savoir-periods-title">
            <?php foreach ($productPeriodTabs as $key => $title) { ?>
                <button type="button" class="kartklient-product-tab" role="tab" id="savoir-tab-<?php echo $key; ?>"
                    aria-controls="savoir-panel-<?php echo $key; ?>" aria-selected="<?php echo $key === 'current' ? 'true' : 'false'; ?>"
                    tabindex="<?php echo $key === 'current' ? '0' : '-1'; ?>"><?php echo $title; ?></button>
            <?php } ?>
        </div>
        <?php foreach ($productPeriodTabs as $key => $title) { ?>
            <div role="tabpanel" id="savoir-panel-<?php echo $key; ?>" aria-labelledby="savoir-tab-<?php echo $key; ?>"
                tabindex="0"<?php if ($key !== 'current') echo ' hidden'; ?>>
                <?php if (!$savoirPeriods[$key]) { ?>
                    <p class="kontur-package-empty"><?php echo $key === 'current' ? 'Нет актуальных сроков.' : 'Нет истёкших или неуказанных сроков.'; ?></p>
                <?php } else { ?>
                    <div class="table-responsive">
                        <table class="table savoir-period-table">
                            <thead><tr><th scope="col">Продукт и счёт</th><th scope="col">Действует до</th><th scope="col">Продление</th></tr></thead>
                            <tbody>
                            <?php foreach ($savoirPeriods[$key] as $period) {
                                $cardParams = array('rand' => $period['rand'], 'nomerschet' => $period['ns'], 'produkt' => $period['produkt']);
                                $successor = $period['successor'];
                                $renewUrl = '/newschet.php?'.http_build_query(array(
                                    'id' => $person['id'], 'parent' => $period['produkt'], 'tip' => $period['direction'],
                                    'ogrn' => $person['ogrn'], 'inn' => $person['inn'], 'kpp' => $person['kpp'],
                                    'oldns' => $period['ns'], 'from' => 'savoir-products',
                                ));
                                ?>
                                <tr>
                                    <td>
                                        <span class="savoir-period-name"><?php echo invoice_product_icon($period), kartklient_h($period['name']); ?></span>
                                        <a class="savoir-period-invoice" href="<?php echo kartklient_h($savoirCardUrl.'&'.http_build_query($cardParams)); ?>"><?php echo kartklient_h($period['ns']); ?></a>
                                    </td>
                                    <td>
                                        <?php foreach ($period['dates'] as $type => $endDate) { ?>
                                            <span class="savoir-period-date">
                                                <span class="savoir-period-type" role="img" aria-label="<?php echo kartklient_h($type); ?>"
                                                    title="<?php echo kartklient_h($type); ?>"><?php echo voovi_invoice_renewal_icon($type); ?></span>
                                                <time datetime="<?php echo $endDate; ?>"><?php echo implode('.', array_reverse(explode('-', $endDate))); ?></time>
                                                <?php if ($key === 'current' && $endDate < $savoirToday) { ?>
                                                    <span class="savoir-period-note">(срок истёк)</span>
                                                <?php } ?>
                                            </span>
                                        <?php } ?>
                                        <?php if (!$period['dates']) { ?><span class="savoir-period-note">Срок не указан</span><?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($successor) {
                                            $nextParams = array('rand' => $successor['rand'], 'nomerschet' => $successor['ns'], 'produkt' => $successor['produkt']);
                                            ?>
                                            <div class="savoir-period-state">
                                                <?php if ($successor['paid']) { ?>
                                                    <span class="kontur-package-renewed" title="Следующий счёт оплачен" aria-hidden="true"><span class="glyphicon glyphicon-ok"></span></span>
                                                    <strong>Уже продлён</strong>
                                                <?php } else { ?>
                                                    <strong>Ожидает оплаты</strong>
                                                <?php } ?>
                                            </div>
                                            <a class="savoir-period-next" href="<?php echo kartklient_h($savoirCardUrl.'&'.http_build_query($nextParams)); ?>">Счёт <?php echo kartklient_h($successor['ns']); ?></a>
                                        <?php } else { ?>
                                            <div class="savoir-period-state">
                                            <?php if ($period['renewal_refused']) { ?>
                                                <?php $refusalText = !empty($period['refusal_reason'])
                                                    ? 'Причина: '.$period['refusal_reason'] : 'Причина отказа не указана';
                                                $refusalId = 'savoir-refusal-'.hash('sha256', $key.'|'.$period['rand'].'|'.$period['ns']);
                                                ?>
                                                <span class="savoir-period-refused" tabindex="0"
                                                    aria-describedby="<?php echo $refusalId; ?>">Отказ от продления</span>
                                                <div class="savoir-refusal-popover" id="<?php echo $refusalId; ?>" popover="manual"
                                                    role="tooltip"><?php echo kartklient_h($refusalText); ?></div>
                                            <?php } ?>
                                            <?php if ($period['can_renew']) { ?>
                                                <a class="btn btn-default btn-xs" href="<?php echo kartklient_h($renewUrl); ?>"
                                                    aria-label="<?php echo kartklient_h('Продлить '.$period['name'].' по счёту '.$period['ns']); ?>">Продлить</a>
                                            <?php } else { ?>
                                                <span class="savoir-period-note">Продление недоступно</span>
                                            <?php } ?>
                                            </div>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    <?php } ?>
</section>
