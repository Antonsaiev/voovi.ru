<?php

function voovi_invoice_renewal_icon($type)
{
    if ($type === 'Поставка') {
        return '<svg class="schet-type-delivery" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#315d96" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' .
            '<path fill="#dceaff" d="M11.1 3.4a2 2 0 0 1 1.8 0l7 3.6A2 2 0 0 1 21 8.8v6.4a2 2 0 0 1-1.1 1.8l-7 3.6a2 2 0 0 1-1.8 0l-7-3.6A2 2 0 0 1 3 15.2V8.8A2 2 0 0 1 4.1 7z"/>' .
            '<path d="m3.3 7.8 8.7 4.5 8.7-4.5M12 12.3v8.5M7.6 5.2l8.8 4.6"/>' .
            '</svg>';
    }
    if ($type === 'Сертификат') {
        return '<svg class="schet-type-certificate" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#29745b" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' .
            '<rect fill="#dff4e9" x="4" y="2.75" width="14" height="17" rx="2.5"/>' .
            '<path d="M7.5 7h7m-7 3.5h4.5"/>' .
            '<path fill="#dff4e9" d="m14.7 17.8-.9 4 2.7-1.4 2.7 1.4-.9-4"/>' .
            '<circle cx="16.5" cy="15.3" r="3.8" fill="#fff"/>' .
            '<path d="m15.1 15.3.9.9 1.8-1.8"/>' .
            '</svg>';
    }
    return '';
}
