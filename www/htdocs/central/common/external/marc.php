<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/marc.php
 *  Purpose:  Reads MARCXML records (MARC 21 slim and MARCXchange, MARC 21
 *            or UNIMARC) into a simple array, makes the neutral record of
 *            record.php from it, and writes it as the text that the
 *            Z39.50 import of the cataloguing already reads
 *            ("245 10^aTitle^bSubtitle"), so the conversion tables
 *            z3950.cnv of each database are used as they are.
 *
 *  MARC array:
 *    ['format' => 'MARC21'|'UNIMARC', 'leader' => '...',
 *     'fields' => [['tag' => '001', 'value' => '...'],
 *                  ['tag' => '245', 'ind1' => '1', 'ind2' => '0',
 *                   'subfields' => [['a', 'Title'], ['b', 'Subtitle']]]]]
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 1)
 *  2026-12-05 rogercgui Local fields with letters (AVA of Alma) left out of the copy
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/record.php';

/**
 * Is this element a MARC record (or a collection of them)?
 */
function abcd_ext_is_marc(DOMElement $element): bool
{
    $ns = (string) $element->namespaceURI;
    if (stripos($ns, 'MARC21/slim') !== false || stripos($ns, 'marcxchange') !== false) return true;
    if ($element->localName === 'record' || $element->localName === 'collection') {
        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement && in_array($child->localName, ['leader', 'controlfield', 'datafield', 'record'], true)) return true;
        }
    }
    return false;
}

/**
 * MARCXML element as a MARC array.
 *
 * @param string $format 'MARC21' or 'UNIMARC' when the source says so;
 *                       MARCXchange records may say it themselves
 */
function abcd_ext_marc_parse(DOMElement $element, string $format = 'MARC21'): array
{
    // A collection: take its first record
    if ($element->localName === 'collection') {
        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'record') {
                $element = $child;
                break;
            }
        }
    }
    $own = strtoupper($element->getAttribute('format'));
    if ($own === 'UNIMARC' || $own === 'MARC21') $format = $own;
    $marc = ['format' => strtoupper($format) === 'UNIMARC' ? 'UNIMARC' : 'MARC21', 'leader' => '', 'fields' => []];
    foreach ($element->childNodes as $node) {
        if (!$node instanceof DOMElement) continue;
        switch ($node->localName) {
            case 'leader':
                $marc['leader'] = abcd_ext_clean_text($node->textContent, false);
                break;
            case 'controlfield':
                $marc['fields'][] = ['tag' => $node->getAttribute('tag'), 'value' => abcd_ext_clean_text($node->textContent, false)];
                break;
            case 'datafield':
                $field = [
                    'tag' => $node->getAttribute('tag'),
                    'ind1' => substr($node->getAttribute('ind1') . ' ', 0, 1),
                    'ind2' => substr($node->getAttribute('ind2') . ' ', 0, 1),
                    'subfields' => [],
                ];
                foreach ($node->childNodes as $sub) {
                    if ($sub instanceof DOMElement && $sub->localName === 'subfield') {
                        $field['subfields'][] = [$sub->getAttribute('code'), abcd_ext_clean_text($sub->textContent)];
                    }
                }
                $marc['fields'][] = $field;
                break;
        }
    }
    return $marc;
}

/**
 * Values of a field: one string per occurrence, the given subfields joined
 * by spaces ('' = the value of a control field).
 */
function abcd_ext_marc_values(array $marc, string $tag, string $codes = 'a'): array
{
    $values = [];
    foreach ($marc['fields'] as $field) {
        if ($field['tag'] !== $tag) continue;
        if (isset($field['value'])) {
            $values[] = $field['value'];
            continue;
        }
        $parts = [];
        foreach ($field['subfields'] as [$code, $value]) {
            if ($codes === '' || strpos($codes, (string) $code) !== false) $parts[] = $value;
        }
        $text = trim(implode(' ', $parts));
        if ($text !== '') $values[] = $text;
    }
    return $values;
}

