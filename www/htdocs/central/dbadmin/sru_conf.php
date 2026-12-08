<?php
/*
* @file        sru_conf.php
* @description SRU sources of the cataloguing (import by SRU, next to the
*              Z39.50 client): turn each source on or off for the
*              cataloguing, give the key of a contract, add the
*              institution's own SRU servers and test them. The conversion
*              tables and the tables of ignored fields are those of the
*              Z39.50 settings (z3950_conf.php). The sources of the OPAC
*              are chosen in Central > OPAC settings > External sources.
*              Saved in bases/external_sources.json (see
*              central/common/external/admin.php).
*
*              Access: same rights as the Z39.50 settings
*              (CENTRAL_Z3950CONF, CENTRAL_ALL, also per database).
*
* CHANGE LOG:
* 2026-12-05 rogercgui Created (external sources, part 6)
*/
session_start();
include("../common/get_post.php");
include("../config.php");

$Permiso = $_SESSION["permiso"] ?? [];
$db = explode("|", (string) ($arrHttp["base"] ?? ""))[0];
if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $db)) $db = "";
$allowed = isset($Permiso["CENTRAL_ALL"]) || isset($Permiso["CENTRAL_Z3950CONF"])
	|| ($db !== "" && (isset($Permiso[$db . "_CENTRAL_ALL"]) || isset($Permiso[$db . "_CENTRAL_Z3950CONF"])));
if (!$allowed) {
	header("Location: ../common/error_page.php");
	exit;
}
$arrHttp["base"] = $db;
$lang = $_SESSION["lang"] ?? "en";

// The page is UTF-8 whatever the charset of the database (the texts of the
// sources come from opac.tab, which is UTF-8)
$charset = "UTF-8";
header("Content-Type: text/html; charset=UTF-8");
include("../lang/dbadmin.php");
include("../lang/admin.php");
include("../lang/opac.php");

require_once __DIR__ . "/../common/external/admin.php";

// Token of the forms of this page
if (empty($_SESSION["abcd_ext_csrf"])) $_SESSION["abcd_ext_csrf"] = bin2hex(random_bytes(32));
$token = $_SESSION["abcd_ext_csrf"];
if ($_SERVER["REQUEST_METHOD"] === "POST" && !hash_equals($token, (string) ($_POST["ext_csrf"] ?? ""))) {
	unset($_POST["Opcion"]);
}

$state = abcd_ext_admin_handle("catalog", $db_path, $msgstr);
$backtoscript = "../dbadmin/z3950_conf.php";

include("../common/header.php");
?>
<body>
<?php include("../common/institutional_info.php"); ?>
<div class="sectionInfo">
	<div class="breadcrumb">
		<?php echo $msgstr["z3950"] . " &gt; " . $msgstr["ext_cat_title"]; ?>
	</div>
	<div class="actions">
		<?php include "../common/inc_back.php"; ?>
	</div>
	<div class="spacer">&#160;</div>
</div>
<?php
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/global/external-sources";
include "../common/inc_div-helper.php";
?>
<div class="middle form">
	<div class="formContent">
		<h3><?php echo $msgstr["ext_cat_title"]; ?></h3>
		<p><?php echo $msgstr["ext_intro_catalog"]; ?></p>
		<code><?php echo htmlspecialchars(abcd_ext_local_file($db_path), ENT_QUOTES, "UTF-8"); ?></code>
		<hr>
		<?php abcd_ext_admin_render("catalog", $state, $msgstr, [
			"hidden" => ["base" => $db, "ext_csrf" => $token],
			"other_page" => $msgstr["ext_other_opac"],
		]); ?>
		<p>
			<a class="bt bt-blue" href="../dataentry/sru.php?base=<?php echo urlencode($db); ?>&amp;cipar=<?php echo urlencode($db . ".par"); ?>&amp;test=Y&amp;Opcion=test&amp;inframe=0&amp;backtoscript=../dbadmin/sru_conf.php">
				<?php echo $msgstr["test"] . ": " . $msgstr["ext_cat_import"]; ?></a>
		</p>
	</div>
</div>
<?php include("../common/footer.php"); ?>
