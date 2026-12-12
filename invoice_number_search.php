<?php
function voovi_invoice_search_term($value)
{
    if (!is_string($value)) return '';
    $value = preg_replace('/^(?:сч[её]т\s*)?№?\s*/iu', '', trim($value));
    $value = preg_replace('/\s+/u', '', (string)$value);
    return str_replace('а', 'a', mb_strtolower((string)$value, 'UTF-8'));
}

function voovi_invoice_search_literal($value)
{
    return mysql_real_escape_string(strtr($value, array('=' => '==', '%' => '=%', '_' => '=_')));
}

function voovi_invoice_search_kontur_sql($column)
{
    return "REPLACE(REPLACE(REPLACE(REPLACE(LOWER($column), 'счет', ''), 'счёт', ''), '№', ''), ' ', '')";
}

function voovi_invoice_search_match_sql($table, $operator, $value)
{
    $local = "REPLACE(LOWER($table.ns), 'а', 'a')";
    $external = "REPLACE(".voovi_invoice_search_kontur_sql("$table.nomerschetks").", 'а', 'a')";
    $escape = $operator === 'LIKE' ? " ESCAPE '='" : '';
    return "(($table.nomerschet <> 'В КС' AND $local $operator '$value'$escape)"
        ." OR $external $operator '$value'$escape)";
}

function voovi_invoice_search_number_rank($number, $term)
{
    $number = voovi_invoice_search_term($number);
    if ($number === $term) return 3;
    $position = strpos($number, $term);
    if ($position === false) return 0;
    return $position === 0 ? 2 : 1;
}
