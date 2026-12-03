<?php
require_once __DIR__.'/schet_identity.php';

const VOOVI_AGENCY_PENDING = 'Ожидаем номер';
const VOOVI_AGENCY_NONE = 'Без АВ';
const VOOVI_AGENCY_INTENT = '@voovi-kontur-create';

function voovi_agency_roles($row)
{
    $roles = array();
    foreach (array('L'=>'pagent', 'S'=>'sagent', 'D'=>'dagent') as $role=>$field) {
        if (!in_array(trim((string)$row[$field]), array('', '0', '-', VOOVI_AGENCY_NONE), true)) {
            $roles[] = $role;
        }
    }
    return $roles;
}

function voovi_agency_version($row)
{
    return hash('sha256', serialize(array(
        (int)$row['os_prod'], (int)$row['dob_prod'], (int)$row['dob_usl'], (int)$row['shtsert'],
        voovi_agency_roles($row), in_array(VOOVI_AGENCY_NONE, array($row['pagent'],$row['sagent'],$row['dagent']), true)
    )));
}

function voovi_agency_role_values($roles, $state, $number, $certificates)
{
    $values = array();
    foreach (array('L'=>'pagent', 'S'=>'sagent', 'D'=>'dagent') as $role=>$field) {
        $values[$field] = $state === 'none' ? VOOVI_AGENCY_NONE : '';
        if ($state === 'expected' && in_array($role, $roles, true)) {
            $values[$field] = $number === '' ? VOOVI_AGENCY_PENDING : $number.($role === 'L' ? 'L' : '');
        }
    }
    $values['shtsert'] = $state === 'expected' && in_array('D', $roles, true) ? $certificates : 0;
    $values['chisrol'] = $state === 'expected' ? count($roles) : 0;
    return $values;
}

function voovi_agency_rows($query)
{
    $result = voovi_schet_query($query);
    $rows = array();
    while ($row = mysql_fetch_assoc($result)) { $rows[] = $row; }
    return $rows;
}

function voovi_agency_quote($value)
{
    return "'".mysql_real_escape_string((string)$value)."'";
}

