<?php
/**
 * Side menu of the configuration of the circulation, as in the settings of
 * the OPAC: the pages of configure_menu.php stay one click away, without
 * going back to the menu between them.
 *
 * Usage, in place of <div class="middle form"><div class="formContent">:
 *   echo circ_config_open();
 * The two divs are still closed by the page, as before.
 *
 * 2026-12-21 rogercgui Created.
 * 2026-12-31 rogercgui Columns of the lists (adm_lists.php)
 */

/**
 * Items of the menu: [script, label key, icon, scripts that belong to it].
 * The scripts of the item are the pages opened from it (forms, saving).
 */
function circ_config_items(): array
{
	global $ILL;
	$policy = array(
		array("adm_databases.php", "sourcedb", "fa-database", array("databases_configure.php", "databases_configure_update.php", "disable_db.php")),
		array("borrowers_configure.php", "bconf", "fa-users-cog", array("borrowers_configure_update.php")),
		array("adm_typeofusers.php", "typeofusers", "fa-user-tag", array("typeofusers_update.php")),
		array("adm_typeofitems.php", "typeofitems", "fa-tags", array("typeofitems_update.php")),
		array("adm_loanobjects.php", "objectpolicy", "fa-sliders-h", array("loanobjects_update.php")),
		array("adm_form_locales.php", "local", "fa-coins", array("locales_update.php")),
		array("adm_calendario.php", "calendar", "fa-calendar-alt", array()),
		array("sala_configure.php", "sala", "fa-book-reader", array()),
	);
	if (isset($ILL)) $policy[] = array("interbib_configure.php", "r_ill", "fa-handshake", array());
	$back = "&encabezado=s&retorno=../circulation/configure_menu.php";
	$outputs = array(
		array("adm_lists.php", "clist_cfg", "fa-columns", array()),
		array("receipts.php?base=trans" . $back, "receipts", "fa-receipt", array("receipts_ex.php")),
		array("../dbadmin/pft.php?base=trans" . $back, "reports_trans", "fa-exchange-alt", array()),
		array("../dbadmin/pft.php?base=suspml" . $back, "reports_suspml", "fa-user-slash", array()),
		array("../dbadmin/pft.php?base=users" . $back, "reports_borrowers", "fa-users", array()),
	);
	return array("policy" => array("fa-cogs", $policy), "outputs" => array("fa-print", $outputs));
}

/** Is the item the page being shown? */
function circ_config_is_active(array $item): bool
{
	global $arrHttp;
	$script = basename($_SERVER["SCRIPT_NAME"] ?? "");
	$parts = parse_url($item[0]);
	if (basename($parts["path"] ?? "") == $script) {
		// Same script with another base (dbadmin/pft.php for trans, suspml, users)
		parse_str($parts["query"] ?? "", $q);
		return !isset($q["base"]) or !isset($arrHttp["base"]) or $q["base"] == $arrHttp["base"];
	}
	return in_array($script, $item[3], true);
}

/** HTML of the side menu. */
function circ_config_menu(): string
{
	global $msgstr, $content_charset;
	$h = function ($s) use ($content_charset) {
		return htmlspecialchars((string) $s, ENT_QUOTES, $content_charset ?? "UTF-8");
	};
	// Links from dbadmin/pft.php go back to the circulation folder
	$prefix = basename(dirname($_SERVER["SCRIPT_NAME"] ?? "")) == "circulation" ? "" : "../circulation/";
	$fix = function ($url) use ($prefix) {
		if ($prefix == "") return $url;
		return strpos($url, "../") === 0 ? $url : $prefix . $url;
	};
	$home_active = basename($_SERVER["SCRIPT_NAME"] ?? "") == "configure_menu.php" ? " active-menu-item" : "";
	$out = "<nav class=\"circ-config-nav\">\n";
	$out .= "<a class=\"circ-config-home" . $home_active . "\" href=\"" . $h($fix("configure_menu.php?encabezado=s")) . "\"><i class=\"fas fa-home\"></i> " . $h($msgstr["configure"]) . "</a>\n";
	foreach (circ_config_items() as $group => $g) {
		$out .= "<div class=\"circ-config-group\"><i class=\"fas " . $g[0] . "\"></i> " . $h($msgstr[$group]) . "</div>\n<ul>\n";
		foreach ($g[1] as $item) {
			$url = $item[0];
			if (strpos($url, "?") === false) $url .= "?encabezado=s";
			$active = circ_config_is_active($item) ? " class=\"active-menu-item\" aria-current=\"page\"" : "";
			$out .= "<li" . $active . "><a href=\"" . $h($fix($url)) . "\"><i class=\"fas " . $item[2] . "\"></i> " . $h($msgstr[$item[1]]) . "</a></li>\n";
		}
		$out .= "</ul>\n";
	}
	$out .= "</nav>\n";
	return $out;
}

/** Opens the layout with the side menu (two divs left open, closed by the page). */
function circ_config_open(): string
{
	$css = !empty($GLOBALS["circ_config_css"]) ? "" : "<style>
.circ-config-menu { background: #fff; align-self: flex-start; }
/* Wide tables scroll inside the content instead of widening the page */
.circ-config-content { min-width: 0; }
.circ-config-nav, .circ-config-nav * { text-align: left !important; }
.circ-config-nav a { color: #334960; text-decoration: none; }
.circ-config-home, .circ-config-group { display: block; padding: 12px 15px; font-size: 15px; }
.circ-config-home { background: var(--abcd-light, #eef3f8); color: var(--abcd-blue, #1f4e79) !important; }
.circ-config-home:hover { background: #ddd; }
.circ-config-group { background: #f1f1f1; color: #444; border-top: 1px solid #ddd; }
.circ-config-nav ul { list-style: none; margin: 0; padding: 6px 0; border: 1px solid #ddd; border-top: none; }
.circ-config-nav li a { display: flex; gap: 4px; padding: 9px 16px; }
.circ-config-group { display: flex !important; gap: 6px; }
.circ-config-nav li a i { flex: 0 0 1.4em; margin-top: 3px; color: #6b7c93; }
.circ-config-nav li a:hover { background: #e7f3fe; color: #0056b3; }
.circ-config-nav .active-menu-item { font-weight: bold; background: var(--abcd-gray-200, #e9ecef); border-left: 4px solid var(--abcd-blue, #1f4e79); }
</style>\n";
	$GLOBALS["circ_config_css"] = true;
	return $css . "<div class=\"middle form row m-0\">\n<div class=\"formContent col-2 m-2 p-0 circ-config-menu\">\n" . circ_config_menu() . "</div>\n<div class=\"formContent col-9 m-2 circ-config-content\">\n";
}
