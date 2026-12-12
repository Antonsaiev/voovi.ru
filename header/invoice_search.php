<?php
require_once dirname(__DIR__).'/invoice_number_search.php';
$term = voovi_invoice_search_term(isset($_GET['q']) ? $_GET['q'] : '');

if ((int)$userdata['tip'] >= 87) {
    http_response_code(403);
    return;
}
if (mb_strlen($term, 'UTF-8') < 3 || mb_strlen($term, 'UTF-8') > 100) {
    echo '<div class="header-search-message">Введите от 3 до 100 символов номера счёта</div>';
    return;
}

$numberLiteral = voovi_invoice_search_literal($term);
$departments = mysql_real_escape_string($userdata['dotdel']);
$userId = (int)$userdata['users_id'];
$konturNumber = voovi_invoice_search_kontur_sql('s.nomerschetks');
$exactMatch = voovi_invoice_search_match_sql('s', '=', mysql_real_escape_string($term));
$prefixMatch = voovi_invoice_search_match_sql('s', 'LIKE', $numberLiteral.'%');
$partialMatch = voovi_invoice_search_match_sql('s', 'LIKE', '%'.$numberLiteral.'%');
$matches = mysql_query("
    SELECT s.ns, s.rand, s.ogrn, s.idkli, s.lico, s.gr, s.nomerschet, s.produkt, s.inn,
        s.name, s.oplachen, s.oplachenks, s.akt, $konturNumber AS kontur_number
    FROM (
        SELECT COALESCE(MAX(CASE WHEN $exactMatch THEN s.id END),
                        MAX(CASE WHEN $prefixMatch THEN s.id END), MAX(s.id)) AS id,
            MAX(CASE WHEN $exactMatch THEN 2 WHEN $prefixMatch THEN 1 ELSE 0 END) AS match_rank
        FROM schet s
        STRAIGHT_JOIN produkti p ON p.id = s.produkt
        WHERE s.del = '0' AND s.cher = '0' AND s.otk = '0'
            AND s.rand REGEXP '^[1-9][0-9]*$'
            AND s.otdel <> ''
            AND CHAR_LENGTH('$departments') - CHAR_LENGTH(REPLACE('$departments', s.otdel, '')) = CHAR_LENGTH(s.otdel)
            AND EXISTS (
                SELECT 1 FROM users_access a WHERE a.users = '$userId' AND a.uslugi = p.parent
            )
            AND $partialMatch
        GROUP BY s.rand
        ORDER BY match_rank DESC, id DESC
        LIMIT 6
    ) ranked
    INNER JOIN schet s ON s.id = ranked.id
    ORDER BY ranked.match_rank DESC, ranked.id DESC
");

if ($matches === false) {
    http_response_code(500);
    return;
}
if (mysql_num_rows($matches) === 0) {
    echo '<div class="header-search-message">Счета не найдены</div>';
    return;
}

echo '<div class="header-search-results">';
while ($invoice = mysql_fetch_assoc($matches)) {
    $number = $invoice['nomerschet'] !== 'В КС' && $invoice['ns'] !== '0' ? $invoice['ns'] : '';
    $kontur = $invoice['kontur_number'] !== '0' ? $invoice['kontur_number'] : '';
    if ($kontur !== '' && ($number === '' ||
        voovi_invoice_search_number_rank($kontur, $term) > voovi_invoice_search_number_rank($number, $term))) {
        $number = $kontur;
    }

    $query = http_build_query(array(
        'id' => 1,
        'rand' => $invoice['rand'],
        'p' => 0,
        'ogrn' => $invoice['ogrn'],
        'kli' => $invoice['idkli'],
        'lico' => $invoice['lico'],
        'gr' => $invoice['gr'],
        'nomerschet' => $invoice['nomerschet'],
        'produkt' => $invoice['produkt'],
        'inn' => $invoice['inn']
    ), '', '&');
    $paid = $invoice['oplachen'] === '1' || $invoice['oplachenks'] === '1';
    $status = $invoice['akt'] === '1' ? 'Отгружен' : ($paid ? 'Оплачен' : 'Не оплачен');
    echo '<a class="header-invoice-result" href="/komnete.php?'.htmlspecialchars($query, ENT_QUOTES, 'UTF-8').'">'
        .'<strong>'.htmlspecialchars($number, ENT_QUOTES, 'UTF-8').'</strong>'
        .'<span>'.htmlspecialchars($invoice['name'], ENT_QUOTES, 'UTF-8').'</span>'
        .'<small>'.$status.'</small></a>';
}
echo '</div>';
