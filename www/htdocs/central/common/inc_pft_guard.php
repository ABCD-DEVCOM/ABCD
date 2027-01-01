<?php
/*
 * Script:      common/inc_pft_guard.php
 * Description: A display format (PFT) that comes in the request may use only the
 *              formatting functions of the CISIS engine, not its system functions.
 *              A format stored in a file by an administrator is trusted and is not
 *              checked here (it is read by wxis as @file).
 *
 *              abcd_pft_bad_function($pft)   "" when safe, else "system" or "putenv":
 *                                            the name of a forbidden function found
 *                                            outside strings and comments of the PFT.
 *              abcd_pft_query_guard($query)  Looks at the inline formats of a wxis
 *                                            query (Formato, Pft, prepft, prologo,
 *                                            epilogo, sortkey) and stops the page
 *                                            when one of them is not allowed.
 *
 *              system() is always refused; putenv() is refused only for a visitor
 *              who is not logged in, because stored formats of some databases use it.
 *
 * CHANGE LOG:
 * 2026-12-31 rogercgui Created
 */

/**
 * Removes the strings and the comments of a PFT, so that only the code is checked. The same reading the CISIS format
 * compiler does: a function name inside a string is text, not a call.
 */
function abcd_pft_strip(string $pft): string
{
	$out = "";
	$n = strlen($pft);
	for ($i = 0; $i < $n; $i++) {
		$c = $pft[$i];
		if ($c === "'" || $c === '"' || $c === "|" || $c === "`") {
			$j = strpos($pft, $c, $i + 1);
			if ($j === false) break;
			$i = $j;
			$out .= " ";
		} elseif ($c === "/" && $i + 1 < $n && $pft[$i + 1] === "*") {
			$j = strpos($pft, "*/", $i + 2);
			if ($j === false) break;
			$i = $j + 1;
			$out .= " ";
		} else {
			$out .= $c;
		}
	}
	return $out;
}

/**
 * Name of a forbidden function used as a call in the PFT, or "". A letter or "_"
 * right before the name is part of another word and does not count (the engine
 * reads it the same way).
 */
function abcd_pft_bad_function(string $pft, bool $logged_in = true): string
{
	$code = abcd_pft_strip($pft);
	$forbidden = $logged_in ? array("system") : array("system", "putenv");
	foreach ($forbidden as $name) {
		if (preg_match('/(?<![a-zA-Z_])' . $name . '\s*\(/i', $code)) return $name;
	}
	return "";
}

/**
 * Stops the page when an inline format of the query is not allowed. A format that
 * is only the name or the path of a stored file ("@...") is not inline content.
 */
function abcd_pft_query_guard(string $query): void
{
	$logged_in = isset($_SESSION["login"]) && $_SESSION["login"] !== "";
	foreach (explode("&", $query) as $part) {
		$pair = explode("=", $part, 2);
		if (count($pair) !== 2) continue;
		if (!in_array($pair[0], array("Formato", "Pft", "pft", "prepft", "prologo", "epilogo", "sortkey", "Sort", "formato_e"), true)) continue;
		$value = urldecode($pair[1]);
		if (strpos($value, "@") === 0 && strpos($value, "(") === false) continue; // only a stored file
		$bad = abcd_pft_bad_function($value, $logged_in);
		if ($bad !== "") {
			include_once __DIR__ . "/inc_access_guard.php";
			abcd_refuse_request(403, "Display format refused: the function " . $bad . "() is not allowed in a format sent in the request.");
		}
	}
}
