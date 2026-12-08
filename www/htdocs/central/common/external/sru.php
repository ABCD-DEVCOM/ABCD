<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/sru.php
 *  Purpose:  SRU client (Search/Retrieve via URL, versions 1.1 and 1.2):
 *            builds the CQL query from the indexes of a source, runs
 *            searchRetrieve and explain, and returns the records as XML
 *            elements, read by marc.php and dc.php. Needs no PHP extension
 *            other than DOM (no yaz).
 *
 *  A source is an entry of sources.json (see sources.php):
 *    url      base address of the server
 *    version  "1.1" or "1.2"
 *    schemas  {"marc": "<recordSchema for MARCXML>", "dc": "<for Dublin Core>"}
 *    indexes  {"any": "cql.anywhere =", "title": "dc.title =", ...}
 *             index followed by the relation; the term is added in quotes
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 1)
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/http.php';

/** Largest number of records asked in one searchRetrieve. */
const ABCD_EXT_SRU_MAX_RECORDS = 50;

/**
 * A search term as a CQL string in quotes. Control characters are removed,
 * backslashes and quotes are escaped.
 */
function abcd_ext_cql_term(string $term): string
{
    $term = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $term) ?? '';
    $term = trim(preg_replace('/\s+/u', ' ', $term) ?? '');
    if (function_exists('mb_substr')) $term = mb_substr($term, 0, 200, 'UTF-8');
    $term = str_replace(['\\', '"'], ['\\\\', '\\"'], $term);
    return '"' . $term . '"';
}

/**
 * CQL query from search criteria.
 *
 * @param array  $source   source of the catalogue
 * @param array  $criteria [['title', 'dom casmurro'], ['author', 'assis']]
 *                         or ['title' => 'dom casmurro', ...]
 * @param string $boolean  'and' or 'or'
 * @return string the query, or '' when no criterion can be used
 */
function abcd_ext_sru_query(array $source, array $criteria, string $boolean = 'and'): string
{
    $boolean = strtolower($boolean) === 'or' ? 'or' : 'and';
    $parts = [];
    foreach ($criteria as $key => $criterion) {
        if (is_array($criterion)) {
            [$index, $term] = array_pad(array_values($criterion), 2, '');
        } else {
            $index = $key;
            $term = $criterion;
        }
        $term = trim((string) $term);
        if ($term === '') continue;
        $map = $source['indexes'][$index] ?? null;
        if (!is_string($map) || $map === '') continue;
        if ($index === 'isbn') $term = preg_replace('/[^0-9Xx]/', '', $term);
        $parts[] = $map . ' ' . abcd_ext_cql_term($term);
    }
    return implode(' ' . $boolean . ' ', $parts);
}

/**
 * Address of an SRU request.
 */
function abcd_ext_sru_url(array $source, array $params): string
{
    $base = (string) ($source['url'] ?? '');
    $params = array_merge(['version' => $source['version'] ?? '1.1'], $params);
    $separator = strpos($base, '?') === false ? '?' : (substr($base, -1) === '?' || substr($base, -1) === '&' ? '' : '&');
    return $base . $separator . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

/**
 * XML text as a DOM document, without network access and without a
 * DOCTYPE (no entities from outside).
 */
function abcd_ext_xml_load(string $xml, string &$error = ''): ?DOMDocument
{
    $xml = trim($xml);
    if ($xml === '') {
        $error = 'Empty answer';
        return null;
    }
    if (stripos($xml, '<!DOCTYPE') !== false) {
        $error = 'Answer with DOCTYPE not accepted';
        return null;
    }
    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $loaded = $doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
        $error = 'Answer is not XML' . (isset($errors[0]) ? ': ' . trim($errors[0]->message) : '');
        return null;
    }
    return $doc;
}

/**
 * First child element of a node, or null.
 */
function abcd_ext_first_element(DOMNode $node): ?DOMElement
{
    foreach ($node->childNodes as $child) {
        if ($child instanceof DOMElement) return $child;
    }
    return null;
}

/**
 * Diagnostics of an SRU answer.
 */
