<?php
/*
* @file        adm_email.php
* @description E-mail settings of the OPAC (opac_conf/correo.ini), used to send
*              the selected records. See opac/functions/send_mails.php.
* CHANGE LOG:
* 2026-12-03 rogercgui Encryption (SECURE), test e-mail with the SMTP dialogue,
* 2026-12-04 rogercgui Messages with opac_cfg_message(); help on the documentation site
*                      warning when TEST sends everything to one address,
*                      password not shown, "=" kept in values, the form stays
*                      open after saving.
*/
// About the whole server, not only the OPAC of the databases folder: CENTRAL_ALL
$opac_cfg_rights = array("CENTRAL_ALL");
include("conf_opac_top.php");
include_once(dirname(__DIR__, 3) . "/opac/functions/send_mails.php");

$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/global/email-config";
include "../../common/inc_div-helper.php";

$ini_file = $db_path . "opac_conf/correo.ini";
$keys = ["HOST", "PORT", "SECURE", "USERNAME", "PASSWORD", "FROM", "FROMNAME", "SUBJECT", "TEST", "PHPMAILER"];
$update_message = "";
$test_result = null;
$test_log = [];

$ini = opac_mail_config($db_path);

if (isset($_REQUEST["Opcion"]) and $_REQUEST["Opcion"] == "Guardar") {
	$new = $ini; // keys not in the form are kept
	foreach ($keys as $key) {
		if ($key == "PASSWORD") continue;
		$new[$key] = trim(str_replace(["\r", "\n"], "", (string) ($_POST["conf_" . $key] ?? "")));
	}
	// Password: empty field keeps the saved one
	if (!empty($_POST["clear_password"])) {
		$new["PASSWORD"] = "";
	} elseif (trim((string) ($_POST["conf_PASSWORD"] ?? "")) !== "") {
		$new["PASSWORD"] = trim(str_replace(["\r", "\n"], "", $_POST["conf_PASSWORD"]));
	}
	if (!in_array($new["SECURE"], ["ssl", "tls", "none"], true)) $new["SECURE"] = "ssl";
	$out = "";
	foreach ($new as $key => $value) {
		if ($value !== "" and preg_match('/^[A-Z_]+$/', $key)) $out .= $key . "=" . $value . "\n";
	}
	if (file_put_contents($ini_file, $out) !== false) {
		$update_message = opac_cfg_message("success", $msgstr["updated"], "opac_conf/correo.ini");
		$ini = opac_mail_config($db_path);
	} else {
		$update_message = opac_cfg_message("error", $msgstr["cfg_not_saved"], $ini_file);
	}
}

if (isset($_REQUEST["Opcion"]) and $_REQUEST["Opcion"] == "Probar") {
	$to = trim((string) ($_POST["test_to"] ?? ""));
	if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
		$test_result = ['ok' => false, 'error' => $msgstr["cfg_mail_test_invalid"]];
	} elseif (empty($ini)) {
		$test_result = ['ok' => false, 'error' => $msgstr["cfg_mail_not_configured"]];
	} else {
		$body = "<p>" . htmlspecialchars($msgstr["cfg_mail_test_body"]) . "</p><p>" . date("Y-m-d H:i:s") . "</p>";
		$test_result = opac_mail_send($ini, $to, "", $body, $msgstr["cfg_mail_test_subject"], function ($line) use (&$test_log) {
			$test_log[] = $line;
		});
	}
}

$v = function ($key, $default = "") use ($ini) {
	return htmlspecialchars($ini[$key] ?? $default);
};
$secure = $ini["SECURE"] ?? "ssl";
$sender = $ini["PHPMAILER"] ?? "";
?>

