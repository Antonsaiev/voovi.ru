<?php
function voovi_kontur_package_action($params) {
    $action = isset($params['kontur_action']) ? $params['kontur_action'] : '';
    $package = isset($params['kontur_package']) ? $params['kontur_package'] : '';
    if (!is_string($action) || voovi_kontur_package_action_label($action) === '' || !is_string($package) ||
        !preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/i', $package)) {
        return array();
    }
    return array('kontur_action' => $action, 'kontur_package' => strtolower($package));
}

function voovi_kontur_package_action_label($action) {
    $labels = array(
        'renew' => 'Продлить',
        'early_renew' => 'Продлить досрочно',
        'rebuy' => 'Докупить',
        'change' => 'Сменить тариф',
    );
    return isset($labels[$action]) ? $labels[$action] : '';
}
