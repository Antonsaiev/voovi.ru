<?php
require __DIR__.'/conf.php';
require_once __DIR__.'/schet_identity.php';
require_once __DIR__.'/invoice_selection_details.php';
require_once __DIR__.'/product_icon.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('error' => 'Откройте действие в контроле продлений.'), JSON_UNESCAPED_UNICODE);
    exit;
}

function renewal_link_invoice_rows($rand, $lock)
{
    $rows = voovi_schet_query("SELECT schet.*, ".company_invoice_refusal_sql()." AS refused
        FROM schet WHERE rand='".mysql_real_escape_string($rand)."' AND del='0' ORDER BY id".($lock ? ' FOR UPDATE' : ''));
    $invoice = mysql_fetch_assoc($rows);
    if (!$invoice) { throw new VooviSchetException('Счёт больше недоступен. Обновите список.'); }
    $row = $invoice;
    do {
        if ($row['idkli'] !== $invoice['idkli'] || $row['produkt'] !== $invoice['produkt'] ||
            $row['shetold'] !== $invoice['shetold']) {
            throw new VooviSchetException('У позиций счёта разные реквизиты продления.');
        }
        if ((int)$row['refused'] || (string)$row['otk'] !== '0') {
            throw new VooviSchetException('Счёт с отказом или отменой нельзя связать.');
        }
    } while ($row = mysql_fetch_assoc($rows));
    $invoice['ns'] = voovi_schet_stored_number($rand);
    return $invoice;
}

function renewal_link_candidates($source, $search)
{
    $rand = mysql_real_escape_string($source['rand']);
    $client = (int)$source['idkli'];
    $product = (int)$source['produkt'];
    $match = '';
    if ($search !== '') {
        $number = mysql_real_escape_string(preg_replace('/^(?:[SKСК][ _-]+|сч[её]т\s*№?\s*|№\s*)/iu', '', $search));
        $match = " AND MAX(LOCATE('$number', ns)>0 OR LOCATE('$number', COALESCE(nomerschetks,''))>0)=1";
    }
    $rows = voovi_schet_query("SELECT s.rand, s.ns, s.nomerschetks, s.d, s.m, s.y, s.price, s.priceks,
            s.data, s.akt_date, s.koment, s.akt, s.gotov, s.oplachen, s.oplachenks,
            s.ogrn, s.idkli, s.lico, s.gr, s.produkt, s.inn,
            TRIM(CONCAT_WS(' ', u.f_name, u.l_name, u.o_name)) AS manager_name,
            p.name, p.icon, p.tel
        FROM schet s JOIN (
            SELECT MAX(id) AS latest_id FROM schet WHERE del='0' AND idkli=$client AND produkt=$product
              AND rand NOT IN ('','0','$rand')
            GROUP BY rand
            HAVING COUNT(DISTINCT ns)=1 AND MIN(COALESCE(ns,'') NOT IN ('','0'))=1
               AND MAX(COALESCE(shetold,'') NOT IN ('','0') OR COALESCE(otk,'')<>'0' OR ".company_invoice_refusal_sql().")=0
               $match
        ) eligible ON eligible.latest_id=s.id
        LEFT JOIN users u ON u.users_id=s.kto
        LEFT JOIN produkti p ON p.id=s.produkt
        WHERE NOT EXISTS (SELECT 1 FROM schet other WHERE other.rand=s.rand AND other.del='0'
            AND (other.idkli<>$client OR other.produkt<>$product))
        ORDER BY CASE WHEN s.y BETWEEN 1 AND 99 THEN s.y+2000 ELSE s.y+0 END DESC,
            s.m+0 DESC, s.d+0 DESC, s.id DESC LIMIT 20");
    $invoices = array();
    while ($row = mysql_fetch_assoc($rows)) {
        $invoices[] = $row;
    }
    $details = invoice_selection_details($invoices, $client, $product);
    $candidates = array();
    foreach ($invoices as $row) {
        $status = $row['akt'] === '1' ? 'Отгружен' : ($row['gotov'] === '1' ? 'Готов' :
            ($row['oplachen'] === '1' || $row['oplachenks'] === '1' ? 'Есть оплата' : 'Выставлен'));
        $detail = $details[$row['rand']];
        $tariffs = array();
        foreach ($detail['tariffs'] as $line) {
            $tariffs[] = array('name' => $line['tariff_name'] ?: 'Тариф не указан',
                'quantity' => $line['kvo'], 'dates' => invoice_selection_renewal_dates($line));
        }
        $candidates[] = array(
            'rand' => $row['rand'], 'number' => $row['ns'],
            'supplier' => preg_replace('/^(?:сч[её]т\s*)?№\s*/iu', '', trim((string)$row['nomerschetks'])),
            'date' => invoice_selection_issue_date($row), 'shipmentMonth' => invoice_selection_shipment_month($row['akt_date']),
            'amount' => (float)$row['price'],
            'supplierAmount' => $row['priceks'] === null || $row['priceks'] === '' ? null : (float)$row['priceks'],
            'status' => $status, 'product' => $row['name'], 'productIcon' => invoice_product_image_url($row),
            'manager' => $row['manager_name'], 'comment' => $detail['comment'],
            'tariffs' => $tariffs, 'url' => voovi_schet_card_url($row),
        );
    }
    return $candidates;
}

function renewal_link_check_chain($source, $targetNumber)
{
    $seen = array($source['ns'] => true);
    $previous = (string)$source['shetold'];
    while ($previous !== '' && $previous !== '0') {
        if ($previous === $targetNumber || isset($seen[$previous])) {
            throw new VooviSchetException('Эта привязка замкнёт цепочку продлений.');
        }
        $seen[$previous] = true;
        $number = mysql_real_escape_string($previous);
        $rows = voovi_schet_query("SELECT rand, shetold FROM schet WHERE ns='$number'
            AND idkli=".(int)$source['idkli']." AND del='0' FOR UPDATE");
        $link = mysql_fetch_assoc($rows);
        $previous = $link ? (string)$link['shetold'] : '';
        while ($row = mysql_fetch_assoc($rows)) {
            if ($row !== $link) { throw new VooviSchetException('В цепочке продлений есть неоднозначный счёт.'); }
        }
    }
}

$user = voovi_schet_authenticated_user();
try {
    $sourceRand = isset($_POST['source']) && is_string($_POST['source']) ? $_POST['source'] : '';
    $targetRand = isset($_POST['target']) && is_string($_POST['target']) ? $_POST['target'] : '';
    $token = isset($_POST['token']) ? $_POST['token'] : '';
    if ($sourceRand === '' || strlen($sourceRand) > 366 || strlen($targetRand) > 366) {
        throw new VooviSchetException('Выберите счета для привязки.');
    }
    voovi_schet_request_key($token, 'link-invoice-renewal:'.$sourceRand, $user);
    if (isset($_POST['action']) && $_POST['action'] === 'search') {
        $source = renewal_link_invoice_rows($sourceRand, false);
        $search = isset($_POST['search']) && is_string($_POST['search']) ? mb_substr(trim($_POST['search']), 0, 100, 'UTF-8') : '';
        echo json_encode(array('candidates' => renewal_link_candidates($source, $search)), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!isset($_POST['action']) || $_POST['action'] !== 'link' || $targetRand === '' || $targetRand === $sourceRand) {
        throw new VooviSchetException('Выберите другой счёт для привязки.');
    }

    voovi_schet_begin_transaction();
    $source = renewal_link_invoice_rows($sourceRand, true);
    $target = renewal_link_invoice_rows($targetRand, true);
    if ($source['idkli'] !== $target['idkli'] || $source['produkt'] !== $target['produkt']) {
        throw new VooviSchetException('Выберите счёт того же клиента по тому же продукту.');
    }
    $sourceNumber = mysql_real_escape_string($source['ns']);
    $sourceSqlRand = mysql_real_escape_string($sourceRand);
    $targetSqlRand = mysql_real_escape_string($targetRand);
    if ($target['shetold'] !== $source['ns']) {
        if (!in_array((string)$target['shetold'], array('', '0'), true)) {
            throw new VooviSchetException('У выбранного счёта уже указан предыдущий счёт.');
        }
        $other = mysql_fetch_assoc(voovi_schet_query("SELECT ns FROM schet WHERE idkli=".(int)$source['idkli']."
            AND shetold='$sourceNumber' AND del='0' AND otk='0' AND rand<>'$sourceSqlRand' LIMIT 1 FOR UPDATE"));
        if ($other) {
            throw new VooviSchetException('На этот счёт уже оформлено продление № '.$other['ns'].'.');
        }
        $pending = voovi_schet_query("SELECT id FROM schet WHERE rand='$sourceSqlRand' AND del='0'
            AND prodlens='0' AND prodlenks='0' AND (
                (tipprod IN ('Сертификат','Сер/Пос') AND dataprod > '0000-00-00')
                OR (tipprod IN ('Поставка','Сер/Пос') AND datasert > '0000-00-00')
            ) LIMIT 1 FOR UPDATE");
        if (!mysql_num_rows($pending)) {
            throw new VooviSchetException('Старый счёт больше не ожидает продления.');
        }
        renewal_link_check_chain($source, $target['ns']);
        voovi_schet_query("UPDATE schet SET shetold='$sourceNumber', prodlen='1' WHERE rand='$targetSqlRand' AND del='0'");
        $saved = renewal_link_invoice_rows($targetRand, true);
        if ($saved['shetold'] !== $source['ns']) {
            throw new VooviSchetException('Для сохранения полного номера предыдущего счёта требуется обновить структуру базы данных.');
        }
    }
    voovi_schet_commit($targetRand);
    echo json_encode(array('ok' => true), JSON_UNESCAPED_UNICODE);
} catch (VooviSchetException $error) {
    voovi_schet_rollback();
    http_response_code(400);
    echo json_encode(array('error' => $error->getMessage()), JSON_UNESCAPED_UNICODE);
}
