<?php

function product_icon_url($value)
{
    $value = trim((string)$value);
    if ($value === '' || $value === '0' || $value === '1') {
        return '/img/product_icons_20x20.png';
    }
    if (preg_match('/^url\((["\']?)(.*?)\1\)$/', $value, $matches)) {
        $value = trim($matches[2]);
    }
    if ($value === '') {
        return '/img/product_icons_20x20.png';
    }
    if ($value[0] !== '/') {
        $value = '/'.ltrim($value, '/');
    }
    if (strpos($value, '/img/') !== 0) {
        return '/img/product_icons_20x20.png';
    }

    return $value;
}

function product_icon_is_sprite($url)
{
    return $url === '/img/product_icons_20x20.png';
}

function invoice_product_image_url($product)
{
    $iconValue = isset($product['icon']) && $product['icon'] !== ''
        ? $product['icon'] : (isset($product['tel']) ? $product['tel'] : '');
    $iconUrl = product_icon_url($iconValue);

    if (!product_icon_is_sprite($iconUrl)
        && preg_match('~^/img/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_.-]+\.(?:png|jpe?g|gif)$~iD', $iconUrl)
        && is_file(__DIR__.$iconUrl)) { return $iconUrl; }
    return '';
}

function invoice_product_icon($product)
{
    $iconUrl = invoice_product_image_url($product);
    if ($iconUrl === '') { return ''; }
    $title = htmlspecialchars(isset($product['name']) ? $product['name'] : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<img src="'.$iconUrl.'" alt="" title="'.$title.'"'
        .' class="invoice-product-link-icon" width="20" height="20">';
}

function invoice_tariff_edit_url($invoiceNumber)
{
    return VOOVI_DOC_URL.'/payments/EditTarifSchet?n_schet='.rawurlencode((string)$invoiceNumber);
}

function invoice_product_link($product, $invoiceNumber, $openInNewTab = false)
{
    $name = isset($product['name']) ? $product['name'] : '';
    $label = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $content = invoice_product_icon($product).'<span class="invoice-product-link-label">'.$label.'</span>';

    $url = invoice_tariff_edit_url($invoiceNumber);
    $target = $openInNewTab ? ' target="_blank" rel="noopener noreferrer"' : '';
    return '<a class="invoice-product-link" href="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8').'"'
        .' title="Редактировать тариф счёта"'.$target.'>'.$content
        .'<span class="invoice-product-link-chevron" aria-hidden="true"></span></a>';
}
