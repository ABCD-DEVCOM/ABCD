<?php
/**
 * E-mail of the OPAC (records sent by the visitor, test of the settings).
 * Settings: opac_conf/correo.ini, one KEY=value per line:
 *   HOST, PORT, USERNAME, PASSWORD, FROM, FROMNAME, SUBJECT
 *   SECURE    ssl (implicit TLS, usually port 465, default), tls (STARTTLS,
 *             usually port 587) or none
 *   TEST      when filled, every e-mail goes to this address (test mode)
 *   PHPMAILER phpmailer (SMTP) or PHPMail (mail() of PHP)
 *
 * 20230517 rogercgui Script created to send e-mails.
 * 2026-12-03 rogercgui opac_mail_config() (a "=" in the password is kept),
 *                      opac_mail_send() used by SendMail()/SendPhpMail() and by
 *                      the test of the settings; encryption from SECURE; no
 *                      SMTP login when USERNAME is empty.
 * 2026-12-20 rogercgui opac_mail_send() accepts a CC address (circulation).
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

/**
 * Settings of opac_conf/correo.ini.
 *
 * @return array KEY => value (empty array when the file does not exist)
 */
function opac_mail_config(string $db_path): array
{
	$ini = [];
	$file = rtrim($db_path, "/\\") . "/opac_conf/correo.ini";
	if (!is_file($file)) return $ini;
	foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
		$line = trim($line);
		if ($line == "" or strpos($line, "=") === false) continue;
		$x = explode("=", $line, 2);
		$ini[trim($x[0])] = trim($x[1]);
	}
	return $ini;
}

/**
 * Sends an e-mail with the settings of correo.ini.
 *
 * @param array    $ini   opac_mail_config()
 * @param string   $to    address (TEST of $ini is not applied here)
 * @param string   $name  name of the addressee
 * @param string   $body  HTML
 * @param string   $subject subject (default: SUBJECT of $ini)
 * @param callable $debug  receives the lines of the SMTP dialogue (passwords
 *                         removed); null = no dialogue
 * @param string   $cc    copy to this address (optional)
 * @return array ['ok' => bool, 'error' => string]
 */
function opac_mail_send(array $ini, string $to, string $name, string $body, ?string $subject = null, ?callable $debug = null, string $cc = ""): array
{
	$subject = $subject ?? ($ini["SUBJECT"] ?? "");

	if (($ini["PHPMAILER"] ?? "") != "phpmailer") {
		$headers = "From: " . ($ini["FROM"] ?? "") . "\r\n";
		$headers .= "MIME-Version: 1.0\r\n";
		$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
		if ($cc != "") $headers .= "Cc: " . $cc . "\r\n";
		$ok = @mail($to, $subject, $body, $headers);
		$error = "";
		if (!$ok) {
			$last = error_get_last();
			$error = $last["message"] ?? "mail()";
		}
		return ['ok' => (bool) $ok, 'error' => $error];
	}

	$dir = dirname(__DIR__) . "/classes/PHPMailer/";
	require_once $dir . "Exception.php";
	require_once $dir . "PHPMailer.php";
	require_once $dir . "SMTP.php";

	$mail = new PHPMailer();
	$mail->isSMTP();
	$mail->Host = $ini["HOST"] ?? "";
	$mail->Port = (int) ($ini["PORT"] ?? 465);
	$secure = strtolower($ini["SECURE"] ?? "ssl");
	if ($secure == "tls") {
		$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
	} elseif ($secure == "none") {
		$mail->SMTPSecure = "";
		$mail->SMTPAutoTLS = false;
	} else {
		$mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
	}
	$mail->SMTPAuth = trim($ini["USERNAME"] ?? "") != "";
	if ($mail->SMTPAuth) {
		$mail->Username = $ini["USERNAME"];
		$mail->Password = $ini["PASSWORD"] ?? "";
	}
	$mail->Timeout = 20;
	$mail->From = $ini["FROM"] ?? "";
	$mail->FromName = $ini["FROMNAME"] ?? "";
	$mail->Subject = $subject;
	$mail->CharSet = "utf-8";
	$mail->WordWrap = 200;
	$mail->isHTML(true);
	$mail->msgHTML($body);
	$mail->AltBody = "Debe habilitar el modo HTML para visualizar el resultado de la consulta";
	$mail->addAddress($to, $name);
	if ($cc != "") $mail->addCC($cc);

	if ($debug) {
		$mail->SMTPDebug = SMTP::DEBUG_SERVER;
		$in_data = false;
		$mail->Debugoutput = function ($line) use ($debug, &$in_data) {
			$line = rtrim($line);
			// The message itself (after DATA) is not shown, only the dialogue
			if (strpos($line, "SERVER -> CLIENT: 354") === 0) {
				$in_data = true;
				$debug($line);
				$debug("CLIENT -> SERVER: [message]");
				return;
			}
			if ($in_data and strpos($line, "CLIENT -> SERVER:") === 0) return;
			if (strpos($line, "SERVER -> CLIENT:") === 0) $in_data = false;
			// PHPMailer hides the login data of AUTH LOGIN; AUTH PLAIN carries it on the same line
			if (preg_match('/^CLIENT -> SERVER: AUTH PLAIN \S+/', $line)) $line = "CLIENT -> SERVER: AUTH PLAIN [credentials hidden]";
			$debug($line);
		};
	}

	try {
		$ok = $mail->send();
	} catch (\Throwable $e) {
		$ok = false;
	}
	return ['ok' => (bool) $ok, 'error' => $ok ? "" : $mail->ErrorInfo];
}

function SendPhpMail($to, $name, $body, $ini)
{
	global $msgstr;
	opac_mail_send($ini, $to, $name, $body);
	echo "<p><font face=arial> " . $msgstr["front_from"] . ": " . $ini["FROM"];
}

function SendMail($mail, $to, $name, $body, $ini)
{
	global $msgstr;
	echo "<p><font face=arial>" . $msgstr["front_from"] . ": " . $ini["FROM"] . ". " . $ini["FROMNAME"];
	echo "<br>" . $msgstr["front_to"] . ": " . htmlspecialchars($to . "  " . ($_REQUEST["nombre"] ?? ""));
	$result = opac_mail_send($ini, $to, $name, $body);
	if (!$result['ok']) {
		echo "<br> " . $msgstr["front_mail_error"] . ": " . htmlspecialchars($result['error']);
	} else {
		echo "<br><strong> " . $msgstr["front_mail_sent"] . "</strong>";
	}
}
