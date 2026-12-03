<?php
/*
* @file        inc_theme_package.php
* @description Installation and removal of themes of the user in
*              content/opac/themes/ (used by themes.php). The themes of the
*              ABCD package (opac/templates/) are never changed here.
*
*              Package: a zip with theme.def at the root or in one folder.
*              The name of the theme is that folder (or the name of the zip
*              when theme.def is at the root). Only files of themes are
*              accepted (php, css, js, images, fonts, def, json, txt, md,
*              html); no hidden files, links or paths outside the folder.
* CHANGE LOG:
* 2026-12-03 rogercgui Created (theme manager)
*/

const THM_PKG_MAX_FILES = 2000;
const THM_PKG_MAX_BYTES = 31457280; // 30 MB unpacked
const THM_PKG_EXTENSIONS = ['php', 'css', 'js', 'map', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'otf', 'eot', 'def', 'json', 'txt', 'md', 'html', 'htm', 'pft'];

/** Values of a theme.def text (KEY=VALUE lines) */
function thm_pkg_parse_def(string $text): array
{
	$info = [];
	foreach (preg_split('/\r\n|\n|\r/', $text) as $line) {
		$line = trim($line);
		if ($line === '' || $line[0] === '#' || $line[0] === ';' || strpos($line, '=') === false) continue;
		[$key, $value] = explode('=', $line, 2);
		$info[trim($key)] = trim($value);
	}
	return $info;
}

/** Version of the ABCD (htdocs/version.php), only digits and dots */
function thm_pkg_abcd_version(): string
{
	$file = dirname(rtrim(ABCD_CONTENT_PATH, '/\\')) . '/version.php';
	if (!defined('ABCD_VERSION') && is_file($file)) require_once($file);
	return preg_replace('/[^0-9.]/', '', defined('ABCD_VERSION') ? (string) ABCD_VERSION : '');
}

/**
 * Creates content/opac/themes/ when missing, with a .htaccess that blocks
 * direct access to the PHP files of the themes (they only run through the
 * OPAC) and an empty index.php.
 */
function thm_pkg_prepare_dir(string $user_dir): bool
{
	if (!is_dir($user_dir) && !@mkdir($user_dir, 0775, true)) return false;
	if (!is_file($user_dir . '.htaccess')) {
		@file_put_contents($user_dir . '.htaccess', "# Themes of the OPAC installed by the user.\n# PHP files of the themes only run through the OPAC.\nOptions -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pft|def)$\">\n    Require all denied\n</FilesMatch>\n");
	}
	if (!is_file($user_dir . 'index.php')) {
		@file_put_contents($user_dir . 'index.php', "<?php\n// Silence is golden.\n");
	}
	return is_writable($user_dir);
}

/** Removes a folder and everything in it */
function thm_pkg_rmdir(string $dir): bool
{
	if (is_link($dir) || is_file($dir)) return @unlink($dir);
	if (!is_dir($dir)) return true;
	foreach (array_diff(scandir($dir), ['.', '..']) as $item) {
		if (!thm_pkg_rmdir($dir . '/' . $item)) return false;
	}
	return @rmdir($dir);
}

/**
 * Installs (or updates) a theme from a zip file.
 *
 * @param string $zip_file  uploaded file
 * @param string $zip_name  original name of the file (name of the theme when theme.def is at the root)
 * @param array  $themes    opac_list_themes()
 * @param string $user_dir  content/opac/themes/ (with trailing slash)
 * @return array ['ok' => bool, 'msg' => key of opac.tab, 'vars' => [], 'name' => theme, 'update' => bool]
 */
