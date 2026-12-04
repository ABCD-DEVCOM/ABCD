<?php
/*
* @file        dc_scheme.php
* @description Dublin Core schema of the OPAC export (opac_conf/dc_sch.xml).
* CHANGE LOG:
* 2026-12-04 rogercgui Uses inc_xml_scheme.php (stays on the form after saving); help on the documentation site
*/
include("conf_opac_top.php");
$n_wiki_help = "abcd-modules/opac-abcd/opac-admin/databases/metadata-xml#2-dublin-core-configuration";
include "../../common/inc_div-helper.php";

$xs_file = "dc_sch.xml";
$xs_default = "dc.xml";
$xs_field = "conf_dc";
$xs_title = $msgstr["xml_dc"];
include("inc_xml_scheme.php");
