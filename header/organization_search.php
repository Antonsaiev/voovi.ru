<?php
require_once __DIR__.'/organization_search_layout.php';

$organizationSearch = array_map(function ($field) {
    return mysql_real_escape_string(isset($_GET[$field]) && is_string($_GET[$field]) ? $_GET[$field] : '');
}, array('kpp', 'ogrn', 'email'));
list($organizationKpp, $organizationOgrn, $organizationEmail) = $organizationSearch;
$organizationTermMatch = voovi_organization_search_term_condition($search_slovo1);
$organizationNameMatch = voovi_organization_search_text_condition('naim', is_string($search_slovo) ? $search_slovo : '');
$organizations = mysql_query("
    SELECT id, naim, inn, kpp
    FROM ogrn
    WHERE $organizationTermMatch
        AND $organizationNameMatch
        AND kpp LIKE '%$organizationKpp%'
        AND ogrn LIKE '%$organizationOgrn%'
        AND email LIKE '%$organizationEmail%'
    LIMIT 20
");
$escape = function ($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
};

if ($organizations === false) {
    http_response_code(500);
    return;
}
if (mysql_num_rows($organizations) === 0) {
    ?>
    <div class="header-search-message">
        <p>Организации не найдены</p>
        <a href="/newogrn.php?id=186&amp;inn=<?php echo rawurlencode($search_slovo1); ?>&amp;kpp=">Создать организацию</a>
    </div>
    <?php
    return;
}

$userId = (int)$userdata['users_id'];
$serviceRows = mysql_query("
    SELECT u.id, u.name
    FROM uslugi u
    WHERE u.del = '0' AND u.go = '1'
        AND EXISTS (SELECT 1 FROM users_access a WHERE a.users = $userId AND a.uslugi = u.id)
    ORDER BY u.name
");
$services = array();
if ($serviceRows) {
    while ($service = mysql_fetch_assoc($serviceRows)) {
        $services[] = $service;
    }
}

while ($organization = mysql_fetch_assoc($organizations)) {
    $organizationId = (int)$organization['id'];
    $serviceMenuId = 'header-search-services-'.$organizationId;
    ?>
    <div class="header-organization-result">
        <a class="header-organization-main" href="/kartklient.php?id=<?php echo $organizationId; ?>">
            <strong><?php echo $escape($organization['naim']); ?></strong>
            <span class="header-organization-details">
                <span>ИНН <?php echo $escape($organization['inn']); ?></span>
                <?php if (!empty($organization['kpp'])) { ?>
                    <span>КПП <?php echo $escape($organization['kpp']); ?></span>
                <?php } ?>
            </span>
        </a>
        <?php if ($services) { ?>
            <button type="button" class="header-organization-action header-organization-service-toggle" aria-controls="<?php echo $serviceMenuId; ?>" aria-expanded="false" aria-label="Выставить счёт" title="Выставить счёт">
                <span class="glyphicon glyphicon-plus" aria-hidden="true"></span>
            </button>
            <ul class="header-organization-services" id="<?php echo $serviceMenuId; ?>" hidden>
                <?php foreach ($services as $service) { ?>
                    <li><button type="button" onclick="countRabbits(<?php echo $organizationId.', '.(int)$service['id']; ?>)"><?php echo $escape($service['name']); ?></button></li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>
    <?php
}
