<?php
require_once __DIR__.'/kontur_common.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
session_start();
$rand = isset($_GET['rand']) ? $_GET['rand'] : '';
list($user, $invoice) = kontur_context($rand);
$action = isset($_GET['action']) ? $_GET['action'] : 'state';
$methods = array('state' => 'GET', 'status' => 'GET', 'catalog' => 'GET', 'availability' => 'GET', 'account' => 'POST', 'subscriber' => 'POST', 'package-action' => 'POST', 'calculate' => 'POST', 'issue' => 'POST', 'search' => 'GET', 'attach' => 'POST', 'detach' => 'POST', 'documents' => 'GET', 'document-pdf' => 'POST', 'document-send' => 'POST');
if (!is_string($action) || !isset($methods[$action]) || $_SERVER['REQUEST_METHOD'] !== $methods[$action]) {
    kontur_fail('Неверное действие или метод', 405);
}
if ($methods[$action] === 'POST') {
    $csrf = isset($_SERVER['HTTP_X_KONTUR_CSRF']) ? $_SERVER['HTTP_X_KONTUR_CSRF'] : '';
    if (empty($_SESSION['kontur_csrf']) || !hash_equals($_SESSION['kontur_csrf'], $csrf)) {
        kontur_fail('Обновите страницу и повторите действие', 403);
    }
}
if (empty($user['secret_token']) || preg_match('/[\r\n]/', $user['secret_token'])) {
    kontur_fail('У пользователя не настроен доступ к API Voovi', 403);
}
$pendingPackageAction = isset($_SESSION['kontur_pending_package'][$rand]) ? $_SESSION['kontur_pending_package'][$rand] : array();
if ($pendingPackageAction && in_array($action, array('calculate', 'issue', 'attach', 'account', 'subscriber'), true)) {
    kontur_fail('Сначала подтвердите операцию с пакетом Контура.', 409);
}
session_write_close();
$base = rtrim(getenv('api_s_voovi') ?: 'https://s.voovi.ru', '/');
$url = $base.'/api/v1/kontur/'.rawurlencode($rand).'/'.($action === 'state' ? '' : $action);
if ($action === 'catalog') {
    $url .= '?'.http_build_query(array('product' => isset($_GET['product']) ? $_GET['product'] : '', 'payer' => isset($_GET['payer']) ? $_GET['payer'] : ''));
}
if ($action === 'search') {
    $url .= '?'.http_build_query(array('q' => isset($_GET['q']) ? $_GET['q'] : ''));
}
if ($action === 'availability') {
    $url .= '?'.http_build_query(array('products' => isset($_GET['products']) ? $_GET['products'] : ''));
}
$body = $methods[$action] === 'POST' ? file_get_contents('php://input', false, null, 0, 262145) : '';
if (strlen($body) > 262144) { kontur_fail('Слишком большой состав счёта', 413); }
if ($action === 'package-action') {
    $payload = json_decode($body, true);
    if (!$pendingPackageAction || !is_array($payload) ||
        !isset($payload['action'], $payload['package_id']) ||
        $payload['action'] !== $pendingPackageAction['kontur_action'] ||
        $payload['package_id'] !== $pendingPackageAction['kontur_package']) {
        kontur_fail('Откройте операцию из карты продуктов.', 409);
    }
}
$ctx = stream_context_create(array('http' => array(
    'method' => $methods[$action],
    'header' => "Authorization: ".$user['secret_token']."\r\nContent-Type: application/json\r\nAccept: application/json\r\n",
    'content' => $body, 'timeout' => 110, 'ignore_errors' => true, 'follow_location' => 0,
)));
$result = @file_get_contents($url, false, $ctx);
if ($result === false) {
    if ($action === 'document-send') {
        kontur_fail('Результат отправки уточняется. Обновите статус перед повтором.', 502);
    }
    if ($action === 'document-pdf') {
        kontur_fail('Не удалось получить PDF из Биллинга. Попробуйте чуть позже.', 502);
    }
    if ($action === 'account') {
        kontur_fail('Результат подготовки лицевого счёта пока не подтверждён. Обновите проверку позже; повторная регистрация автоматически не отправляется.', 502);
    }
    kontur_fail('Нет ответа сервера. Если выполнялось выставление, сначала проверьте сохранённый результат.', 502);
}
$status = 502;
if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) { $status = intval($m[1]); }
if ($action === 'document-pdf' && $status === 200 && substr($result, 0, 5) === '%PDF-') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="kontur-invoice.pdf"');
    echo $result;
    exit;
}
$decoded = json_decode($result, true);
if (!is_array($decoded)) {
    $message = $action === 'issue'
        ? 'Не удалось получить результат выставления. Проверьте сохранённое состояние; повторно счёт не отправляйте.'
        : 'Не удалось получить данные для расчёта. Счёт этим действием не выставлялся. Попробуйте ещё раз или обратитесь к администратору.';
    kontur_fail($message, 502);
}
if ($action === 'package-action' && $status === 200) {
    session_start();
    unset($_SESSION['kontur_pending_package'][$rand]);
    session_write_close();
}
http_response_code($status);
echo json_encode($decoded, JSON_UNESCAPED_UNICODE);
