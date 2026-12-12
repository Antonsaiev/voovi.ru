<?php
if (empty($person['id']) || empty($userdata['inogrn'])) return;
require_once __DIR__.'/product_proposals.php';

$proposalClient = (int)$person['id'];
$proposalRows = mysql_query(
    "SELECT o.id, o.prod, o.date, o.text, o.kol, o.kto, o.redaktor, o.archived_at, p.name, p.icon, p.tel,
            TRIM(CONCAT_WS(' ', owner.f_name, owner.l_name)) AS responsible,
            TRIM(CONCAT_WS(' ', editor.f_name, editor.l_name)) AS author
     FROM ogtrnprod o
     INNER JOIN produkti p ON p.id=o.prod
     LEFT JOIN users owner ON owner.users_id=o.kto
     LEFT JOIN users editor ON editor.users_id=o.redaktor
     WHERE o.idkli='".$proposalClient."' AND ".product_proposal_visible_sql()." AND p.parent=".(int)$userdata['inogrn']."
     ORDER BY o.id DESC"
);
$proposalTabs = array('current' => 'Текущие', 'archive' => 'Архив');
$proposalLists = array('current' => array(), 'archive' => array());
$seenProducts = array();
if ($proposalRows) {
    $closedStatuses = product_proposal_closed_statuses();
    while ($proposal = mysql_fetch_assoc($proposalRows)) {
        $isLatest = !isset($seenProducts[$proposal['prod']]);
        $seenProducts[$proposal['prod']] = true;
        $closed = product_proposal_has_closed_status($proposal['text'], $closedStatuses);
        $proposal['can_restore'] = $isLatest && $proposal['archived_at'] !== null && !$closed;
        $proposalLists[$isLatest && $proposal['archived_at'] === null && !$closed ? 'current' : 'archive'][] = $proposal;
    }
}
$openProposals = isset($_GET['section']) && $_GET['section'] === 'proposals';
$selectedProposalTab = isset($_GET['proposal_tab']) && $_GET['proposal_tab'] === 'archive' ? 'archive' : 'current';
?>
<h3 class="headerh3 kartklient-section-title">
    <button type="button" class="kartklient-collapse-toggle kartklient-products-toggle<?php if (!$openProposals) echo ' collapsed'; ?>"
        id="kartklientProposalsTitle" data-toggle="collapse" data-target="#kartklientProposals"
        aria-expanded="<?php echo $openProposals ? 'true' : 'false'; ?>" aria-controls="kartklientProposals">
        <span>Предложения по продуктам</span>
        <span class="glyphicon glyphicon-chevron-down" aria-hidden="true"></span>
    </button>
