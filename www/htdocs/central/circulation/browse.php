<?php
/**
 * @file:   circulation/browse.php
 * @desc:   Lists of the circulation: borrowers, loans, suspensions and fines,
 *          reserves. The header of each column has the order and the filter
 *          of the column. Replaces dataentry/browse.php in the circulation menu.
 *
 * Parameters: base (users, trans, suspml, reserve); view (situation); q (words);
 *   f[column] (filters); sort (column:asc|desc); range; page;
 *   export=csv; print=1. back=1 opens the list as the operator left it;
 *   unlock (from dataentry/fmt.php) also releases the record.
 *
 * 2026-12-30 rogercgui Created.
 */
session_start();
include_once("inc_access.php");
circ_access(array("CIRC_CIRCDATABASES"), true);
include("../common/get_post.php");
include("../config.php");
$lang = $_SESSION["lang"] ?? "en";
include("../lang/admin.php");
include("../lang/prestamo.php");
include_once("inc_lists.php");

$base = is_string($_GET["base"] ?? null) ? $_GET["base"] : "";
// Not $def: that name holds the settings of abcd.def, used by wxis_llamar.php
$list = clist_definition($base);
if ($list === null) circ_access_forbidden("This list does not exist.");

// Return from the edit form or after a delete
if (isset($_GET["unlock"]) or isset($_GET["back"])) {
	$mfn = (int) ($_GET["Mfn"] ?? 0);
	if (isset($_GET["unlock"]) and $mfn > 0) {
		// A deleted record stays deleted
		$IsisScript = $xWxis . ((int) ($_GET["Status"] ?? 0) != 0 ? "eliminarregistro.xis" : "unlock.xis");
		$query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Mfn=" . $mfn . "&login=" . urlencode($_SESSION["login"]);
		include("../common/wxis_llamar.php");
	}
	if (is_string($_GET["error"] ?? null)) $_SESSION["circ_list_error"] = $_GET["error"];
	header("Location: browse.php?" . ($_SESSION["circ_list"][$base] ?? "base=" . $base));
	exit;
}

$view = is_string($_GET["view"] ?? null) && isset($list["views"][$_GET["view"]]) ? $_GET["view"] : $list["default"];
$search = is_string($_GET["q"] ?? null) ? mb_substr(trim(circ_search_utf8($_GET["q"])), 0, 100, "UTF-8") : "";
$filters = clist_filters($list, $_GET["f"] ?? null);
$sort = explode(":", is_string($_GET["sort"] ?? null) ? $_GET["sort"] : "");
if (!isset($list["columns"][$sort[0]]) and $sort[0] != "mfn") $sort = $list["sort"];
$desc = ($sort[1] ?? "asc") == "desc";
$sort = $sort[0];
$range = in_array((int) ($_GET["range"] ?? 0), array(25, 50, 100, 200), true) ? (int) $_GET["range"] : 50;
$page = max(1, (int) ($_GET["page"] ?? 1));

$rows = clist_rows($base, $list, $view);
// The titles of the reserves are in the catalogs: all of them only when they are needed
$titles_later = ($base == "reserve" and $search == "" and !isset($filters["title"]) and $sort != "title" and !isset($_GET["export"]) and !isset($_GET["print"]));
if ($base == "reserve" and !$titles_later) $rows = clist_titles($rows);
if ($search != "") $rows = array_filter($rows, function ($r) use ($list, $search) {
	return clist_match_words($r, $list, $search);
});

// Values offered by the filters of kind "list", among the rows that pass the other filters
$values = array();
foreach ($list["columns"] as $key => $c) {
	if ($c[1] != "list") continue;
	$values[$key] = array();
	$others = array_diff_key($filters, array($key => 1));
	foreach ($rows as $r) {
		if (!clist_match($r, $list, $others)) continue;
		$v = $r[$key] == "" ? "-" : $r[$key];
		$values[$key][$v] = ($values[$key][$v] ?? 0) + 1;
	}
	foreach ($filters[$key] ?? array() as $v) $values[$key][$v] = $values[$key][$v] ?? 0;
	uksort($values[$key], function ($a, $b) {
		return strnatcmp(clist_fold((string) $a), clist_fold((string) $b));
	});
}
if (count($filters)) $rows = array_filter($rows, function ($r) use ($list, $filters) {
	return clist_match($r, $list, $filters);
});
$rows = clist_sort(array_values($rows), $list, $sort, $desc);
$total = count($rows);