function abcd_ext_sru_diagnostics(DOMXPath $xp, ?DOMNode $context = null): array
{
    $list = [];
    $nodes = $context ? $xp->query('.//*[local-name()="diagnostic"]', $context) : $xp->query('//*[local-name()="diagnostic"]');
    foreach ($nodes as $node) {
        $item = ['uri' => '', 'message' => '', 'details' => ''];
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement && isset($item[$child->localName])) {
                $item[$child->localName] = trim($child->textContent);
            }
        }
        $list[] = $item;
    }
    return $list;
}

/**
 * searchRetrieve.
 *
 * @param array  $source  source of the catalogue
 * @param string $query   CQL query (see abcd_ext_sru_query)
 * @param array  $options start (first record, from 1), max (records,
 *                        0 = only the count), format ('marc' or 'dc'),
 *                        timeout (seconds)
 * @return array ['ok', 'total', 'records' => [['position', 'schema',
 *               'element' => DOMElement]], 'next', 'diagnostics', 'error',
 *               'url', 'time']
 */
function abcd_ext_sru_search(array $source, string $query, array $options = []): array
{
    $result = ['ok' => false, 'total' => 0, 'records' => [], 'next' => 0, 'diagnostics' => [],
        'error' => '', 'url' => '', 'time' => 0.0, 'format' => ''];
    if (trim($query) === '') {
        $result['error'] = 'Empty query';
        return $result;
    }
    $format = $options['format'] ?? 'marc';
    $schema = $source['schemas'][$format] ?? '';
    if ($schema === '') {
        // The source does not offer this format: take the other one
        foreach (($source['schemas'] ?? []) as $other => $name) {
            if ($name !== '') {
                $format = $other;
                $schema = $name;
                break;
            }
        }
    }
    $result['format'] = $format;
    $params = [
        'operation' => 'searchRetrieve',
        'query' => $query,
        'startRecord' => max(1, (int) ($options['start'] ?? 1)),
        'maximumRecords' => max(0, min((int) ($options['max'] ?? 10), ABCD_EXT_SRU_MAX_RECORDS)),
        'recordPacking' => 'xml',
    ];
    if ($schema !== '') $params['recordSchema'] = $schema;
    // Key of the institution, for sources that ask for one
    if (!empty($source['key_param']) && is_string($source['key_param']) && trim((string) ($source['key'] ?? '')) !== '') {
        $params[$source['key_param']] = trim((string) $source['key']);
    }
    foreach (($source['params'] ?? []) as $name => $value) {
        if (is_string($name) && is_scalar($value) && !isset($params[$name])) $params[$name] = (string) $value;
    }
    $url = abcd_ext_sru_url($source, $params);
    $result['url'] = $url;

    $http = abcd_ext_http_get($url, (int) ($options['timeout'] ?? ($source['timeout'] ?? 10)));
    $result['time'] = $http['time'];
    $error = '';
    $doc = $http['body'] !== '' ? abcd_ext_xml_load($http['body'], $error) : null;
    if ($doc === null) {
        $result['error'] = $http['error'] !== '' ? $http['error'] : $error;
        return $result;
    }
    $xp = new DOMXPath($doc);
    $root = $doc->documentElement;
    if ($root === null || $root->localName !== 'searchRetrieveResponse') {
        $result['error'] = $http['error'] !== '' ? $http['error'] : 'Not an SRU answer';
        return $result;
    }

    $total = $xp->query('/*/*[local-name()="numberOfRecords"]');
    $result['total'] = $total->length ? (int) trim($total->item(0)->textContent) : 0;
    $next = $xp->query('/*/*[local-name()="nextRecordPosition"]');
    $result['next'] = $next->length ? (int) trim($next->item(0)->textContent) : 0;

    // Diagnostics of the whole answer (not those inside a record)
    foreach ($xp->query('/*/*[local-name()="diagnostics"]') as $node) {
        $result['diagnostics'] = array_merge($result['diagnostics'], abcd_ext_sru_diagnostics($xp, $node));
    }

    $position = $params['startRecord'];
    foreach ($xp->query('/*/*[local-name()="records"]/*[local-name()="record"]') as $record) {
        $item = ['position' => $position, 'schema' => '', 'element' => null];
        $packing = 'xml';
        foreach ($record->childNodes as $child) {
            if (!$child instanceof DOMElement) continue;
            if ($child->localName === 'recordSchema') $item['schema'] = trim($child->textContent);
            elseif ($child->localName === 'recordPacking') $packing = strtolower(trim($child->textContent));
            elseif ($child->localName === 'recordPosition') $item['position'] = (int) trim($child->textContent);
            elseif ($child->localName === 'recordData') {
                if ($packing === 'string') {
                    // The record came as escaped text
                    $inner = abcd_ext_xml_load($child->textContent);
                    $item['element'] = $inner ? $inner->documentElement : null;
                } else {
                    $item['element'] = abcd_ext_first_element($child);
                }
            }
        }
        if ($item['element'] !== null && $item['element']->localName !== 'diagnostic') {
            $result['records'][] = $item;
        }
        $position++;
    }

    if ($http['error'] !== '' && !$result['diagnostics']) {
        $result['error'] = $http['error'];
    } elseif ($result['diagnostics'] && !$result['records'] && $result['total'] === 0) {
        $first = $result['diagnostics'][0];
        $result['error'] = trim($first['message'] . ($first['details'] !== '' ? ': ' . $first['details'] : ''));
        if ($result['error'] === '') $result['error'] = $first['uri'];
    }
    $result['ok'] = ($result['error'] === '');
    return $result;
}

