<?php
require_once __DIR__.'/invoice_agency.php';

function voovi_agency_escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function voovi_agency_select($field, $label, $options, $value)
{
    echo '<label class="agency-field">'.voovi_agency_escape($label).
        '<select class="form-control" data-agency-field="'.$field.'"><option value="0">Выберите из списка</option>';
    foreach ($options as $id=>$name) {
        echo '<option value="'.(int)$id.'"'.((int)$value === (int)$id ? ' selected' : '').'>'.voovi_agency_escape($name).'</option>';
    }
    echo '</select></label>';
}

function voovi_agency_render_row($row, $products, $services)
{
    $roles = voovi_agency_roles($row);
    $state = $roles ? 'expected' : (in_array(VOOVI_AGENCY_NONE, array($row['pagent'],$row['sagent'],$row['dagent']), true) ? 'none' : 'unset');
    ?>
    <fieldset class="agency-position" data-agency-row data-row-id="<?php echo (int)$row['id']; ?>"<?php if ($row['editable_position']) { echo ' data-agency-additional'; } ?>
        data-row-version="<?php echo $row['id'] ? voovi_agency_version($row) : ''; ?>">
        <legend><?php echo voovi_agency_escape($row['title']); ?></legend>
        <div class="agency-controls">
            <?php if ($row['editable_position']) {
                voovi_agency_select('extra', 'Доппродукт', $products, $row['dob_prod']);
                voovi_agency_select('service', 'Допуслуга', $services, $row['dob_usl']); ?>
                <input type="hidden" data-agency-field="state" value="<?php echo $row['id'] ? $state : 'expected'; ?>">
                <button type="button" class="agency-button agency-button-remove" data-agency-remove
                    aria-label="Удалить позицию" title="Удалить позицию"><span aria-hidden="true">×</span></button>
            <?php } else { ?>
                <input type="hidden" data-agency-field="extra" value="0">
                <input type="hidden" data-agency-field="service" value="0">
                <label class="agency-field agency-state-field">Статус
                    <select class="form-control" data-agency-field="state">
                        <option value="unset" disabled hidden<?php if ($state === 'unset') { echo ' selected'; } ?>>Выберите статус</option>
                        <option value="expected"<?php if ($state === 'expected') { echo ' selected'; } ?>>Ждём АВ</option>
                        <option value="none"<?php if ($state === 'none') { echo ' selected'; } ?>>АВ не ожидаем</option>
                    </select>
                </label>
            <?php } ?>
        </div>
        <?php if ($row['editable_position']) { ?>
            <p class="agency-removal" data-agency-removal hidden><?php echo !empty($row['autosave']) ? 'Удаление позиции…' : 'Позиция будет удалена после сохранения.'; ?>
                <button type="button" class="agency-button agency-button-link" data-agency-undo>Отменить</button>
            </p>
        <?php } ?>
        <div class="agency-roles" data-agency-roles>
            <?php foreach (array('L'=>'Привлечение', 'S'=>'Продажа или продление', 'D'=>'Удостоверение личности') as $role=>$title) { ?>
                <label class="agency-role">
                    <input type="checkbox" value="<?php echo $role; ?>" data-agency-role<?php if (in_array($role, $roles, true)) { echo ' checked'; } ?>>
                    <strong class="agency-role-code"><?php echo $role; ?></strong>
                    <span><?php echo $title; ?></span>
                </label>
            <?php } ?>
            <label class="agency-field agency-certificates" data-agency-certificates>Количество ЭЦП
                <input class="form-control" type="number" min="0" max="2147483647" step="1" data-agency-field="certificates" value="<?php echo $row['shtsert'] > 0 ? (int)$row['shtsert'] : ''; ?>">
            </label>
        </div>
        <?php if (!$row['editable_position']) { ?>
            <p class="agency-state-help" data-agency-state-help></p>
        <?php } ?>
    </fieldset>
    <?php
}

function voovi_agency_assets()
{
    ?>
    <link rel="stylesheet" href="/css/invoice-agency.css?v=<?php echo filemtime(__DIR__.'/css/invoice-agency.css'); ?>">
    <script src="/js/invoice-agency.js?v=<?php echo filemtime(__DIR__.'/js/invoice-agency.js'); ?>" defer></script>
    <?php
}

function voovi_agency_render_standalone($rand, $invoice, $user, $context = null)
{
    ?>
    <form method="post" id="invoice-agency">
        <input type="hidden" name="agency_token" value="<?php
            echo voovi_agency_escape(voovi_schet_form_token('invoice-agency:'.$rand, $user)); ?>">
        <?php voovi_agency_render($rand, $invoice['produkt'], $invoice['idkli'], $invoice['inn'],
            $invoice['nomerschetks'], $invoice['url'], $user, false, $context); ?>
    </form>
    <?php
}

