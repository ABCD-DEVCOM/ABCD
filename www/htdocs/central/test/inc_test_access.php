<?php
/*
 * Script:      test/inc_test_access.php
 * Description: Access to the installation checks (info.php, wxis.php, index.php).
 *              They open for a logged in administrator (CENTRAL_ALL) or, when the
 *              login of ABCD does not work yet, with the emergency login of
 *              config.php ($adm_login and $adm_password, both not empty).
 *              Include it after config.php and before any output.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Created
 */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

$test_denied = false;
if (isset($_POST["emerg_login"], $_POST["emerg_password"]) && is_string($_POST["emerg_login"]) && is_string($_POST["emerg_password"]) && $_POST["emerg_login"] !== "") {
	if (!empty($adm_login) && !empty($adm_password)
		&& hash_equals((string) $adm_login, $_POST["emerg_login"])
		&& hash_equals((string) $adm_password, $_POST["emerg_password"])) {
		session_regenerate_id(true);
		$_SESSION["test_access"] = true;
	} else {
		sleep(2);
		$test_denied = true;
	}
}

if (!isset($_SESSION["permiso"]["CENTRAL_ALL"]) && empty($_SESSION["test_access"])) {
	?>
<!DOCTYPE html>
<html>
<head><title>ABCD - Installation check</title></head>
<body>
	<?php if ($test_denied) echo "<div style='color:red'>Please enter valid credentials</div>"; ?>
	<div>Log in to ABCD as administrator, or enter the emergency login &amp; password of config.php.</div>
	<div>They must be set in config.php: empty values will not work.</div>
	<form name="emergency" action="" method="post" accept-charset="utf-8">
		<table border="0">
			<tr><td>Emergency Login</td><td><input type="text" name="emerg_login" value=""></td></tr>
			<tr><td>Emergency Password</td><td><input type="password" name="emerg_password" value="" autocomplete="off"></td></tr>
			<tr><td colspan="2"><input type="submit" value="Continue"></td></tr>
		</table>
	</form>
</body>
</html>
	<?php
	exit;
}
