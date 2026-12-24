<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/harvest.php
 *  Purpose:  Harvesting of OAI-PMH repositories into the replica base
 *            "extsrc" (UTF-8, like dubcore, only for records of other
 *            institutions).
 *
 *            The repositories are listed in bases/external_sources.json:
 *
 *            "harvest": [
 *              { "id": "dnb-020", "name": "DNB - Library science",
 *                "url": "https://services.dnb.de/oai/repository",
 *                "prefix": "MARC21-xml", "set": "dnb:sg020",
 *                "from": "2026-11-01", "marc_format": "MARC21",
 *                "enabled": true }
 *            ]
 *
 *            The state of each harvest (resumption token, date of the last
 *            complete harvest, counts) is kept in
 *            bases/extsrc/harvest/state.json. A harvest that stops on the
 *            time limit goes on from its token the next time.
 *
 *            Records are written with mx: new records by an ISO 2709 file
 *            (append), changed and deleted records by emptying the old
 *            record (an empty record has no keys, so searches never find
 *            it). The base is inverted again at the end of each run, and
 *            rewritten without the empty records when they are more than
 *            a fifth of the base.
 *
 *            Fields of extsrc (see extsrc/def/<lang>/extsrc.fdt):
 *              1 title, 2 authors, 3 subjects, 4 abstract, 5 publisher,
 *              7 year, 8 type, 12 language, 20 ISBN, 22 ISSN, 24 DOI,
 *              98 link, 900 harvest id, 901 OAI identifier, 902 datestamp,
 *              903 sets, 904 date harvested, 905 metadata format,
 *              906 id of the record in the source, 907 name of the repository
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-05 rogercgui Created (external sources, part 7: harvesting)
 *  2026-12-22 rogercgui One harvest at a time (scheduled task and page of Central)
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/oai.php';
require_once __DIR__ . '/sources.php';

const ABCD_EXT_REPLICA = 'extsrc';

/** Is the description of a harvested repository complete and safe? */
function abcd_ext_harvest_valid(array $h): bool
{
	return preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', (string) ($h['id'] ?? ''))
		&& trim((string) ($h['name'] ?? '')) !== ''
		&& abcd_ext_url_allowed((string) ($h['url'] ?? ''))
		&& abcd_ext_oai_valid_prefix((string) ($h['prefix'] ?? ''))
		&& abcd_ext_oai_valid_set((string) ($h['set'] ?? ''))
		&& abcd_ext_oai_valid_date((string) ($h['from'] ?? ''));
}

/** Harvested repositories of the installation, by id. */
function abcd_ext_harvest_list(?string $db_path = null): array
{
	$list = [];
	foreach (abcd_ext_local_config($db_path)['harvest'] as $h) {
		if (!is_array($h) || !abcd_ext_harvest_valid($h)) continue;
		$list[$h['id']] = array_merge(['set' => '', 'from' => '', 'marc_format' => 'MARC21', 'enabled' => false], $h);
	}
	return $list;
}

/** Saves the list of harvested repositories (the rest of the file is kept). */
function abcd_ext_harvest_save_list(array $list, ?string $db_path = null): bool
{
	$config = abcd_ext_local_config($db_path);
	$config['harvest'] = array_values($list);
	return abcd_ext_local_save($config, $db_path);
}

/** Known repositories shipped with ABCD (common/external/repositories.json), for the harvest page. */
function abcd_ext_known_repositories(): array
{
	$data = json_decode((string) @file_get_contents(__DIR__ . '/repositories.json'), true);
	$list = [];
	foreach ((array) ($data['repositories'] ?? []) as $r) {
		if (!is_array($r)) continue;
		$r = array_merge(['set' => '', 'from' => '', 'marc_format' => 'MARC21', 'country' => '', 'checked' => '', 'notes' => ''], $r);
		if (abcd_ext_harvest_valid($r)) $list[$r['id']] = $r;
	}
	return $list;
}

// ---------------------------------------------------------------- replica

/**
 * Paths of the replica base and of the mx that reads it.
 *
 * @return array ['dir', 'db', 'fst', 'mx', 'actab', 'uctab', 'structure' (folder exists), 'exists' (data exists)]
 */
