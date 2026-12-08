<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/common/external/admin.php
 *  Purpose:  Administration of the external sources for ONE use, shared by
 *            the two pages that turn sources on:
 *
 *            - cataloguing: dbadmin/sru_conf.php (next to the Z39.50
 *              settings, permission CENTRAL_Z3950CONF);
 *            - OPAC: settings/opac/external_sources.php (CENTRAL_ALL).
 *
 *            Each page only turns sources on or off for its own use, so the
 *            people in charge of the cataloguing and of the OPAC do not
 *            change each other's choices. The key of a contract and the
 *            institution's own SRU servers belong to the source and are
 *            shared; a source of the institution can only be removed when
 *            the other use does not have it on.
 *
 *            $state = abcd_ext_admin_handle('catalog', $db_path, $msgstr);
 *            abcd_ext_admin_render('catalog', $state, $msgstr, [...]);
 *
 *            Texts: keys ext_* of lang/<lang>/opac.tab (the page must be
 *            UTF-8). The page checks the access and the token of its forms.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-05 rogercgui Created from settings/opac/external_sources.php:
 *                       sources turned on per use (external sources, part 6)
 *  2026-12-05 rogercgui Country column, sortable columns and filter
 * -------------------------------------------------------------------------
 */

require_once __DIR__ . '/external.php';

/**
 * Uses that a source has on, as written in bases/external_sources.json
 * (before the key check of abcd_ext_sources_all()).
 */
function abcd_ext_admin_stored_uses(array $local, array $source): array
{
	$setting = $local['sources'][$source['id']] ?? [];
	if (empty($setting['enabled'])) return [];
	$uses = (isset($setting['uses']) && is_array($setting['uses'])) ? $setting['uses'] : abcd_ext_admin_offered($source);
	return array_values(array_intersect(ABCD_EXT_USES, $uses));
}

/** Uses a source can have (those of sources.json; every use for a source of the institution). */
function abcd_ext_admin_offered(array $source): array
{
	$catalog = abcd_ext_catalog();
	return $catalog[$source['id']]['uses'] ?? ABCD_EXT_USES;
}

/** Message box used when the page gives no function of its own. */
function abcd_ext_admin_message(string $type, string $text, string $detail = ''): string
{
	$colors = ['success' => '#198754', 'error' => '#dc3545', 'warning' => '#b58105', 'info' => '#0d6efd'];
	$color = $colors[$type] ?? $colors['info'];
	$html = '<div class="ext-msg" role="' . ($type === 'error' ? 'alert' : 'status') . '" style="border-left:4px solid ' . $color . ';padding:.4rem .8rem;margin:.5rem 0;background:#f8f9fa">' . $text;
	if ($detail !== '') $html .= '<br><code style="font-size:11px">' . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . '</code>';
	return $html . '</div>';
}

/** A custom source from the form (null and an error text when invalid). */
function abcd_ext_admin_custom_from_post(array $post, array $known, array $msgstr, string &$error): ?array
{
	$id = strtolower(trim((string) ($post['new_id'] ?? '')));
	$source = [
		'id' => $id,
		'name' => trim((string) ($post['new_name'] ?? '')),
		'type' => 'sru',
		'url' => trim((string) ($post['new_url'] ?? '')),
		'version' => ($post['new_version'] ?? '1.1') === '1.2' ? '1.2' : '1.1',
		'marc_format' => ($post['new_marc_format'] ?? 'MARC21') === 'UNIMARC' ? 'UNIMARC' : 'MARC21',
		'schemas' => [
			'marc' => trim((string) ($post['new_schema_marc'] ?? '')),
			'dc' => trim((string) ($post['new_schema_dc'] ?? '')),
		],
		'indexes' => [],
		'uses' => ABCD_EXT_USES,
	];
	foreach (['any', 'title', 'author', 'subject', 'isbn', 'issn'] as $index) {
		$value = trim((string) ($post['new_index_' . $index] ?? ''));
		if ($value !== '') $source['indexes'][$index] = $value;
	}
	$search_url = trim((string) ($post['new_search_url'] ?? ''));
	if ($search_url !== '') $source['search_url'] = $search_url;

	if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,39}$/', $id)) {
		$error = $msgstr['ext_err_id'];
	} elseif (isset($known[$id])) {
		$error = $msgstr['ext_err_id_used'];
	} elseif ($source['name'] === '') {
		$error = $msgstr['ext_err_name'];
	} elseif (!abcd_ext_url_allowed($source['url'])) {
		$error = $msgstr['ext_err_url'];
	} elseif (!$source['indexes']) {
		$error = $msgstr['ext_err_indexes'];
	} elseif ($search_url !== '' && (!abcd_ext_url_allowed($search_url) || strpos($search_url, '{term}') === false)) {
		$error = $msgstr['ext_search_url'] . ': ' . $msgstr['ext_search_url_help'];
	} else {
		return $source;
	}
	return null;
}

