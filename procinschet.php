<?php
# подключаем конфиг
include 'conf.php';
require_once __DIR__.'/schet_identity.php';
$reportUser = voovi_schet_authenticated_user();

$organizations = array();
$savedOrgId = isset($_COOKIE['orgn']) ? intval($_COOKIE['orgn']) : 0;
$selectedOrgId = 0;
$defaultOrgId = 0;
$defaultOrgPriority = 0;
$userId = (int)$reportUser['users_id'];
$organizationQuery = mysql_query("SELECT DISTINCT uslugi.id, uslugi.name
    FROM uslugi
    INNER JOIN users_access ON users_access.uslugi = uslugi.id
    WHERE users_access.users = '".$userId."' AND uslugi.del != '1'
    ORDER BY uslugi.name, uslugi.id");

if ($organizationQuery) {
    while ($organization = mysql_fetch_assoc($organizationQuery)) {
        $organizations[] = $organization;
        if (intval($organization['id']) === $savedOrgId) {
            $selectedOrgId = $savedOrgId;
        }

        // The active company is ИЦ "SAVOIR"; other SAVOIR services are separate organizations.
        $normalizedName = preg_replace('/[\s\p{Z}"\'«»“”„]+/u', '', $organization['name']);
        $priority = 0;
        if (preg_match('/^ИЦSAVOIR$/iu', $normalizedName)) {
            $priority = 2;
        } elseif (strcasecmp($normalizedName, 'SAVOIR') === 0) {
            $priority = 1;
        }
        if ($priority > $defaultOrgPriority) {
            $defaultOrgId = intval($organization['id']);
            $defaultOrgPriority = $priority;
        }
    }
}
if ($defaultOrgId > 0) {
    $selectedOrgId = $defaultOrgId;
}
?>
<link rel="stylesheet" href="/css/invoice-number-copy.css">
<link rel="stylesheet" href="/css/period-report.css?v=8">
<div id="invoice-number-copy-status" class="sr-only" role="status" aria-atomic="true"></div>
<script src="/js/invoice-number-copy.js?v=3"></script>
<div class="period-report">
    <div class="period-toolbar">
        <div class="period-organization">
            <svg class="period-icon" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 21h18M5 21V4a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v17m0-12h4a1 1 0 0 1 1 1v11M8.5 7h.1m3 0h.1m-3.2 4h.1m3 0h.1M9 21v-5h3v5"/>
            </svg>
            <select id="getogr" aria-label="Организация" aria-controls="periodschet">
                <option value="0"<?php if ($selectedOrgId === 0) { echo ' selected'; } ?>>Все организации</option>
                <?php foreach ($organizations as $organization): ?>
                <option value="<?php echo intval($organization['id']); ?>"<?php if (intval($organization['id']) === $selectedOrgId) { echo ' selected'; } ?>><?php echo htmlspecialchars($organization['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div id="periodschet"></div>
</div>
<script>
(function($) {
    var $organization = $('#getogr');
    var $report = $('#periodschet');
    var pending;

    function loadReport() {
        if (pending) pending.abort();
        $report.html('<p class="period-report-note" role="status">Загрузка отчёта…</p>');

        var request = $.ajax({
            url: 'periodschet.php',
            cache: false,
            data: {users: <?php echo $userId; ?>, orgn: $organization.val()}
        });
        pending = request;
        request.done(function(html) {
            if (pending === request) $report.html(html);
        }).fail(function(xhr, status) {
            if (pending === request && status !== 'abort') {
                $report.html('<p class="period-report-note" role="alert">Не удалось загрузить отчёт. Обновите страницу.</p>');
            }
        }).always(function() {
            if (pending === request) pending = null;
        });
    }

    $organization.on('change.period', loadReport);
    loadReport();
})(jQuery);
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.bundle.min.js"></script>
