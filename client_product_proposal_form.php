<?php
if (!isset($userdata)) return;
require_once __DIR__.'/product_proposals.php';

$client = isset($_GET['idkli']) ? (int)$_GET['idkli'] : 0;
$id = isset($_GET['proposal']) ? (int)$_GET['proposal'] : 0;
$department = (int)$userdata['inogrn'];
$author = (int)$userdata['users_id'];
$scope = product_proposal_scope($client, $id);
$escape = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$proposal = null;
$products = $owners = array();
$error = '';
$saved = false;

try {
    if (!$department || !mysql_fetch_row(product_proposal_query("SELECT id FROM ogrn WHERE id=".$client))) {
        throw new RuntimeException('Карточка клиента не найдена.');
    }
    if ($id) {
        $proposal = mysql_fetch_assoc(product_proposal_query(
            "SELECT o.*, p.name
             FROM ogtrnprod o JOIN produkti p ON p.id=o.prod
             WHERE o.id=".$id." AND o.idkli='".$client."' AND ".product_proposal_visible_sql()." AND p.parent=".$department
        ));
        if (!$proposal) throw new RuntimeException('Предложение не найдено.');
        $closedStatuses = product_proposal_closed_statuses();
        $proposalClosed = product_proposal_has_closed_status($proposal['text'], $closedStatuses);
    } else {
        $result = product_proposal_query("SELECT id,name FROM produkti WHERE parent=".$department." AND del='0' ORDER BY name,id");
        while ($product = mysql_fetch_assoc($result)) $products[(int)$product['id']] = $product['name'];
    }

    $canAssign = !$proposal || (int)$proposal['kto'] === $author || (int)$userdata['otvetstven'] === 1;
    if ($canAssign) {
        $result = product_proposal_query("SELECT users_id,f_name,l_name FROM users WHERE tip<>'88' AND del_users='0' AND uvl<>'1' ORDER BY f_name,l_name");
        while ($owner = mysql_fetch_assoc($result)) $owners[(int)$owner['users_id']] = trim($owner['f_name'].' '.$owner['l_name']);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        voovi_schet_request_key(isset($_POST['token']) ? $_POST['token'] : '', $scope, $userdata);
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        $productId = $proposal ? (int)$proposal['prod'] : (isset($_POST['product']) ? (int)$_POST['product'] : 0);

        product_proposal_query('START TRANSACTION');
        product_proposal_query('SELECT id FROM ogrn WHERE id='.$client.' FOR UPDATE');
        if ($proposal) {
            $latest = mysql_fetch_assoc(product_proposal_query(
                "SELECT o.id,o.archived_at,o.kto,o.text FROM ogtrnprod o WHERE o.idkli='".$client."' AND o.prod='".$productId."'
                 AND ".product_proposal_visible_sql()." ORDER BY o.id DESC LIMIT 1 FOR UPDATE"
            ));
            if (!$latest || (int)$latest['id'] !== $id) throw new RuntimeException('У продукта уже есть более новое предложение.');
            if (product_proposal_has_closed_status($latest['text'], $closedStatuses)) {
                throw new RuntimeException('Предложение закрыто по итогам обзвона. При необходимости создайте новое.');
            }
        }
        if ($proposal && ($action === 'archive' || $action === 'restore')) {
            $archive = $action === 'archive';
            product_proposal_query("UPDATE ogtrnprod SET archived_at=".($archive ? 'COALESCE(archived_at,NOW())' : 'NULL')." WHERE id=".$id);
            product_proposal_query('COMMIT');
            header('Location: '.product_proposal_url($client, $archive), true, 303);
            exit;
        }
        if ($action !== 'save' || ($proposal && $latest['archived_at'] !== null) ||
            (!$proposal && !isset($products[$productId]))) {
            throw new RuntimeException('Выберите доступный продукт или откройте текущее предложение.');
        }

        $date = isset($_POST['date']) ? company_invoice_date($_POST['date'], '') : '';
        $note = isset($_POST['text']) && is_string($_POST['text']) ? trim($_POST['text']) : '';
        $quantity = isset($_POST['kol']) && is_string($_POST['kol']) ? $_POST['kol'] : '';
        if ($date === '' || ($quantity !== '' && !preg_match('/^[0-9]{1,10}$/D', $quantity)) || mb_strlen($note, 'UTF-8') > 1366) {
            throw new RuntimeException('Проверьте дату, количество рабочих мест и длину комментария.');
        }
        $canAssign = !$proposal || (int)$latest['kto'] === $author || (int)$userdata['otvetstven'] === 1;
        $ownerId = $canAssign ? (isset($_POST['owner']) ? (int)$_POST['owner'] : 0) : (int)$latest['kto'];
        if ($canAssign && !isset($owners[$ownerId]) && (!$proposal || $ownerId !== (int)$latest['kto'])) {
            throw new RuntimeException('Выберите ответственного из списка.');
        }
        // Храним текст в прежнем HTML-поле, чтобы он одинаково читался на старых экранах.
        $storedNote = str_replace("\n", '<br>', $escape(str_replace(array("\r\n", "\r"), "\n", $note)));
        if (mb_strlen($storedNote, 'UTF-8') > 1366) {
            throw new RuntimeException('Сократите комментарий.');
        }
        $storedNote = mysql_real_escape_string($storedNote);
        $values = "date='".$date."',text='".$storedNote."',kol='".$quantity."',kto='".$ownerId."'";
        if ($proposal) {
            product_proposal_query("UPDATE ogtrnprod SET ".$values." WHERE id=".$id);
        } else {
            product_proposal_query("INSERT INTO ogtrnprod SET prod='".$productId."',idkli='".$client."',redaktor='".$author."',".$values);
        }
        if (isset($_POST['reminder'])) {
            $day = isset($_POST['reminder_date']) ? company_invoice_date($_POST['reminder_date'], '') : '';
            $time = isset($_POST['reminder_time']) ? $_POST['reminder_time'] : '';
            if ($day === '' || !is_string($time) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $time) || !$ownerId) {
                throw new RuntimeException('Укажите дату и время напоминания и выберите ответственного.');
            }
            product_proposal_save_reminder($client, $productId, $ownerId, $author, $note, $day, substr($time, 0, 2), substr($time, 3));
        }
        product_proposal_query('COMMIT');
        $saved = true;
    }
} catch (Exception $exception) {
    mysql_query('ROLLBACK');
    $error = $exception instanceof VooviSchetException ? 'Обновите форму и повторите действие.' : $exception->getMessage();
}

