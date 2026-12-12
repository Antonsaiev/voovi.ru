<?php
require_once __DIR__.'/schet_identity.php';

function product_proposal_scope($clientId, $proposalId)
{
    return 'product-proposal:'.$clientId.':'.$proposalId;
}

function product_proposal_url($clientId, $archived = false)
{
    return '/kartklient.php?id='.(int)$clientId.'&section=proposals'.
        ($archived ? '&proposal_tab=archive' : '').'#kartklientProposalsTitle';
}

function product_proposal_edit_url($clientId, $proposalId = 0)
{
    return '/kartkliprod.php?from=proposals&idkli='.(int)$clientId.
        ($proposalId ? '&proposal='.(int)$proposalId : '');
}

function product_proposal_date($value)
{
    return company_invoice_date(str_replace('.', '-', trim((string)$value)), '');
}

function product_proposal_comment($value)
{
    $value = preg_replace('~<br\s*/?>|</(?:p|div)>~i', "\n", (string)$value);
    return trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function product_proposal_visible_sql()
{
    return "(o.redaktor>0 OR TRIM(o.text)<>'' OR TRIM(o.date) NOT IN ('','0','0000-00-00')
             OR TRIM(o.kol) NOT IN ('','0'))";
}

function product_proposal_status_key($label)
{
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $label)), 'UTF-8');
}

function product_proposal_closed_statuses()
{
    $statuses = array('Продлено', 'Уже продлили', 'Продлено/реквизиты не верные', 'Отказ', 'Перешли к конкуренту');
    $result = mysql_query("SELECT name FROM call_status WHERE TRIM(name)<>'' GROUP BY name
        HAVING MIN(CASE WHEN otk='1' THEN 1 ELSE 0 END)=1");
    if ($result) {
        while ($row = mysql_fetch_assoc($result)) $statuses[] = $row['name'];
    }
    return array_fill_keys(array_map('product_proposal_status_key', $statuses), true);
}

function product_proposal_has_closed_status($comment, $closedStatuses)
{
    // Старый обзвон сохранял статус отдельным HTML-префиксом перед комментарием.
    if (!preg_match('~^\s*<b>\s*Статус:\s*</b>\s*([^<\r\n]+)~iu', $comment, $matches)) return false;
    $status = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return isset($closedStatuses[product_proposal_status_key($status)]);
}

function product_proposal_query($sql)
{
    $result = mysql_query($sql);
    if (!$result) {
        error_log('Предложения по продуктам: '.mysql_error());
        throw new RuntimeException('Не удалось сохранить предложение. Повторите попытку.');
    }
    return $result;
}

function product_proposal_save_reminder($client, $product, $owner, $author, $note, $day, $hour, $minute)
{
    list($year, $month, $date) = explode('-', $day);
    $compact = $year.$month.$date;
    $note = mysql_real_escape_string($note);
    product_proposal_query(
        "INSERT INTO napomin (dr,mr,gr,dmg,gor,chr,mir,tipz,tel,mestvs,opis,users,produrl,prod,tip)
         VALUES ('$date','$month','$year','$compact','$compact','$hour','$minute','ssd','*','*','$note',
                 '".(int)$owner."','".(int)$client."','".(int)$product."','/kartklient.php?id=')"
    );
    product_proposal_query("INSERT INTO aktivn (data,deistvie,users) VALUES ('".date('d.m.Y; H:i:s')."','Новая задача','".(int)$author."')");
}