function abcd_ext_replica_info(?string $db_path = null): array
{
	if ($db_path === null) $db_path = (string) ($GLOBALS['db_path'] ?? '');
	$db_path = rtrim(str_replace('\\', '/', $db_path), '/') . '/';
	$dir = $db_path . ABCD_EXT_REPLICA . '/';
	$def = is_file($dir . 'dr_path.def') ? (parse_ini_file($dir . 'dr_path.def', false, INI_SCANNER_RAW) ?: []) : [];
	$cgibin = (string) ($GLOBALS['cgibin_path'] ?? '');
	$mx = $cgibin . (($def['UNICODE'] ?? '1') == '1' ? 'utf8' : 'ansi') . '/';
	if (($def['CISIS_VERSION'] ?? '') !== '' && ($def['CISIS_VERSION'] ?? '') !== '16-60') $mx .= $def['CISIS_VERSION'] . '/';
	$mx .= (string) ($GLOBALS['mx_exec'] ?? 'mx');
	$db = $dir . 'data/' . ABCD_EXT_REPLICA;
	return [
		'dir' => $dir,
		'db' => $db,
		'fst' => $dir . 'data/' . ABCD_EXT_REPLICA . '.fst',
		'mx' => $mx,
		'actab' => is_file($db_path . 'isisactab_utf8.tab') ? $db_path . 'isisactab_utf8.tab' : '',
		'uctab' => is_file($db_path . 'isisuctab_utf8.tab') ? $db_path . 'isisuctab_utf8.tab' : '',
		'structure' => is_dir($dir . 'data'),
		'exists' => is_file($db . '.mst'),
		'db_path' => $db_path,
	];
}

/** Runs mx with the arguments (each one is quoted). */
function abcd_ext_replica_mx(array $info, array $args): array
{
	$cmd = escapeshellarg($info['mx']);
	foreach ($args as $arg) $cmd .= ' ' . escapeshellarg($arg);
	$output = [];
	$status = 0;
	exec($cmd . ' 2>&1', $output, $status);
	return ['status' => $status, 'output' => $output, 'command' => $cmd];
}

/** Inverts the replica again (whole base). */
function abcd_ext_replica_fullinv(array $info): array
{
	$args = ['db=' . $info['db'], 'fst=@' . $info['fst']];
	if ($info['actab'] !== '') $args[] = 'actab=' . $info['actab'];
	if ($info['uctab'] !== '') $args[] = 'uctab=' . $info['uctab'];
	$args[] = 'fullinv=' . $info['db'];
	$args[] = '-all';
	$args[] = 'now';
	return abcd_ext_replica_mx($info, $args);
}

/**
 * Creates the data files of the replica (empty base) and lists it in
 * bases/bases.dat, so that Central shows it.
 *
 * @return array ['ok', 'error']
 */
function abcd_ext_replica_create(?string $db_path = null): array
{
	$info = abcd_ext_replica_info($db_path);
	if (!$info['structure']) return ['ok' => false, 'error' => 'Folder not found: ' . $info['dir'] . 'data'];
	if (!is_file($info['mx'])) return ['ok' => false, 'error' => 'mx not found: ' . $info['mx']];
	if (!$info['exists']) {
		$r = abcd_ext_replica_mx($info, ['null', 'count=0', 'create=' . $info['db'], 'now']);
		if (!is_file($info['db'] . '.mst')) return ['ok' => false, 'error' => implode(' ', $r['output'])];
		abcd_ext_replica_fullinv($info);
	}
	$bases = $info['db_path'] . 'bases.dat';
	$lines = is_file($bases) ? file($bases, FILE_IGNORE_NEW_LINES) : [];
	$listed = false;
	foreach ($lines as $line) {
		if (trim(explode('|', $line)[0]) === ABCD_EXT_REPLICA) $listed = true;
	}
	if (!$listed && is_file($bases)) {
		$text = (string) file_get_contents($bases);
		$eol = strpos($text, "\r\n") !== false ? "\r\n" : "\n";
		if ($text !== '' && substr($text, -1) !== "\n") $text .= $eol;
		file_put_contents($bases, $text . ABCD_EXT_REPLICA . '|External sources (harvested)' . $eol);
	}
	return ['ok' => true, 'error' => ''];
}

