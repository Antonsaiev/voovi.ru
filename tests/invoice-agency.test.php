<?php
// Run in the local PHP container. The test rolls back its own fixtures.
require __DIR__.'/../conf.php';
require_once __DIR__.'/../invoice_agency_form.php';

function agency_require($condition, $message)
{
    if (!$condition) { throw new RuntimeException($message); }
}

function agency_payload($roles, $positionId = 0, $state = 'expected', $service = 0)
{
    return json_encode(array(array('id'=>$positionId, 'state'=>$state, 'roles'=>$roles,
        'extra'=>0, 'service'=>$service, 'certificates'=>in_array('D', $roles, true) ? 1 : 0)));
}

$seed = str_replace('.', '', uniqid('99', true));
$main = $seed.'1';
$extra = $seed.'2';
$extern = $seed.'3';
$pending = array('state'=>'kontur','bill'=>'','number'=>'','intent'=>true);
$bill = voovi_agency_rows("SELECT BillId,Number FROM bills WHERE status='created' AND Number<>'' LIMIT 1")[0];
$linked = array('state'=>'kontur','bill'=>$bill['BillId'],'number'=>$bill['Number'],'intent'=>false);
$product = (int)voovi_agency_rows('SELECT id FROM produkti LIMIT 1')[0]['id'];
$service = (int)voovi_agency_rows('SELECT id FROM dobusl LIMIT 1')[0]['id'];

