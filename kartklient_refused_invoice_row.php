<?php
require_once __DIR__.'/schet_identity.php';
require_once __DIR__.'/product_icon.php';

$refusedNumber = (string)$row['ns'];
$refusedHasNumber = $refusedNumber !== '' && $refusedNumber !== '0';
$refusedRand = (string)$row['rand'];
$refusedProduct = isset($kartSchetProductMap[$row['produkt']]) ? $kartSchetProductMap[$row['produkt']] : array();
$refusedReason = isset($kartSchetPrichotkMap[$row['prichotk']]['value'])
    ? trim($kartSchetPrichotkMap[$row['prichotk']]['value']) : '';
$refusedDate = company_invoice_date(isset($row['dateotkaz']) ? $row['dateotkaz'] : '', '');
if ($refusedDate === COMPANY_LEGACY_EMPTY_REFUSAL_DATE) { $refusedDate = ''; }
$refusedSourceNumber = trim((string)$row['shetold']);
$refusedHasSource = $refusedSourceNumber !== '' && $refusedSourceNumber !== '0';
$refusedSource = isset($kartSchetRefusalSources[$refusedRand]) ? $kartSchetRefusalSources[$refusedRand] : null;
$refusedComment = '';
if (!$refusedHasSource) {
    $commentHtml = isset($kartSchetLatestComments[$refusedRand]['komment'])
        ? $kartSchetLatestComments[$refusedRand]['komment'] : $row['koment'];
    $commentHtml = preg_replace('~<br\s*/?>|</(?:p|div)>~i', "\n", (string)$commentHtml);
    $refusedComment = trim(html_entity_decode(strip_tags($commentHtml), ENT_QUOTES, 'UTF-8'));
}
$refusedCommentId = 'refused-comment-'.hash('sha256', $refusedRand);
$refusedEscape = function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<tr class="kartklient-refused-invoice" for="<?php echo $refusedEscape('raz'.$refusedRand); ?>">
    <td><input type="checkbox" name="id[]" id="<?php echo $refusedEscape('raz'.$refusedRand); ?>"
        value="<?php echo $refusedEscape($refusedRand); ?>" aria-label="<?php echo $refusedEscape('Выбрать счёт '.$refusedNumber); ?>"></td>
    <td class="kartklient-refused-index"><?php echo $iz++; ?></td>
    <td colspan="13">
        <div class="kartklient-refused-summary">
            <?php if ($refusedDate !== '') { ?>
                <time datetime="<?php echo $refusedDate; ?>" title="Дата отказа"><?php echo date('d.m.Y', strtotime($refusedDate)); ?></time>
            <?php } ?>
            <span class="invoice-number-line">
                <a href="<?php echo $refusedEscape(voovi_schet_card_url($row)); ?>" title="Открыть карточку счёта"><?php
                    echo $refusedEscape($refusedHasNumber ? $refusedNumber : 'Открыть счёт');
                ?></a>
                <?php if ($refusedHasNumber) { ?>
                    <button type="button" class="invoice-number-copy" data-copy-invoice-number="<?php echo $refusedEscape($refusedNumber); ?>"
                        aria-label="<?php echo $refusedEscape('Копировать номер счёта '.$refusedNumber); ?>"
                        title="Копировать номер счёта"><span class="invoice-number-copy-icon" aria-hidden="true"></span></button>
                <?php } ?>
            </span>
            <strong class="kartklient-refused-badge"><?php echo $refusedHasSource ? 'Отказ от продления' : 'Отказ'; ?></strong>
            <?php if ($refusedHasSource) { ?>
                <span class="kartklient-refused-source">Исходный счёт
                    <?php if ($refusedSource) { ?>
                        <a href="<?php echo $refusedEscape(voovi_schet_card_url($refusedSource)); ?>"><?php echo $refusedEscape($refusedSource['ns']); ?></a>
                    <?php } else { echo $refusedEscape($refusedSourceNumber); } ?>
                </span>
            <?php } ?>
            <?php if (!empty($refusedProduct['name'])) { ?>
                <span class="kartklient-refused-product"><?php echo invoice_product_icon($refusedProduct), $refusedEscape($refusedProduct['name']); ?></span>
            <?php } ?>
            <span class="kartklient-refused-reason"><strong>Причина</strong> <?php echo $refusedEscape($refusedReason !== '' ? $refusedReason : 'не указана'); ?></span>
            <?php if ($refusedComment !== '') { ?>
                <button type="button" class="kartklient-refused-comment-toggle" aria-label="Комментарий к счёту"
                        title="Комментарий к счёту" aria-expanded="false" aria-controls="<?php echo $refusedCommentId; ?>">
                    <span class="glyphicon glyphicon-comment" aria-hidden="true"></span>
                </button>
            <?php } ?>
        </div>
        <?php if ($refusedComment !== '') { ?>
            <div class="kartklient-refused-comment" id="<?php echo $refusedCommentId; ?>" hidden><?php echo $refusedEscape($refusedComment); ?></div>
        <?php } ?>
    </td>
</tr>
