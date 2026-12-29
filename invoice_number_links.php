<?php
// Shared by the company invoice table and both annual invoice lists.
function company_invoice_supplier_reference($number, $url, $allowLocal = false)
{
    $number = preg_replace('/^(?:сч[её]т\s*)?№\s*/iu', '', trim((string)$number));
    $url = trim((string)$url);
    $local = $allowLocal && preg_match('~^/(?!/)[^\x00-\x20\x5c]+$~D', $url);
    if (!$local && (!preg_match('~^https?://~i', $url) || !filter_var($url, FILTER_VALIDATE_URL))) {
        $url = '';
    }
    return array($number === '0' ? '' : $number, $url);
}

function company_invoice_number_line($number, $url, $label)
{
    $number = trim((string)$number);
    $hasNumber = $number !== '' && $number !== '0';
    if (!$hasNumber && $url === '') { return; }
    $text = htmlspecialchars($hasNumber ? $number : $label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $title = htmlspecialchars($hasNumber ? $label.' '.$number : $label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
    <span class="invoice-number-line">
        <?php if ($url !== '') { ?>
            <a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" title="<?php echo $title; ?>"><?php echo $text; ?></a>
        <?php } else { ?>
            <span title="<?php echo $title; ?>"><?php echo $text; ?></span>
        <?php } ?>
        <?php if ($hasNumber) { ?>
            <button type="button" class="invoice-number-copy" data-copy-invoice-number="<?php echo $text; ?>" aria-label="Копировать номер счёта <?php echo $text; ?>" title="Копировать номер счёта"><span class="invoice-number-copy-icon" aria-hidden="true"></span></button>
        <?php } ?>
    </span>
    <?php
}
