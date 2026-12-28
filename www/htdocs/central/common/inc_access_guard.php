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
 *              abcd_check_request()   Runs when this file is included: refuses a
 *                                     request sent by another site and names of
 *                                     databases or files that leave their folder.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Created
 * 2026-12-22 rogercgui Check the origin of the request and the names of databases and files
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

/**
 * True when the extension of an uploaded file name is one that must never be accepted,
 * because it could run on the server or change its configuration. Used by the upload
 * endpoints as an allowlist-by-exclusion (everything else is allowed).
 */
function abcd_upload_extension_blocked(string $name): bool
{
	$blocked = array("", "php", "phtml", "phar", "php3", "php4", "php5", "php7", "php8",
		"phps", "pht", "phtm", "shtml", "cgi", "pl", "py", "sh", "bash", "bat", "cmd",
		"com", "exe", "htaccess", "htpasswd", "ini", "asp", "aspx", "jsp", "jspx");
	$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
	return in_array($ext, $blocked, true);
}

/**
 * Was the request sent by a page of this server (or typed, or a bookmark)?
 *
 * Sec-Fetch-Site is sent by current browsers on https; without it, the host of
 * Origin or Referer is compared. A request without any of them is accepted.
 */
function abcd_request_from_site(): bool
{
	$site = strtolower($_SERVER["HTTP_SEC_FETCH_SITE"] ?? "");
	if ($site !== "") return $site !== "cross-site";

	// Behind a proxy the browser knows the name of the proxy, not HTTP_HOST
	$hosts = array($_SERVER["HTTP_HOST"] ?? "");
	$forwarded = $_SERVER["HTTP_X_FORWARDED_HOST"] ?? "";
	if ($forwarded !== "") {
		$hosts = array_merge($hosts, explode(",", $forwarded));
	} elseif (isset($_SERVER["HTTP_X_FORWARDED_FOR"]) || isset($_SERVER["HTTP_X_REAL_IP"]) || isset($_SERVER["HTTP_VIA"])) {
		return true; // proxy that does not tell the original host: cannot be compared
	}
	foreach ($hosts as $i => $host) {
		$hosts[$i] = strtolower(preg_replace('/:\d+$/', '', trim($host)));
	}
	foreach (array("HTTP_ORIGIN", "HTTP_REFERER") as $key) {
		$value = $_SERVER[$key] ?? "";
		if ($value === "" || $value === "null") continue;
		$from = strtolower((string) parse_url($value, PHP_URL_HOST));
		return $from !== "" && in_array($from, $hosts, true);
	}
	return true;
}

/**
 * Name of the first request value that is not acceptable as part of a file
 * path, or "" when all are fine.
 *   - databases and languages: one name, without folders;
 *   - files and folders: may have subfolders, but never "..".
 */
function abcd_bad_request_name(array $request): string
{
	$names = array("base", "database", "db", "baseactiva", "lang", "lenguaje", "profile", "profilename");
	$paths = array("archivo", "file", "filename", "fn", "path", "Path", "Dir", "storein", "copyname", "cnv", "cnvtab",
		"cnvtabsel", "wks", "picklist", "fgen", "fmt_name", "Formato", "igntab", "tipo", "type", "Table", "cipar", "nombre", "name");
	foreach ($names as $key) {
		if (!isset($request[$key]) || !is_string($request[$key])) continue;
		// Some lists send "name|description|..."
		$name = trim(explode("|", $request[$key])[0]);
		if ($name === ".." || preg_match('#[/\\\\\0\r\n`$;<>"\'&]#', $name)) return $key;
	}
	foreach ($paths as $key) {
		if (!isset($request[$key]) || !is_string($request[$key])) continue;
		$value = trim($request[$key]);
		if (strpos($value, "\0") !== false || preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $value)) return $key;
	}
	return "";
}

/**
 * Stops a request that another site made the browser send, or with a database
 * or file name that leaves the folders of ABCD.
 */
function abcd_check_request(): void
{
	if (PHP_SAPI === "cli") return;
	$script = basename($_SERVER["SCRIPT_NAME"] ?? "");
	// The login form may be on another site (see "retorno" in inicio.php)
	if ($script !== "inicio.php" && $script !== "error_page.php" && !abcd_request_from_site()) {
		abcd_refuse_request(403, "Request refused: it did not come from an ABCD page.");
	}
	// These two navigate folders and check the resulting path themselves
	if ($script !== "dirs_explorer.php" && $script !== "newfolder.php") {
		$key = abcd_bad_request_name($_REQUEST);
		if ($key !== "") abcd_refuse_request(400, "Request refused: invalid value for \"" . $key . "\".");
	}
}

function abcd_refuse_request(int $status, string $message): void
{
	if (!headers_sent()) http_response_code($status);
	echo "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><title>ABCD</title></head><body>";
	echo "<p>" . htmlspecialchars($message) . "</p>";
	echo "<p><a href=\"/central/common/inicio.php\" target=\"_top\">ABCD</a></p></body></html>";
	exit;
}

abcd_stop_if_denied();
abcd_check_request();
