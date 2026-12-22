<?php
/*
 * Script:      common/inc_access_guard.php
 * Description: Access control shared by the pages of Central.
 *              abcd_stop_if_denied()  Ends the page when it has already sent the
 *                                     visitor to common/error_page.php. Included by
 *                                     get_post.php and config_extended.php.
 *              abcd_require_login()   For pages without their own check: the visitor
 *                                     must be logged in and, if a list is given, have
 *                                     one of the permissions (or CENTRAL_ALL).
 *              abcd_path_inside()     True when a file or folder (existing or not) is
 *                                     inside one of the given folders.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Created
 */

function abcd_stop_if_denied(): void
{
	foreach (headers_list() as $header) {
		if (stripos($header, "location:") === 0 && strpos($header, "common/error_page.php") !== false) exit;
	}
}

function abcd_require_login(array $permissions = array()): void
{
	if (session_status() !== PHP_SESSION_ACTIVE) session_start();
	$allowed = isset($_SESSION["permiso"]) && is_array($_SESSION["permiso"]);
	if ($allowed && count($permissions) > 0) {
		$permissions[] = "CENTRAL_ALL";
		$allowed = count(array_intersect($permissions, array_keys($_SESSION["permiso"]))) > 0;
	}
	if (!$allowed) {
		header("Location: ../common/error_page.php");
		exit;
	}
}

/**
 * Links and ".." are resolved, for a path that does not exist yet with
 * its nearest existing folder.
 */
function abcd_path_inside(string $path, array $folders): bool
{
	$path = str_replace("\\", "/", $path);
	if ($path === "" || strpos($path, "\0") !== false || preg_match('#(^|/)\.\.(/|$)#', $path)) return false;
	$rest = "";
	$real = realpath($path);
	while ($real === false) {
		$parent = dirname($path);
		if ($parent === $path || $parent === ".") return false;
		$rest = "/" . basename($path) . $rest;
		$path = $parent;
		$real = realpath($path);
	}
	$real = str_replace("\\", "/", $real) . $rest . "/";
	foreach ($folders as $folder) {
		$root = realpath($folder);
		if ($root === false) continue;
		$root = rtrim(str_replace("\\", "/", $root), "/") . "/";
		if (PHP_OS_FAMILY === "Windows" ? stripos($real, $root) === 0 : strpos($real, $root) === 0) return true;
	}
	return false;
}

abcd_stop_if_denied();
