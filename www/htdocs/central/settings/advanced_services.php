<?php
/*
 * Script:      settings/advanced_services.php
 * Description: Advanced services and resources of ABCD (administrators only).
 *              Clear circulation data: empties users, copies, loanobjects, trans,
 *              reserve, suspml and logtrans (all of them or one), for example to
 *              remove the sample data before the library starts using ABCD.
 *              The bibliographic databases are not touched.
 *              Scheduled tasks (abcd-jobs): settings/inc_jobs.php.
 *
 * CHANGE LOG:
 * 2026-12-21 rogercgui Created. Replaces circulation/menu_mantenimiento.php and
 *                      circulation/bases_inicializar.php (hidden in the circulation menu),
 *                      so that this task is out of the loan desk.
 * 2026-12-22 rogercgui Scheduled tasks (abcd-jobs).
 */
session_start();
if (!isset($_SESSION["permiso"])) {
	header("Location: ../common/error_page.php");
	exit;
}
if (!isset($_SESSION["lang"])) $_SESSION["lang"] = "en";
$lang = $_SESSION["lang"];
include("../common/get_post.php");
include("../config.php");
include("../common/inc_nodb_lang.php");
include("../lang/admin.php");
include("../lang/dbadmin.php");
include("../lang/soporte.php");
include("../common/inc_check_referrer.php");
Check_Referrer();

if (!isset($_SESSION["permiso"]["CENTRAL_ALL"])) {
	include("../common/header.php");
	echo "<h2>" . $msgstr["invalidright"] . "</h2>";
	include("../common/footer.php");
	exit;
}

/** Databases of the circulation that can be cleared here, in this order. */
$adv_circ_dbs = array("users", "copies", "loanobjects", "trans", "reserve", "suspml", "logtrans");

function adv_h($s)
{
	return htmlspecialchars((string) $s, ENT_QUOTES, "ISO-8859-1");
}

function adv_db_exists($base)
{
	global $db_path;
	return is_dir($db_path . $base . "/data") && file_exists(abcd_par_path($base));
}

/** Number of records (MAXMFN), or null when the database cannot be read. */
function adv_db_records($base)
{
	global $db_path, $Wxis, $xWxis, $wxisUrl;
	$IsisScript = $xWxis . "administrar.xis";
	$query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Opcion=status";
	$contenido = array();
	include("../common/wxis_llamar.php");
	foreach ($contenido as $linea) {
		$linea = trim($linea);
		if (substr($linea, 0, 7) == "MAXMFN:") return (int) substr($linea, 7);
	}
	return null;
}

/** Empties a database (master file and index). */
function adv_db_clear($base)
{
	global $db_path, $Wxis, $xWxis, $wxisUrl;
	$IsisScript = $xWxis . "administrar.xis";
	$query = "&base=" . $base . "&cipar=" . abcd_par_path($base) . "&Opcion=inicializar";
	$contenido = array();
	include("../common/wxis_llamar.php");
	return adv_db_records($base) === 0;
}

// Token of the forms of this page
if (empty($_SESSION["adv_token"])) $_SESSION["adv_token"] = bin2hex(random_bytes(16));

$messages = array();
$errors = array();
include("inc_jobs.php");
$jobs_message = null;
if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST" and in_array($_POST["accion"] ?? "", array("jobs_save", "jobs_run", "jobs_dry", "jobs_mail", "jobs_ack", "jobs_ignore"), true)) {
	if (!hash_equals($_SESSION["adv_token"], (string) ($_POST["token"] ?? ""))) {
		$errors[] = "Invalid request";
	} else {
		$jobs_message = jobs_handle();
		if (isset($_POST["jobs_ajax"])) {
			jobs_json(array("message" => jobs_message($jobs_message)));
			exit;
		}
	}
}
if (isset($_GET["jobs_status"])) {
	jobs_status();
	exit;
}
if (($_SERVER["REQUEST_METHOD"] ?? "") == "POST" and ($arrHttp["accion"] ?? "") == "clear") {
	if (!hash_equals($_SESSION["adv_token"], (string) ($arrHttp["token"] ?? ""))) {
		$errors[] = "Invalid request";
	} else {
		$target = (string) ($arrHttp["dbname"] ?? "");
		$word = trim((string) ($arrHttp["word"] ?? ""));
		if ($target == "ALL") {
			$list = array_values(array_filter($adv_circ_dbs, "adv_db_exists"));
			$expected = $msgstr["adv_word_all"];
		} elseif (in_array($target, $adv_circ_dbs, true) and adv_db_exists($target)) {
			$list = array($target);
			$expected = $target;
		} else {
			$list = array();
			$expected = null;
		}
		if ($expected === null) {
			$errors[] = "Invalid database";
		} elseif (strcasecmp($word, $expected) != 0) {
			$errors[] = $msgstr["adv_wrong_word"];
		} else {
			foreach ($list as $base) {
				if (adv_db_clear($base)) {
					$messages[] = $base . ": " . $msgstr["adv_cleared"];
				} else {
					$errors[] = $base . ": " . $msgstr["adv_not_cleared"];
				}
			}
		}
	}
}

