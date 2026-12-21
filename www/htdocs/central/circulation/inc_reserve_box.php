<?php
/**
 * Reserve box of the loan panel (panel_loans.php in reserve mode):
 * titles of the loan source are searched as in the loan (item_search.php,
 * type=title) and reserved with reserve_add.php, without leaving the panel.
 * Replaces the choice of a database and the long search form
 * (seleccionar_bd.php, reserve_buscar.php).
 *
 * 2026-12-21 rogercgui Created.
 */

/** Links the CSS and the JS of the circulation search boxes once per page. */
function CircSearchAssets(): string
{
	if (!empty($GLOBALS["circ_search_assets"])) return "";
	$GLOBALS["circ_search_assets"] = true;
	return "<link rel=\"stylesheet\" href=\"../circulation/loan_search.css\">\n<script src=\"../circulation/loan_search.js\"></script>\n";
}

/** Texts of the lang files for the search boxes, in UTF-8 (JSON). */
function CircSearchTexts(array $keys): array
{
	global $msgstr;
	$out = array();
	foreach ($keys as $k => $key) {
		$t = (string) ($msgstr[$key] ?? "");
		$out[$k] = mb_check_encoding($t, "UTF-8") ? $t : mb_convert_encoding($t, "UTF-8", "ISO-8859-1");
	}
	return $out;
}

/** HTML of the reserve box for a user. */
function CircReserveBox(string $user): string
{
	global $msgstr, $arrHttp, $content_charset;
	$h = function ($s) use ($content_charset) {
		return htmlspecialchars((string) $s, ENT_QUOTES, $content_charset ?? "UTF-8");
	};
	$texts = CircSearchTexts(array(
		"none" => "search_noresults", "reserve" => "reserve_confirm", "copies" => "reserve_copies",
		"loaned" => "reserve_onloan", "queue" => "reserve_queue", "position" => "reserve_position",
		"already" => "yareservado", "with_user" => "reserve_with_user", "blocked" => "reservations_not_allowed",
		"error" => "notreserved",
	));
	$out = CircSearchAssets();
	$out .= "<div class=\"reserve-box\">\n";
	$out .= "<h4>" . $h($msgstr["reserve_title"] ?? $msgstr["reserve"]) . "</h4>\n";
	if (isset($arrHttp["reserve_ok"]) and ctype_digit((string) $arrHttp["reserve_ok"])) {
		$out .= "<div class=\"reserve-msg ok\">" . $h($msgstr["reserved"]) . ". " . $h($msgstr["reserve_position"] ?? "") . ": " . (int) $arrHttp["reserve_ok"] . "</div>\n";
	}
	$out .= "<div class=\"loan-search\"><i class=\"fas fa-search loan-search-icon\"></i>"
		. "<input type=\"search\" id=\"reserve_search\" class=\"w-10\" autocomplete=\"off\" placeholder=\"" . $h($msgstr["reserve_search_ph"] ?? "") . "\">"
		. "<ul id=\"reserve_search_list\" class=\"loan-search-list\" role=\"listbox\" hidden></ul></div>\n";
	$out .= "<div id=\"reserve_pick\" class=\"reserve-pick\" hidden></div>\n";
	$out .= "<div id=\"reserve_msg\" class=\"reserve-msg\" aria-live=\"polite\" hidden></div>\n";
	$out .= "</div>\n";
	$out .= "<script>ReserveSearchInit(" . json_encode(array("user" => $user, "texts" => $texts)) . ");</script>\n";
	return $out;
}
