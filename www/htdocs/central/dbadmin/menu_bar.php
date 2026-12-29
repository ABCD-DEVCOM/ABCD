<?php
/* Modifications
20210314 fho4abcd html + improved hovering to submenu and subsubmenu
20210314 fho4abcd removed css xbox/xtext declarations (attempt without x was disappointing)
20210314 fho4abcd Menu: removed duplicate READ DB/ISO, removed empty button
20210315 fho4abcd Menu: Other code for Export ISO whith MX.Code to frame and back button
20210317 fho4abcd Initilalize DB uses now code inicio_bd.php
20210325 fho4abcd Reorganized exports: all exports by 1 menu item. Others removed
20210411 fho4abcd unlock_db_retag_check -> unlock_db_retag
20210418 fho4abcd vmxISO_load -> vmx_import_iso
20210421 fho4abcd Commented mxdbread (dangerous and currently not working correct)
20210421 fho4abcd Improved text Import ISO (no longer with MX in the title)
20210516 fho4abcd Add function upload file
20210526 fho4abcd function for convert replaced. Update convert menu text (translated text) add option to convert language
20210607 fho4abcd Add function to convert an iso to utf-8
20210702 fho4abcd Add function to match an iso with an fdt
20210705 fho4abcd Uncomment mxdbread, move to db maintenance and make it work for current mst file (should be safe)
20210718 fho4abcd Add function DSpace bridge
20210829 fho4abcd Modified Import Documents
20210903 fho4abcd Add options to configure Digital documents functionality and Repair Digital Documents
20211029 edsz14 Replace vmx_fullinv.php by fullinv.php
20211114 fho4abcd Add create_gizmo
20211214 fho4abcd Digital documents to top menu
20211215 fho4abcd lock_bd.php->protect_db.php
20211216 fho4abcd Remove duplicate copiesocurrenciesreport
20211217 fho4abcd Remove duplicate addcopiesdatabase,addloanobject,addloanobjectcopies
20211228 fho4abcd Separate duplicate barcode entries
20220203 fho4abcd Improve dirtree calls
20220206 fho4abcd Remove dirtree to top folder (function is in Adminstration part)
20220609 fho4abcd Add module to configure digital document types
20240627 fho4abcd Add Manage gizmo's, removed create gizmo (covered my Manage gizmo's)
20250924 fho4abcd Add sort option, translate cleandb
20260315 fho4abcd Add convert csv to iso option
20261127 fho4abcd Add Delete copies option
20261228 rogercgui Side menu; the pages open in the frame beside it
*/
$lang = $_SESSION["lang"];
unset($_SESSION["Browse_Expresion"]);
//PARA ELIMINAR LAS VARIABLES DE SESSION DEL DIRTREE
unset($_SESSION["root_base"]);
unset($_SESSION["dir_base"]);
unset($_SESSION["Folder_Name"]);
unset($_SESSION["Folder_Type"]);
unset($_SESSION["Opened_Folder"]);
unset($_SESSION["Father"]);
unset($_SESSION["Numfile"]);
unset($_SESSION["File_Date"]);
unset($_SESSION["Last_Node"]);
unset($_SESSION["Level_Tree"]);
unset($_SESSION["Levels_Fixed_Path"]);
unset($_SESSION["Numbytes"]);
unset($_SESSION["Children_Files"]);
unset($_SESSION["Children_Subdirs"]);
unset($_SESSION["Maxfoldersize"]);
unset($_SESSION["Last_Level_Node"]);
unset($_SESSION["Total_Time"]);
unset($_SESSION["Server_Path"]);
?>
<script language="javascript" type="text/javascript">
	function EnviarFormaMNT(Opcion, Mensaje) {

		base = "<?php echo $arrHttp["base"] ?>"
		if (Opcion == "eliminarbd" || Opcion == "inicializar") {
			if (base == "") {
				alert("<?php echo $msgstr["seldb"] ?>")
				return
			}

		}
		switch (Opcion) {
			case "dbcp":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/copy_db.php"
				break;
			case "mxdbread":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.storein.value = base + "/data"
				document.admin.copyname.value = base + ".mst"
				document.admin.action = "../utilities/mx_dbread.php"
				break;
			case "sort_db_records":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/sort_db_records.php"
				break;
			case "manage_gizmo":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/manage_gizmo.php"
				break;
			case "dbdelcp":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/dbdelcp.php"
				break;
			case "dbrestore":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/dbrestore.php"
				break;
			case "protect":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/protect_db.php"
				break;
			case "eliminarbd":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "eliminarbd.php"
				break;
			case "inicializar":
				document.admin.base.value = base
				document.admin.action = "inicio_bd.php"
				break;
			case "cn": //assign control number
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "assign_control_number.php"
				break
			case "resetcn": //RESET LAST CONTROL NUMBER IN THE BIBLIOGRAPHIC DATABASE
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "reset_control_number.php"
				break;
			case "linkcopies": //LINK BIBLIOGRAPHIC DATABASE WITH COPIES DATABASE
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "copies_linkdb.php"
				break;
			case "fullinv": //INVERTED FILE GENERATION WITH MX
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/fullinv.php"
				break;
			case "importiso": //ISO load
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/vmx_import_iso.php"
				break;
			case "exportiso":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../dataentry/exporta_iso.php"
				document.admin.tipo.value = "iso"
				break;
			case "exportjson":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../dataentry/exporta_json.php"
				document.admin.tipo.value = "json"
				break;
			case "barcodesearch": //Marino barcode search
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/barcode_search.php"
				break;
			case "dirtree": //EXPLORE DATABASE DIRECTORY
				document.admin.folder.value = Mensaje
				document.admin.base.value = base
				document.admin.action = "dirtree.php";
				break;
			case "addcopiesdatabase": //Marino Script
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/addcopiesdatabase.php"
				break;
			case "sync_copies_to_loanobjects": //Marino Script
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/sync_copies_to_loanobjects.php"
				break;
			case "copiesocurrenciesreport": //Marcos Script
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/copiesdupreport.php"
				break;
			case "addloanobjectcopies": //Marcos Script
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/addloanobjectcopies.php"
				break;
			case "importdoc":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/docfiles_upload.php"
				break;
			case "cleandb": //Marino clean DB
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/clean_db.php"
				break;
			case "unlock": // unlock db
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/unlock_db_retag.php"
				break;
			case "addloanobj": //Marino addloanobj
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/addloanobject.php"
				break;
			case "convertdbutf":
				document.admin.base.value = base
				document.admin.targetcode.value = "UTF-8"
				document.admin.function.value = "database"
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/convert_txt.php"
				break;
			case "convertdbiso":
				document.admin.base.value = base
				document.admin.targetcode.value = "ISO-8859-1"
				document.admin.function.value = "database"
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/convert_txt.php"
				break;
			case "convertlangutf":
				document.admin.base.value = base
				document.admin.targetcode.value = "UTF-8"
				document.admin.function.value = "language"
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/convert_txt.php"
				break;
			case "convertlangiso":
				document.admin.base.value = base
				document.admin.targetcode.value = "ISO-8859-1"
				document.admin.function.value = "language"
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/convert_txt.php"
				break;
			case "convertiso2utf": //convert ISO
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/cnv_iso_2_utf.php"
				break;
			case "matchisofdt": //Match ISO with fdt
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/match_iso_with_fdt.php"
				break;
			case "cnvcsvtoiso": //Convert csv to ISO file
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/cnv_csv_to_iso.php"
				break;
			case "docbatchimport": //was Marcos docbatchimport
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/docfiles_import.php"
				break;
			case "docfilesconfig":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/docfiles_config.php"
				break;
			case "docfilesconfigrct":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/docfiles_config_rct.php"
				break;
			case "docfilesrepair":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/docfiles_repair.php"
				break;
			case "uploadfile":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/upload_wrkfile.php"
				break;
			case "crunchmf": //CrunchMF - convert database for another OS
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/db_convert_crunchmf.php"
				break;
			case "dcdspace":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/dcdspace.php"
				break;
			case "conversor_prc":
				document.admin.base.value = base
				document.admin.cipar.value = base + ".par"
				document.admin.action = "../utilities/conversor_prc.php"
				break;
			default:
				alert(Opcion + " Not Available")
				return;

		}
		document.admin.Opcion.value = Opcion
		document.admin.cipar.value = base + ".par"
		document.admin.submit()
	}