/** Match manually supplied requisites only when they establish the same Kontur document and payer. */
function voovi_agency_context($rand, $inn, $number, $url, $creating = false)
{
    $number = trim((string)$number);
    if ($number === '0') { $number = ''; }
    $url = trim((string)$url);
    if ($url === '0') { $url = ''; }
    $context = array('state'=>'unknown', 'bill'=>'', 'number'=>'', 'intent'=>false);
    $link = $rand === '' ? null : voovi_agency_rows(
        'SELECT l.BillId, l.legacy_number_before, b.Number, b.status, b.IsVisibleToPartner FROM bills_voovi_links l '.
        'LEFT JOIN bills b ON b.BillId=l.BillId WHERE l.schet_rand='.voovi_agency_quote($rand).' LIMIT 1');
    $link = $link ? $link[0] : null;
    if ($url !== '' && !preg_match('~^https?://billy-partners\.kontur\.ru(?:/|$)~iD', $url)) {
        $context['state'] = 'other';
        return $context;
    }
    $urlNumber = '';
    if ($url !== '' && parse_url($url, PHP_URL_PATH) === '/SearchResults') {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $parameters);
        $urlNumber = isset($parameters['searchString']) && is_string($parameters['searchString']) ?
            trim($parameters['searchString']) : '';
    }
    if ($link && $link['BillId'] && $link['status'] !== null && $link['status'] !== 'deleted' &&
        ($link['status'] === 'created' || $creating || $link['legacy_number_before'] === VOOVI_AGENCY_INTENT ||
            voovi_agency_for_invoice($rand)) &&
        $link['IsVisibleToPartner'] !== '0' && ($number === '' || $number === trim((string)$link['Number'])) &&
        ($url === '' || ($urlNumber !== '' && $urlNumber === trim((string)$link['Number'])) ||
            preg_match('~^/billinfo/'.preg_quote($link['BillId'], '~').'/?$~iD', parse_url($url, PHP_URL_PATH)))) {
        return array('state'=>'kontur', 'bill'=>$link['BillId'], 'number'=>trim((string)$link['Number']), 'intent'=>false,
            'status'=>$link['status']);
    }
    if ($inn && ($number !== '' || $url !== '')) {
        $conditions = array('PayerInn='.voovi_agency_quote($inn), "status='created'",
            "(IsVisibleToPartner IS NULL OR IsVisibleToPartner<>0)", "BillId<>''");
        if ($number !== '') { $conditions[] = 'Number='.voovi_agency_quote($number); }
        if ($url !== '') {
            $parts = parse_url($url);
            $path = isset($parts['path']) ? $parts['path'] : '';
            if (preg_match('~^/billinfo/([a-f0-9-]{36})/?$~iD', $path, $match)) {
                $conditions[] = 'BillId='.voovi_agency_quote($match[1]);
            } elseif ($path === '/SearchResults') {
                if ($urlNumber === '' || ($number !== '' && $number !== $urlNumber)) { return $context; }
                if ($number === '') { $conditions[] = 'Number='.voovi_agency_quote($urlNumber); }
            } else { return $context; }
        }
        $bills = voovi_agency_rows('SELECT BillId, Number FROM bills WHERE '.implode(' AND ', $conditions).' LIMIT 2');
        if (count($bills) === 1) {
            return array('state'=>'kontur', 'bill'=>$bills[0]['BillId'], 'number'=>trim($bills[0]['Number']),
                'intent'=>false, 'status'=>'created');
        }
    }
    if ($link && !$link['BillId'] && $number !== '' && $number === trim((string)$link['legacy_number_before']) && $url === '') {
        return array('state'=>'kontur', 'bill'=>'', 'number'=>'', 'intent'=>false);
    }
    if ($number === '' && $url === '' && ($creating || ($link && $link['legacy_number_before'] === VOOVI_AGENCY_INTENT))) {
        return array('state'=>'kontur', 'bill'=>'', 'number'=>'', 'intent'=>true);
    }
    return $context;
}

function voovi_agency_for_invoice($rand)
{
    return voovi_agency_rows('SELECT id, os_prod, dob_prod, dob_usl, pagent, sagent, dagent, shtsert '.
        'FROM av WHERE rand='.voovi_agency_quote($rand).' ORDER BY id');
}

function voovi_agency_siblings($bill, $rand)
{
    if ($bill === '') { return array(); }
    $rows = voovi_agency_rows('SELECT l.schet_rand, MIN(s.ns) AS ns FROM bills_voovi_links l '.
        "JOIN schet s ON s.rand=l.schet_rand AND s.del='0' WHERE l.BillId=".voovi_agency_quote($bill).
        ' AND l.schet_rand<>'.voovi_agency_quote($rand).' GROUP BY l.schet_rand ORDER BY ns');
    $siblings = array();
    foreach ($rows as $row) {
        $roles = array();
        foreach (voovi_agency_for_invoice($row['schet_rand']) as $position) {
            $roles = array_merge($roles, voovi_agency_roles($position));
        }
        $siblings[] = array('number'=>$row['ns'], 'roles'=>array_values(array_unique($roles)));
    }
    return $siblings;
}

