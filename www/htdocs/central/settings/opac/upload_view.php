<?php
/*
* @file        upload_view.php
* @description Preview in the OPAC settings of an image of opac_conf/uploads/
*              (logo, icon, slides) of the databases folder open in Central.
*
* CHANGE LOG:
* 2026-12-25 rogercgui Created
* 2026-12-27 rogercgui Access also with the right CENTRAL_OPACCONF
*/

ob_start();
session_start();
include_once __DIR__ . "/../../common/inc_page_access.php";
if (!abcd_has_right(array("CENTRAL_OPACCONF"))) {
	http_response_code(403);
	exit;
}
include("../../config.php");
include_once("../../../opac/functions/uploads.php");
session_write_close();

opac_upload_send(is_string($_GET["f"] ?? null) ? $_GET["f"] : "", is_string($_GET["v"] ?? null) ? $_GET["v"] : "", $db_path);