/**
 * Runs the action of the form (Guardar, Agregar, Eliminar, Probar,
 * Explain) for the use $use.
 *
 * @return array ['messages' => [[type, text, detail]], 'test', 'explain', 'test_term', 'opcion', 'saved']
 */
function abcd_ext_admin_handle(string $use, string $db_path, array $msgstr): array
{
	$state = ['messages' => [], 'test' => null, 'explain' => null, 'test_term' => '', 'opcion' => '', 'saved' => false];
	if (!in_array($use, ABCD_EXT_USES, true)) return $state;
	$opcion = (string) ($_POST['Opcion'] ?? '');
	$state['opcion'] = $opcion;
	$file = abcd_ext_local_file($db_path);
	$local = abcd_ext_local_config($db_path);
	$all = abcd_ext_sources_all($db_path);

	// Turn sources on or off for this use; the other use is kept as it is
	if ($opcion === 'Guardar') {
		$config = $local;
		foreach ($all as $id => $source) {
			$uses = array_values(array_diff(abcd_ext_admin_stored_uses($local, $source), [$use]));
			if (!empty($_POST['enabled'][$id]) && in_array($use, abcd_ext_admin_offered($source), true)) $uses[] = $use;
			$uses = array_values(array_intersect(ABCD_EXT_USES, $uses));
			$entry = ['enabled' => (bool) $uses, 'uses' => $uses, 'key' => $local['sources'][$id]['key'] ?? ''];
			if (!empty($_POST['clear_key'][$id])) {
				$entry['key'] = '';
			} elseif (trim((string) ($_POST['key'][$id] ?? '')) !== '') {
				$entry['key'] = trim(str_replace(["\r", "\n"], '', (string) $_POST['key'][$id]));
			}
			$config['sources'][$id] = $entry;
		}
		$state['saved'] = abcd_ext_local_save($config, $db_path);
		$state['messages'][] = $state['saved'] ? ['success', $msgstr['updated'] ?? 'Updated', $file] : ['error', $msgstr['ext_not_saved'], $file];
	}

	// Add an SRU server of the institution (off for every use)
	if ($opcion === 'Agregar') {
		$error = '';
		$source = abcd_ext_admin_custom_from_post($_POST, $all, $msgstr, $error);
		if ($source === null) {
			$state['messages'][] = ['error', $error, ''];
		} else {
			$config = $local;
			$config['custom'][] = $source;
			$config['sources'][$source['id']] = ['enabled' => false, 'uses' => []];
			$state['messages'][] = abcd_ext_local_save($config, $db_path)
				? ['success', $msgstr['ext_added'], $source['name']]
				: ['error', $msgstr['ext_not_saved'], $file];
		}
	}

	// Remove a source of the institution, unless the other use has it on
	if ($opcion === 'Eliminar') {
		$id = (string) ($_POST['source'] ?? '');
		$source = $all[$id] ?? null;
		$others = $source ? array_diff(abcd_ext_admin_stored_uses($local, $source), [$use]) : [];
		if ($source === null || empty($source['custom'])) {
			$state['messages'][] = ['error', $msgstr['ext_err_id'], ''];
		} elseif ($others) {
			$labels = array_map(function ($u) use ($msgstr) {
				return $msgstr['ext_use_' . $u] ?? $u;
			}, $others);
			$state['messages'][] = ['error', str_replace('{use}', implode(', ', $labels), $msgstr['ext_err_in_use']), ''];
		} else {
			$config = $local;
			$config['custom'] = array_values(array_filter($local['custom'], function ($s) use ($id) {
				return ($s['id'] ?? '') !== $id;
			}));
			unset($config['sources'][$id]);
			$state['messages'][] = abcd_ext_local_save($config, $db_path)
				? ['success', $msgstr['ext_removed'], $id]
				: ['error', $msgstr['ext_not_saved'], $file];
		}
	}

	$all = abcd_ext_sources_all($db_path);

	// Test a source with a real search (on or off)
	$test_term = trim((string) ($_POST['test_term'] ?? ''));
	if ($test_term === '') $test_term = 'dom casmurro';
	$state['test_term'] = $test_term;
	if ($opcion === 'Probar' && isset($all[$_POST['source'] ?? ''])) {
		$source = $all[$_POST['source']];
		$index = isset($source['indexes']['title']) ? 'title' : (string) array_key_first($source['indexes']);
		$test = ['source' => $source, 'marc' => null, 'dc' => null];
		foreach (['marc', 'dc'] as $format) {
			if (($source['schemas'][$format] ?? '') === '') continue;
			$test[$format] = abcd_ext_search($source, [$index => $test_term], ['max' => 3, 'format' => $format, 'timeout' => 15]);
		}
		$state['test'] = $test;
	}

	// Explain of a source (schemas and indexes the server announces)
	if ($opcion === 'Explain' && isset($all[$_POST['source'] ?? ''])) {
		$state['explain'] = ['source' => $all[$_POST['source']], 'result' => abcd_ext_sru_explain($all[$_POST['source']], 15)];
	}
	return $state;
}

