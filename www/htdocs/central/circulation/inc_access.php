<?php
/**
 * Access control of the circulation pages.
 *
 * circ_access() stops the page (redirect to common/error_page.php + exit)
 * when there is no Central session, or when the profile has no circulation
 * permission. CENTRAL_ALL and CIRC_CIRCALL open every page. When $perms is
 * given, one of those permissions is required (the same ones the circulation
 * menu uses to show the button); otherwise any CIRC_* permission is enough.
 *
 * The old checks of the pages sent the redirect header but did not stop, so
 * the rest of the page ran without a session.
 *
 * Pages that change data call circ_access($perms, true): the request must
 * come from ABCD itself (circ_request_from_site()). A link, image or form on
 * another site opened by a logged-in librarian is refused (CSRF).
 *
 * 2026-12-20 rogercgui Created.
 * 2026-12-21 rogercgui Check of the origin of the request for pages that
 *                      change data; circ_require_post(); circ_valid_name().
 */

function circ_access_denied()
{
	if (!headers_sent()) {
		header("Location: ../common/error_page.php");
	} else {
		echo "<p><a href=\"../common/error_page.php\">Session expired</a></p>";
	}
	exit;
}

/**
 * Request sent from a page of this server (or typed / bookmarked)?
 *
 * Uses the Sec-Fetch-Site header of current browsers; without it, the host
 * of Origin or Referer. A request without any of them is accepted (old
 * browsers, referrer turned off).
 */
function circ_request_from_site(): bool
{
	$site = strtolower($_SERVER["HTTP_SEC_FETCH_SITE"] ?? "");
	if ($site != "") return $site != "cross-site";
	$host = strtolower(preg_replace('/:\d+$/', '', $_SERVER["HTTP_HOST"] ?? ""));
	foreach (["HTTP_ORIGIN", "HTTP_REFERER"] as $key) {
		$value = $_SERVER[$key] ?? "";
		if ($value == "" or $value == "null") continue;
		$from = strtolower((string) parse_url($value, PHP_URL_HOST));
		return $from != "" and $from == $host;
	}
	return true;
}

function circ_access_forbidden(string $message)
{
	if (!headers_sent()) http_response_code(403);
	echo "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><title>ABCD</title></head><body>";
	echo "<p>" . htmlspecialchars($message) . "</p>";
	echo "<p><a href=\"../common/inicio.php?modulo=loan\">ABCD</a></p></body></html>";
	exit;
}

/** Pages that save a form: only POST. */
function circ_require_post()
{
	if (($_SERVER["REQUEST_METHOD"] ?? "") != "POST") {
		circ_access_forbidden("This page only accepts the form of ABCD (POST).");
	}
}

/** A database or file name: letters, digits, "_", "-" and "." (not first). */
function circ_valid_name($value): bool
{
	return is_string($value) && preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]{0,63}$/', $value) === 1;
}

/**
 * @param array $perms CIRC_* permissions accepted by the page (any of them)
 * @param bool  $write the page changes data: refuse requests from other sites
 */
function circ_access(array $perms = [], bool $write = false)
{
	if ($write and !circ_request_from_site()) {
		circ_access_forbidden("Request refused: it did not come from an ABCD page.");
	}
	if (session_status() == PHP_SESSION_NONE) session_start();
	$p = $_SESSION["permiso"] ?? null;
	if (!isset($_SESSION["login"]) or !is_array($p)) circ_access_denied();
	if (isset($p["CENTRAL_ALL"]) or isset($p["CIRC_CIRCALL"])) return;
	if (count($perms) > 0) {
		foreach ($perms as $perm) {
			if (isset($p[$perm])) return;
		}
		circ_access_denied();
	}
	foreach ($p as $key => $value) {
		if (strpos((string) $key, "CIRC_") === 0) return;
	}
	circ_access_denied();
}