if (($_GET["export"] ?? "") == "csv") {
	header("Content-Type: text/csv; charset=UTF-8");
	header("Content-Disposition: attachment; filename=\"" . $base . "_" . date("Ymd") . ".csv\"");
	header("Cache-Control: no-store");
	$out = fopen("php://output", "w");
	fwrite($out, "\xEF\xBB\xBF");
	fputcsv($out, array_column($list["columns"], 0), ";", '"', "");
	foreach ($rows as $r) {
		$line = array();
		foreach ($list["columns"] as $key => $c) {
			$v = $c[1] == "date" ? clist_date($r[$key]) : (string) $r[$key];
			// A spreadsheet must not run a value as a formula
			if ($c[1] != "number" and preg_match('/^[=+\-@\t]/', $v)) $v = "'" . $v;
			$line[] = $v;
		}
		fputcsv($out, $line, ";", '"', "");
	}
	exit;
}

// Address of the list with other values; null takes a value away
$state = array("base" => $base, "view" => $view, "q" => $search, "f" => $filters, "sort" => $sort . ":" . ($desc ? "desc" : "asc"), "range" => $range, "page" => $page);
$link = function (array $changes) use ($state): string {
	return "browse.php?" . clist_h(http_build_query(array_filter(array_merge($state, array("page" => null), $changes), function ($v) {
		return $v !== null and $v !== array();
	})));
};
$print = isset($_GET["print"]);
$pages = max(1, (int) ceil($total / $range));
$page = min($page, $pages);
if (!$print) {
	$_SESSION["circ_list"][$base] = http_build_query(array_merge($state, array("page" => $page)));
	$rows = array_slice($rows, ($page - 1) * $range, $range);
	if ($titles_later) $rows = clist_titles($rows);
}
$can_loan = (bool) array_intersect(array("CENTRAL_ALL", "CIRC_CIRCALL", "CIRC_LOAN"), array_keys($_SESSION["permiso"]));

/** Panel of a column: order and filter. */
function clist_panel(string $key, array $c, array $filters, array $values, string $sort, bool $desc, array $list, string $view, callable $link): string
{
	$h = "clist_h";
	$out = '<div class="cl-pop" id="cl-pop-' . $key . '" hidden>';
	$labels = $c[1] == "date" ? array("clist_oldest", "clist_newest") : array("clist_az", "clist_za");
	foreach (array("asc", "desc") as $i => $way) {
		$on = ($sort == $key and $desc == ($way == "desc"));
		$out .= '<button type="submit" name="sort" value="' . $key . ':' . $way . '" class="cl-sort' . ($on ? ' on' : '') . '"><i class="fas fa-sort-amount-' . ($i ? 'down' : 'down-alt') . '"></i> ' . $h(clist_t($labels[$i])) . '</button>';
	}
	$f = $filters[$key] ?? null;
	if ($c[1] == "state") {
		foreach ($list["views"] as $v => $text) $out .= '<a class="cl-sort' . ($v == $view ? ' on' : '') . '" href="' . $link(array("view" => $v)) . '">' . $h($text) . '</a>';
		return $out . '</div>';
	}
	if ($c[1] == "list") {
		$out .= '<div class="cl-values">';
		foreach ($values[$key] as $v => $n) {
			$out .= '<label><input type="checkbox" name="f[' . $key . '][]" value="' . $h($v) . '"' . (in_array((string) $v, $f ?? array(), true) ? ' checked' : '') . '> ' . $h($v == "-" ? clist_t("clist_empty") : $v) . ' <small>' . $n . '</small></label>';
		}
		$out .= '</div>';
	} elseif ($c[1] == "date") {
		foreach (array("from" => "clist_from", "to" => "clist_to") as $end => $text) {
			$out .= '<label class="cl-date">' . $h(clist_t($text)) . ' <input type="date" name="f[' . $key . '][' . $end . ']" value="' . $h($f[$end] ?? "") . '"></label>';
		}
	} else {
		$out .= '<label>' . $h(clist_t("clist_contains")) . ' <input type="text" name="f[' . $key . ']" value="' . $h($f ?? "") . '" maxlength="100"></label>';
	}
	$out .= '<div class="cl-pop-buttons"><button type="submit" class="bt bt-blue">' . $h(clist_t("clist_apply")) . '</button>';
	if ($f !== null) $out .= ' <a class="bt bt-gray" href="' . $link(array("f" => array_diff_key($filters, array($key => 1)))) . '">' . $h(clist_t("clist_clear")) . '</a>';
	return $out . '</div></div>';
}