function thm_pkg_install(string $zip_file, string $zip_name, array $themes, string $user_dir): array
{
	$fail = fn(string $msg, array $vars = []) => ['ok' => false, 'msg' => $msg, 'vars' => $vars, 'name' => '', 'update' => false];

	if (!class_exists('ZipArchive')) return $fail('thm_err_nozip');
	if (!thm_pkg_prepare_dir($user_dir)) return $fail('thm_err_write', ['dir' => $user_dir]);

	$zip = new ZipArchive();
	if ($zip->open($zip_file) !== true) return $fail('thm_err_zip');

	// 1. Entries: only plain files with safe paths and known extensions
	$files = [];
	$total = 0;
	for ($i = 0; $i < $zip->numFiles; $i++) {
		$stat = $zip->statIndex($i);
		$path = str_replace('\\', '/', (string) $stat['name']);
		if ($path === '' || substr($path, -1) === '/' || strpos($path, '__MACOSX/') === 0 || basename($path) === '.DS_Store' || basename($path) === 'Thumbs.db') continue;
		$parts = explode('/', $path);
		if ($path[0] === '/' || strpos($path, ':') !== false || strpos($path, "\0") !== false || in_array('..', $parts, true) || in_array('', $parts, true)) {
			$zip->close();
			return $fail('thm_err_path', ['file' => $path]);
		}
		foreach ($parts as $part) {
			if ($part[0] === '.') {
				$zip->close();
				return $fail('thm_err_file', ['file' => $path]);
			}
		}
		if ($zip->getExternalAttributesIndex($i, $opsys, $attr) && $opsys === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
			$zip->close();
			return $fail('thm_err_file', ['file' => $path]);
		}
		$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
		if (!in_array($ext, THM_PKG_EXTENSIONS, true) && !preg_match('/^(LICENSE|README|CHANGELOG|COPYING)$/i', basename($path))) {
			$zip->close();
			return $fail('thm_err_file', ['file' => $path]);
		}
		$total += (int) $stat['size'];
		$files[$i] = $path;
	}
	if (count($files) > THM_PKG_MAX_FILES || $total > THM_PKG_MAX_BYTES) {
		$zip->close();
		return $fail('thm_err_size');
	}

	// 2. Where theme.def is: at the root or in one folder
	$prefix = null;
	$name = '';
	if (in_array('theme.def', $files, true)) {
		$prefix = '';
		$name = strtolower(preg_replace('/[-_]?v?\d+(\.\d+)*$/i', '', pathinfo($zip_name, PATHINFO_FILENAME)));
	} else {
		$tops = array_unique(array_map(fn($p) => explode('/', $p, 2)[0], $files));
		if (count($tops) === 1 && in_array(reset($tops) . '/theme.def', $files, true)) {
			$prefix = reset($tops) . '/';
			$name = strtolower(reset($tops));
		}
	}
	if ($prefix === null) {
		$zip->close();
		return $fail('thm_err_nodef');
	}
	if (!preg_match('/^[a-z0-9_-]{1,64}$/', $name)) {
		$zip->close();
		return $fail('thm_err_name', ['name' => $name]);
	}
	if (isset($themes[$name]) && ($themes[$name]['_source'] ?? '') === 'core') {
		$zip->close();
		return $fail('thm_err_core', ['name' => $name]);
	}

	// 3. theme.def: NAME, VERSION, REQUIRES_ABCD
	$def = thm_pkg_parse_def((string) $zip->getFromName($prefix . 'theme.def'));
	if (trim($def['NAME'] ?? '') === '') {
		$zip->close();
		return $fail('thm_warn_noname');
	}
	$requires = preg_replace('/[^0-9.]/', '', $def['REQUIRES_ABCD'] ?? '');
	$abcd = thm_pkg_abcd_version();
	if ($requires !== '' && $abcd !== '' && version_compare($abcd, $requires, '<')) {
		$zip->close();
		return $fail('thm_err_requires', ['version' => $requires, 'abcd' => $abcd]);
	}
	$update = is_dir($user_dir . $name);
	if ($update) {
		$old = $themes[$name]['VERSION'] ?? '';
		$new = $def['VERSION'] ?? '';
		if ($new === '' || ($old !== '' && version_compare($new, $old, '<='))) {
			$zip->close();
			return $fail('thm_err_version', ['name' => $name, 'old' => $old ?: '-', 'new' => $new ?: '-']);
		}
	}

	// 4. Extracts to a temporary folder, then moves it into place
	$tmp = $user_dir . '.tmp-' . bin2hex(random_bytes(6)) . '/';
	foreach ($files as $i => $path) {
		$relative = substr($path, strlen($prefix));
		$target = $tmp . $relative;
		if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0775, true)) {
			$zip->close();
			thm_pkg_rmdir(rtrim($tmp, '/'));
			return $fail('thm_err_write', ['dir' => $user_dir]);
		}
		$content = $zip->getFromIndex($i);
		if ($content === false || @file_put_contents($target, $content) === false) {
			$zip->close();
			thm_pkg_rmdir(rtrim($tmp, '/'));
			return $fail('thm_err_write', ['dir' => $user_dir]);
		}
	}
	$zip->close();

	if ($update) {
		// The previous version is kept in .backup/
		$backup_dir = $user_dir . '.backup/';
		if (!is_dir($backup_dir)) @mkdir($backup_dir, 0775, true);
		$backup = $backup_dir . $name . '-' . preg_replace('/[^0-9a-z.]/i', '', $themes[$name]['VERSION'] ?? '0') . '-' . date('YmdHis');
		if (!@rename($user_dir . $name, $backup)) {
			thm_pkg_rmdir(rtrim($tmp, '/'));
			return $fail('thm_err_write', ['dir' => $user_dir]);
		}
	}
	if (!@rename(rtrim($tmp, '/'), $user_dir . $name)) {
		thm_pkg_rmdir(rtrim($tmp, '/'));
		if ($update && isset($backup)) @rename($backup, $user_dir . $name);
		return $fail('thm_err_write', ['dir' => $user_dir]);
	}
	return ['ok' => true, 'msg' => $update ? 'thm_updated' : 'thm_installed', 'vars' => ['name' => $name, 'version' => $def['VERSION'] ?? ''], 'name' => $name, 'update' => $update];
}

/**
 * Removes a theme of the user (folder in content/opac/themes/).
 */
function thm_pkg_remove(string $name, string $user_dir): bool
{
	if (!preg_match('/^[a-z0-9_-]{1,64}$/', $name)) return false;
	$root = realpath($user_dir);
	$dir = realpath($user_dir . $name);
	if ($root === false || $dir === false || dirname($dir) !== $root) return false;
	return thm_pkg_rmdir($dir);
}