/**
 * OAI identifier => MFN of the records of one harvest (the same record
 * harvested by two repositories of the list is kept once for each), or
 * "harvest id|OAI identifier" => MFN of every record when $harvest_id is null.
 */
function abcd_ext_replica_map(array $info, ?string $harvest_id = null): array
{
	$r = abcd_ext_replica_mx($info, ['db=' . $info['db'], "pft=if p(v901) then v900,'|',v901,'|',f(mfn,1,0)/ fi", '-all', 'now']);
	$map = [];
	foreach ($r['output'] as $line) {
		$first = strpos($line, '|');
		$last = strrpos($line, '|');
		if ($first === false || $last === $first) continue;
		$id = substr($line, 0, $first);
		$identifier = substr($line, $first + 1, $last - $first - 1);
		if ($harvest_id === null) {
			$map[$id . '|' . $identifier] = (int) substr($line, $last + 1);
		} elseif ($id === $harvest_id) {
			$map[$identifier] = (int) substr($line, $last + 1);
		}
	}
	return $map;
}

/** Next MFN of the replica (the MFN the next appended record gets). */
function abcd_ext_replica_next_mfn(array $info): int
{
	$r = abcd_ext_replica_mx($info, [$info['db'], '+control', 'now']);
	foreach ($r['output'] as $line) {
		if (preg_match('/^\s*(\d+)\s+\d+\s+\d+/', $line, $m)) return (int) $m[1];
	}
	return 0;
}

/**
 * Rewrites the replica without its empty records (MFNs change; the map
 * of the harvest is always read from the base).
 */
function abcd_ext_replica_compact(array $info): array
{
	$iso = $info['dir'] . 'harvest/compact.iso';
	@unlink($iso);
	$before = count(abcd_ext_replica_map($info));
	abcd_ext_replica_mx($info, ['db=' . $info['db'], 'iso=' . $iso, '-all', 'now']);
	if (!is_file($iso) && $before > 0) return ['ok' => false, 'error' => 'mx: no ISO file'];
	if ($before > 0) {
		abcd_ext_replica_mx($info, ['iso=' . $iso, 'create=' . $info['db'], '-all', 'now']);
	} else {
		abcd_ext_replica_mx($info, ['null', 'count=0', 'create=' . $info['db'], 'now']);
	}
	$after = count(abcd_ext_replica_map($info));
	if ($after !== $before) return ['ok' => false, 'error' => "Compaction: $before records before, $after after. Copy kept in $iso"];
	@unlink($iso);
	abcd_ext_replica_fullinv($info);
	return ['ok' => true, 'error' => ''];
}

/** Number of active records (with an OAI identifier). */
function abcd_ext_replica_count(?string $db_path = null): int
{
	$info = abcd_ext_replica_info($db_path);
	return $info['exists'] ? count(abcd_ext_replica_map($info)) : 0;
}

/** Text of a field: one line, no control characters, limited length. */
function abcd_ext_replica_value(string $text, int $max = 8000): string
{
	$text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '';
	$text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
	if (strlen($text) > $max) $text = mb_strcut($text, 0, $max, 'UTF-8');
	return $text;
}

/** Fields of the replica for one harvested record. */
function abcd_ext_replica_fields(array $item, array $harvest, string $today): array
{
	$r = $item['record'];
	$fields = [];
	$add = function (int $tag, $value, int $max = 8000) use (&$fields) {
		foreach ((array) $value as $v) {
			$v = abcd_ext_replica_value((string) $v, $max);
			if ($v !== '') $fields[] = [$tag, $v];
		}
	};
	$add(1, $r['title']);
	$add(2, array_slice($r['authors'], 0, 50));
	$add(3, array_slice($r['subjects'], 0, 50));
	$add(4, $r['abstract']);
	$add(5, $r['publisher']);
	$add(7, $r['year']);
	$add(8, $r['type']);
	// One occurrence per language (the MARC 041 or UNIMARC 101 codes come joined)
	$add(12, preg_split('/[\s;,]+/', (string) $r['language'], -1, PREG_SPLIT_NO_EMPTY));
	$add(20, $r['isbn']);
	$add(22, $r['issn']);
	$add(24, $r['doi']);
	$add(98, $r['link'], 2000);
	$add(900, $harvest['id']);
	$add(907, $harvest['name'], 200);
	$add(901, $item['identifier'], 500);
	$add(902, $item['datestamp']);
	$add(903, $item['sets']);
	$add(904, $today);
	$add(905, $harvest['prefix']);
	$add(906, $r['id'], 500);
	return $fields;
}