include("../common/header.php");
?>
<link rel="stylesheet" href="lists.css">
<body<?php if ($print) echo ' class="cl-print" onload="window.print()"'; ?>>
<?php if (!$print) {
	include("../common/institutional_info.php"); ?>
<div class="sectionInfo">
	<div class="breadcrumb"><?php echo clist_h($list["title"]); ?></div>
	<div class="actions"></div>
	<?php include("submenu_prestamo.php"); ?>
</div>
<?php
	$ayuda = "circulation/browse.html";
	include("../common/inc_div-helper.php");
} else { ?>
<h2><?php echo clist_h($list["title"] . ": " . $list["views"][$view]); ?></h2>
<?php } ?>
<div class="middle list">
<div class="formContent cl">
<?php
if (isset($_SESSION["circ_list_error"])) {
	echo '<div class="cl-error">' . clist_h(circ_search_utf8(strip_tags(str_replace("<br>", " ", $_SESSION["circ_list_error"])))) . '</div>';
	unset($_SESSION["circ_list_error"]);
}
?>
<form name="lista" id="cl-form" method="get" action="browse.php">
	<input type="hidden" name="base" value="<?php echo $base; ?>">
	<input type="hidden" name="view" value="<?php echo $view; ?>">
	<input type="hidden" name="sort" value="<?php echo $sort . ":" . ($desc ? "desc" : "asc"); ?>">
	<div class="cl-tools">
		<div class="cl-views">
<?php foreach ($list["views"] as $v => $text) echo '<a href="' . $link(array("view" => $v)) . '"' . ($v == $view ? ' class="on" aria-current="page"' : '') . '>' . clist_h($text) . '</a>'; ?>
		</div>
		<div class="cl-search">
			<input type="search" name="q" value="<?php echo clist_h($search); ?>" placeholder="<?php echo clist_h(clist_t("clist_search")); ?>" maxlength="100" aria-label="<?php echo clist_h(clist_t("clist_search")); ?>">
			<button type="submit" class="bt bt-blue" title="<?php echo clist_h(clist_t("clist_search")); ?>"><i class="fas fa-search"></i></button>
		</div>
		<div class="cl-actions">
<?php if ($base == "users") { ?>
			<a class="bt bt-green" href="javascript:clistEdit('New',0)"><i class="fas fa-plus"></i> <?php echo clist_h(clist_t("clist_new_user")); ?></a>
<?php } ?>
			<a class="bt bt-gray" href="<?php echo $link(array("print" => 1)); ?>" target="_blank"><i class="fas fa-print"></i> <?php echo clist_h(clist_t("print")); ?></a>
			<a class="bt bt-gray" href="<?php echo $link(array("export" => "csv")); ?>"><i class="fas fa-file-excel"></i> <?php echo clist_h(clist_t("clist_export")); ?></a>
		</div>
	</div>
	<div class="cl-summary">
		<strong><?php echo clist_h(clist_t("clist_total", array("n" => $total))); ?></strong>
