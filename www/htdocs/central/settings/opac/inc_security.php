<?php
/*
* @file        inc_security.php
* @description Checks shared by every page of the OPAC settings, run by
*              conf_opac_top.php before the page itself:
*                - names that become part of file paths (base, file, archivo,
*                  lang_copiar, lang_from, lang_to, lang_init, o_conf) are
*                  checked; an invalid value is replaced by "" so no path
*                  leaves the folders of the configuration (conf_opac_top.php
*                  stops the page when a file or language name was invalid);
*                - a form sent to these pages must carry the token of the
*                  session (opac_csrf). Without it the request is shown as a
*                  plain page and nothing is saved. assets/js/opac_config.js
*                  adds the token to every form.
*
* CHANGE LOG:
* 2026-12-03 rogercgui Created (OPAC settings, part 2)
*/

/** A database, folder or file name: letters, digits, "_", "-" and "." (not first). */
function opac_cfg_valid_name($value): bool
{
	return is_string($value) && preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,63}$/', $value) === 1;
}

/** A language code: pt, en, es_AR... */
function opac_cfg_valid_lang($value): bool
{
	return is_string($value) && preg_match('/^[a-z]{2,3}([_-][A-Za-z]{2,4})?$/', $value) === 1;
}

/** A configuration file name, with one of the extensions used by the OPAC. */
function opac_cfg_valid_file($value): bool
{
	return opac_cfg_valid_name($value) && preg_match('/\.(tab|dat|info|ix|xml|pft|def|txt|html?|lang|json)$/i', $value) === 1;
}

/** A database of the databases folder, or META (settings of the meta-search). */
function opac_cfg_valid_base($value): bool
{
	global $db_path;
	if ($value === "META") return true;
	return opac_cfg_valid_name($value) && is_dir($db_path . $value);
}

/**
 * Replaces by "" the request values that are not valid names, in $_GET,
 * $_POST and $_REQUEST.
 *
 * @return array keys with an invalid value, except base (an invalid
 *               database only opens the page without a database)
 */
function opac_cfg_clean_request(): array
{
	$bad = [];
	$rules = [
		'base'        => 'opac_cfg_valid_base',
		'file'        => 'opac_cfg_valid_file',
		'archivo'     => 'opac_cfg_valid_file',
		'lang_copiar' => 'opac_cfg_valid_lang',
		'lang_from'   => 'opac_cfg_valid_lang',
		'lang_to'     => 'opac_cfg_valid_lang',
		'lang_init'   => 'opac_cfg_valid_lang',
		'o_conf'      => 'opac_cfg_valid_name',
	];
	foreach ($rules as $key => $check) {
		foreach (['_GET', '_POST', '_REQUEST'] as $source) {
			if (isset($GLOBALS[$source][$key]) && $GLOBALS[$source][$key] !== '' && !$check($GLOBALS[$source][$key])) {
				$GLOBALS[$source][$key] = '';
				if ($key !== 'base') $bad[$key] = true;
			}
		}
	}
	return array_keys($bad);
}

/** Token of the session for the forms of the OPAC settings. */
function opac_cfg_csrf_token(): string
{
	if (empty($_SESSION['opac_csrf'])) {
		$_SESSION['opac_csrf'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['opac_csrf'];
}

/** true when the request carries the token of the session. */
function opac_cfg_csrf_ok(): bool
{
	$sent = $_POST['opac_csrf'] ?? ($_GET['opac_csrf'] ?? '');
	return is_string($sent) && $sent !== '' && hash_equals(opac_cfg_csrf_token(), $sent);
}

/**
 * Without the token, a form sent to these pages keeps only the values
 * used to open a page (database, language, level) and loses the rest, so
 * nothing is saved. The same for links that run an action (Opcion,
 * action, diccionario_accion, actualizar).
 *
 * @return bool true when what was dropped looked like a save (the page
 *              shows a notice)
 */
function opac_cfg_csrf_guard(): bool
{
	if (opac_cfg_csrf_ok()) {
		return false;
	}
	$dropped = false;
	$keep = ['base', 'lang', 'conf_level', 'o_conf', 'db_path', 'Conf', 'encabezado'];
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		foreach (array_keys($_POST) as $key) {
			if (!in_array($key, $keep, true)) {
				// A save sends Opcion or the fields of the form; a menu link sends only $keep
				if ($key !== 'Opcion' || trim((string) $_POST[$key]) !== '') $dropped = true;
				unset($_POST[$key], $_REQUEST[$key]);
			}
		}
		if (!empty($_FILES)) {
			$_FILES = [];
			$dropped = true;
		}
	}
	foreach (['Opcion', 'action', 'diccionario_accion', 'actualizar'] as $key) {
		if (isset($_GET[$key]) || isset($_REQUEST[$key])) {
			// process_batch and baixar only read
			if ($key === 'action' && in_array($_GET[$key] ?? '', ['process_batch', 'baixar'], true)) continue;
			if ($key === 'diccionario_accion' && ($_GET[$key] ?? '') === 'baixar') continue;
			unset($_GET[$key], $_REQUEST[$key]);
			$dropped = true;
		}
	}
	return $dropped;
}