/**
 * Prints the messages, the test results, the table of sources and the
 * form to add a server, for the use $use.
 *
 * @param array $options hidden      fields added to every form (lang, base, token...)
 *                       message     function (type, text, detail) => HTML
 *                       form_extra  HTML printed in the save form, before the button
 *                       other_page  HTML: where the other use is set
 */
function abcd_ext_admin_render(string $use, array $state, array $msgstr, array $options = []): void
{
	global $db_path, $lang;
	$e = function ($text) {
		return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
	};
	$message = $options['message'] ?? 'abcd_ext_admin_message';
	$hidden = '';
	foreach (($options['hidden'] ?? []) as $name => $value) {
		$hidden .= '<input type="hidden" name="' . $e($name) . '" value="' . $e($value) . '">';
	}
	$all = abcd_ext_sources_all($db_path);
	$local = abcd_ext_local_config($db_path);
	$use_labels = ['catalog' => $msgstr['ext_use_catalog'], 'opac' => $msgstr['ext_use_opac']];
	$http_ok = function_exists('curl_init') || filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN);
	$hide_key = function (string $url, array $source) {
		$key = trim((string) ($source['key'] ?? ''));
		return $key !== '' ? str_replace([rawurlencode($key), $key], '***', $url) : $url;
	};

	foreach ($state['messages'] as [$type, $text, $detail]) echo $message($type, $text, $detail);
	if (!$http_ok) {
		echo $message('error', $msgstr['ext_no_http'], '');
	} elseif (!extension_loaded('openssl')) {
		echo $message('warning', $msgstr['ext_no_openssl'], '');
	}

	if ($state['test'] !== null) {
		$test = $state['test']; ?>
		<section class="ext-test" aria-live="polite">
			<h4><?php echo $msgstr['ext_test_of'] . ' ' . $e($test['source']['name']); ?></h4>
			<?php foreach (['marc' => 'MARC', 'dc' => 'Dublin Core'] as $format => $label) {
				$r = $test[$format];
				if ($r === null) continue;
				if ($r['ok']) {
					echo $message('success', $label . ': ' . str_replace(['{n}', '{s}'], [(string) $r['total'], (string) $r['time']], $msgstr['ext_test_ok']), '');
				} else {
					echo $message('error', $label . ': ' . $msgstr['ext_test_fail'] . ' ' . $e($r['error']), '');
				}
				if ($r['records']) {
					echo '<ol class="ext-sample">';
					foreach ($r['records'] as $record) {
						$line = $record['title'];
						if ($record['authors']) $line .= ' / ' . $record['authors'][0];
						if ($record['year'] !== '') $line .= ' (' . $record['year'] . ')';
						echo '<li>' . $e($line) . '</li>';
					}
					echo '</ol>';
				}
				if ($r['url'] !== '') echo '<p class="ext-url"><small>' . $e($hide_key($r['url'], $test['source'])) . '</small></p>';
			} ?>
		</section>
	<?php }

	if ($state['explain'] !== null) {
		$r = $state['explain']['result']; ?>
		<section class="ext-test">
			<h4>Explain: <?php echo $e($state['explain']['source']['name']); ?></h4>
			<?php if (!$r['ok']) {
				echo $message('error', $msgstr['ext_test_fail'] . ' ' . $e($r['error']), '');
			} elseif (!$r['schemas'] && !$r['indexes']) {
				echo $message('info', $msgstr['ext_explain_empty'], '');
			} else { ?>
				<p><strong><?php echo $msgstr['ext_schemas']; ?>:</strong> <?php echo $e(implode(', ', array_keys($r['schemas']))); ?></p>
				<p><strong><?php echo $msgstr['ext_indexes']; ?>:</strong> <?php echo $e(implode(', ', array_keys($r['indexes']))); ?></p>
			<?php } ?>
		</section>
	<?php } ?>

	<form name="ext_sources" method="post">
		<?php echo $hidden; ?>
		<input type="hidden" name="Opcion" value="Guardar">
		<p class="ext-filter"><label for="ext-filter"><?php echo $msgstr['ext_filter']; ?></label>
			<input type="search" id="ext-filter" size="30" oninput="extFilter(this.value)"></p>
		<div class="ext-table-wrap">
		<table class="table striped ext-table" id="ext-table">
			<thead>
				<tr>
					<th scope="col" aria-sort="none"><button type="button" class="ext-sort" onclick="extSort(0)"><?php echo $msgstr['ext_col_on_' . $use]; ?></button></th>
					<th scope="col" aria-sort="none"><button type="button" class="ext-sort" onclick="extSort(1)"><?php echo $msgstr['ext_col_source']; ?></button></th>
					<th scope="col" aria-sort="none"><button type="button" class="ext-sort" onclick="extSort(2)"><?php echo $msgstr['ext_col_country']; ?></button></th>
					<th scope="col"><?php echo $msgstr['ext_col_key']; ?></th>
					<th scope="col"><?php echo $msgstr['ext_col_test']; ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ($all as $id => $source) {
				$stored = abcd_ext_admin_stored_uses($local, $source);
				$offered = in_array($use, abcd_ext_admin_offered($source), true);
				$others = array_diff($stored, [$use]);
				$country = abcd_ext_country_name($source['country'], (string) ($lang ?? 'en')); ?>
				<tr>
					<td data-sort="<?php echo $offered ? (in_array($use, $stored, true) ? '0' : '1') : '2'; ?>">
						<?php if ($offered) { ?>
							<input type="checkbox" name="enabled[<?php echo $e($id); ?>]" value="1" id="on-<?php echo $e($id); ?>" <?php if (in_array($use, $stored, true)) echo 'checked'; ?>
								<?php if (!empty($source['requires_key']) && $source['key'] === '') echo 'title="' . $e($msgstr['ext_needs_key']) . '"'; ?>>
						<?php } else { echo '&mdash;'; } ?>
					</td>
					<td>
						<label for="on-<?php echo $e($id); ?>"><strong><?php echo $e($source['name']); ?></strong></label>
						<?php if ($source['custom']) echo ' <span class="ext-badge">' . $msgstr['ext_custom'] . '</span>'; ?>
						<br><small>SRU <?php echo $e($source['version']); ?> &middot; <?php echo $e($source['marc_format']); ?>
						<?php if ($source['checked'] !== '') echo ' &middot; ' . $msgstr['ext_checked'] . ' ' . $e($source['checked']); ?>
						<?php if ($source['homepage'] !== '') { ?> &middot; <a href="<?php echo $e($source['homepage']); ?>" target="_blank" rel="noopener"><?php echo $msgstr['ext_homepage']; ?></a><?php } ?></small>
						<?php if ($others) echo '<br><small class="ext-also">' . $msgstr['ext_also_on'] . ' ' . $e(implode(', ', array_map(function ($u) use ($use_labels) {
							return $use_labels[$u];
						}, $others))) . '</small>'; ?>
						<?php if ($source['notes'] !== '') echo '<br><small>' . $e($source['notes']) . '</small>'; ?>
					</td>
					<td><?php echo $e($country); ?></td>
					<td>
						<?php if (!empty($source['requires_key']) || $source['key'] !== '') { ?>
							<input type="password" name="key[<?php echo $e($id); ?>]" size="16" autocomplete="new-password"
								placeholder="<?php echo $e($source['key'] !== '' ? $msgstr['ext_key_kept'] : ''); ?>" aria-label="<?php echo $msgstr['ext_col_key']; ?>">
							<?php if ($source['key'] !== '') { ?><br><label><input type="checkbox" name="clear_key[<?php echo $e($id); ?>]" value="1"> <?php echo $msgstr['ext_clear_key']; ?></label><?php } ?>
						<?php } else { echo '&mdash;'; } ?>
					</td>
					<td class="ext-actions">
						<button type="submit" class="bt bt-blue" form="ext-action" name="source" value="<?php echo $e($id); ?>" onclick="document.getElementById('ext-opcion').value='Probar'"><i class="fas fa-vial"></i> <?php echo $msgstr['ext_test']; ?></button>
						<?php if ($source['custom']) { ?>
							<button type="submit" class="bt bt-gray" form="ext-action" name="source" value="<?php echo $e($id); ?>" onclick="document.getElementById('ext-opcion').value='Explain'">Explain</button>
							<button type="submit" class="bt bt-red" form="ext-action" name="source" value="<?php echo $e($id); ?>" aria-label="<?php echo $e($msgstr['ext_confirm_remove']); ?>" onclick="if (!confirm(<?php echo $e(json_encode($msgstr['ext_confirm_remove'])); ?>)) return false; document.getElementById('ext-opcion').value='Eliminar'"><i class="fas fa-trash"></i></button>
						<?php } ?>
					</td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		</div>
		<?php echo $options['form_extra'] ?? ''; ?>
		<p><button type="submit" class="bt bt-green m-2"><i class="fas fa-save"></i> <?php echo $msgstr['save'] ?? 'Save'; ?></button></p>
	</form>
	<?php if (!empty($options['other_page'])) echo '<p><small>' . $options['other_page'] . '</small></p>'; ?>

	<form id="ext-action" method="post" class="ext-test-term">
		<?php echo $hidden; ?>
		<input type="hidden" name="Opcion" id="ext-opcion" value="Probar">
		<label for="ext-term"><?php echo $msgstr['ext_test_term']; ?></label>
		<input type="text" id="ext-term" name="test_term" size="30" value="<?php echo $e($state['test_term']); ?>">
		<small><?php echo $msgstr['ext_test_help']; ?></small>
	</form>

	<hr>
	<details <?php if ($state['opcion'] === 'Agregar' && $state['messages'] && $state['messages'][0][0] === 'error') echo 'open'; ?>>
		<summary><h4 class="ext-summary"><?php echo $msgstr['ext_add_title']; ?></h4></summary>
		<p><small><?php echo $msgstr['ext_add_help']; ?></small></p>
		<form method="post" class="ext-add">
			<?php echo $hidden; ?>
			<input type="hidden" name="Opcion" value="Agregar">
			<?php
			$adding = $state['opcion'] === 'Agregar';
			$val = function ($name, $default = '') use ($e, $adding) {
				return $e($adding ? ($_POST[$name] ?? $default) : $default);
			};
			?>
			<table class="table">
				<tr><td><label for="new_id">Id</label></td><td><input type="text" id="new_id" name="new_id" size="20" pattern="[a-z0-9][a-z0-9_\-]{0,39}" required value="<?php echo $val('new_id'); ?>"> <small><?php echo $msgstr['ext_id_help']; ?></small></td></tr>
				<tr><td><label for="new_name"><?php echo $msgstr['ext_col_source']; ?></label></td><td><input type="text" id="new_name" name="new_name" size="50" required value="<?php echo $val('new_name'); ?>"></td></tr>
				<tr><td><label for="new_url">URL</label></td><td><input type="url" id="new_url" name="new_url" size="60" required placeholder="https://catalogue.example.org/sru" value="<?php echo $val('new_url'); ?>"></td></tr>
				<tr><td><label for="new_version"><?php echo $msgstr['ext_version']; ?></label></td><td>
					<select id="new_version" name="new_version"><option value="1.1">1.1</option><option value="1.2" <?php if ($val('new_version') === '1.2') echo 'selected'; ?>>1.2</option></select>
					<select name="new_marc_format" aria-label="MARC"><option value="MARC21">MARC 21</option><option value="UNIMARC" <?php if ($val('new_marc_format') === 'UNIMARC') echo 'selected'; ?>>UNIMARC</option></select>
				</td></tr>
				<tr><td><label for="new_schema_marc"><?php echo $msgstr['ext_schemas']; ?></label></td><td>
					MARC <input type="text" id="new_schema_marc" name="new_schema_marc" size="14" value="<?php echo $val('new_schema_marc', 'marcxml'); ?>">
					Dublin Core <input type="text" name="new_schema_dc" size="14" value="<?php echo $val('new_schema_dc', 'dc'); ?>" aria-label="Dublin Core">
				</td></tr>
				<?php
				$defaults = ['any' => 'cql.anywhere =', 'title' => 'dc.title =', 'author' => 'dc.creator =', 'subject' => 'dc.subject =', 'isbn' => 'bath.isbn =', 'issn' => 'bath.issn ='];
				$labels = ['any' => $msgstr['ext_idx_any'], 'title' => $msgstr['ext_idx_title'], 'author' => $msgstr['ext_idx_author'], 'subject' => $msgstr['ext_idx_subject'], 'isbn' => 'ISBN', 'issn' => 'ISSN'];
				foreach ($defaults as $index => $default) { ?>
					<tr><td><label for="new_index_<?php echo $index; ?>"><?php echo $msgstr['ext_indexes'] . ': ' . $labels[$index]; ?></label></td>
						<td><input type="text" id="new_index_<?php echo $index; ?>" name="new_index_<?php echo $index; ?>" size="24" value="<?php echo $val('new_index_' . $index, $default); ?>"></td></tr>
				<?php } ?>
				<tr><td><label for="new_search_url"><?php echo $msgstr['ext_search_url']; ?></label></td>
					<td><input type="url" id="new_search_url" name="new_search_url" size="60" placeholder="https://catalogue.example.org/search?q={term}" value="<?php echo $val('new_search_url'); ?>">
						<br><small><?php echo $msgstr['ext_search_url_help']; ?></small></td></tr>
			</table>
			<p><button type="submit" class="bt bt-green"><i class="fas fa-plus"></i> <?php echo $msgstr['ext_add']; ?></button></p>
		</form>
	</details>

	<style>
		.ext-table-wrap { overflow-x: auto; }
		.ext-table td { vertical-align: top; }
		.ext-actions { white-space: nowrap; }
		.ext-also { color: #555; }
		.ext-opac { margin: 1rem 0 0; padding: .5rem 1rem; border: 1px solid #d1d5db; border-radius: .4rem; }
		.ext-opac legend { float: none; width: auto; font-size: 1rem; font-weight: bold; padding: 0 .3rem; margin: 0; }
		.ext-badge { display: inline-block; padding: 0 .4rem; border-radius: .6rem; background: #e0e7ff; font-size: .8rem; }
		.ext-test { margin: 0 0 1rem; padding: .5rem 1rem; border: 1px solid #d1d5db; border-radius: .4rem; }
		.ext-sample { margin: .25rem 0 .5rem 1.25rem; }
		.ext-url { word-break: break-all; color: #555; }
		.ext-test-term { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin: .5rem 0; }
		.ext-summary { display: inline; cursor: pointer; }
		.ext-sort { border: 0; background: none; padding: 0; font-weight: bold; color: inherit; cursor: pointer; }
		.ext-sort::after { content: " \2195"; color: #999; }
		[aria-sort=ascending] .ext-sort::after { content: " \2191"; color: inherit; }
		[aria-sort=descending] .ext-sort::after { content: " \2193"; color: inherit; }
	</style>
	<script>
		// Sort the sources by a column (click again to reverse) and filter them by text
		function extSort(col) {
			var table = document.getElementById('ext-table'), th = table.tHead.rows[0].cells[col];
			var dir = th.getAttribute('aria-sort') === 'ascending' ? -1 : 1;
			Array.prototype.forEach.call(table.tHead.rows[0].cells, function (c) { if (c.hasAttribute('aria-sort')) c.setAttribute('aria-sort', 'none'); });
			th.setAttribute('aria-sort', dir === 1 ? 'ascending' : 'descending');
			var key = function (row) { var c = row.cells[col]; return (c.dataset.sort || c.textContent).trim(); };
			var body = table.tBodies[0], rows = Array.prototype.slice.call(body.rows);
			rows.sort(function (a, b) {
				return dir * key(a).localeCompare(key(b), undefined, { sensitivity: 'base' }) || a.cells[1].textContent.trim().localeCompare(b.cells[1].textContent.trim());
			});
			rows.forEach(function (r) { body.appendChild(r); });
		}
		function extFilter(text) {
			text = text.trim().toLowerCase();
			Array.prototype.forEach.call(document.getElementById('ext-table').tBodies[0].rows, function (r) {
				r.hidden = text !== '' && r.textContent.toLowerCase().indexOf(text) < 0;
			});
		}
	</script>
	<?php
}