<?php
if ($search != "") echo '<a class="cl-chip" href="' . $link(array("q" => null)) . '">' . clist_h("\"" . $search . "\"") . ' <i class="fas fa-times"></i></a>';
foreach ($filters as $key => $f) {
	if ($list["columns"][$key][1] == "list") $text = implode(", ", array_map(function ($v) {
		return $v == "-" ? clist_t("clist_empty") : $v;
	}, $f));
	elseif ($list["columns"][$key][1] == "date") $text = (isset($f["from"]) ? clist_date(str_replace("-", "", $f["from"])) : "...") . " - " . (isset($f["to"]) ? clist_date(str_replace("-", "", $f["to"])) : "...");
	else $text = $f;
	echo '<a class="cl-chip" title="' . clist_h(clist_t("clist_clear")) . '" href="' . $link(array("f" => array_diff_key($filters, array($key => 1)))) . '">' . clist_h($list["columns"][$key][0] . ": " . $text) . ' <i class="fas fa-times"></i></a>';
}
if (count($filters) + ($search != "" ? 1 : 0) > 1) echo '<a class="cl-clear" href="' . $link(array("q" => null, "f" => null)) . '">' . clist_h(clist_t("clist_clear_all")) . '</a>';
?>
	</div>
	<div class="cl-scroll">
	<table class="listTable cl-table">
		<thead><tr>
<?php
foreach ($list["columns"] as $key => $c) {
	$filtered = isset($filters[$key]) || ($c[1] == "state" && $view != "");
	echo '<th scope="col"' . ($sort == $key ? ' aria-sort="' . ($desc ? 'descending' : 'ascending') . '"' : '') . '>';
	if ($print) {
		echo clist_h($c[0]) . "</th>";
		continue;
	}
	echo '<button type="button" class="cl-head' . ($filtered ? ' filtered' : '') . '" data-pop="cl-pop-' . $key . '" aria-expanded="false">' . clist_h($c[0]);
	if ($sort == $key) echo ' <i class="fas fa-long-arrow-alt-' . ($desc ? 'down' : 'up') . '"></i>';
	echo ' <i class="fas ' . ($filtered ? 'fa-filter' : 'fa-caret-down') . '"></i></button>';
	echo clist_panel($key, $c, $filters, $values, $sort, $desc, $list, $view, $link) . "</th>\n";
}
if (!$print) echo "<th></th>";
?>
		</tr></thead>
		<tbody>
<?php
foreach ($rows as $r) {
	$who = $base == "users" ? $r["name"] : ($r["name"] != "" ? $r["name"] : $r["user"]);
	echo "<tr>";
	foreach ($list["columns"] as $key => $c) {
		$v = $c[1] == "date" ? clist_date($r[$key]) : (string) $r[$key];
		$html = clist_h($v);
		if ($c[1] == "state") $html = '<span class="cl-badge ' . $r["state_info"][2] . '">' . $html . '</span>';
		if ($key == "due" and $r["state_info"][0] == "overdue") $html = '<span class="cl-late">' . $html . '</span>';
		if ($base == "users" and $key == "until" and $r["state_info"][0] == "expired") $html = '<span class="cl-late">' . $html . '</span>';
		if ($key == "name") {
			if ($base != "users" and !$r["user_found"] and $r["user"] != "") $html = '<span class="cl-missing">' . clist_h(clist_t("clist_no_user")) . '</span>';
			elseif ($can_loan and !$print and $r["user"] != "") $html = '<a href="panel_loans.php?usuario=' . rawurlencode($r["user"]) . '" title="' . clist_h(clist_t("statment")) . '">' . ($html != "" ? $html : clist_h($r["user"])) . '</a>';
		}
		echo '<td' . ($c[1] == "date" || $c[1] == "state" ? ' class="cl-nowrap"' : (in_array($key, array("title", "reason", "notes"), true) || ($c[1] == "text" && strpos($key, "c_") === 0) ? ' class="cl-long"' : '')) . '>' . $html . '</td>';
	}
	if (!$print) {
		echo '<td class="cl-nowrap cl-row-actions">';
		foreach (array(array("Show", "bt-blue", "far fa-eye", "show"), array("Edit", "bt-green", "fas fa-edit", "edit"), array("Delete", "bt-red", "far fa-trash-alt", "eliminar")) as $a) {
			$text = clist_h(clist_t($a[3]));
			echo '<button type="button" class="bt ' . $a[1] . '" title="' . $text . '" aria-label="' . $text . '" onclick="clist' . $a[0] . '(' . $r["mfn"] . ',this)" data-who="' . clist_h($who) . '"><i class="' . $a[2] . '"></i></button> ';
		}
		echo "</td>";
	}
	echo "</tr>\n";
}
if ($total == 0) echo '<tr><td class="cl-none" colspan="' . (count($list["columns"]) + 1) . '">' . clist_h(clist_t("clist_none")) . '</td></tr>';
?>
		</tbody>
	</table>
	</div>
