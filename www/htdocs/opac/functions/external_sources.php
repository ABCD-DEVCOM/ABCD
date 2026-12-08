<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/opac/functions/external_sources.php
 *  Purpose:  "Other sources" block of the results page: how many records
 *            the external sources (Central > OPAC settings > External
 *            sources, use "OPAC") have for the visitor's words, with a
 *            link to each source.
 *
 *            Off unless EXTERNAL_SOURCES=Y in opac.def. The page only
 *            prints the list of sources; each count is asked by the
 *            browser to external_count.php, so the local results never
 *            wait for a source.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 4)
 *  2026-12-05 rogercgui opac_external_preview(): first records of a source (part 5)
 * -------------------------------------------------------------------------
 */

/** Longest search sent to an external source */
const OPAC_EXT_TERM_MAX = 200;

/**
 * Loads the external sources library (only on the pages that use it).
 */
function opac_external_library(): void
{
	require_once dirname(__DIR__, 2) . '/central/common/external/external.php';
}

/**
 * Is the block turned on in opac.def?
 */
function opac_external_on(): bool
{
	return strtoupper(trim((string) ($GLOBALS['opac_gdef']['EXTERNAL_SOURCES'] ?? 'N'))) === 'Y';
}

/**
 * Words of a search, cleaned for an external source: no control
 * characters, no extra spaces, at most OPAC_EXT_TERM_MAX characters.
 * Empty when there is nothing to send.
 */
function opac_external_clean_term(string $term): string
{
	if (!mb_check_encoding($term, 'UTF-8')) $term = mb_convert_encoding($term, 'UTF-8', 'ISO-8859-1');
	$term = html_entity_decode(strip_tags($term), ENT_QUOTES, 'UTF-8');
	$term = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $term);
	$term = trim(preg_replace('/\s+/u', ' ', $term));
	if ($term === '' || $term === '$') return '';
	return mb_substr($term, 0, OPAC_EXT_TERM_MAX, 'UTF-8');
}

/**
 * Words of the current search, when it is a free search (the box of the
 * home page and of the results page). Searches by field, by the
 * dictionary or with truncation ($) are not sent.
 */
function opac_external_term(): string
{
	if (($_REQUEST['Opcion'] ?? '') !== 'libre') return '';
	$term = urldecode((string) ($_REQUEST['Sub_Expresion'] ?? ''));
	if (strpos($term, '$') !== false) return '';
	return opac_external_clean_term($term);
}

/**
 * Data of partials/results/external_sources.php, or null when the block
 * is not shown (off, no free search or no source on for the OPAC).
 *
 * @return array|null ['term', 'endpoint', 'sources' => [['id', 'name', 'country', 'link'], ...]]
 */
function opac_external_block_data(): ?array
{
	if (!opac_external_on()) return null;
	$term = opac_external_term();
	if ($term === '') return null;
	opac_external_library();
	$sources = [];
	foreach (abcd_ext_sources_enabled('opac', $GLOBALS['db_path'] ?? null) as $id => $source) {
		$sources[] = [
			'id' => $id,
			'name' => $source['name'],
			'country' => $source['country'],
			'link' => abcd_ext_source_link($source, $term),
		];
	}
	if (!$sources) return null;
	$lang = (string) ($GLOBALS['lang'] ?? '');
	return [
		'term' => $term,
		// OpacHttp: "/opac/", or "/" when the OPAC is the domain root
		'endpoint' => (string) ($GLOBALS['OpacHttp'] ?? '') . 'external_count.php?lang=' . rawurlencode($lang),
		'sources' => $sources,
	];
}

/**
 * Count of one source for the words, kept in the OPAC cache (one hour;
 * five minutes when the source did not answer).
 *
 * @return array ['ok', 'total', 'link', 'cached']
 */
function opac_external_count(array $source, string $term): array
{
	$key = 'external_count|' . $source['id'] . '|' . mb_strtolower($term, 'UTF-8');
	$cached = opac_cache_get($key);
	if ($cached !== false) {
		$data = json_decode($cached, true);
		if (is_array($data)) {
			$data['cached'] = true;
			return $data;
		}
	}
	$timeout = max(2, min(8, (int) ($source['timeout'] ?? 8)));
	$count = abcd_ext_count($source, $term, $timeout);
	$data = ['ok' => (bool) $count['ok'], 'total' => (int) $count['total'], 'link' => $count['link']];
	opac_cache_set($key, json_encode($data), $count['ok'] ? null : 300);
	$data['cached'] = false;
	return $data;
}

/** Records shown in the preview of a source */
const OPAC_EXT_PREVIEW_MAX = 5;

/**
 * First records of one source for the words (neutral records, see
 * central/common/external/record.php), kept in the OPAC cache for one
 * hour (five minutes when the source did not answer). Each record also
 * has 'page': its page in the source, or ''.
 *
 * @return array ['ok', 'total', 'link', 'records']
 */
function opac_external_preview(array $source, string $term): array
{
	$key = 'external_preview|' . $source['id'] . '|' . mb_strtolower($term, 'UTF-8');
	$cached = opac_cache_get($key);
	if ($cached !== false) {
		$data = json_decode($cached, true);
		if (is_array($data)) return $data;
	}
	$index = isset($source['indexes']['any']) ? 'any' : 'title';
	$timeout = max(2, min(10, (int) ($source['timeout'] ?? 10)));
	$found = abcd_ext_search($source, [$index => $term], ['max' => OPAC_EXT_PREVIEW_MAX, 'format' => 'marc', 'timeout' => $timeout]);
	$records = [];
	foreach ($found['records'] as $record) {
		$record['page'] = abcd_ext_record_link($source, $record);
		$records[] = $record;
	}
	$data = ['ok' => (bool) $found['ok'], 'total' => (int) $found['total'], 'link' => abcd_ext_source_link($source, $term), 'records' => $records];
	opac_cache_set($key, json_encode($data), $found['ok'] ? null : 300);
	return $data;
}