/** One record in ISO 2709, as written by CISIS (lines of 80 characters). */
function abcd_ext_iso_record(array $fields): string
{
	$directory = '';
	$data = '';
	$position = 0;
	foreach ($fields as [$tag, $value]) {
		$value .= '#';
		$directory .= sprintf('%03d%04d%05d', $tag, strlen($value), $position);
		$data .= $value;
		$position += strlen($value);
	}
	$base = 24 + strlen($directory) + 1;
	$record = sprintf('%05d0000000%05d0004500', $base + strlen($data) + 1, $base) . $directory . '#' . $data . '#';
	return implode(PHP_EOL, str_split($record, 80)) . PHP_EOL;
}

/** Empties records of the replica, in groups. */
function abcd_ext_replica_blank(array $info, array $mfns): void
{
	$mfns = array_values(array_unique(array_map('intval', $mfns)));
	sort($mfns);
	foreach (array_chunk($mfns, 200) as $group) {
		$tests = implode(' or ', array_map(function ($m) {
			return 'mfn=' . $m;
		}, $group));
		$proc = $info['dir'] . 'harvest/blank.prc';
		file_put_contents($proc, 'if ' . $tests . " then 'd*' fi");
		abcd_ext_replica_mx($info, ['db=' . $info['db'], 'from=' . $group[0], 'to=' . end($group), 'proc=@' . $proc, 'copy=' . $info['db'], '-all', 'now']);
		@unlink($proc);
	}
}

/**
 * Deletes from the replica the records of one harvest (when the
 * repository is removed). Returns the number of records deleted.
 */
function abcd_ext_replica_remove_harvest(string $id, ?string $db_path = null): int
{
	$info = abcd_ext_replica_info($db_path);
	if (!$info['exists']) return 0;
	$mfns = array_values(abcd_ext_replica_map($info, $id));
	if ($mfns) {
		abcd_ext_replica_blank($info, $mfns);
		abcd_ext_replica_compact($info);
	}
	$state = abcd_ext_harvest_state($db_path);
	if (isset($state[$id])) {
		unset($state[$id]);
		abcd_ext_harvest_state_save($info, $state);
	}
	return count($mfns);
}

// ------------------------------------------------------------------ state

function abcd_ext_harvest_state_file(array $info): string
{
	return $info['dir'] . 'harvest/state.json';
}

function abcd_ext_harvest_state(?string $db_path = null): array
{
	$file = abcd_ext_harvest_state_file(abcd_ext_replica_info($db_path));
	$data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
	return is_array($data) ? $data : [];
}