<?php if (!$print) { ?>
	<div class="cl-pages">
<?php
	if ($pages > 1) {
		if ($page > 1) echo '<a href="' . $link(array("page" => $page - 1)) . '" aria-label="' . clist_h(clist_t("clist_previous")) . '">&lsaquo;</a>';
		$shown = 0;
		for ($p = 1; $p <= $pages; $p++) {
			if ($p != 1 and $p != $pages and abs($p - $page) > 2) continue;
			if ($p > $shown + 1) echo "<span>...</span>";
			echo $p == $page ? '<strong>' . $p . '</strong>' : '<a href="' . $link(array("page" => $p)) . '">' . $p . '</a>';
			$shown = $p;
		}
		if ($page < $pages) echo '<a href="' . $link(array("page" => $page + 1)) . '" aria-label="' . clist_h(clist_t("clist_next")) . '">&rsaquo;</a>';
	}
?>
		<label><?php echo clist_h(clist_t("clist_per_page")); ?>
		<select name="range" onchange="this.form.requestSubmit()">
<?php foreach (array(25, 50, 100, 200) as $n) echo "<option" . ($n == $range ? " selected" : "") . ">$n</option>"; ?>
		</select></label>
	</div>
<?php } ?>
</form>
</div>
</div>
<?php if (!$print) { ?>
<form name="clist_edit" method="post" action="../dataentry/fmt.php">
	<input type="hidden" name="base" value="<?php echo $base; ?>">
	<input type="hidden" name="cipar" value="<?php echo $base; ?>.par">
	<input type="hidden" name="Mfn"><input type="hidden" name="Status" value="0"><input type="hidden" name="Opcion">
	<input type="hidden" name="encabezado" value="s"><input type="hidden" name="retorno" value="../circulation/browse.php">
</form>
<form name="clist_delete" method="post" action="../dataentry/eliminar_registro.php">
	<input type="hidden" name="base" value="<?php echo $base; ?>">
	<input type="hidden" name="Mfn"><input type="hidden" name="from" value="1"><input type="hidden" name="encabezado" value="s">
	<input type="hidden" name="retorno" value="../circulation/browse.php?base=<?php echo $base; ?>&amp;back=1">
</form>
<dialog id="cl-dialog"><iframe name="cl_record" title="<?php echo clist_h(clist_t("show")); ?>"></iframe><button type="button" class="bt bt-red" onclick="this.parentNode.close()"><?php echo clist_h(clist_t("cerrar")); ?></button></dialog>
<script>
var clistConfig = <?php echo json_encode(array("base" => $base, "sure" => clist_t("clist_delete_sure"), "loan" => $base == "trans" ? clist_t("clist_delete_loan") : "")); ?>;
</script>
<script src="lists.js"></script>
<?php
	include("../common/footer.php");
} ?>
</body>
</html>