/**
 * Subfield values of the fields with a tag, as [[code, value], ...] per
 * occurrence (for checks such as 024 $2 doi).
 */
function abcd_ext_marc_fields(array $marc, string $tag): array
{
    $list = [];
    foreach ($marc['fields'] as $field) {
        if ($field['tag'] === $tag && isset($field['subfields'])) $list[] = $field;
    }
    return $list;
}

function abcd_ext_marc_subfield(array $field, string $code): string
{
    foreach ($field['subfields'] as [$c, $value]) {
        if ($c === $code) return $value;
    }
    return '';
}

/**
 * Neutral record (record.php) from a MARC array.
 */
function abcd_ext_marc_to_record(array $marc, string $source = ''): array
{
    $record = abcd_ext_record_blank($source, 'marc');
    $first = function (array $values) {
        return $values[0] ?? '';
    };

    if ($marc['format'] === 'UNIMARC') {
        $record['id'] = $first(abcd_ext_marc_values($marc, '001', ''));
        $record['title'] = $first(abcd_ext_marc_values($marc, '200', 'ae'));
        // UNIMARC names: $a entry element, $b rest of the name ("Assis, Machado de")
        foreach (['700', '701', '702', '710', '711', '712'] as $tag) {
            foreach (abcd_ext_marc_fields($marc, $tag) as $field) {
                $name = trim(abcd_ext_marc_subfield($field, 'a'));
                $rest = trim(abcd_ext_marc_subfield($field, 'b'));
                if ($name !== '') $record['authors'][] = $rest !== '' ? $name . ', ' . $rest : $name;
            }
        }
        $record['publisher'] = $first(array_merge(abcd_ext_marc_values($marc, '210', 'c'), abcd_ext_marc_values($marc, '214', 'c')));
        $record['year'] = abcd_ext_year(implode(' ', array_merge(abcd_ext_marc_values($marc, '210', 'd'), abcd_ext_marc_values($marc, '214', 'd'))));
        if ($record['year'] === '') {
            $general = $first(abcd_ext_marc_values($marc, '100', 'a'));
            $record['year'] = abcd_ext_year(substr($general, 9, 4));
        }
        $record['isbn'] = abcd_ext_marc_values($marc, '010', 'a');
        $record['issn'] = abcd_ext_marc_values($marc, '011', 'a');
        foreach (['600', '601', '602', '604', '605', '606', '607', '608'] as $tag) {
            $record['subjects'] = array_merge($record['subjects'], abcd_ext_marc_values($marc, $tag, 'a'));
        }
        $record['abstract'] = $first(abcd_ext_marc_values($marc, '330', 'a'));
        $record['language'] = $first(abcd_ext_marc_values($marc, '101', 'a'));
        $record['link'] = abcd_ext_first_link(array_merge(abcd_ext_marc_values($marc, '856', 'u'), abcd_ext_marc_values($marc, '003', '')));
        $record['type'] = abcd_ext_marc_type($marc['leader']);
    } else {
        $record['id'] = $first(abcd_ext_marc_values($marc, '001', ''));
        $record['title'] = $first(abcd_ext_marc_values($marc, '245', 'abnp'));
        foreach (['100', '110', '111', '700', '710', '711'] as $tag) {
            $record['authors'] = array_merge($record['authors'], abcd_ext_marc_values($marc, $tag, 'a'));
        }
        $record['publisher'] = $first(array_merge(abcd_ext_marc_values($marc, '264', 'b'), abcd_ext_marc_values($marc, '260', 'b')));
        $record['year'] = abcd_ext_year(implode(' ', array_merge(abcd_ext_marc_values($marc, '264', 'c'), abcd_ext_marc_values($marc, '260', 'c'))));
        if ($record['year'] === '') {
            $fixed = $first(abcd_ext_marc_values($marc, '008', ''));
            $record['year'] = abcd_ext_year(substr($fixed, 7, 4));
        }
        foreach (abcd_ext_marc_values($marc, '020', 'a') as $isbn) {
            $record['isbn'][] = preg_replace('/\s.*$/', '', $isbn);
        }
        $record['issn'] = abcd_ext_marc_values($marc, '022', 'a');
        foreach (abcd_ext_marc_fields($marc, '024') as $field) {
            if (strtolower(abcd_ext_marc_subfield($field, '2')) === 'doi') $record['doi'][] = abcd_ext_marc_subfield($field, 'a');
        }
        foreach (['600', '610', '611', '630', '650', '651'] as $tag) {
            $record['subjects'] = array_merge($record['subjects'], abcd_ext_marc_values($marc, $tag, 'a'));
        }
        $record['abstract'] = $first(abcd_ext_marc_values($marc, '520', 'a'));
        $fixed = $first(abcd_ext_marc_values($marc, '008', ''));
        $record['language'] = trim(substr($fixed, 35, 3));
        $record['link'] = abcd_ext_first_link(abcd_ext_marc_values($marc, '856', 'u'));
        $record['type'] = abcd_ext_marc_type($marc['leader']);
    }
    return abcd_ext_record_tidy($record);
}

