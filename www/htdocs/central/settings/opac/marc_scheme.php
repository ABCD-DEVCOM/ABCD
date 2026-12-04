<?php
/*
* @file        marc_scheme.php
* @description MARCXML schema of the OPAC export (opac_conf/marc_sch.xml).
* CHANGE LOG:
* 2026-12-04 rogercgui Uses inc_xml_scheme.php (stays on the form after saving); help on the documentation site
*/
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/databases/metadata-xml#1-marcxml-configuration";
include "../../common/inc_div-helper.php";

$xs_file = "marc_sch.xml";
$xs_default = "marc.xml";
$xs_field = "conf_marc";
$xs_title = $msgstr["xml_marc"];
include("inc_xml_scheme.php");