include("../common/header.php");
?>
<body>
<script>
function AdvClear(target, word) {
	var f = document.adv_clear;
	var typed = document.getElementById("word_" + target).value;
	if (typed.trim().toLowerCase() != word.toLowerCase()) {
		alert(<?php echo json_encode($msgstr["adv_wrong_word"]); ?>);
		return;
	}
	if (!confirm(<?php echo json_encode($msgstr["adv_confirm"]); ?>)) return;
	f.dbname.value = target;
	f.word.value = typed;
	f.submit();
}
</script>
<?php include("../common/institutional_info.php"); ?>
<div class="sectionInfo">
	<div class="breadcrumb"><i class="fas fa-tools"></i> <?php echo $msgstr["adv_title"]; ?></div>
	<div class="actions">
		<?php
		$backtoscript = "conf_abcd.php";
		include "../common/inc_back.php";
		include "../common/inc_home.php";
		?>
	</div>
	<div class="spacer">&#160;</div>
</div>
<div class="middle homepage">
	<div class="mainBox">
		<div class="boxContent">
			<p><?php echo $msgstr["adv_intro"]; ?></p>
			<?php
			foreach ($messages as $m) echo "<div style='color:green; padding:10px; border:1px solid green; margin-bottom:10px; background:#eaffea;'>" . adv_h($m) . "</div>";
			foreach ($errors as $m) echo "<div style='color:red; padding:10px; border:1px solid red; margin-bottom:10px; background:#ffeaea;'>" . adv_h($m) . "</div>";
			?>

			<?php jobs_render($_SESSION["adv_token"], $jobs_message); ?>
			<hr>
			<h2><i class="fas fa-eraser"></i> <?php echo $msgstr["adv_circ_title"]; ?></h2>
			<p><?php echo $msgstr["adv_circ_desc"]; ?>
				<a href="admin_backup.php" class="bt bt-blue bt-sm"><i class="fas fa-file-archive"></i> <?php echo $msgstr["adv_backup_first"]; ?></a>
			</p>

			<table class="listTable" style="width:100%">
				<thead>
					<tr>
						<th><?php echo $msgstr["adv_db"]; ?></th>
						<th><?php echo $msgstr["adv_content"]; ?></th>
						<th style="text-align:right"><?php echo $msgstr["adv_records"]; ?></th>
						<th><?php echo $msgstr["adv_type_word"]; ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
				<?php
				foreach ($adv_circ_dbs as $base) {
					echo "<tr><td><strong>" . $base . "</strong></td><td>" . $msgstr["adv_db_" . $base] . "</td>";
					if (!adv_db_exists($base)) {
						echo "<td style='text-align:right'>-</td><td colspan='2'><em>" . $msgstr["adv_missing"] . "</em></td></tr>\n";
						continue;
					}
					$n = adv_db_records($base);
					echo "<td style='text-align:right'>" . ($n === null ? "?" : $n) . "</td>";
					echo "<td><input type='text' id='word_" . $base . "' size='14' placeholder='" . $base . "' autocomplete='off'></td>";
					echo "<td><a href=\"javascript:AdvClear('" . $base . "','" . $base . "')\" class='bt bt-red'><i class='fas fa-trash-alt'></i> " . $msgstr["adv_clear"] . "</a></td></tr>\n";
				}
				?>
				<tr style="background:#fff3f3">
					<td colspan="3"><strong><?php echo $msgstr["adv_clear_all"]; ?></strong><br><small><?php echo $msgstr["adv_all_desc"]; ?></small></td>
					<td><input type="text" id="word_ALL" size="14" placeholder="<?php echo adv_h($msgstr["adv_word_all"]); ?>" autocomplete="off"></td>
					<td><a href="javascript:AdvClear('ALL',<?php echo adv_h(json_encode($msgstr["adv_word_all"])); ?>)" class="bt bt-red"><i class="fas fa-trash-alt"></i> <?php echo $msgstr["adv_clear_all"]; ?></a></td>
				</tr>
				</tbody>
			</table>

			<form name="adv_clear" method="post" action="advanced_services.php">
				<input type="hidden" name="accion" value="clear">
				<input type="hidden" name="token" value="<?php echo adv_h($_SESSION["adv_token"]); ?>">
				<input type="hidden" name="dbname">
				<input type="hidden" name="word">
			</form>
		</div>
	</div>
</div>
<?php include("../common/footer.php"); ?>