/**
 * explain: what the server says about itself.
 *
 * @return array ['ok', 'title', 'description', 'version', 'schemas' =>
 *               [name => title], 'indexes' => ['set.name' => title],
 *               'error', 'url', 'time']
 */
function abcd_ext_sru_explain(array $source, int $timeout = 10): array
{
    $result = ['ok' => false, 'title' => '', 'description' => '', 'version' => '', 'schemas' => [],
        'indexes' => [], 'error' => '', 'url' => '', 'time' => 0.0];
    $url = abcd_ext_sru_url($source, ['operation' => 'explain']);
    $result['url'] = $url;
    $http = abcd_ext_http_get($url, $timeout);
    $result['time'] = $http['time'];
    if (!$http['ok']) {
        $result['error'] = $http['error'];
        return $result;
    }
    $error = '';
    $doc = abcd_ext_xml_load($http['body'], $error);
    if ($doc === null) {
        $result['error'] = $error;
        return $result;
    }
    $xp = new DOMXPath($doc);
    $text = function (string $path, ?DOMNode $context = null) use ($xp) {
        $nodes = $context ? $xp->query($path, $context) : $xp->query($path);
        return $nodes->length ? trim($nodes->item(0)->textContent) : '';
    };
    $result['version'] = $text('/*/*[local-name()="version"]');
    $result['title'] = $text('//*[local-name()="databaseInfo"]/*[local-name()="title"]');
    $result['description'] = $text('//*[local-name()="databaseInfo"]/*[local-name()="description"]');
    foreach ($xp->query('//*[local-name()="schemaInfo"]/*[local-name()="schema"]') as $node) {
        $name = $node->getAttribute('name');
        if ($name !== '') $result['schemas'][$name] = $text('./*[local-name()="title"]', $node);
    }
    foreach ($xp->query('//*[local-name()="indexInfo"]/*[local-name()="index"]') as $node) {
        $title = $text('./*[local-name()="title"]', $node);
        foreach ($xp->query('.//*[local-name()="map"]/*[local-name()="name"]', $node) as $name) {
            $set = $name->getAttribute('set');
            $key = ($set !== '' ? $set . '.' : '') . trim($name->textContent);
            if ($key !== '') $result['indexes'][$key] = $title;
        }
    }
    if ($doc->documentElement->localName !== 'explainResponse' && !$result['schemas'] && !$result['indexes']) {
        $result['error'] = 'Not an SRU explain answer';
    }
    $result['ok'] = ($result['error'] === '');
    return $result;
}
