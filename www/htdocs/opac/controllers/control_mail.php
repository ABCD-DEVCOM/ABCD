<?php

/**************** Modifications ****************

2022-03-23 rogercgui change the folder /par to the variable $actparfolder
2026-12-01 rogercgui HTML moved to the theme (views/mail_sent.php), records
                     read by functions/send.php (OPAC themes, part 6c)
2026-12-03 rogercgui correo.ini read by opac_mail_config() (a "=" in the
                     password is kept)


 ***********************************************/

include("../../central/config_opac.php");

$mostrar_libre = "N";
include("../head.php");


//foreach ($_REQUEST as $var=>$value)  echo "$var=$value<br>";

// opac_conf/correo.ini (functions/send_mails.php)
$ini = opac_mail_config($db_path);
// Selected records in the consolidated format of each database
$mensaje = opac_mail_records($_REQUEST["cookie"]);


//foreach ($_REQUEST as $key=>$value)  echo "$key=$value<br>";//die;

if (!isset($ini["FROM"]) or trim($ini["FROM"]) == "")
	$ini["FROM"] = trim($_REQUEST["email"]);

if (isset($_REQUEST["name"])) {
	$name = $_REQUEST["name"];
} else {
	$name = $msgstr["front_user_request"];
}

if (!empty($ini["TEST"])) {
	$to = $ini["TEST"];
} else {
	$to = $_REQUEST["email"];
}

$name = $msgstr["front_user_request"];
$body = $msgstr["front_user_request_by"] . ": <br>";
$body .= htmlspecialchars($_REQUEST["email"]) . "<br>";

if (isset($_REQUEST["comentario"])) $body .= nl2br(htmlspecialchars(urldecode($_REQUEST["comentario"])));

$body .= "<p>" . "Seleccionados:<br>" . $mensaje;

$mail = "";

// Messages printed while sending (errors) are shown after the message
ob_start();
if (isset($ini["PHPMAILER"]) and $ini["PHPMAILER"] == "phpmailer") {
	SendMail($mail, $to, $name, $body, $ini);
} else {
	SendPhpMail($to, $name, $body, $ini);
}
$send_output = ob_get_clean();

render_template('views/mail_sent.php', [
	'date'        => date("d-m-y h:m"),
	'body'        => $body,
	'send_output' => $send_output,
	'fields'      => opac_send_hidden_fields($_REQUEST),
]);

include get_template_file("views/footer.php");