<script>
	var idPage = "general";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
		<?php include("conf_opac_menu.php"); ?>
	</div>
	<div class="formContent col-9 m-2">
		<h3><?php echo $msgstr["parametros"] . " (correo.ini)"; ?></h3>
		<code><?php echo htmlspecialchars($ini_file); ?></code>
		<hr>
		<?php echo $update_message; ?>

		<?php if (trim($ini["TEST"] ?? "") !== "") { ?>
			<div class="opac-msg opac-msg-warning">
				<i class="fas fa-exclamation-triangle"></i> <span><?php echo str_replace("{email}", "<strong>" . $v("TEST") . "</strong>", $msgstr["cfg_mail_test_mode"]); ?></span>
			</div>
		<?php } ?>

		<form name="parametros" method="post">
			<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
			<input type="hidden" name="Opcion" value="Guardar">

			<table class="table striped">
				<tr>
					<td><?php echo $msgstr["mail_send"]; ?></td>
					<td>
						<label><input type="radio" name="conf_PHPMAILER" value="phpmailer" <?php if ($sender == "phpmailer") echo "checked"; ?>> PHPMailer (SMTP)</label><br>
						<label><input type="radio" name="conf_PHPMAILER" value="PHPMail" <?php if ($sender == "PHPMail") echo "checked"; ?>> PHP mail()</label>
						<br><small><?php echo $msgstr["cfg_mail_send_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["mail_host"]; ?></td>
					<td><input type="text" name="conf_HOST" size="60" value="<?php echo $v("HOST"); ?>" placeholder="smtp.example.org"></td>
				</tr>
				<tr>
					<td><?php echo $msgstr["cfg_mail_secure"]; ?></td>
					<td>
						<select name="conf_SECURE" id="conf_SECURE">
							<option value="ssl" <?php if ($secure == "ssl") echo "selected"; ?>>SSL/TLS (465)</option>
							<option value="tls" <?php if ($secure == "tls") echo "selected"; ?>>STARTTLS (587)</option>
							<option value="none" <?php if ($secure == "none") echo "selected"; ?>><?php echo $msgstr["cfg_mail_secure_none"]; ?> (25)</option>
						</select>
						<br><small><?php echo $msgstr["cfg_mail_secure_help"]; ?></small>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["mail_port"]; ?></td>
					<td><input type="text" name="conf_PORT" id="conf_PORT" size="6" value="<?php echo $v("PORT"); ?>"></td>
				</tr>
				<tr>
					<td><?php echo $msgstr["mail_username"]; ?></td>
					<td><input type="text" name="conf_USERNAME" size="60" value="<?php echo $v("USERNAME"); ?>" autocomplete="off">
						<br><small><?php echo $msgstr["cfg_mail_username_help"]; ?></small></td>
				</tr>
				<tr>
					<td><?php echo $msgstr["mail_password"]; ?></td>
					<td>
						<input type="password" name="conf_PASSWORD" size="40" value="" autocomplete="new-password"
							placeholder="<?php echo htmlspecialchars(($ini["PASSWORD"] ?? "") !== "" ? $msgstr["cfg_mail_password_kept"] : ""); ?>">
						<?php if (($ini["PASSWORD"] ?? "") !== "") { ?>
							<label><input type="checkbox" name="clear_password" value="1"> <?php echo $msgstr["cfg_mail_password_clear"]; ?></label>
						<?php } ?>
					</td>
				</tr>
				<tr>
					<td><?php echo $msgstr["mail_from"]; ?></td>
					<td><input type="text" name="conf_FROM" size="60" value="<?php echo $v("FROM"); ?>"></td>
				</tr>
				<tr>
					<td><?php echo $msgstr["mail_fromname"]; ?></td>
					<td><input type="text" name="conf_FROMNAME" size="60" value="<?php echo $v("FROMNAME"); ?>"></td>
				</tr>
				<tr>
					<td><?php echo $msgstr["mail_subject"]; ?></td>
					<td><input type="text" name="conf_SUBJECT" size="60" value="<?php echo $v("SUBJECT"); ?>"></td>
				</tr>
				<tr>
					<td><?php echo $msgstr["mail_test"]; ?></td>
					<td><input type="text" name="conf_TEST" size="60" value="<?php echo $v("TEST"); ?>">
						<br><small><?php echo $msgstr["cfg_mail_test_help"]; ?></small></td>
				</tr>
			</table>
			<p><button type="submit" class="bt-green m-2"><i class="fas fa-save"></i> <?php echo $msgstr["save"]; ?></button></p>
		</form>

		<hr>
		<h4><?php echo $msgstr["cfg_mail_test_title"]; ?></h4>
		<p><small><?php echo $msgstr["cfg_mail_test_desc"]; ?></small></p>
		<?php if ($test_result !== null) { ?>
			<?php echo $test_result['ok'] ? opac_cfg_message("success", $msgstr["cfg_mail_test_ok"]) : opac_cfg_message("error", $msgstr["mail_error"] . ": " . $test_result['error']); ?>
			<?php if (!empty($test_log)) { ?>
				<details <?php if (!$test_result['ok']) echo "open"; ?>>
					<summary><?php echo $msgstr["cfg_mail_test_log"]; ?></summary>
					<pre style="max-height:300px; overflow:auto; font-size:12px"><?php echo htmlspecialchars(implode("\n", $test_log)); ?></pre>
				</details>
			<?php } ?>
		<?php } ?>
		<form name="testFrm" method="post">
			<input type="hidden" name="lang" value="<?php echo htmlspecialchars($lang); ?>">
			<input type="hidden" name="Opcion" value="Probar">
			<input type="email" name="test_to" size="40" required value="<?php echo htmlspecialchars($_POST["test_to"] ?? ($ini["TEST"] ?? ($ini["FROM"] ?? ""))); ?>">
			<button type="submit" class="bt bt-blue"><i class="fas fa-paper-plane"></i> <?php echo $msgstr["cfg_mail_test_send"]; ?></button>
		</form>
	</div>
</div>

<script>
	// Usual port of each encryption, when the port was not changed by hand
	document.getElementById("conf_SECURE").addEventListener("change", function () {
		var port = document.getElementById("conf_PORT");
		var usual = {ssl: "465", tls: "587", none: "25"};
		if (port.value === "" || ["465", "587", "25"].indexOf(port.value) >= 0) port.value = usual[this.value];
	});
</script>

<?php include("../../common/footer.php"); ?>
