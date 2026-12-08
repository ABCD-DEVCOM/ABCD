<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/external.php
 *  Purpose:  Entry point of the external sources library, used by the
 *            cataloguing (import by SRU) and by the OPAC (other sources).
 *
 *            require_once ".../central/common/external/external.php";
 *            $source = abcd_ext_source('loc', 'catalog');
 *            $found = abcd_ext_search($source, ['title' => 'dom casmurro']);
 *            foreach ($found['records'] as $record) echo $record['title'];
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 1)
 *  2026-12-04 rogercgui abcd_ext_count() for the OPAC (external sources, part 4)
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/record.php';
require_once __DIR__ . '/marc.php';
require_once __DIR__ . '/dc.php';
require_once __DIR__ . '/sru.php';
require_once __DIR__ . '/sources.php';

/**
 * Searches a source and returns neutral records.
 *
 * @param array $source   a source from abcd_ext_source()
 * @param array $criteria ['any' => ..., 'title' => ..., 'author' => ...,
 *                        'subject' => ..., 'isbn' => ..., 'issn' => ...]
 * @param array $options  start, max, format ('marc' | 'dc'), timeout,
 *                        boolean ('and' | 'or'), keep_marc (true: each
 *                        result also has 'marc', the MARC array)
 * @return array ['ok', 'total', 'records' => [neutral record + 'position'],
 *               'next', 'error', 'url', 'time', 'query']
 */
function abcd_ext_search(array $source, array $criteria, array $options = []): array
{
    $query = abcd_ext_sru_query($source, $criteria, $options['boolean'] ?? 'and');
    if ($query === '') {
        return ['ok' => false, 'total' => 0, 'records' => [], 'next' => 0, 'error' => 'No search term for the indexes of this source',
            'url' => '', 'time' => 0.0, 'query' => ''];
    }
    $found = abcd_ext_sru_search($source, $query, $options);
    $records = [];
    foreach ($found['records'] as $item) {
        $element = $item['element'];
        $marc = null;
        if (abcd_ext_is_marc($element)) {
            $marc = abcd_ext_marc_parse($element, $source['marc_format'] ?? 'MARC21');
            $record = abcd_ext_marc_to_record($marc, $source['id']);
        } else {
            $record = abcd_ext_record_from_element($element, $source);
        }
        $record['position'] = $item['position'];
        if (!empty($options['keep_marc']) && $marc !== null) $record['marc'] = $marc;
        $records[] = $record;
    }
    return [
        'ok' => $found['ok'], 'total' => $found['total'], 'records' => $records, 'next' => $found['next'],
        'error' => $found['error'], 'url' => $found['url'], 'time' => $found['time'], 'query' => $query,
    ];
}

/**
 * Number of records a source has for the words of a visitor (no record is
 * fetched). Words go to the source's "any" index, or to "title" when it
 * has none.
 *
 * @return array ['ok', 'total', 'time', 'error', 'link' => page of the
 *               source with these records (or its catalogue)]
 */
function abcd_ext_count(array $source, string $term, int $timeout = 8): array
{
    $index = isset($source['indexes']['any']) ? 'any' : 'title';
    $query = abcd_ext_sru_query($source, [$index => $term]);
    $result = ['ok' => false, 'total' => 0, 'time' => 0.0, 'error' => '', 'link' => abcd_ext_source_link($source, $term)];
    if ($query === '') {
        $result['error'] = 'No index for this search';
        return $result;
    }
    $found = abcd_ext_sru_search($source, $query, ['max' => 0, 'format' => 'dc', 'timeout' => $timeout]);
    $result['ok'] = $found['ok'];
    $result['total'] = (int) $found['total'];
    $result['time'] = $found['time'];
    $result['error'] = $found['error'];
    return $result;
}
