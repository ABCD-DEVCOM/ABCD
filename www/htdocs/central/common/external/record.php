<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/record.php
 *  Purpose:  Neutral record: the same few fields for a record of any
 *            source and format, used by the OPAC to show external records
 *            in any theme. Also text helpers shared by the readers.
 *
 *  Neutral record:
 *    source    id of the source           format  'marc' | 'dc' | ...
 *    id        id of the record in the source
 *    title     string                     authors   [string]
 *    publisher string                     year      'YYYY' or ''
 *    type      book | article | serial | map | score | video | sound |
 *              image | computer | mixed | object | ''
 *    isbn, issn, doi, subjects  [string]
 *    abstract, language, link   string
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 1)
 *  2026-12-05 rogercgui Non-sorting marks removed from the neutral record (part 5)
 * -------------------------------------------------------------------------
 */

function abcd_ext_record_blank(string $source = '', string $format = ''): array
{
    return [
        'source' => $source, 'format' => $format, 'id' => '', 'title' => '', 'authors' => [],
        'publisher' => '', 'year' => '', 'type' => '', 'isbn' => [], 'issn' => [], 'doi' => [],
        'subjects' => [], 'abstract' => '', 'language' => '', 'link' => '',
    ];
}

/**
 * Removes the ISBD punctuation left at the end of MARC subfields
 * ("Title /", "Paris :") and repeated values.
 */
function abcd_ext_record_tidy(array $record): array
{
    $trim = function ($text) {
        // Non-sorting marks of MARC 21 (U+0098, U+009C: "<El> teleteatro") and other control characters
        $text = preg_replace('/[\x{0080}-\x{009F}\x{0000}-\x{001F}]/u', '', (string) $text) ?? (string) $text;
        $text = trim($text);
        $text = preg_replace('/\s*[\/:;,=]\s*$/u', '', $text) ?? $text;
        // A final period, but not that of an abbreviation such as "Jr."
        if (preg_match('/[^\s.]{3,}\.$/u', $text)) $text = substr($text, 0, -1);
        return trim($text);
    };
    foreach (['title', 'publisher', 'abstract'] as $key) {
        $record[$key] = $trim($record[$key]);
    }
    foreach (['authors', 'subjects', 'isbn', 'issn', 'doi'] as $key) {
        $list = [];
        foreach ($record[$key] as $value) {
            $value = $trim($value);
            if ($value !== '' && !in_array($value, $list, true)) $list[] = $value;
        }
        $record[$key] = $list;
    }
    return $record;
}

/**
 * First year (four digits from 1000 to 2999) of a text.
 */
function abcd_ext_year(string $text): string
{
    return preg_match('/(?<!\d)(1\d{3}|2\d{3})(?!\d)/', $text, $m) ? $m[1] : '';
}

/**
 * First http(s) address of a list.
 */
function abcd_ext_first_link(array $values): string
{
    foreach ($values as $value) {
        $value = trim((string) $value);
        if (preg_match('#^https?://\S+$#i', $value)) return $value;
    }
    return '';
}

/**
 * Text of an XML node, composed (NFC) and with its spaces tidied.
 *
 * Some servers send letters and accents apart ("e" + combining acute);
 * composed, they stay one letter, which ISO-8859-1 databases can keep.
 */
function abcd_ext_clean_text(string $text, bool $collapse = true): string
{
    $text = abcd_ext_compose($text);
    if ($collapse) $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    return $text;
}

/**
 * NFC composition. Uses the intl extension when PHP has it; otherwise
 * composes the accented Latin letters of ISO-8859-1, which covers the
 * databases of ABCD that are not UTF-8.
 */
function abcd_ext_compose(string $text): string
{
    if ($text === '' || !preg_match('/[\x{0300}-\x{036F}]/u', $text)) return $text;
    if (class_exists('Normalizer')) {
        $composed = Normalizer::normalize($text, Normalizer::FORM_C);
        if (is_string($composed)) return $composed;
    }
    static $map = null;
    if ($map === null) {
        $map = [];
        $marks = ["\u{0300}" => 'grave', "\u{0301}" => 'acute', "\u{0302}" => 'circ', "\u{0303}" => 'tilde',
            "\u{0308}" => 'uml', "\u{030A}" => 'ring', "\u{0327}" => 'cedil'];
        $letters = [
            'grave' => ['A' => 'À', 'E' => 'È', 'I' => 'Ì', 'O' => 'Ò', 'U' => 'Ù', 'a' => 'à', 'e' => 'è', 'i' => 'ì', 'o' => 'ò', 'u' => 'ù'],
            'acute' => ['A' => 'Á', 'E' => 'É', 'I' => 'Í', 'O' => 'Ó', 'U' => 'Ú', 'Y' => 'Ý', 'a' => 'á', 'e' => 'é', 'i' => 'í', 'o' => 'ó', 'u' => 'ú', 'y' => 'ý'],
            'circ' => ['A' => 'Â', 'E' => 'Ê', 'I' => 'Î', 'O' => 'Ô', 'U' => 'Û', 'a' => 'â', 'e' => 'ê', 'i' => 'î', 'o' => 'ô', 'u' => 'û'],
            'tilde' => ['A' => 'Ã', 'N' => 'Ñ', 'O' => 'Õ', 'a' => 'ã', 'n' => 'ñ', 'o' => 'õ'],
            'uml' => ['A' => 'Ä', 'E' => 'Ë', 'I' => 'Ï', 'O' => 'Ö', 'U' => 'Ü', 'a' => 'ä', 'e' => 'ë', 'i' => 'ï', 'o' => 'ö', 'u' => 'ü', 'y' => 'ÿ'],
            'ring' => ['A' => 'Å', 'a' => 'å'],
            'cedil' => ['C' => 'Ç', 'c' => 'ç'],
        ];
        foreach ($marks as $mark => $name) {
            foreach ($letters[$name] as $base => $composed) {
                $map[$base . $mark] = $composed;
            }
        }
    }
    return strtr($text, $map);
}

/**
 * UTF-8 text as ISO-8859-1 (characters outside it become "?").
 */
function abcd_ext_to_latin1(string $text): string
{
    $text = abcd_ext_compose($text);
    if (function_exists('mb_convert_encoding')) {
        $previous = mb_substitute_character();
        mb_substitute_character(0x3F);
        $converted = mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
        mb_substitute_character($previous);
        return $converted;
    }
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
        if ($converted !== false) return $converted;
    }
    return $text;
}

/**
 * Neutral record from any record element of an SRU answer.
 */
function abcd_ext_record_from_element(DOMElement $element, array $source): array
{
    require_once __DIR__ . '/marc.php';
    require_once __DIR__ . '/dc.php';
    $id = (string) ($source['id'] ?? '');
    if (abcd_ext_is_marc($element)) {
        return abcd_ext_marc_to_record(abcd_ext_marc_parse($element, $source['marc_format'] ?? 'MARC21'), $id);
    }
    if (abcd_ext_is_dc($element)) {
        return abcd_ext_dc_to_record(abcd_ext_dc_parse($element), $id);
    }
    return abcd_ext_record_blank($id, $element->localName);
}
