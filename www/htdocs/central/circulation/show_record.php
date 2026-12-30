<?php
/**
 * @file:   circulation/show_record.php
 * @desc:   A record of the circulation lists (browse.php): who the borrower is
 *          and the situation, and below the record in the format of the database.
 *
 * Parameters: base (users, trans, suspml, reserve) and Mfn.
 *
 * 2026-12-30 rogercgui Created.
 */
session_start();
include_once("inc_access.php");
circ_access(array("CIRC_CIRCDATABASES"));
include("../common/get_post.php");
include("../config.php");
$lang = $_SESSION["lang"] ?? "en";
include("../lang/admin.php");
include("../lang/prestamo.php");
include_once("inc_lists.php");

$base = is_string($_GET["base"] ?? null) ? $_GET["base"] : "";
$mfn = (int) ($_GET["Mfn"] ?? 0);
// Not $def: that name holds the settings of abcd.def, used by wxis_llamar.php
$list = clist_definition($base);
if ($list === null or $mfn < 1) circ_access_forbidden("This record does not exist.");

$rows = clist_rows($base, $list, "", $mfn);
if ($base == "reserve") $rows = clist_titles($rows);
$r = $rows[0] ?? null;

// Format of the database, as in the data entry
$record = array();
$pft = $db_path . $base . "/pfts/" . $lang . "/" . $base . ".pft";
if (!is_file($pft)) $pft = $db_path . $base . "/pfts/" . $lang_db . "/" . $base . ".pft";
if ($r !== null and is_file($pft)) {
	$IsisScript = $xWxis . "imprime.xis";
	$query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&from=" . $mfn . "&to=" . $mfn . "&Formato=@" . $pft . "&Opcion=rango";
	include("../common/wxis_llamar.php");
	$record = $contenido;
}
include("../common/header_display.php");
?>
<link rel="stylesheet" href="lists.css">
<body class="cl-record">
<?php if ($r === null) { ?>
<p><?php echo clist_h(clist_t("clist_none")); ?></p>
<?php } else {
	if ($base != "users") { ?>
<div class="cl-card">
	<div class="cl-card-who">
		<small><?php echo clist_h(clist_t("clist_borrower")); ?></small>
		<strong><?php echo $r["user_found"] ? clist_h($r["name"] != "" ? $r["name"] : $r["user"]) : clist_h(clist_t("clist_no_user")); ?></strong>
		<span><?php
			echo clist_h(clist_t("usercode") . ": " . $r["user"]);
			if (($r["usertype"] ?? "") != "") echo " &middot; " . clist_h($r["usertype"]);
		?></span>
	</div>
	<span class="cl-badge <?php echo $r["state_info"][2]; ?>"><?php echo clist_h($r["state"]); ?></span>
<?php if (($r["title"] ?? "") != "") echo '<div class="cl-card-title">' . clist_h($r["title"]) . '</div>'; ?>
</div>
<?php } ?>
<div class="cl-format"><?php echo implode("\n", $record); ?></div>
<?php } ?>
</body>
</html>
