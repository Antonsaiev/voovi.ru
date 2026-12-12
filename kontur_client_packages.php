<?php
require_once __DIR__.'/kontur_common.php';
require_once __DIR__.'/product_icon.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    kontur_fail('Неверный метод', 405);
}
$user = kontur_user();
$id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
if (!ctype_digit($id) || (int)$id < 1) {
    kontur_fail('Укажите клиента Voovi', 400);
}
if (empty($user['secret_token']) || preg_match('/[\r\n]/', $user['secret_token'])) {
    kontur_fail('У пользователя не настроен доступ к API Voovi', 403);
}
$base = rtrim(getenv('api_s_voovi') ?: 'https://s.voovi.ru', '/');
$url = $base.'/api/v1/kontur/client-packages/'.(int)$id.'/';
$ctx = stream_context_create(array('http' => array(
    'header' => "Authorization: ".$user['secret_token']."\r\nAccept: application/json\r\n",
    'timeout' => 90,
    'ignore_errors' => true,
    'follow_location' => 0,
)));
$response = @file_get_contents($url, false, $ctx);
if ($response === false || !isset($http_response_header[0]) ||
    !preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches) ||
    !is_array($data = json_decode($response, true))) {
    kontur_fail('Не удалось загрузить пакеты Контура. Попробуйте ещё раз.', 502);
}
$status = (int)$matches[1];
if ($status === 200 && !empty($data['services'])) {
    $savoirDirectionId = 12; // ИЦ "SAVOIR" в справочнике uslugi.
    $directions = array();
    foreach ($data['services'] as $direction) {
        if ((int)$direction['id'] !== $savoirDirectionId) continue;

        $products = mysql_query("SELECT id, name, icon, tel FROM produkti WHERE del = '0' AND parent = '".
            $savoirDirectionId."' ORDER BY name, id");
        if (!$products) {
            kontur_fail('Не удалось загрузить услуги Savoir. Попробуйте ещё раз.', 502);
        }
        $direction['products'] = array();
        while ($product = mysql_fetch_assoc($products)) {
            $iconValue = !empty($product['icon']) ? $product['icon'] : $product['tel'];
            $direction['products'][] = array(
                'id' => (int)$product['id'],
                'name' => $product['name'],
                'icon' => product_icon_url($iconValue),
            );
        }
        if ($direction['products']) $directions[] = $direction;
        break;
    }
    $data['services'] = $directions;
}
http_response_code($status);
echo json_encode($data, JSON_UNESCAPED_UNICODE);
