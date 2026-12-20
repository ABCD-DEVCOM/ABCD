<?php
/**
 * E-mail of the circulation (reserve notices, overdue letters).
 *
 * Settings: correo.ini in the databases folder ($db_path), the file edited in
 * Central > Settings > correo.ini (settings/editar_correo_ini.php). Same keys
 * as the OPAC file: HOST, PORT, USERNAME, PASSWORD, FROM, FROMNAME, SUBJECT,
 * SECURE (ssl|tls|none), TEST, CC, PHPMAILER (phpmailer = SMTP).
 *
 * The message goes out through opac_mail_send() (opac/functions/send_mails.php,
 * PHPMailer 6). The old PHPMailer 5 copy of output_circulation was removed.
 *
 * 2026-12-20 rogercgui Created when reserve/ and output_circulation/ were moved
 *                      into circulation/.
 */

require_once dirname(__DIR__, 2) . "/opac/functions/send_mails.php";

/**
 * Settings of the circulation e-mail.
 *
 * @param string $db_path databases folder
 * @param string $file    file name inside $db_path (default correo.ini)
 * @return array KEY => value (empty array when the file does not exist)
 */
function circ_mail_config(string $db_path, string $file = "correo.ini"): array
{
	$ini = [];
	// Only a file name in the root of the databases folder
	$file = basename($file);
	if (!preg_match('/^[A-Za-z0-9_.-]+\.ini$/', $file)) return $ini;
	$path = rtrim($db_path, "/\\") . "/" . $file;
	if (!is_file($path)) return $ini;
	foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
		$line = trim($line);
		if ($line == "" or strpos($line, "=") === false) continue;
		$x = explode("=", $line, 2);
		$ini[trim($x[0])] = trim($x[1]);
	}
	return $ini;
}

/**
 * Sends one e-mail. Texts that are not UTF-8 (ANSI databases) are converted.
 *
 * @return array ['ok' => bool, 'error' => string]
 */
function circ_mail_send(array $ini, string $to, string $name, string $body, ?string $subject = null): array
{
	$fix = function ($s) {
		if ($s === null or mb_check_encoding($s, "UTF-8")) return $s;
		return mb_convert_encoding($s, "UTF-8", "ISO-8859-1");
	};
	$cc = trim($ini["CC"] ?? "");
	return opac_mail_send($ini, $to, $fix($name), $fix($body), $fix($subject), null, $cc);
}

/**
 * htmlspecialchars() for texts that may come from ANSI databases.
 */
function circ_h($s): string
{
	$s = (string) $s;
	return htmlspecialchars($s, ENT_QUOTES, mb_check_encoding($s, "UTF-8") ? "UTF-8" : "ISO-8859-1");
}