function voovi_agency_save($rand, $product, $context, $body, $confirmed, $userId, $price = '', $previous = null)
{
    if (empty($GLOBALS['voovi_schet_transaction'])) { throw new LogicException('Invoice transaction required'); }
    $from = voovi_agency_quote($rand);
    if ($context['state'] !== 'kontur') {
        if ($previous && $previous['state'] === 'kontur' && $context['state'] === 'other') {
            $active = array_filter(voovi_agency_for_invoice($rand), 'voovi_agency_roles');
            if ($active && !$confirmed) {
                throw new VooviSchetException('Подтвердите отключение ожиданий АВ при смене поставщика.');
            }
            voovi_schet_query("UPDATE av SET pagent='Без АВ',sagent='Без АВ',dagent='Без АВ',chisrol=0,shtsert=0 WHERE rand=".$from);
            voovi_schet_query('DELETE FROM bills_voovi_links WHERE schet_rand='.$from);
        }
        return;
    }
    if ($context['bill'] !== '') {
        // Serialize changes for all Voovi invoices attached to this Kontur bill.
        voovi_schet_query('SELECT id FROM bills WHERE BillId='.voovi_agency_quote($context['bill']).' FOR UPDATE');
    }
    if ($context['intent']) {
        voovi_schet_query('INSERT INTO bills_voovi_links (schet_rand,legacy_number_before) VALUES ('.
            $from.','.voovi_agency_quote(VOOVI_AGENCY_INTENT).') ON DUPLICATE KEY UPDATE id=id');
    } elseif ($context['bill'] !== '') {
        voovi_schet_query('INSERT INTO bills_voovi_links (schet_rand,BillId,legacy_number_before,legacy_amount_before) '.
            'VALUES ('.$from.','.voovi_agency_quote($context['bill']).','.voovi_agency_quote($context['number']).','.
            voovi_agency_quote($price).') ON DUPLICATE KEY UPDATE '.
            'legacy_number_before=IF(BillId<=>VALUES(BillId),legacy_number_before,VALUES(legacy_number_before)), '.
            'legacy_amount_before=IF(BillId<=>VALUES(BillId),legacy_amount_before,VALUES(legacy_amount_before)), '.
            'legacy_published_at=IF(BillId<=>VALUES(BillId),legacy_published_at,NULL), BillId=VALUES(BillId)');
    }
    if ($context['number'] !== '') {
        $pending = voovi_agency_quote(VOOVI_AGENCY_PENDING);
        $number = $context['number'];
        voovi_schet_query('UPDATE av SET pagent=IF(pagent='.$pending.','.voovi_agency_quote($number.'L').',pagent),'.
            'sagent=IF(sagent='.$pending.','.voovi_agency_quote($number).',sagent),'.
            'dagent=IF(dagent='.$pending.','.voovi_agency_quote($number).',dagent),'.
            'schet='.voovi_agency_quote($number).",dobprodschet=IF(dob_prod NOT IN ('','0'),".
            voovi_agency_quote($number.'dob').',dobprodschet) WHERE rand='.$from.
            ' AND (pagent='.$pending.' OR sagent='.$pending.' OR dagent='.$pending.')');
    }
    if (!is_string($body) || $body === '') { return; }
    $submitted = json_decode($body, true);
    if (!is_array($submitted) || count($submitted) > 100) {
        throw new VooviSchetException('Проверьте список ожиданий АВ.');
    }
    $current = array();
    foreach (voovi_agency_for_invoice($rand) as $row) { $current[$row['id']] = $row; }
    $existingSiblingRoles = array();
    if (!$confirmed) {
        foreach (voovi_agency_siblings($context['bill'], $rand) as $sibling) {
            $existingSiblingRoles = array_merge($existingSiblingRoles, $sibling['roles']);
        }
    }
    $touched = array();
    $saved = array();
    foreach ($submitted as $position) {
        if (!is_array($position) || !isset($position['state'], $position['roles'], $position['extra'], $position['service'], $position['certificates'], $position['id']) ||
            !in_array($position['state'], array('expected','none','unset'), true) || !is_array($position['roles'])) {
            throw new VooviSchetException('Проверьте настройку ролей АВ.');
        }
        foreach (array('extra','service','certificates','id') as $field) {
            if (!is_scalar($position[$field]) || !preg_match('/^[0-9]{1,10}$/D', (string)$position[$field])) {
                throw new VooviSchetException('Проверьте позицию и количество ЭЦП.');
            }
        }
        $extra = (int)$position['extra'];
        $service = (int)$position['service'];
        $id = (int)$position['id'];
        $state = $position['state'];
        $certificates = (int)$position['certificates'];
        foreach ($position['roles'] as $role) {
            if (!in_array($role, array('L','S','D'), true)) { throw new VooviSchetException('Неизвестная роль АВ.'); }
        }
        $roles = array_values(array_intersect(array('L','S','D'), $position['roles']));
        if ($id && !isset($current[$id]) && $state === 'unset') {
            $saved[] = array('id'=>'0', 'version'=>'');
            continue;
        }
        if (($state === 'expected' && !$roles) || $certificates > 2147483647 ||
            ($id && (!isset($current[$id]) || isset($touched[$id])))) {
            throw new VooviSchetException('Проверьте роли АВ или обновите карточку счёта.');
        }
        $remove = $state === 'unset' && ($extra || $service || ($id &&
            ((int)$current[$id]['dob_prod'] > 0 || (int)$current[$id]['dob_usl'] > 0)));
        if ($id) {
            if (isset($position['version']) && (!is_string($position['version']) ||
                !hash_equals(voovi_agency_version($current[$id]), $position['version']))) {
                $desired = voovi_agency_role_values($roles, $state, $context['number'], $certificates) +
                    array('os_prod'=>$current[$id]['os_prod'], 'dob_prod'=>$extra, 'dob_usl'=>$service);
                if (!$remove && voovi_agency_version($desired) === voovi_agency_version($current[$id])) {
                    $saved[] = array('id'=>(string)$id, 'version'=>voovi_agency_version($current[$id]));
                    continue;
                }
                throw new VooviSchetException('Ожидание АВ изменилось в другом окне. Обновите счёт.');
            }
            $touched[$id] = true;
        }
        if ($remove) {
            if ($id) {
                voovi_schet_query('DELETE FROM av WHERE id='.$id.' AND rand='.$from);
                unset($current[$id]);
            }
            $saved[] = array('id'=>'0', 'version'=>'');
            continue;
        }
        $rowProduct = $id ? $current[$id]['os_prod'] : $product;
        if (!$id || $extra !== max(0,(int)$current[$id]['dob_prod']) || $service !== max(0,(int)$current[$id]['dob_usl'])) {
            foreach (array('dobprod'=>$extra, 'dobusl'=>$service) as $table=>$lookup) {
                if ($lookup && !voovi_agency_rows('SELECT id FROM '.$table.' WHERE id='.$lookup)) {
                    throw new VooviSchetException('Позиция ожидания отсутствует в справочнике.');
                }
            }
        }
        foreach ($current as $existing) {
            if ((int)$existing['id'] === $id || $existing['os_prod'] !== (string)$rowProduct ||
                (int)$existing['dob_prod'] !== $extra || max(0, (int)$existing['dob_usl']) !== $service) { continue; }
            if (!$id && voovi_agency_roles($existing) === ($state === 'expected' ? $roles : array()) &&
                ($state === 'none') === in_array(VOOVI_AGENCY_NONE,
                    array($existing['pagent'], $existing['sagent'], $existing['dagent']), true) &&
                (int)$existing['shtsert'] === (in_array('D', $roles, true) ? $certificates : 0)) {
                $saved[] = array('id'=>(string)$existing['id'], 'version'=>voovi_agency_version($existing));
                continue 2; // Повтор уже принятой отправки формы.
            }
            if (!$id || (int)$current[$id]['dob_prod'] !== $extra || max(0,(int)$current[$id]['dob_usl']) !== $service) {
                throw new VooviSchetException('Для этой позиции уже есть строка АВ. Измените её.');
            }
        }
        $added = array_diff($roles, $id ? voovi_agency_roles($current[$id]) : array());
        if ($state === 'expected' && array_intersect(array_diff($added, array('D')), $existingSiblingRoles)) {
            throw new VooviSchetException('Такая роль уже указана на связанном счёте Voovi. Подтвердите самостоятельное ожидание.');
        }
        $number = $context['number'];
        $values = voovi_agency_role_values($roles, $state, $number, $certificates);
        $values += array('os_prod'=>$rowProduct, 'dob_prod'=>$extra ? $extra : '', 'dob_usl'=>$service,
            'dobprodschet'=>$extra && $number !== '' ? $number.'dob' : '0', 'rand'=>$rand, 'schet'=>$number,
            'kto'=>$userId);
        $escaped = array_map('voovi_agency_quote', $values);
        if ($id) {
            $sets = array();
            foreach ($escaped as $key=>$value) { $sets[] = '`'.$key.'`='.$value; }
            voovi_schet_query('UPDATE av SET '.implode(',', $sets).' WHERE id='.$id.' AND rand='.$from);
            $current[$id] = $values + array('id'=>$id);
        } else {
            $escaped += array('sht_usl'=>"'0'", 'schetav'=>"''", 'summschet'=>voovi_agency_quote($price));
            voovi_schet_query('INSERT INTO av (`'.implode('`,`', array_keys($escaped)).'`) VALUES ('.implode(',', $escaped).')');
            $id = mysql_insert_id();
            $current[$id] = $values + array('id'=>$id);
        }
        $saved[] = array('id'=>(string)$id, 'version'=>voovi_agency_version($current[$id]));
    }
    return $saved;
}

