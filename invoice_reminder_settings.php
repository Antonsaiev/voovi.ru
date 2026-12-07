<?php

require_once __DIR__.'/company_invoice_filters.php';

function invoice_reminder_date($value)
{
    $date = company_invoice_date($value, '');
    return $date >= '2000-01-01' ? $date : '';
}

function invoice_reminder_settings($invoice)
{
    $callDate = invoice_reminder_date($invoice['datezvon']);
    $bookingDate = invoice_reminder_date($invoice['datebron']);
    $comment = trim((string)$invoice['timezvon']);
    return array(
        'call' => array(
            'date' => $callDate,
            'comment' => preg_match('//u', $comment) ? $comment : '',
            'email' => $callDate !== '' && (int)$invoice['messagez'] === 1,
        ),
        'booking' => array(
            'date' => $bookingDate,
            'email' => $bookingDate !== '' && (int)$invoice['messageb'] === 1,
        ),
    );
}
