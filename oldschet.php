<?php
require 'conf.php';
require_once __DIR__.'/schet_identity.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(array('error'=>'Неверный метод.'), JSON_UNESCAPED_UNICODE);
    exit;
}

voovi_schet_authenticated_user();
try {
    $number = isset($_GET['nsold']) && is_string($_GET['nsold']) ? trim($_GET['nsold']) : '';
    $client = isset($_GET['idkli']) && is_string($_GET['idkli']) ? (int)$_GET['idkli'] : 0;
    $product = isset($_GET['parent']) && is_string($_GET['parent']) ? (int)$_GET['parent'] : 0;
    $fromSavoirProducts = isset($_GET['from']) && $_GET['from'] === 'savoir-products' &&
        mysql_fetch_row(voovi_schet_query("SELECT id FROM produkti WHERE id=".$product." AND parent=12"));
    if (voovi_schet_previous_rand($number, $client, $product, $fromSavoirProducts) === null) {
        throw new VooviSchetException('Предыдущий счёт не найден.');
    }

    voovi_schet_query("INSERT INTO schetprodlen (schetold, dateprod) VALUES ('".
        mysql_real_escape_string($number)."','".date('Ymd')."')");
    echo json_encode(array('ok'=>true));
} catch (VooviSchetException $error) {
    echo json_encode(array('error'=>$error->getMessage()), JSON_UNESCAPED_UNICODE);
}
