<?php
require __DIR__.'/conf.php';
require_once __DIR__.'/invoice_agency.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$user = voovi_schet_authenticated_user();
try {
    $rand = isset($_POST['rand']) && is_string($_POST['rand']) && preg_match('/^[0-9]{1,366}$/D', $_POST['rand']) ? $_POST['rand'] : '';
    if ($rand === '') { throw new VooviSchetException('Счёт Voovi не найден.'); }
    voovi_schet_request_key(isset($_POST['token']) ? $_POST['token'] : '', 'invoice-agency:'.$rand, $user);
    voovi_begin_schet_edit($rand);
    $header = voovi_agency_invoice_header($rand);
    if (!$header) { throw new VooviSchetException('Счёт Voovi не найден.'); }
    $context = voovi_agency_context($rand, $header['inn'], $header['nomerschetks'], $header['url']);
    if ($context['state'] !== 'kontur') { throw new VooviSchetException('Присоедините счёт Контура, чтобы изменить ожидания.'); }

    if (isset($_POST['cancel']) && $_POST['cancel'] === '1') {
        if (!$context['intent'] || $context['bill'] !== '') { throw new VooviSchetException('Оформление уже нельзя отменить из этого блока.'); }
        voovi_agency_save_from_form($rand, $header['produkt'],
            array('agency_payload'=>'[]', 'agency_cancel_intent'=>'1', 'agency_confirmed'=>'1'), $user['users_id'], null);
        $result = array('cancelled'=>true);
    } else {
        if (!isset($_POST['position']) || !is_string($_POST['position'])) {
            throw new VooviSchetException('Проверьте настройки позиции.');
        }
        $position = json_decode($_POST['position'], true);
        if (!is_array($position) || !isset($position['version']) || !is_string($position['version'])) {
            throw new VooviSchetException('Обновите карточку счёта.');
        }
        $saved = voovi_agency_save($rand, $header['produkt'], $context, json_encode(array($position)),
            isset($_POST['confirmed']) && $_POST['confirmed'] === '1', $user['users_id'], $header['priceks']);
        $result = array('position'=>$saved[0]);
    }
    voovi_schet_commit($rand);
    echo json_encode($result);
} catch (Exception $error) {
    voovi_schet_rollback();
    if ($error instanceof VooviSchetException) {
        http_response_code(409);
        echo json_encode(array('error'=>$error->getMessage()));
    } else {
        error_log($error->getMessage());
        http_response_code(500);
        echo json_encode(array('error'=>'Не удалось сохранить ожидания АВ.'));
    }
}
