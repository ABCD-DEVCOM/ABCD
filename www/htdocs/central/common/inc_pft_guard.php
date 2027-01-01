<?php
/*
 * Script:      common/inc_pft_guard.php
 * Description: A display format (PFT) that comes in the request may use only the
 *              formatting functions of the CISIS engine, not its system functions
 *              nor the functions that read or write files and databases of the
 *              server. A format stored in a file by an administrator is trusted
 *              and is not checked here (it is read by wxis as @file).
 *
 *              abcd_pft_bad_function($pft)   "" when safe, else "system" or "putenv":
 *                                            the name of a forbidden function found
 *                                            outside strings and comments of the PFT.
 *                                            Used when a format is saved.
 *              abcd_pft_query_guard($query)  Looks at the inline formats of a wxis
 *                                            query (Formato, Pft, prepft, prologo,
 *                                            epilogo, sortkey) and stops the page
 *                                            when one of them is not allowed.
 *
 *              In a format sent in the request the engine functions that run a
 *              command or write files/databases (system, proc with a file or
 *              database command, Gdump) are always refused, and so are the ones
 *              that open any file (cat, Gload) and a stored file (@...) outside
 *              the databases folder. putenv() is refused only for a visitor who
 *              is not logged in, because stored formats of some databases use it.
 *              The same functions keep working in a format stored in a file.
 *
 * CHANGE LOG:
 * 2026-12-31 rogercgui Created
 * 2027-01-01 rogercgui Also refuse proc (file/database commands), Gdump, Gload, cat
 *                      and @file outside the databases folder in a request format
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
 * Name of a forbidden system function used as a call in the PFT, or "". A letter
 * or "_" right before the name is part of another word and does not count (the
 * engine reads it the same way). Used when a format is saved in a file.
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
 * Reason why a format sent in the request is not allowed, or "". This is stricter
 * than abcd_pft_bad_function(): besides system() (and putenv() for a visitor who
 * is not logged in), it refuses the functions that run a command or read/write
 * files and databases, and a stored file (@...) outside the databases folder.
 */
function abcd_pft_request_refusal(string $value, bool $logged_in): string
{
	$code = abcd_pft_strip($value);

	// The system function
	if (preg_match('/(?<![a-zA-Z_])system\s*\(/i', $code)) return "system()";
	if (!$logged_in && preg_match('/(?<![a-zA-Z_])putenv\s*\(/i', $code)) return "putenv()";

	// proc with a command that writes a file (F) or a database/record (X), or
	// that loads/dumps a resource (G... = Gload/Gdump). The command is a string
	// argument, so it is read from the value itself, not from the stripped code.
	// proc('d...') of the private fields and proc('S') (sort) begin with another
	// letter and are kept.
	if (preg_match('/(?<![a-zA-Z_])proc\s*\(\s*[\'"`|]?\s*(F|X|G)/', $value)) return "proc()";
	// Gdump/Gload written as a function
	if (preg_match('/(?<![a-zA-Z_])(gdump|gload)\s*\(/i', $code)) return "Gdump/Gload";
	// Open any file of the server
	if (preg_match('/(?<![a-zA-Z_])cat\s*\(/i', $code)) return "cat()";

	// A stored file: @<name>. A plain name (@opac.pft) is read inside the database
	// folder and is allowed; a path that climbs folders (..) or an absolute path
	// outside the databases folder is refused (it could read any file).
	if (preg_match_all('/@\s*([^\s,\'"`|()\/][^\s,\'"`|()]*|\/[^\s,\'"`|()]*|[A-Za-z]:[\\\\\/][^\s,\'"`|()]*)/', $code, $m)) {
		$db_path = (string) ($GLOBALS["db_path"] ?? "");
		$db_norm = rtrim(str_replace("\\", "/", $db_path), "/");
		foreach ($m[1] as $path) {
			if (strpos($path, "..") !== false) return "@file";
			$norm = str_replace("\\", "/", $path);
			$absolute = ($norm !== "" && ($norm[0] === "/" || preg_match('/^[A-Za-z]:\//', $norm)));
			if ($absolute && ($db_norm === "" || stripos($norm, $db_norm) !== 0)) return "@file";
		}
	}

	return "";
}

/**
 * Stops the page when an inline format of the query is not allowed. A format that
 * is only the plain name of a stored file ("@name") is read inside the database
 * folder and is not inline content.
 */
function abcd_pft_query_guard(string $query): void
{
	$logged_in = isset($_SESSION["login"]) && $_SESSION["login"] !== "";
	foreach (explode("&", $query) as $part) {
		$pair = explode("=", $part, 2);
		if (count($pair) !== 2) continue;
		if (!in_array($pair[0], array("Formato", "Pft", "pft", "prepft", "prologo", "epilogo", "sortkey", "Sort", "formato_e"), true)) continue;
		$value = urldecode($pair[1]);
		$bad = abcd_pft_request_refusal($value, $logged_in);
		if ($bad !== "") {
			include_once __DIR__ . "/inc_access_guard.php";
			abcd_refuse_request(403, "Display format refused: " . $bad . " is not allowed in a format sent in the request.");
		}
	}
}
