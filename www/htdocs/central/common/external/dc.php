<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/dc.php
 *  Purpose:  Reads Dublin Core records (oai_dc, srw_dc or plain dc
 *            elements) and makes the neutral record of record.php.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 1)
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/record.php';

const ABCD_EXT_DC_ELEMENTS = ['title', 'creator', 'subject', 'description', 'publisher', 'contributor',
    'date', 'type', 'format', 'identifier', 'source', 'language', 'relation', 'coverage', 'rights'];

/**
 * Is this element a Dublin Core record?
 */
function abcd_ext_is_dc(DOMElement $element): bool
{
    if ($element->localName === 'dc') return true;
    foreach ($element->childNodes as $child) {
        if ($child instanceof DOMElement && stripos((string) $child->namespaceURI, 'purl.org/dc/elements') !== false) return true;
    }
    return false;
}

/**
 * Dublin Core element as [element => [values]].
 */
function abcd_ext_dc_parse(DOMElement $element): array
{
    $dc = array_fill_keys(ABCD_EXT_DC_ELEMENTS, []);
    foreach ($element->getElementsByTagName('*') as $node) {
        $name = $node->localName;
        if (!isset($dc[$name])) continue;
        $value = abcd_ext_clean_text($node->textContent);
        if ($value !== '') $dc[$name][] = $value;
    }
    return $dc;
}

/**
 * Neutral record from a Dublin Core array.
 */
function abcd_ext_dc_to_record(array $dc, string $source = ''): array
{
    $record = abcd_ext_record_blank($source, 'dc');
    $record['title'] = $dc['title'][0] ?? '';
    $record['authors'] = $dc['creator'] ?: $dc['contributor'];
    $record['publisher'] = $dc['publisher'][0] ?? '';
    $record['year'] = abcd_ext_year(implode(' ', $dc['date']));
    $record['subjects'] = $dc['subject'];
    $record['abstract'] = $dc['description'][0] ?? '';
    $record['language'] = $dc['language'][0] ?? '';
    $record['type'] = abcd_ext_dc_type(implode(' ', $dc['type']));
    foreach ($dc['identifier'] as $identifier) {
        if (preg_match('/^(?:urn:)?ISBN[:\s]*([0-9Xx-]{10,17})/i', $identifier, $m)) {
            $record['isbn'][] = $m[1];
        } elseif (preg_match('/^(?:urn:)?ISSN[:\s]*(\d{4}-?\d{3}[\dXx])/i', $identifier, $m)) {
            $record['issn'][] = $m[1];
        } elseif (preg_match('#(?:doi:\s*|doi\.org/)(10\.\d{4,9}/\S+)#i', $identifier, $m)) {
            $record['doi'][] = $m[1];
        } elseif ($record['id'] === '' && !preg_match('#^https?://#i', $identifier)) {
            $record['id'] = $identifier;
        }
    }
    $record['link'] = abcd_ext_first_link(array_merge($dc['identifier'], $dc['relation'], $dc['source']));
    if ($record['id'] === '') $record['id'] = $record['link'];
    return abcd_ext_record_tidy($record);
}

/**
 * Kind of material from dc:type (English and French words used by the
 * national libraries, DCMI types).
 */
function abcd_ext_dc_type(string $type): string
{
    $type = strtolower($type);
    $words = [
        'article' => 'article', 'periodical' => 'serial', 'serial' => 'serial', 'journal' => 'serial',
        'publication en série' => 'serial', 'texte imprimé' => 'book', 'monographie' => 'book', 'book' => 'book',
        'text' => 'book', 'texte' => 'book', 'map' => 'map', 'carte' => 'map', 'cartographic' => 'map',
        'score' => 'score', 'partition' => 'score', 'notated music' => 'score', 'moving image' => 'video',
        'vidéo' => 'video', 'video' => 'video', 'sound' => 'sound', 'enregistrement sonore' => 'sound',
        'image' => 'image', 'still image' => 'image', 'software' => 'computer', 'physical object' => 'object',
        'objet' => 'object',
    ];
    foreach ($words as $word => $value) {
        if (strpos($type, $word) !== false) return $value;
    }
    return '';
}