voovi_schet_begin_transaction();
try {
    voovi_agency_save($main, $product, $pending, agency_payload(array('S')), false, 1);
    voovi_agency_save($main, $product, $pending, agency_payload(array('S')), false, 1);
    $mainRows = voovi_agency_for_invoice($main);
    agency_require(count($mainRows) === 1 && $mainRows[0]['sagent'] === VOOVI_AGENCY_PENDING, 'Pending S or retry failed');
    agency_require(voovi_agency_context($main, '', '', '')['intent'], 'Creation intent was lost');

    voovi_agency_save($main, $product, $linked, agency_payload(array('S'), $mainRows[0]['id']), true, 1);
    $draftPayload = agency_payload(array('D'), 0, 'expected', $service);
    $saved = voovi_agency_save($extra, $product, $linked, $draftPayload, true, 1);
    $replayed = voovi_agency_save($extra, $product, $linked, $draftPayload, true, 1);
    $extraRows = voovi_agency_for_invoice($extra);
    agency_require($saved === $replayed && count($extraRows) === 1 &&
        $saved[0]['id'] === $extraRows[0]['id'] && $saved[0]['version'] === voovi_agency_version($extraRows[0]),
        'Autosave create retry should return the same id and version');
    agency_require($extraRows[0]['dagent'] === $linked['number'] && (int)$extraRows[0]['shtsert'] === 1 &&
        (int)$extraRows[0]['dob_usl'] === $service, 'D and service failed to persist');
    voovi_agency_save($seed.'4', $product, $linked, agency_payload(array('D')), false, 1);
    agency_require(voovi_agency_roles(voovi_agency_for_invoice($seed.'4')[0]) === array('D'),
        'A shared Kontur bill supports D on another Voovi invoice');

    $editPayload = json_decode(agency_payload(array(), $extraRows[0]['id'], 'none', $service), true);
    $editPayload[0]['version'] = $saved[0]['version'];
    $editPayload = json_encode($editPayload);
    $updated = voovi_agency_save($extra, $product, $linked, $editPayload, true, 1);
    agency_require($updated === voovi_agency_save($extra, $product, $linked, $editPayload, true, 1),
        'Repeating a completed update should return its new version');
    agency_require(voovi_agency_for_invoice($extra)[0]['dagent'] === VOOVI_AGENCY_NONE, 'Explicit no-AV was lost');
    $deletePayload = json_decode(agency_payload(array(), $extraRows[0]['id'], 'unset', $service), true);
    $deletePayload[0]['version'] = $updated[0]['version'];
    $deletePayload = json_encode($deletePayload);
    $deleted = voovi_agency_save($extra, $product, $linked, $deletePayload, true, 1);
    agency_require($deleted[0]['id'] === '0' &&
        $deleted === voovi_agency_save($extra, $product, $linked, $deletePayload, true, 1),
        'Repeating deletion should acknowledge the same result');
    agency_require(!voovi_agency_for_invoice($extra), 'Removed additional position survived saving');
    agency_require(voovi_agency_roles(voovi_agency_for_invoice($main)[0]) === array('S'), 'Another invoice was modified');

    $fixture = voovi_agency_rows("SELECT s.rand,s.produkt FROM schet s
        LEFT JOIN bills_voovi_links l ON l.schet_rand=s.rand
        WHERE s.del='0' AND s.nomerschetks='' AND s.url='' AND l.id IS NULL LIMIT 1")[0];
    $fixtureRand = voovi_agency_quote($fixture['rand']);
    voovi_schet_query('DELETE FROM av WHERE rand='.$fixtureRand);
    voovi_schet_query("UPDATE schet SET prodlen='0',gen='1',kvo='2',Lagent='1',Sagent='0',Dagent='0',".
        "kolD='0',dobprod='0',dobus='0' WHERE del='0' AND rand=".$fixtureRand);
    $newDefaults = voovi_agency_defaults($fixture['rand'], '');
    $lineCount = (int)voovi_agency_rows("SELECT COUNT(*) AS n FROM schet WHERE del='0' AND rand=".$fixtureRand)[0]['n'];
    agency_require($newDefaults['roles'] === array('L','S','D') && $newDefaults['certificates'] === 2 * $lineCount,
        'A new invoice should default to L, S and D with the generation quantity');
    $mainProposal = voovi_agency_proposals('', $fixture['rand'], $fixture['produkt'], array(), array())[0];
    agency_require($mainProposal['roles'] === array('L','D') &&
        $mainProposal['certificates'] === $newDefaults['certificates'],
        'An existing role suggestion should retain D and the quantity from generation');
    voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'],
        array('submitsch'=>'kontur', 'agency_payload'=>'[]'), 1, null);
    $savedMain = voovi_agency_for_invoice($fixture['rand'])[0];
    agency_require(voovi_agency_roles($savedMain) === array('L','S','D') &&
        (int)$savedMain['shtsert'] === $newDefaults['certificates'],
        'A new invoice should persist L, S and D without manager configuration');
    ob_start();
    voovi_agency_render_standalone($fixture['rand'], voovi_agency_invoice_header($fixture['rand']),
        array('users_id'=>1, 'users_hash'=>'test'));
    $html = ob_get_clean();
    agency_require(strpos($html, 'value="D" data-agency-role checked') !== false &&
        strpos($html, 'data-agency-field="certificates" value="'.$newDefaults['certificates'].'"') !== false,
        'The Kontur form should display the saved D role and generation quantity');
    voovi_schet_query('DELETE FROM av WHERE rand='.$fixtureRand);
    voovi_schet_query("UPDATE schet SET prodlen='1' WHERE del='0' AND rand=".$fixtureRand);
    voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'],
        array('submitsch'=>'kontur', 'agency_payload'=>'[]'), 1, null);
    $defaultRows = voovi_agency_for_invoice($fixture['rand']);
    agency_require(count($defaultRows) === 1 && voovi_agency_roles($defaultRows[0]) === array('S','D') &&
        (int)$defaultRows[0]['shtsert'] === $newDefaults['certificates'],
        'Renewal should persist S and D without manager configuration');
    voovi_agency_save($fixture['rand'], $fixture['produkt'], $pending,
        agency_payload(array(), $defaultRows[0]['id'], 'none'), false, 1);
    voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'],
        array('submitsch'=>'kontur', 'agency_payload'=>'[]'), 1, null);
    agency_require(voovi_agency_for_invoice($fixture['rand'])[0]['sagent'] === VOOVI_AGENCY_NONE,
        'Defaulting must preserve explicit no-AV');
    $unset = voovi_agency_save($fixture['rand'], $fixture['produkt'], $pending,
        agency_payload(array(), $defaultRows[0]['id'], 'unset'), false, 1);
    voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'],
        array('submitsch'=>'kontur', 'agency_payload'=>'[]'), 1, null);
    $blank = voovi_agency_for_invoice($fixture['rand'])[0];
    agency_require($unset[0]['id'] === $blank['id'] && !voovi_agency_roles($blank) && $blank['sagent'] === '',
        'Explicit unset remains saved without restoring defaults');

    $number = 'TEST-'.$seed;
    $url = 'https://billy-partners.kontur.ru/SearchResults?searchString='.$number;
    voovi_schet_query('DELETE FROM av WHERE rand='.$fixtureRand);
    voovi_schet_query('DELETE FROM bills_voovi_links WHERE schet_rand='.$fixtureRand);
    voovi_schet_query('UPDATE schet SET nomerschetks='.voovi_agency_quote($number).',url='.
        voovi_agency_quote($url).",priceks='100' WHERE del='0' AND rand=".$fixtureRand);
    $manual = array('submitsch'=>'save', 'nomerschetks'=>$number, 'url'=>$url, 'priceks'=>'100');
    try {
        voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'], $manual, 1, null);
        throw new RuntimeException('Manual Kontur invoice accepted without agency settings');
    } catch (VooviSchetException $error) {
        agency_require(strpos($error->getMessage(), 'АВ не ожидаем') !== false, 'Unexpected validation error');
    }
    voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'],
        $manual + array('agency_payload'=>agency_payload(array('S'))), 1, null);
    agency_require(voovi_agency_for_invoice($fixture['rand'])[0]['sagent'] === $number,
        'Manual Kontur invoice should save expectations before the document appears in the feed');
    voovi_schet_query('DELETE FROM av WHERE rand='.$fixtureRand);
    voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'],
        $manual + array('agency_payload'=>agency_payload(array(), 0, 'none')), 1, null);
    agency_require(voovi_agency_for_invoice($fixture['rand'])[0]['sagent'] === VOOVI_AGENCY_NONE,
        'Manual Kontur invoice should accept explicit no-AV');

    voovi_schet_query('DELETE FROM av WHERE rand='.$fixtureRand);
    $manual['url'] = 'https://supplier.example/invoice';
    voovi_schet_query('UPDATE schet SET url='.voovi_agency_quote($manual['url']).
        " WHERE del='0' AND rand=".$fixtureRand);
    try {
        voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'], $manual, 1, null);
        throw new RuntimeException('Other supplier accepted without explicit selection');
    } catch (VooviSchetException $error) {
        agency_require(strpos($error->getMessage(), 'Счёт не Контура') !== false, 'Unexpected supplier error');
    }
    voovi_agency_save_from_form($fixture['rand'], $fixture['produkt'],
        $manual + array('agency_other_supplier'=>'1', 'agency_payload'=>agency_payload(array('S'))), 1, null);
    agency_require(!voovi_agency_for_invoice($fixture['rand']), 'Other supplier should not require or save AV');

    $other = voovi_agency_context('', '1', $linked['number'], 'https://supplier.example/invoice');
    voovi_agency_save($extern, $product, $other, agency_payload(array('L')), false, 1);
    agency_require(!voovi_agency_for_invoice($extern), 'Another supplier acquired an AV expectation');
} finally {
    voovi_schet_rollback();
}
echo "Invoice agency persistence checks passed\n";