</script>
<?php

//foreach ($_REQUEST AS $var=>$value) echo "$var=$value<br>"; die;

?>
<?php
/* The side menu: group => [icon, items]. An item is [option, label, message shown, icon] */
$m = function (string $key) use ($msgstr) { return $msgstr[$key] ?? ""; };
$item = function (string $option, string $label, string $icon, ?string $message = null) {
	return array($option, $label, $message ?? $label, $icon);
};
$groups = array();
$groups[$m("dbmaintenance")] = array("fa-database", array(
	$item("fullinv", $m("mnt_gli"), "fa-sync"),
	$item("unlock", $m("mnt_unlock"), "fa-unlock"),
	$item("cn", $m("assigncn"), "fa-list-ol"),
	$item("protect", $m("protect_db_title"), "fa-shield-alt"),
	$item("inicializar", $m("mnt_ibd"), "fa-eraser"),
	$item("eliminarbd", $m("mnt_ebd"), "fa-trash-alt"),
	$item("mxdbread", $m("mx_dbread"), "fa-eye"),
	$item("manage_gizmo", $m("gizmo_manage"), "fa-magic"),
	$item("sort_db_records", $m("sort_db_records"), "fa-sort-amount-down"),
));
$convert = array(
	$item("exportiso", $m("cnv_export") . " " . $m("cnv_iso"), "fa-file-export"),
	$item("exportjson", $m("export_json_title"), "fa-file-code"),
	$item("importiso", $m("cnv_import") . " ISO " . $m("archivo"), "fa-file-import"),
	$item("matchisofdt", $m("matchisofdt"), "fa-equals"),
	$item("uploadfile", $m("uploadfile"), "fa-upload"),
	$item("crunchmf", $m("conv_so"), "fa-desktop"),
	$item("cnvcsvtoiso", $m("cnv_csv_to_iso"), "fa-file-csv"),
	$item("conversor_prc", $m("prc_title"), "fa-cogs"),
);
if ($arrHttp["base"] == "dcdspace") $convert[] = $item("dcdspace", $m("dspace_title"), "fa-exchange-alt");
$groups[$m("cnv_export") . " / " . $m("cnv_import")] = array("fa-exchange-alt", $convert);
$groups[$m("dd_documents")] = array("fa-file-pdf", array(
	$item("importdoc", $m("dd_upload"), "fa-upload"),
	$item("docbatchimport", $m("dd_batchimport"), "fa-layer-group"),
	$item("docfilesconfig", $m("dd_config"), "fa-cog"),
	$item("docfilesconfigrct", $m("dd_configrct"), "fa-sliders-h"),
	$item("docfilesrepair", $m("dd_repair"), "fa-wrench"),
));
$groups[$m("dbbackrest")] = array("fa-save", array(
	$item("dbcp", $m("db_cp"), "fa-copy"),
	$item("dbrestore", $m("db_restore"), "fa-undo"),
	$item("dbdelcp", $m("db_delcp"), "fa-trash"),
	$item("cleandb", $m("db_clean"), "fa-broom"),
));
$loans = array($item("linkcopies", $m("linkcopies"), "fa-link"));
$system_bases = array("copies", "providers", "suggestions", "purchaseorder", "users", "loanobjects", "trans", "suspml", "reserve");
if (!in_array($arrHttp["base"], $system_bases) and $copies == "Y") {
	$loans[] = $item("addloanobj", $m("addLOfromDB_mx"), "fa-plus-circle");
	$loans[] = $item("addloanobjectcopies", $m("addLOwithoCP_mx"), "fa-plus-square");
	$loans[] = $item("sync_copies_to_loanobjects", $m("sync_copies_to_lo"), "fa-sync-alt");
	$loans[] = $item("addcopiesdatabase", $m("addCPfromDB_mx"), "fa-clone");
	$loans[] = $item("barcodesearch", $m("barcode_search"), "fa-barcode");
	$loans[] = $item("copiesocurrenciesreport", $m("CPdupreport_mx"), "fa-list-alt");
}
$groups[$m("copyloanobjects")] = array("fa-book-reader", $loans);
$groups[$m("convert") . " ISO / UTF-8"] = array("fa-language", array(
	$item("convertdbutf", $m("convert_txtutf"), "fa-arrow-right"),
	$item("convertiso2utf", $m("cnv_iso2utf"), "fa-arrow-right"),
	$item("convertlangutf", $m("convert_langutf"), "fa-arrow-right"),
	$item("convertdbiso", $m("convert_txtiso"), "fa-arrow-left"),
	$item("convertlangiso", $m("convert_langiso"), "fa-arrow-left"),
));
if ((($_SESSION["profile"] ?? "") == "adm" or isset($_SESSION["permiso"]["CENTRAL_ALL"]) or
		isset($_SESSION["permiso"]["CENTRAL_EXDBDIR"]) or
		isset($_SESSION["permiso"][$arrHttp["base"] . "_CENTRAL_EXDBDIR"]))
	and isset($dirtree) and $dirtree == "Y"
) {
	// For dirtree the "message" is the folder to open
	$groups[$m("explore")] = array("fa-folder-open", array(
		$item("dirtree", $m("db_explorefldr") . " " . $arrHttp["base"], "fa-folder", $arrHttp["base"]),
		$item("dirtree", "par", "fa-folder", "par"),
		$item("dirtree", "www", "fa-folder", "www"),
		$item("dirtree", "wrk", "fa-folder", "wrk"),
	));
}
$h = function ($s) use ($content_charset) {
	return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, $content_charset ?? "UTF-8", false);
};
?>
<nav class="mnt-nav">
	<a class="mnt-home" href="#"><i class="fas fa-home"></i> <?php echo $h($msgstr["maintenance"] . ": " . $arrHttp["base"]) ?></a>
