<?php
require __DIR__.'/conf.php';
require_once __DIR__.'/invoice_agency.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    $user = voovi_schet_authenticated_user();
    if (!$user) { http_response_code(403); exit; }
    $clientId = isset($_POST['client']) ? (int)$_POST['client'] : 0;
    $product = isset($_POST['product']) ? (int)$_POST['product'] : 0;
    $rand = isset($_POST['rand']) && is_string($_POST['rand']) ? $_POST['rand'] : '';
    voovi_schet_request_key(isset($_POST['token']) ? $_POST['token'] : '', 'agency-context:'.$clientId.':'.$rand.':'.$product, $user);
    $clients = voovi_agency_rows('SELECT inn FROM ogrn WHERE id='.$clientId.' LIMIT 1');
    if (!$clients) { http_response_code(404); exit; }
    $context = voovi_agency_context($rand, $clients[0]['inn'],
        isset($_POST['number']) && is_string($_POST['number']) ? $_POST['number'] : '',
        isset($_POST['url']) && is_string($_POST['url']) ? $_POST['url'] : '');
    list($products, $services) = voovi_agency_catalogs();
    echo json_encode(array('state'=>$context['state'], 'bill'=>$context['bill'], 'pending'=>$context['state'] === 'kontur' && $context['number'] === '',
        'siblings'=>voovi_agency_siblings($context['bill'], $rand),
        'proposals'=>voovi_agency_proposals($context['bill'], $rand, $product, $products, $services)));
} catch (Exception $error) {
    http_response_code(400);
    echo json_encode(array('error'=>'Не удалось проверить счёт Контура.'));
}
