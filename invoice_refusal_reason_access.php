<?php
require_once __DIR__.'/schet_identity.php';

function voovi_refusal_reason_admin_allowed($user)
{
    return isset($user['adm']) && (string)$user['adm'] === '1';
}