<?php foreach ($groups as $title => $group) { ?>
	<details>
		<summary><i class="fas <?php echo $group[0] ?>"></i> <?php echo $h($title) ?></summary>
		<ul>
<?php foreach ($group[1] as $entry) { ?>
			<li><a href="#" data-option="<?php echo $h($entry[0]) ?>" data-message="<?php echo $h($entry[2]) ?>"><i class="fas <?php echo $entry[3] ?>"></i> <?php echo $h($entry[1]) ?></a></li>
<?php } ?>
		</ul>
	</details>
<?php } ?>
</nav>
<!--administrar_default.php is never used see document.admin.action in javascript above -->
<form name=admin method=post action=administrar_default.php target="mnt_content" onSubmit="Javascript:return false">
	<input type=hidden name=base value="<?php echo htmlspecialchars($arrHttp["base"]) ?>">
	<input type=hidden name=cipar value="<?php echo htmlspecialchars($arrHttp["base"]) ?>.par">
	<input type=hidden name=Opcion>
	<input type=hidden name=storein>
	<input type=hidden name=copyname>
	<input type=hidden name=folder>
	<input type=hidden name=backtoscript value="/central/dbadmin/menu_mantenimiento.php">
	<input type=hidden name=inframe value=0>
	<input type=hidden name=tipo>
	<input type=hidden name=function>
	<input type=hidden name=targetcode>
	<input type=hidden name=activa value="<?php echo htmlspecialchars($arrHttp["base"]) ?>">
	<input type=hidden name=lang value=<?php echo $_SESSION["lang"] ?>>
</form>