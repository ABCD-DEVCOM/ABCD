<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/oai.php
 *  Purpose:  OAI-PMH client (protocol 2.0): Identify, ListSets and
 *            ListRecords with resumption tokens. Records in oai_dc or in
 *            MARCXML become neutral records (record.php), like those of
 *            the SRU client.
 *
 *            Works with any OAI-PMH 2.0 repository, among them the
 *            isis-oai-provider of other ABCD installations.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-05 rogercgui Created (external sources, part 7: harvesting)
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/record.php';
require_once __DIR__ . '/marc.php';
require_once __DIR__ . '/dc.php';
require_once __DIR__ . '/sru.php';

const ABCD_EXT_OAI_NS = 'http://www.openarchives.org/OAI/2.0/';

/** Is a metadataPrefix or a setSpec safe to send? */
function abcd_ext_oai_valid_prefix(string $prefix): bool
{
	return (bool) preg_match('/^[A-Za-z0-9_.\-]{1,64}$/', $prefix);
}

function abcd_ext_oai_valid_set(string $set): bool
{
	return $set === '' || (bool) preg_match('/^[A-Za-z0-9_.\-:~!*\'()]{1,200}$/', $set);
}

/** Date YYYY-MM-DD (empty is valid: no limit). */
function abcd_ext_oai_valid_date(string $date): bool
{
	return $date === '' || (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
}

/**
 * One OAI-PMH request.
 *
 * @return array ['ok', 'xp' => DOMXPath|null, 'error', 'code' (OAI error code), 'url', 'time', 'response_date']
 */
function abcd_ext_oai_request(string $base_url, array $params, int $timeout = 30): array
{
	$separator = strpos($base_url, '?') === false ? '?' : '&';
	$url = $base_url . $separator . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
	$result = ['ok' => false, 'xp' => null, 'error' => '', 'code' => '', 'url' => $url, 'time' => 0.0, 'response_date' => ''];
	if (!abcd_ext_url_allowed($base_url)) {
		$result['error'] = 'Invalid address';
		return $result;
	}
	$http = abcd_ext_http_get($url, $timeout, 50 * 1024 * 1024);
	$result['time'] = $http['time'];
	$error = '';
	$doc = $http['body'] !== '' ? abcd_ext_xml_load($http['body'], $error) : null;
	if ($doc === null) {
		$result['error'] = $http['error'] !== '' ? $http['error'] : $error;
		return $result;
	}
	$xp = new DOMXPath($doc);
	$xp->registerNamespace('o', ABCD_EXT_OAI_NS);
	$result['xp'] = $xp;
	$result['response_date'] = trim((string) $xp->evaluate('string(/o:OAI-PMH/o:responseDate)'));
	$errors = $xp->query('/o:OAI-PMH/o:error');
	if ($errors && $errors->length) {
		$first = $errors->item(0);
		$result['code'] = $first instanceof DOMElement ? $first->getAttribute('code') : '';
		$result['error'] = trim($result['code'] . ' ' . $first->textContent);
		// "No records match" is an empty answer, not a failure
		$result['ok'] = $result['code'] === 'noRecordsMatch';
		return $result;
	}
	if ($xp->query('/o:OAI-PMH')->length === 0) {
		$result['error'] = 'Not an OAI-PMH answer';
		return $result;
	}
	$result['ok'] = true;
	return $result;
}

/**
 * Identify of a repository.
 *
 * @return array ['ok', 'error', 'name', 'granularity', 'earliest', 'deleted', 'url']
 */
function abcd_ext_oai_identify(string $base_url, int $timeout = 20): array
{
	$r = abcd_ext_oai_request($base_url, ['verb' => 'Identify'], $timeout);
	$out = ['ok' => $r['ok'], 'error' => $r['error'], 'name' => '', 'granularity' => '', 'earliest' => '', 'deleted' => '', 'url' => $r['url']];
	if ($r['ok'] && $r['xp']) {
		$xp = $r['xp'];
		foreach (['name' => 'repositoryName', 'granularity' => 'granularity', 'earliest' => 'earliestDatestamp', 'deleted' => 'deletedRecord'] as $key => $tag) {
			$out[$key] = trim((string) $xp->evaluate('string(/o:OAI-PMH/o:Identify/o:' . $tag . ')'));
		}
	}
	return $out;
}

/**
 * Sets and metadata formats of a repository (for the administration page).
 *
 * @return array ['ok', 'error', 'sets' => [spec => name], 'formats' => [prefix, ...]]
 */
function abcd_ext_oai_describe(string $base_url, int $timeout = 20): array
{
	$out = ['ok' => false, 'error' => '', 'sets' => [], 'formats' => []];
	$r = abcd_ext_oai_request($base_url, ['verb' => 'ListMetadataFormats'], $timeout);
	if (!$r['ok']) {
		$out['error'] = $r['error'];
		return $out;
	}
	foreach ($r['xp']->query('//o:metadataFormat/o:metadataPrefix') as $node) $out['formats'][] = trim($node->textContent);
	$r = abcd_ext_oai_request($base_url, ['verb' => 'ListSets'], $timeout);
	if ($r['ok'] && $r['xp']) {
		foreach ($r['xp']->query('//o:set') as $set) {
			$spec = trim((string) $r['xp']->evaluate('string(o:setSpec)', $set));
			if ($spec !== '' && count($out['sets']) < 500) $out['sets'][$spec] = trim((string) $r['xp']->evaluate('string(o:setName)', $set));
		}
	}
	$out['ok'] = true;
	return $out;
}

/**
 * One page of ListRecords.
 *
 * @param array $harvest ['url', 'prefix', 'set', 'marc_format', 'id']
 * @param array $range   ['from' => YYYY-MM-DD|'', 'until' => YYYY-MM-DD|''], ignored with a token
 * @return array ['ok', 'error', 'records' => [['identifier', 'datestamp', 'sets', 'deleted', 'record']],
 *               'token', 'complete_size', 'response_date', 'url', 'time']
 */
function abcd_ext_oai_list_records(array $harvest, array $range = [], string $token = '', int $timeout = 60): array
{
	if ($token !== '') {
		$params = ['verb' => 'ListRecords', 'resumptionToken' => $token];
	} else {
		$params = ['verb' => 'ListRecords', 'metadataPrefix' => $harvest['prefix']];
		if (($harvest['set'] ?? '') !== '') $params['set'] = $harvest['set'];
		if (($range['from'] ?? '') !== '') $params['from'] = $range['from'];
		if (($range['until'] ?? '') !== '') $params['until'] = $range['until'];
	}
	$r = abcd_ext_oai_request($harvest['url'], $params, $timeout);
	$out = ['ok' => $r['ok'], 'error' => $r['code'] === 'noRecordsMatch' ? '' : $r['error'], 'records' => [], 'token' => '',
		'complete_size' => null, 'response_date' => $r['response_date'], 'url' => $r['url'], 'time' => $r['time']];
	if (!$r['ok'] || $r['code'] !== '') return $out;
	$xp = $r['xp'];
	$source = ['id' => (string) ($harvest['id'] ?? ''), 'marc_format' => $harvest['marc_format'] ?? 'MARC21'];
	foreach ($xp->query('/o:OAI-PMH/o:ListRecords/o:record') as $node) {
		$header = $xp->query('o:header', $node)->item(0);
		if (!$header instanceof DOMElement) continue;
		$item = [
			'identifier' => trim((string) $xp->evaluate('string(o:identifier)', $header)),
			'datestamp' => trim((string) $xp->evaluate('string(o:datestamp)', $header)),
			'sets' => [],
			'deleted' => $header->getAttribute('status') === 'deleted',
			'record' => null,
		];
		foreach ($xp->query('o:setSpec', $header) as $set) $item['sets'][] = trim($set->textContent);
		if ($item['identifier'] === '') continue;
		if (!$item['deleted']) {
			$metadata = $xp->query('o:metadata', $node)->item(0);
			$element = $metadata ? abcd_ext_first_element($metadata) : null;
			if ($element === null) continue;
			$item['record'] = abcd_ext_record_from_element($element, $source);
		}
		$out['records'][] = $item;
	}
	$token_node = $xp->query('/o:OAI-PMH/o:ListRecords/o:resumptionToken')->item(0);
	if ($token_node instanceof DOMElement) {
		$out['token'] = trim($token_node->textContent);
		if ($token_node->hasAttribute('completeListSize')) $out['complete_size'] = (int) $token_node->getAttribute('completeListSize');
	}
	return $out;
}
