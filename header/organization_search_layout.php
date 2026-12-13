<?php
function voovi_search_russian_layout_keys()
{
    static $keys;
    if ($keys === null) {
        $english = "\x60qwertyuiop[]asdfghjkl;'zxcvbnm,./~QWERTYUIOP{}ASDFGHJKL:\"ZXCVBNM<>?";
        $russian = 'ёйцукенгшщзхъфывапролджэячсмитьбю.ЁЙЦУКЕНГШЩЗХЪФЫВАПРОЛДЖЭЯЧСМИТЬБЮ,';
        $keys = array_combine(str_split($english), preg_split('//u', $russian, -1, PREG_SPLIT_NO_EMPTY));
    }

    return $keys;
}

function voovi_organization_search_russian_layout($term)
{
    if (!preg_match('/[a-z]/i', $term)) {
        return $term;
    }

    return strtr($term, voovi_search_russian_layout_keys());
}

function voovi_organization_search_text_condition($column, $term)
{
    $original = "$column LIKE '%".mysql_real_escape_string($term)."%'";
    $russian = voovi_organization_search_russian_layout($term);
    if ($russian === $term) {
        return $original;
    }

    return "($original OR $column LIKE '%".mysql_real_escape_string($russian)."%')";
}

function voovi_organization_search_term_condition($term)
{
    if (preg_match('~^\s*([0-9]{10}|[0-9]{12})(?:\s*[-–—/]\s*|\s+)([0-9]{9})(?:\s+.*)?$~usD', $term, $match)) {
        return "inn = '".$match[1]."' AND kpp = '".$match[2]."'";
    }

    if (preg_match('~^\s*([0-9]{10}|[0-9]{12})\s+["«„“]*\p{L}~u', $term, $match)) {
        return "inn = '".$match[1]."'";
    }

    return voovi_organization_search_text_condition("CONCAT(naim, ' ', inn)", $term);
}