function voovi_agency_normalize($label)
{
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string)$label)), 'UTF-8');
}

function voovi_agency_product_label($label)
{
    return preg_replace('/^контур[ .-]+/u', '', voovi_agency_normalize($label));
}

function voovi_agency_unique_option($options, $candidates)
{
    $candidates = array_filter(array_map('voovi_agency_normalize', $candidates));
    $matches = array();
    foreach ($options as $id=>$label) {
        if (in_array(voovi_agency_normalize($label), $candidates, true)) { $matches[] = (int)$id; }
    }
    return count($matches) === 1 ? $matches[0] : 0;
}

function voovi_agency_explicit_roles($signal, $allowed)
{
    return array_values(array_filter($allowed, function ($role) use ($signal) {
        return (int)$signal[$role.'agent'] > 0;
    }));
}

function voovi_agency_defaults($rand, $bill)
{
    if ($rand === '') { return array('roles'=>array(), 'certificates'=>0); }
    $rows = voovi_agency_rows("SELECT s.prodlen, s.kvo, (s.gen='1' OR COALESCE(t.gen,'0')='1') AS generation ".
        'FROM schet s LEFT JOIN tarif t ON t.id=CAST(s.prod AS UNSIGNED) WHERE s.rand='.voovi_agency_quote($rand).
        " AND s.del='0'");
    $modes = array();
    $certificates = 0;
    foreach ($rows as $row) {
        $mode = trim($row['prodlen']);
        $modes[$mode === '1' ? 'renewal' : 'new'] = true;
        $quantity = str_replace(',', '.', trim($row['kvo']));
        if ($row['generation'] && preg_match('/^[0-9]+(?:\.0+)?$/D', $quantity)) {
            $certificates += (int)$quantity;
        }
    }
    $roles = $modes ? array('S') : array();
    if (isset($modes['new']) && !isset($modes['renewal'])) { array_unshift($roles, 'L'); }
    if ($certificates > 0 && $certificates <= 2147483647) { $roles[] = 'D'; }
    foreach (voovi_agency_siblings($bill, $rand) as $sibling) {
        $roles = array_values(array_diff($roles, array_diff($sibling['roles'], array('D'))));
    }
    return array('roles'=>$roles, 'certificates'=>in_array('D', $roles, true) ? $certificates : 0);
}