$formProduct = isset($_POST['product']) ? (int)$_POST['product'] : 0;
$formDate = isset($_POST['date']) ? $_POST['date'] : ($proposal ? product_proposal_date($proposal['date']) : date('Y-m-d'));
$formQuantity = isset($_POST['kol']) ? $_POST['kol'] : ($proposal ? $proposal['kol'] : '');
$formNote = isset($_POST['text']) && is_string($_POST['text']) ? $_POST['text'] : ($proposal ? product_proposal_comment($proposal['text']) : '');
$formOwner = isset($_POST['owner']) ? (int)$_POST['owner'] : ($proposal ? (int)$proposal['kto'] : $author);
$editing = isset($canAssign) && ($proposal ? $proposal['archived_at'] === null && !$proposalClosed : !$id && $products);
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $id ? 'Изменить предложение' : 'Новое предложение'; ?></title>
    <link rel="stylesheet" href="/css/bootstrap.min.css">
    <link rel="stylesheet" href="/css/client-product-proposals.css?v=5">
</head>
<body class="product-proposal-editor">
    <?php if ($saved) { ?>
        <p role="status">Предложение сохранено.</p>
        <a data-proposal-saved href="<?php echo $escape(product_proposal_url($client)); ?>">Вернуться к предложениям</a>
    <?php } else { ?>
        <?php if ($error !== '') { ?><p class="alert alert-danger" role="alert"><?php echo $escape($error); ?></p><?php } ?>
        <?php if ($editing) { ?>
            <form method="post" class="proposal-editor-form">
                <input type="hidden" name="token" value="<?php echo $escape(voovi_schet_form_token($scope, $userdata)); ?>">
                <?php if ($proposal) { ?>
                    <p class="product-proposal-editor-product"><?php echo $escape($proposal['name']); ?></p>
                <?php } else { ?>
                    <div class="form-group">
                        <label for="proposal-product">Продукт</label>
                        <select id="proposal-product" name="product" class="form-control" required>
                            <option value="">Выберите продукт</option>
                            <?php foreach ($products as $productId => $name) { ?>
                                <option value="<?php echo $productId; ?>"<?php if ($productId === $formProduct) echo ' selected'; ?>><?php echo $escape($name); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } ?>
                <div class="proposal-editor-grid">
                    <div class="form-group">
                        <label for="proposal-edit-date">Дата предложения</label>
                        <input id="proposal-edit-date" class="form-control" name="date" type="date" value="<?php echo $escape($formDate); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="proposal-edit-quantity">Рабочих мест</label>
                        <input id="proposal-edit-quantity" class="form-control" name="kol" type="number" min="0" max="9999999999" value="<?php echo $escape($formQuantity); ?>">
                    </div>
                </div>
                <?php if ($canAssign) { ?>
                    <div class="form-group">
                        <label for="proposal-owner">Ответственный</label>
                        <select id="proposal-owner" name="owner" class="form-control" required>
                            <?php if (!isset($owners[$formOwner])) { ?><option value="<?php echo $formOwner; ?>">Не указан</option><?php } ?>
                            <?php foreach ($owners as $ownerId => $name) { ?>
                                <option value="<?php echo $ownerId; ?>"<?php if ($ownerId === $formOwner) echo ' selected'; ?>><?php echo $escape($name); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } ?>
                <div class="form-group">
                    <label for="proposal-edit-comment">Комментарий</label>
                    <textarea id="proposal-edit-comment" name="text" class="form-control" rows="3" maxlength="1366"><?php echo $escape($formNote); ?></textarea>
                </div>
                <details class="form-group"<?php if (isset($_POST['reminder'])) echo ' open'; ?>>
                    <summary>Напоминание</summary>
                    <label class="proposal-reminder-check"><input type="checkbox" name="reminder"<?php if (isset($_POST['reminder'])) echo ' checked'; ?>> Создать напоминание ответственному</label>
                    <div class="proposal-editor-grid">
                        <div><label for="proposal-reminder-date">Дата</label><input id="proposal-reminder-date" name="reminder_date" class="form-control" type="date"
                            value="<?php echo $escape(isset($_POST['reminder_date']) ? $_POST['reminder_date'] : date('Y-m-d')); ?>"></div>
                        <div><label for="proposal-reminder-time">Время</label><input id="proposal-reminder-time" name="reminder_time" class="form-control" type="time"
                            value="<?php echo $escape(isset($_POST['reminder_time']) ? $_POST['reminder_time'] : date('H:i')); ?>"></div>
                    </div>
                </details>
                <?php if (!$proposal) { ?><p class="help-block">Если у продукта уже есть текущее предложение, оно перейдёт в архив.</p><?php } ?>
                <button class="btn btn-primary" type="submit" name="action" value="save">Сохранить предложение</button>
            </form>
        <?php } elseif ($error === '') { ?>
            <p><?php echo $id ? 'Это предложение нельзя изменить.' : 'В вашем отделе нет продуктов для нового предложения.'; ?></p>
            <a href="<?php echo $escape(product_proposal_url($client)); ?>">Вернуться к предложениям</a>
        <?php } ?>
    <?php } ?>
</body>
</html>