</h3>
<div id="kartklientProposals" class="collapse kartklient-collapse-body<?php if ($openProposals) echo ' in'; ?>"
    aria-labelledby="kartklientProposalsTitle" aria-expanded="<?php echo $openProposals ? 'true' : 'false'; ?>">
    <?php if (!$proposalRows) { ?>
        <p class="product-proposals-empty" role="status">Не удалось загрузить предложения.</p>
    <?php } else { ?>
        <div class="product-proposal-toolbar">
            <div class="kontur-package-tabs" role="tablist" aria-label="Статус предложений">
                <?php foreach ($proposalTabs as $key => $title) { ?>
                    <button type="button" role="tab" class="kontur-package-tab" id="proposal-tab-<?php echo $key; ?>"
                        aria-controls="proposal-panel-<?php echo $key; ?>"
                        aria-selected="<?php echo $key === $selectedProposalTab ? 'true' : 'false'; ?>"
                        tabindex="<?php echo $key === $selectedProposalTab ? '0' : '-1'; ?>">
                        <?php echo $title; ?> <span class="product-proposal-count"><?php echo count($proposalLists[$key]); ?></span>
                    </button>
                <?php } ?>
            </div>
            <a class="btn product-proposal-add" data-proposal-dialog="Новое предложение"
                href="<?php echo kartklient_h(product_proposal_edit_url($proposalClient)); ?>">
                <span aria-hidden="true">+</span> Новое предложение
            </a>
        </div>
        <?php foreach ($proposalTabs as $key => $title) {
            $archived = $key === 'archive';
            ?>
            <div role="tabpanel" id="proposal-panel-<?php echo $key; ?>" aria-labelledby="proposal-tab-<?php echo $key; ?>"
                tabindex="0"<?php if ($key !== $selectedProposalTab) echo ' hidden'; ?>>
                <?php if (!$proposalLists[$key]) { ?>
                    <p class="product-proposals-empty"><?php echo $archived ? 'В архиве пока пусто.' : 'Текущих предложений пока нет.'; ?></p>
                <?php } else { ?>
                    <ul class="product-proposals-list">
                    <?php foreach ($proposalLists[$key] as $proposal) {
                        $date = product_proposal_date($proposal['date']);
                        $comment = product_proposal_comment($proposal['text']);
                        $icon = invoice_product_icon($proposal);
                        $editUrl = kartklient_h(product_proposal_edit_url($proposalClient, $proposal['id']));
                        ?>
                        <li class="product-proposal">
                            <div class="product-proposal-heading">
                                <h4><?php if ($icon !== '') { ?><span aria-hidden="true"><?php echo $icon; ?></span><?php } ?><?php echo kartklient_h($proposal['name']); ?></h4>
                                <?php if ($date !== '') { ?><time class="product-proposal-date" datetime="<?php echo $date; ?>"
                                    title="Дата предложения"><?php echo implode('.', array_reverse(explode('-', $date))); ?></time>
                                <?php } else { ?><span class="product-proposal-date">Дата не указана</span><?php } ?>
                            </div>
                            <dl class="product-proposal-fields">
                                <div><dt>Ответственный</dt><dd><?php echo $proposal['responsible'] !== '' ? kartklient_h($proposal['responsible']) : 'Не указан'; ?></dd></div>
                                <?php if ($proposal['author'] === '' || (int)$proposal['redaktor'] !== (int)$proposal['kto']) { ?>
                                    <div><dt>Автор записи</dt><dd><?php echo $proposal['author'] !== '' ? kartklient_h($proposal['author']) : 'Не указан'; ?></dd></div>
                                <?php } ?>
                                <?php if ($proposal['kol'] !== '') { ?>
                                    <div><dt>Рабочих мест</dt><dd><?php echo kartklient_h($proposal['kol']); ?></dd></div>
                                <?php } ?>
                            </dl>
                            <?php if ($comment !== '') { ?><div class="product-proposal-note"><p><?php echo kartklient_h($comment); ?></p></div><?php } ?>
                            <?php if (!$archived || $proposal['can_restore']) { ?>
                                <div class="product-proposal-actions">
                                    <?php if (!$archived) { ?>
                                        <a class="btn btn-xs" data-proposal-dialog="Изменить предложение" href="<?php echo $editUrl; ?>">Изменить</a>
                                    <?php } ?>
                                    <form method="post" action="<?php echo $editUrl; ?>">
                                        <input type="hidden" name="token" value="<?php echo kartklient_h(voovi_schet_form_token(product_proposal_scope($proposalClient, $proposal['id']), $userdata)); ?>">
                                        <button type="submit" class="btn btn-xs" name="action" value="<?php echo $archived ? 'restore' : 'archive'; ?>"><?php echo $archived ? 'Вернуть в текущие' : 'В архив'; ?></button>
                                    </form>
                                </div>
                            <?php } ?>
                        </li>
                    <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        <?php } ?>
    <?php } ?>
</div>
<?php if ($proposalRows) { ?>
    <dialog class="product-proposal-dialog" id="productProposalDialog" aria-labelledby="productProposalDialogTitle">
        <header>
            <h4 id="productProposalDialogTitle">Новое предложение</h4>
            <button type="button" class="product-proposal-close" aria-label="Закрыть">×</button>
        </header>
        <iframe title="Форма предложения"></iframe>
    </dialog>
    <script src="/js/client-product-proposals.js?v=2" defer></script>
<?php } ?>