function voovi_agency_render($rand, $product, $clientId, $inn, $number, $url, $user, $embedded, $context = null)
{
    if ($context === null) { $context = voovi_agency_context($rand, $inn, $number, $url); }
    $rows = $rand === '' ? array() : voovi_agency_for_invoice($rand);
    if (!$embedded && !$rows && $context['state'] !== 'kontur') { return; }
    $rowsWereSaved = (bool)$rows;
    $retryPayload = isset($_POST['agency_payload']) && is_string($_POST['agency_payload']) &&
        is_array(json_decode($_POST['agency_payload'], true)) ? $_POST['agency_payload'] : '[]';
    $otherSupplier = isset($_POST['submitsch']) || isset($_POST['submitsave']) ?
        !empty($_POST['agency_other_supplier']) : $rand !== '' && $context['state'] === 'other';
    list($products, $services) = voovi_agency_catalogs();
    $names = array();
    $mainIds = array((int)$product);
    foreach ($rows as $row) { $mainIds[] = (int)$row['os_prod']; }
    foreach (voovi_agency_rows('SELECT id,name FROM produkti WHERE id IN ('.implode(',', array_unique($mainIds)).')') as $item) {
        $names[$item['id']] = $item['name'];
    }
    $blank = array('id'=>0,'os_prod'=>$product,'dob_prod'=>0,'dob_usl'=>0,'pagent'=>'','sagent'=>'','dagent'=>'','shtsert'=>0);
    $siblings = voovi_agency_siblings($context['bill'], $rand);
    $proposals = voovi_agency_proposals($context['bill'], $rand, $product, $products, $services);
    $hasMain = false;
    foreach ($rows as $row) {
        if ((int)$row['os_prod'] === (int)$product && !(int)$row['dob_prod'] && (int)$row['dob_usl'] <= 0) { $hasMain = true; }
    }
    if (!$hasMain) { array_unshift($rows, $blank); }
    ?>
    <section class="invoice-agency" data-invoice-agency
        data-state="<?php echo voovi_agency_escape($context['state']); ?>"
        data-bill="<?php echo voovi_agency_escape($context['bill']); ?>"
        data-pending="<?php echo $context['state'] === 'kontur' && $context['number'] === '' ? '1' : '0'; ?>"
        data-embedded="<?php echo $embedded ? '1' : '0'; ?>"
        data-client="<?php echo (int)$clientId; ?>"
        data-product="<?php echo (int)$product; ?>"
        data-rand="<?php echo voovi_agency_escape($rand); ?>"
        data-token="<?php echo voovi_agency_escape(voovi_schet_form_token('agency-context:'.$clientId.':'.$rand.':'.(int)$product, $user)); ?>"
        data-siblings="<?php echo voovi_agency_escape(json_encode($siblings)); ?>"
        data-proposals="<?php echo voovi_agency_escape(json_encode($proposals)); ?>"
        data-retry="<?php echo voovi_agency_escape($retryPayload); ?>"
        data-creating="<?php echo $context['intent'] ? '1' : '0'; ?>"
        data-has-roles="<?php echo array_filter($rows, 'voovi_agency_roles') ? '1' : '0'; ?>">
        <input type="hidden" name="agency_payload" data-agency-payload>
        <input type="hidden" name="agency_confirmed" value="0" data-agency-confirmed>
        <input type="hidden" name="agency_intent" value="0" data-agency-intent>
        <input type="hidden" name="agency_cancel_intent" value="0" data-agency-cancel-intent>
        <?php if ($embedded) { ?>
            <label class="agency-other-supplier" data-agency-other-option hidden>
                <input class="agency-switch-input" type="checkbox" role="switch" name="agency_other_supplier"
                    value="1" data-agency-other-supplier<?php if ($otherSupplier) { echo ' checked'; } ?>>
                <span class="agency-switch-track" aria-hidden="true"></span>
                <span>Счёт не Контура</span>
            </label>
        <?php } ?>
        <div data-agency-panel<?php if ($embedded || ($context['state'] !== 'kontur' && !$rowsWereSaved)) { echo ' hidden'; } ?>>
            <header class="agency-heading">
                <h3>Ожидания АВ от Контура</h3>
                <p class="agency-status" data-agency-status aria-live="polite"><?php
                if ($context['state'] === 'kontur' && $context['number'] === '') { echo 'Счёт Контура оформляется. Роли можно сохранить до получения номера.'; }
                elseif ($context['state'] !== 'kontur') { echo 'Чтобы изменить ожидания, подтвердите счёт Контура.'; }
                ?></p>
            </header>
            <details class="agency-siblings" data-agency-siblings<?php if (!$siblings) { echo ' hidden'; } ?>>
                <summary>Другие счета Voovi <span class="agency-count" data-agency-sibling-count><?php echo count($siblings); ?></span></summary>
                <ul><?php foreach ($siblings as $sibling) { ?><li><?php
                    echo voovi_agency_escape($sibling['number'].' — '.($sibling['roles'] ? implode(', ', $sibling['roles']) : 'без настроенных ролей'));
                ?></li><?php } ?></ul>
            </details>
            <div class="agency-positions" data-agency-rows>
                <?php foreach ($rows as $row) {
                    $row['editable_position'] = (int)$row['dob_prod'] > 0 || (int)$row['dob_usl'] > 0;
                    $row['title'] = $row['editable_position'] ? 'Дополнительная позиция' :
                        (isset($names[$row['os_prod']]) ? $names[$row['os_prod']] : 'Основной продукт');
                    $row['autosave'] = !$embedded;
                    voovi_agency_render_row($row,$products,$services);
                } ?>
            </div>
            <template data-agency-template><?php voovi_agency_render_row($blank + array('editable_position'=>true,'title'=>'Дополнительная позиция','autosave'=>!$embedded),$products,$services); ?></template>
            <p class="agency-error" data-agency-error role="alert" hidden></p>
            <footer class="agency-actions">
                <button type="button" class="agency-button agency-button-secondary" data-agency-add><span aria-hidden="true">+</span> Добавить позицию</button>
                <button type="button" class="agency-button agency-button-link" data-agency-cancel hidden>Отменить оформление в Контуре</button>
                <span class="agency-dirty" data-agency-dirty aria-live="polite" hidden>Есть изменения</span>
                <?php if (!$embedded) { ?>
                    <button type="button" class="agency-button agency-button-link" data-agency-retry hidden>Повторить</button>
                <?php } ?>
            </footer>
        </div>
    </section>
    <?php
}
