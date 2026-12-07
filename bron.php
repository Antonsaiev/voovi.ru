<?php

require __DIR__.'/conf.php';
require_once __DIR__.'/schet_identity.php';
require_once __DIR__.'/invoice_reminder_settings.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function invoice_reminder_error($status, $message, $kind = null)
{
    http_response_code($status);
    echo json_encode(array('error' => $message, 'kind' => $kind));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    invoice_reminder_error(405, 'Используйте форму настройки напоминания.');
}
$user = voovi_schet_authenticated_user();
$rand = isset($_POST['rand']) && is_string($_POST['rand']) ? $_POST['rand'] : '';
try {
    voovi_schet_request_key(isset($_POST['token']) ? $_POST['token'] : '', 'invoice-reminder:'.$rand, $user);
} catch (VooviSchetException $error) {
    invoice_reminder_error(403, $error->getMessage());
}

$reminders = isset($_POST['reminders']) && is_array($_POST['reminders']) ? $_POST['reminders'] : array();
$changes = array();
foreach (array('call' => array('datezvon', 'messagez'), 'booking' => array('datebron', 'messageb')) as $kind => $fields) {
    if (!isset($reminders[$kind])) {
        continue;
    }
    $values = $reminders[$kind];
    if (!is_array($values) || !isset($values['date']) || !is_string($values['date'])) {
        invoice_reminder_error(422, 'Укажите дату или снимите напоминание.', $kind);
    }
    $date = $values['date'];
    $hasComment = $kind === 'call' && array_key_exists('comment', $values);
    $comment = $hasComment ? $values['comment'] : '';
    $email = isset($values['email']) && $values['email'] === '1';

    if ($hasComment && (!is_string($comment) || !preg_match('//u', $comment) || mb_strlen($comment, 'UTF-8') > 200)) {
        invoice_reminder_error(422, 'Комментарий должен содержать не больше 200 символов.', $kind);
    }
    if (($date !== '' && invoice_reminder_date($date) === '') || ($date === '' && $email)) {
        invoice_reminder_error(422, 'Укажите корректную дату напоминания.', $kind);
    }

    $changes[] = $fields[0]."='".($date === '' ? '0000-00-00' : $date)."'";
    $changes[] = $fields[1].'='.(int)$email;
    if ($hasComment) {
        $changes[] = "timezvon='".mysql_real_escape_string(trim($comment))."'";
    }
}

$where = "rand='".mysql_real_escape_string($rand)."' AND del='0'";
if ($changes) {
    $changes[] = 'ktopis='.(int)$user['users_id'];
    if (!mysql_query('UPDATE schet SET '.implode(',', $changes).' WHERE '.$where)) {
        invoice_reminder_error(500, 'Не удалось сохранить напоминание. Попробуйте ещё раз.');
    }
}
$result = mysql_query('SELECT datezvon,timezvon,messagez,datebron,messageb FROM schet WHERE '.$where.' ORDER BY id DESC LIMIT 1');
if (!$result) {
    invoice_reminder_error(500, 'Не удалось прочитать настройки счёта.');
}
$invoice = mysql_fetch_assoc($result);
if (!$invoice) {
    invoice_reminder_error(404, 'Счёт больше не доступен. Обновите список.');
}
echo json_encode(array('reminders' => invoice_reminder_settings($invoice)));