function abcd_ext_harvest_state_save(array $info, array $state): void
{
	if (!is_dir($info['dir'] . 'harvest')) @mkdir($info['dir'] . 'harvest', 0775, true);
	file_put_contents(abcd_ext_harvest_state_file($info), json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n", LOCK_EX);
}

/**
 * Harvests one repository into the replica, page by page, until the end
 * of the list or the time limit. Without a pending token, it asks for the
 * records changed since the last complete harvest (or since 'from').
 *
 * @param array $options time_limit (seconds, default 50), restart (true: forget the token and the last date)
 * @return array ['ok', 'error', 'pages', 'added', 'updated', 'deleted', 'complete', 'complete_size', 'time']
 */
function abcd_ext_harvest_run(array $harvest, ?string $db_path = null, array $options = []): array
{
	$started = microtime(true);
	$limit = max(5, (int) ($options['time_limit'] ?? 50));
	$out = ['ok' => false, 'error' => '', 'pages' => 0, 'added' => 0, 'updated' => 0, 'deleted' => 0, 'complete' => false, 'complete_size' => null, 'time' => 0.0];
	$info = abcd_ext_replica_info($db_path);
	if (!$info['exists']) {
		$created = abcd_ext_replica_create($db_path);
		if (!$created['ok']) {
			$out['error'] = $created['error'];
			return $out;
		}
		$info = abcd_ext_replica_info($db_path);
	}
	if (!is_dir($info['dir'] . 'harvest')) @mkdir($info['dir'] . 'harvest', 0775, true);
	// Every harvest writes in the same base; the lock ends with this function
	$lock = @fopen($info['dir'] . 'harvest/harvest.lock', 'c');
	if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
		$out['error'] = 'Another harvest is running';
		return $out;
	}

	$all_state = abcd_ext_harvest_state($db_path);
	$state = $all_state[$harvest['id']] ?? [];
	if (!empty($options['restart'])) $state = ['last_complete' => ''];
	$token = (string) ($state['token'] ?? '');
	$range = ['from' => (string) ($state['last_complete'] ?? ''), 'until' => ''];
	if ($range['from'] === '') $range['from'] = (string) $harvest['from'];
	if ($token === '') $state['started'] = '';
	$today = date('Ymd');
	$map = abcd_ext_replica_map($info, $harvest['id']);
	$changed = false;

	do {
		$page = abcd_ext_oai_list_records($harvest, $range, $token, 60);
		$out['pages']++;
		if (!$page['ok']) {
			$out['error'] = $page['error'];
			break;
		}
		// Date of the first answer: the next harvest asks for records changed since then
		if (($state['started'] ?? '') === '' && $page['response_date'] !== '') $state['started'] = substr($page['response_date'], 0, 10);
		if ($page['complete_size'] !== null) $out['complete_size'] = $page['complete_size'];

		// The same identifier twice on a page: the last one counts
		$items = [];
		foreach ($page['records'] as $item) $items[$item['identifier']] = $item;

		$iso = '';
		$blank = [];
		$new_ids = [];
		foreach ($items as $id => $item) {
			$old = $map[$id] ?? 0;
			if ($item['deleted'] || $item['record'] === null) {
				if ($old) {
					$blank[] = $old;
					unset($map[$id]);
					if ($item['deleted']) $out['deleted']++;
				}
				continue;
			}
			if ($old) {
				$blank[] = $old;
				$out['updated']++;
			} else {
				$out['added']++;
			}
			$iso .= abcd_ext_iso_record(abcd_ext_replica_fields($item, $harvest, $today));
			$new_ids[] = $id;
		}
		if ($blank) abcd_ext_replica_blank($info, $blank);
		if ($iso !== '') {
			$next = abcd_ext_replica_next_mfn($info);
			$file = $info['dir'] . 'harvest/page.iso';
			file_put_contents($file, $iso);
			$r = abcd_ext_replica_mx($info, ['iso=' . $file, 'append=' . $info['db'], '-all', 'now']);
			@unlink($file);
			if ($r['status'] !== 0 || abcd_ext_replica_next_mfn($info) !== $next + count($new_ids)) {
				$out['error'] = 'mx: ' . trim(implode(' ', $r['output']));
				break;
			}
			// MFNs of the new records, in the order of the ISO file
			foreach ($new_ids as $i => $id) $map[$id] = $next + $i;
		}
		$changed = $changed || $iso !== '' || $blank;
		$token = $page['token'];
		$state['token'] = $token;
	} while ($token !== '' && microtime(true) - $started < $limit);

	if ($out['error'] === '' && $token === '') {
		$out['complete'] = true;
		$state['last_complete'] = $state['started'] ?? '';
		$state['token'] = '';
	}
	if ($changed) {
		// Many empty records (changed or deleted): rewrite the base without them
		$total = abcd_ext_replica_next_mfn($info) - 1;
		if ($total > 0 && ($total - count(abcd_ext_replica_map($info))) * 5 > $total) {
			$compact = abcd_ext_replica_compact($info);
			if (!$compact['ok']) $out['error'] = $compact['error'];
		} else {
			abcd_ext_replica_fullinv($info);
		}
	}

	$out['ok'] = $out['error'] === '';
	$out['time'] = round(microtime(true) - $started, 1);
	$state['last_run'] = date('Y-m-d H:i:s');
	$state['last_error'] = $out['error'];
	$state['last_counts'] = ['added' => $out['added'], 'updated' => $out['updated'], 'deleted' => $out['deleted'], 'pages' => $out['pages']];
	$all_state = abcd_ext_harvest_state($db_path);
	$all_state[$harvest['id']] = $state;
	abcd_ext_harvest_state_save($info, $all_state);
	return $out;
}