/**
 * Kind of material from leader positions 06 and 07 (MARC 21 and UNIMARC
 * use close codes for the common cases).
 */
function abcd_ext_marc_type(string $leader): string
{
    $type = substr($leader, 6, 1);
    $level = substr($leader, 7, 1);
    if ($level === 's') return 'serial';
    switch ($type) {
        case 'a':
        case 't':
        case 'b':
            return $level === 'a' ? 'article' : 'book';
        case 'c':
        case 'd':
            return 'score';
        case 'e':
        case 'f':
            return 'map';
        case 'g':
            return 'video';
        case 'i':
        case 'j':
            return 'sound';
        case 'k':
            return 'image';
        case 'm':
        case 'l':
            return 'computer';
        case 'p':
            return 'mixed';
        case 'r':
            return 'object';
    }
    return '';
}

/**
 * MARC array as the text read by the Z39.50 import of the cataloguing
 * (dataentry/z3950_copy.php): leader positions as 3005, 3006, 3007, 3017,
 * 3018 and 3019, then one line per field:
 *   001 12345
 *   245 10^aTitle^bSubtitle
 *
 * @param string $charset charset of the target database ('UTF-8' or
 *                        another value for ISO-8859-1)
 */
function abcd_ext_marc_to_abcd(array $marc, string $charset = 'UTF-8'): string
{
    $leader = str_pad($marc['leader'], 24);
    $lines = [
        '3005 ' . substr($leader, 5, 1),
        '3006 ' . substr($leader, 6, 1),
        '3007 ' . substr($leader, 7, 1),
        '3017 ' . substr($leader, 17, 1),
        '3018 ' . substr($leader, 18, 1),
        '3019 ' . substr($leader, 19, 1),
    ];
    // ^ separates the subfields in ISIS: it cannot be inside a value
    $clean = function ($text) {
        return str_replace(['^', "\r", "\n"], [' ', ' ', ' '], (string) $text);
    };
    foreach ($marc['fields'] as $field) {
        // ISIS tags are numbers: local fields such as AVA, AVE (availability
        // added by Alma) cannot be stored and stop the copy
        if (!preg_match('/^[0-9]{3}$/', (string) $field['tag'])) continue;
        if (isset($field['value'])) {
            $lines[] = $field['tag'] . ' ' . $clean($field['value']);
            continue;
        }
        $line = $field['tag'] . ' ' . $field['ind1'] . $field['ind2'];
        foreach ($field['subfields'] as [$code, $value]) {
            $line .= '^' . $code . $clean($value);
        }
        $lines[] = $line;
    }
    $text = implode("\n", $lines) . "\n";
    if (strtoupper($charset) !== 'UTF-8') $text = abcd_ext_to_latin1($text);
    return $text;
}
