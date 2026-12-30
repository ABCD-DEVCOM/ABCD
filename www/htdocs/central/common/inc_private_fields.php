<?php
/*
 * Script:      common/inc_private_fields.php
 * Description: The password of the library users is shown only to operators
 *              with all the rights (CENTRAL_ALL). For the others the field is
 *              removed from the record in memory before any format is applied,
 *              so it is also hidden by the formats made by each library.
 *              Nothing is changed in the database.
 *              abcd_private_tags()          Tags hidden for this operator.
 *              abcd_private_query()         Called by wxis_llamar.php before WXIS.
 *              abcd_private_output()        The same, for the format ALL.
 *              abcd_private_stop_export()   Exports of complete records.
 *
 * CHANGE LOG:
 * 2026-12-30 rogercgui Created
 */

/**
 * Tags of the database that this operator can not see: v610 (the one used by
 * the login of the OPAC) and the fields of type "Password" of the FDT.
 */
function abcd_private_tags(string $base): array
{
	static $found = array();
	if (strtolower($base) !== "users" || PHP_SAPI === "cli" || isset($_SESSION["permiso"]["CENTRAL_ALL"])) return array();
	// Only the pages of Central: the OPAC compares the password at the login
	$script = str_replace("\\", "/", (string) realpath($_SERVER["SCRIPT_FILENAME"] ?? ""));
	$central = rtrim(str_replace("\\", "/", dirname(__DIR__)), "/") . "/";
	if (stripos($script, $central) !== 0) return array();

	$db_path = $GLOBALS["db_path"] ?? "";
	if (!isset($found[$db_path])) {
		$tags = array("610" => "610");
		foreach ((array) glob($db_path . $base . "/def/*/" . $base . ".fdt") as $file) {
			foreach ((array) @file($file) as $line) {
				$t = explode("|", $line);
				$tag = trim($t[1] ?? "");
				if (trim($t[7] ?? "") === "P" && ctype_digit($tag)) $tags[$tag] = $tag;
			}
		}
		$found[$db_path] = array_values($tags);
	}
	return $found[$db_path];
}

/**
 * Puts proc('d610') in front of the format. The .xis scripts receive the format
 * in different ways: as text, or as the name of a file without "@" or ".pft".
 */
function abcd_private_query(string $query, string $script, string $base): string
{
	$tags = abcd_private_tags($base);
	if (count($tags) === 0) return $query;
	$proc = urlencode("proc('d" . implode("d", $tags) . "'),");

	$values = array();
	foreach (explode("&", $query) as $part) {
		$pair = explode("=", $part, 2);
		if (count($pair) === 2) $values[$pair[0]] = $pair[1];
	}
	$format = $values["Formato"] ?? "";
	$name = basename(str_replace("\\", "/", $script));
	// The name of the format is given without "@" (and without the extension)
	$by_name = array("cipres_usuario.xis" => "", "buscar_ingreso.xis" => "", "leer.xis" => ".pft", "leer_mfnrange.xis" => ".pft");

	if (isset($by_name[$name])) {
		if (trim($format) !== "" && $format !== "ALL" && ($name === "cipres_usuario.xis" || trim($values["Pft"] ?? "") === "")) {
			$query = preg_replace('/&(Formato|Pft)=[^&]*/', '', $query);
			return $query . "&Pft=" . $proc . "@" . $format . $by_name[$name];
		}
	} elseif ($name === "buscar.xis") {
		return $query . "&prepft=" . $proc;
	}
	return preg_replace('/(^|&)(Formato|Pft|pft)=(?!ALL(?:&|$)|&|$)/', '${1}${2}=' . $proc, $query);
}

/** Format ALL: one line for each field,   610 "value"<BR> */
function abcd_private_output(array $lines, string $base): array
{
	$tags = abcd_private_tags($base);
	if (count($tags) === 0) return $lines;
	$pattern = '/^\s*0*(' . implode("|", $tags) . ')\s+["\xAB]/';
	return array_values(array_filter($lines, function ($line) use ($pattern) {
		return !preg_match($pattern, (string) $line);
	}));
}

/** Files with the complete records (ISO, JSON) would take the hidden fields. */
function abcd_private_stop_export(string $base): void
{
	if (count(abcd_private_tags($base)) === 0) return;
	abcd_refuse_request(403, "Only an operator with all the rights can export complete records of \"" . $base . "\".");
}
