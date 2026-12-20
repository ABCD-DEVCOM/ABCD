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
 * 2026-12-20 rogercgui Created.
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
 * @param array $perms CIRC_* permissions accepted by the page (any of them)
 */
function circ_access(array $perms = [])
{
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