function voovi_agency_proposals($bill, $rand, $product, $products, $services)
{
    $product = (int)$product;
    $proposals = array();
    $signals = $rand === '' ? array() : voovi_agency_rows(
        'SELECT DISTINCT Lagent,Sagent,Dagent,kolD,dobprod,dobus FROM schet WHERE rand='.
        voovi_agency_quote($rand)." AND del='0' AND produkt=".voovi_agency_quote($product));
    $signal = count($signals) === 1 ? $signals[0] : null;
    $defaults = voovi_agency_defaults($rand, $bill);
    if ($signal && !(int)$signal['dobprod'] && !(int)$signal['dobus']) {
        $roles = voovi_agency_explicit_roles($signal, array('L','S','D'));
        if ($roles) {
            if ($defaults['certificates'] && !in_array('D', $roles, true)) { $roles[] = 'D'; }
            $proposals['primary'] = array('extra'=>0,'service'=>0,'accelerated'=>false,
                'title'=>'Основной продукт', 'owned'=>true,
                'certificates'=>$defaults['certificates'] ?: (int)$signal['kolD'], 'roles'=>$roles);
        }
    }
    if (!isset($proposals['primary']) && $defaults['roles']) {
        $proposals['primary'] = $defaults + array('extra'=>0, 'service'=>0,
            'accelerated'=>false, 'title'=>'По типу счёта Voovi', 'owned'=>true, 'invoice_default'=>true);
    }
    if ($bill === '') { return array_values($proposals); }
    $billSql = voovi_agency_quote($bill);
    $main = voovi_agency_rows('SELECT name FROM produkti WHERE id='.$product.' LIMIT 1');
    $mainName = $main ? voovi_agency_product_label($main[0]['name']) : '';
    $items = voovi_agency_rows('SELECT t.id, t.ProductId, t.TariffId, t.TariffName, t.parent_id, t.kind, t.recipient_id, '.
        't.BillTariffId, t.order_package_id, COALESCE(p.CertificatesCount,0) AS certificates, '.
        '(SELECT IF(COUNT(DISTINCT c.name)=1,MIN(c.name),NULL) FROM productskbkontur c WHERE c.BillingProductId=t.ProductId) AS product_name '.
        'FROM bills_tariffs t LEFT JOIN bills_order_packages p ON p.Id=t.order_package_id AND p.BillId=t.BillId '.
        'WHERE t.BillId='.$billSql.' ORDER BY t.position_no,t.id');
    $tariffKeys = array();
    foreach ($items as $item) { $tariffKeys[$item['ProductId'].':'.$item['TariffId']] = true; }
    foreach (voovi_agency_rows('SELECT p.Id, p.ProductId, p.TariffId, p.TariffName, p.MasterOrderPackageId, '.
        'p.CertificatesCount AS certificates, '.
        '(SELECT IF(COUNT(DISTINCT c.name)=1,MIN(c.name),NULL) FROM productskbkontur c WHERE c.BillingProductId=p.ProductId) AS product_name '.
        'FROM bills_order_packages p WHERE p.BillId='.$billSql) as $package) {
        $key = $package['ProductId'].':'.$package['TariffId'];
        if (isset($tariffKeys[$key])) { continue; }
        $package['id'] = 'package:'.$package['Id'];
        $package['parent_id'] = $package['MasterOrderPackageId'];
        $package['kind'] = $package['parent_id'] ? 'modifier' : 'accounting_tariff';
        $items[] = $package;
    }
    if (!$items) { return array_values($proposals); }
    $lines = array();
    foreach (voovi_agency_rows('SELECT t.id, s.ServiceName FROM bills_tariffs t JOIN bills_tariffs_services s '.
        'ON s.BillTariffId=t.BillTariffId WHERE t.BillId='.$billSql) as $line) { $lines[$line['id']][] = $line['ServiceName']; }
    $associated = array();
    if ($rand !== '') {
        foreach (voovi_agency_for_invoice($rand) as $row) {
            $associated[(int)$row['dob_prod'].':'.(int)$row['dob_usl']] = true;
        }
    }
    $shared = (bool)voovi_agency_siblings($bill, $rand);
    $mainCodes = array();
    foreach ($items as $item) {
        if (!$item['parent_id'] && $mainName !== '' && $mainName === voovi_agency_product_label($item['product_name'])) {
            $mainCodes[$item['ProductId']] = true;
        }
    }
    foreach ($items as $item) {
        $extra = !$item['parent_id'] && !isset($mainCodes[$item['ProductId']]) ?
            voovi_agency_unique_option($products, array($item['product_name'], $item['TariffName'])) : 0;
        $candidates = isset($lines[$item['id']]) ? $lines[$item['id']] : array();
        if ($item['parent_id'] || $item['kind'] === 'modifier') { $candidates[] = $item['TariffName']; }
        $service = voovi_agency_unique_option($services, $candidates);
        $accelerated = false;
        foreach (array_merge($candidates, array($item['TariffName'])) as $name) {
            if (preg_match('/^ускоренный выпуск сертификата(?:\s|$)/u', voovi_agency_normalize($name))) {
                $accelerated = true;
            }
        }
        if ($accelerated && !$service) { $service = voovi_agency_unique_option($services, array('Ускоренный выпуск сертификата')); }
        if (!$extra && !$service && !$accelerated) { continue; }
        $key = $extra.':'.$service;
        $proposals[$key.':'.(int)$accelerated] = array(
            'extra'=>$extra, 'service'=>$service, 'accelerated'=>$accelerated,
            'title'=>implode(' · ', array_filter(array($extra ? $products[$extra] : '', $service ? $services[$service] : '',
                $accelerated && !$service ? 'Ускоренный выпуск сертификата' : ''))),
            'owned'=>($key !== '0:0' && isset($associated[$key])) || (!$shared && (bool)$mainCodes),
            'certificates'=>$accelerated ? (int)$item['certificates'] : 0,
            'roles'=>array()
        );
    }
    if ($signal) {
        foreach ($proposals as &$proposal) {
            if (!$proposal['owned'] || !$proposal['accelerated'] || !$proposal['service'] ||
                (int)$signal['dobprod'] !== $proposal['extra'] || (int)$signal['dobus'] !== $proposal['service']) { continue; }
            $proposal['roles'] = voovi_agency_explicit_roles($signal, array('S','D'));
            if ((int)$signal['kolD'] > 0) { $proposal['certificates'] = (int)$signal['kolD']; }
        }
        unset($proposal);
    }
    return array_values($proposals);
}

