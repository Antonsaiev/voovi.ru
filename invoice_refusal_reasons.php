<?php
require __DIR__.'/conf.php';
require_once __DIR__.'/invoice_refusal_reason_access.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$user = voovi_schet_session_user();
if (!voovi_refusal_reason_admin_allowed($user)) {
    http_response_code(403);
    echo json_encode(array('error' => 'Нет доступа к справочнику.'), JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'POST') {
        voovi_schet_request_key(isset($_POST['token']) ? $_POST['token'] : '', 'invoice-refusal-reasons', $user);
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        $id = $action !== 'add' && isset($_POST['id']) && is_string($_POST['id']) && ctype_digit($_POST['id'])
            ? (int)$_POST['id'] : 0;
        if ($action !== 'add' && !$id) { throw new VooviSchetException('Выберите причину отказа.'); }

        if ($action === 'add' || $action === 'edit') {
            $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
            if ($name === '' || !preg_match('/^[^\x{10000}-\x{10FFFF}\p{C}]{1,200}$/uD', $name)) {
                throw new VooviSchetException('Введите название от 1 до 200 символов.');
            }
            $nameSql = mysql_real_escape_string($name);
            $same = voovi_schet_query("SELECT id FROM prichotk WHERE value='$nameSql' AND id<>$id LIMIT 1");
            if (mysql_num_rows($same)) { throw new VooviSchetException('Причина с таким названием уже есть. Проверьте и архив.'); }
            if ($action === 'add') {
                voovi_schet_query("INSERT INTO prichotk (value, col) VALUES ('$nameSql', '#ffffff')");
            } else {
                voovi_schet_query("UPDATE prichotk SET value='$nameSql' WHERE id=$id AND archived=0");
                $saved = voovi_schet_query("SELECT id FROM prichotk WHERE id=$id AND archived=0 AND value='$nameSql'");
                if (!mysql_num_rows($saved)) { throw new VooviSchetException('Причина уже в архиве или недоступна.'); }
            }
        } elseif ($action === 'archive' || $action === 'restore') {
            $archived = $action === 'archive' ? 1 : 0;
            voovi_schet_query("UPDATE prichotk SET archived=$archived WHERE id=$id");
        } else {
            throw new VooviSchetException('Действие недоступно.');
        }
    } elseif ($method !== 'GET') {
        header('Allow: GET, POST');
        http_response_code(405);
        exit;
    }

    $list = voovi_schet_query('SELECT id, value, archived FROM prichotk ORDER BY id');
    $reasons = array();
    while ($row = mysql_fetch_assoc($list)) {
        $reasons[] = array('id' => (int)$row['id'], 'name' => $row['value'], 'archived' => (bool)$row['archived']);
    }
    echo json_encode(array('reasons' => $reasons), JSON_UNESCAPED_UNICODE);
} catch (VooviSchetException $error) {
    http_response_code(400);
    echo json_encode(array('error' => $error->getMessage()), JSON_UNESCAPED_UNICODE);
}
