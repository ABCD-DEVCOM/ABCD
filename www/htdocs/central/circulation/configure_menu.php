<?php

/**
 * @program:   ABCD - ABCD-Central - https://abcd-community.org
 * @file:      configure_menu.php
 * @desc:      Configuration menu
 * @author:    Guilda Ascencio
 * @since:     20091203
 * @version:   3.8.4
 *
 * changelog:
 * 2026-12-21 rogercgui Dashboard of the configuration (inc_config_dashboard.php) replaces the cards; the side menu has all pages.
 * 2026-12-21 rogercgui Side menu of the configuration (inc_config_menu.php), as in the settings of the OPAC.
 * 2026-06-07 rogercgui Refactored circulation configure menu to use Font Awesome icons instead of image tags for better consistency and maintainability.
 */
session_start();
include_once("inc_access.php");
include_once("inc_config_menu.php");
circ_access(array("CIRC_CIRCFG"));
if (!isset($_SESSION["permiso"])) {
	header("Location: ../common/error_page.php"); exit;
}
if (!isset($_SESSION["lang"]))  $_SESSION["lang"] = "en";
$lang = $_SESSION["lang"];
include("../common/get_post.php");
include("../config.php");
include("../lang/admin.php");
include("../lang/prestamo.php");


//foreach ($arrHttp as $var=>$value) echo "$var = $value<br>";
include("../common/header.php");
$encabezado = "";
$encabezado = "&encabezado=s";
?>

<?php include("../common/institutional_info.php"); ?>

<div class="sectionInfo">
	<div class="breadcrumb">
		<?php echo $msgstr["configure"]; ?>
	</div>
	<div class="actions">
	</div>
	<?php include("submenu_prestamo.php"); ?>
</div>


<?php
$ayuda = "configure_menu.html";
include "../common/inc_div-helper.php";
?>


<?php echo circ_config_open(); ?>
<?php include_once("inc_config_dashboard.php"); echo cdash_render(); ?>
</div>
</div>
</div>
</div>
<?php include("../common/footer.php"); ?>
</body>

</html>