function voovi_agency_invoice_header($rand)
{
    $rows = voovi_agency_rows('SELECT idkli, inn, produkt, nomerschetks, url, priceks FROM schet WHERE rand='.
        voovi_agency_quote($rand)." AND del='0' ORDER BY id LIMIT 1");
    return $rows ? $rows[0] : null;
}

function voovi_agency_manual_requisites($data)
{
    foreach (array('nomerschetks', 'url', 'priceks') as $field) {
        if (!isset($data[$field]) || !is_string($data[$field]) ||
            trim($data[$field]) === '' || ($field !== 'priceks' && trim($data[$field]) === '0')) {
            return false;
        }
    }
    return true;
}

function voovi_agency_manual_kontur_url($url, $number)
{
    if (!preg_match('~^https?://billy-partners\.kontur\.ru(?:/|$)~iD', $url)) { return false; }
    $path = parse_url($url, PHP_URL_PATH);
    if (preg_match('~^/billinfo/[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}/?$~iD', (string)$path)) {
        return true;
    }
    if ($path !== '/SearchResults') { return false; }
    parse_str((string)parse_url($url, PHP_URL_QUERY), $params);
    return isset($params['searchString']) && is_string($params['searchString']) &&
        trim($params['searchString']) === $number;
}

function voovi_agency_save_from_form($rand, $product, $data, $userId, $previous)
{
    $creating = isset($data['submitsch']) && $data['submitsch'] === 'kontur';
    $manualSave = !$creating && (int)$product !== 319 &&
        (isset($data['submitsch']) || isset($data['submitsave']));
    if (!$manualSave && !isset($data['agency_payload']) && !isset($data['agency_intent'])) { return; }
    $header = voovi_agency_invoice_header($rand);
    if (!$header) { throw new VooviSchetException('Счёт Voovi не найден.'); }
    $manual = $manualSave && voovi_agency_manual_requisites($header);
    $context = voovi_agency_context($rand, $header['inn'], $header['nomerschetks'], $header['url'],
        !empty($data['agency_intent']) || $creating);
    $otherSupplier = $manual && isset($data['agency_other_supplier']) && $data['agency_other_supplier'] === '1';
    if ($otherSupplier) {
        if (preg_match('~^https?://billy-partners\.kontur\.ru(?:/|$)~iD', trim($header['url']))) {
            throw new VooviSchetException('Указана ссылка Контура. Снимите отметку «Счёт не Контура» или исправьте ссылку.');
        }
        $context['state'] = 'other';
    } elseif ($manual && $context['state'] !== 'kontur') {
        if ($context['state'] === 'other') {
            throw new VooviSchetException('Если это счёт другого поставщика, отметьте «Счёт не Контура».');
        }
        $number = trim($header['nomerschetks']);
        if (!voovi_agency_manual_kontur_url(trim($header['url']), $number)) {
            throw new VooviSchetException('Проверьте ссылку и номер счёта Контура.');
        }
        $context = array('state'=>'kontur', 'bill'=>'', 'number'=>$number, 'intent'=>false);
    }
    if (!empty($data['agency_cancel_intent']) && $context['intent'] && $context['bill'] === '') {
        $previous = $context;
        $previous['requisites'] = $header;
        $context['state'] = 'other';
    }
    if ($previous && $previous['state'] === 'kontur' && $context['state'] !== 'kontur' &&
        (trim($header['nomerschetks']) !== trim($previous['requisites']['nomerschetks']) ||
            trim($header['url']) !== trim($previous['requisites']['url']))) {
        $context['state'] = 'other';
    }
    $submitted = !$otherSupplier && isset($data['agency_payload']) ? $data['agency_payload'] : '';
    if ($context['state'] !== 'kontur' && $submitted !== '' && $submitted !== '[]') {
        throw new VooviSchetException('Для сохранения выбранных ролей подтвердите счёт Контура.');
    }
    voovi_agency_save($rand, $product, $context, $submitted, !empty($data['agency_confirmed']),
        $userId, $header['priceks'], $previous);
    if ($context['state'] !== 'kontur') { return; }
    $hasMain = false;
    foreach (voovi_agency_for_invoice($rand) as $row) {
        if ((int)$row['dob_prod'] || (int)$row['dob_usl'] > 0) { continue; }
        $hasMain = true;
        if (!$manual || voovi_agency_roles($row) ||
            in_array(VOOVI_AGENCY_NONE, array($row['pagent'], $row['sagent'], $row['dagent']), true)) { return; }
    }
    if ($manual) {
        throw new VooviSchetException('Выберите «АВ не ожидаем» или «Ждём АВ» и хотя бы одну роль.');
    }
    if ($hasMain) { return; }
    // Preserve a deliberate change back to “Не настроено” within this submission.
    $positions = is_string($submitted) ? json_decode($submitted, true) : null;
    foreach (is_array($positions) ? $positions : array() as $position) {
        if (empty($position['extra']) && empty($position['service'])) { return; }
    }
    $defaults = voovi_agency_defaults($rand, $context['bill']);
    if ($defaults['roles']) {
        $defaults += array('id'=>0, 'state'=>'expected', 'extra'=>0, 'service'=>0);
        voovi_agency_save($rand, $product, $context, json_encode(array($defaults)), false, $userId, $header['priceks']);
    }

}

function voovi_agency_catalogs()
{
    $products = $services = array();
    foreach (voovi_agency_rows('SELECT id,dobprodnaim AS name FROM dobprod ORDER BY dobprodnaim') as $option) {
        $products[$option['id']] = $option['name'];
    }
    foreach (voovi_agency_rows('SELECT id,dobuslnaim AS name FROM dobusl ORDER BY dobuslnaim') as $option) {
        $services[$option['id']] = $option['name'];
    }
    return array($products, $services);
}
