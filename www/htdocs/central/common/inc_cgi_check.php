<?php
/*
 * Script:      common/inc_cgi_check.php
 * Description: Warns the administrator when the programs of cgi-bin (wxis, mx) answer
 *              to other computers. Only the server itself needs them.
 *              The test runs in the browser: a request made by PHP comes from the
 *              server and is always accepted.
 *              abcd_cgi_check(false)  shows the result, whatever it is
 *              abcd_cgi_check(true)   shows only a warning
 *
 * CHANGE LOG:
 * 2026-12-31 rogercgui Created
 */

function abcd_cgi_check(bool $only_warning = false): void
{
	global $msgstr, $wxis_exec;

	if (!isset($msgstr["cgi_check_open"])) include __DIR__ . "/../lang/admin.php";
	$url = "/cgi-bin/ansi/" . (!empty($wxis_exec) ? $wxis_exec : "wxis");
	$client = (string) ($_SERVER["REMOTE_ADDR"] ?? "");
	$forwarded = isset($_SERVER["HTTP_X_FORWARDED_FOR"]) || isset($_SERVER["HTTP_FORWARDED"]) || isset($_SERVER["HTTP_X_REAL_IP"]);
	$local = !$forwarded && ($client === "::1" || strpos($client, "127.") === 0 || $client === ($_SERVER["SERVER_ADDR"] ?? "-"));
	$box = array(
		"open"   => array("#f8d7da", "#842029", "fa-exclamation-triangle", $msgstr["cgi_check_open"] ?? ""),
		"closed" => array("#d1e7dd", "#0f5132", "fa-check-circle", $msgstr["cgi_check_closed"] ?? ""),
		"local"  => array("#fff3cd", "#664d03", "fa-info-circle", $msgstr["cgi_check_local"] ?? ""),
	);
	foreach ($box as $id => $b) {
		if ($only_warning && $id !== "open") continue;
		echo "<div id=\"cgi_check_" . $id . "\" style=\"display:none;clear:both;margin:25px 0 10px 0;padding:12px 15px;border-radius:5px;text-align:left;background:" . $b[0] . ";color:" . $b[1] . "\">";
		echo "<i class=\"fas " . $b[2] . "\"></i> <strong>cgi-bin</strong>: " . $b[3] . "</div>\n";
	}
	?>
	<script>
		fetch(<?php echo json_encode($url); ?>, {cache: "no-store", credentials: "omit"}).then(function (answer) {
			// 403, 404: the web server did not run the program
			var id = (answer.status == 403 || answer.status == 404) ? "closed" : <?php echo $local ? '"local"' : '"open"'; ?>;
			var box = document.getElementById("cgi_check_" + id);
			if (box) box.style.display = "block";
		}).catch(function () {});
	</script>
	<?php
}
