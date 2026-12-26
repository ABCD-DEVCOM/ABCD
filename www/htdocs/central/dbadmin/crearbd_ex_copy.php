<?php
/*
20210921 fho4abcd Complete rewrite: improve/extend functionality, all strings translatable.
20211110 fho4abcd Ensure dr_path values for UNICODE and CISIS
20211112 fho4abcd remove debug, copy extra files, do not update content of stw,iso,tab, do not create command files
20211122 fho4abcd Improve create of dbn.par: works now with actab/uctab. More files copied/renamed. Add testbutton. Sanitize html.
20211215 fho4abcd Backbutton by included file
20220713 fho4abcd Use $actparfolder as location for .par files, note different databases
20220822 fho4abcd Repair bug if .par files are located in the par folder + better reaction on missing ROOT/COLLECTION folder +
20220822 fho4abcd Button to show dr_path.def + copy <DBN>.par + less empty lines in dr_path.def
20261225 rogercgui The copy is done by abcd_db_copy() in common/inc_db_copy.php; this script is only the page
*/
/*
** Copies a database to a new folder
** Main parameters set by caller via URL:
** - 'nombre'        = New database foldername (short name)
** - 'desc'          = New database description (long name)
** - 'base_sel'      = Old database to be copied
** - 'UNICODE'       = Value of UNICODE for the new database (may be different from original)
** - 'CISIS_VERSION' = Value of CISIS_VERSION for the new database (may be different from original)
**
** This function copies all relevant configuration files recursively
** Filenames are converted if matching <base_sel>.* and _<base_sel>.*
** Strings in copied files are converted if applicable (See function UpdateContent below)
** Specials for dr_path.def:
**  - This function creates the folders for COLLECTION and ROOT if applicable
** Specials for <dbn>.par:
**  - If unicode values match the original settings of actab/uctab are preserved 
**  - If unicode values are different the keys actab and uctab are not written (with a remark).
**  - Keywords isisac.tab/isisuc.tab are treated as actab/uctab 
** The database content is NOT copied. An empty database is created
** This function does NOT set any protection: left to default PHP and configuration of the webserver user
*/
global $arrHttp;
session_start();
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ;
}
include("../common/get_post.php");
include ("../config.php");
include ("../common/inc_db_copy.php");
if (!isset($_SESSION['lang'])) $_SESSION["lang"]="es";
include("../lang/dbadmin.php");
include("../lang/admin.php");
include("../lang/soporte.php");

include("../common/header.php");
$backtoscript="../common/inicio.php?reinicio=s"; // The default return script
//foreach ($arrHttp as $var => $value) echo "$var = $value<br>";
$base_new   = $arrHttp['nombre'];
$base_new   = strtolower($base_new);
$descripcion= $arrHttp['desc'];
$base_old   = $arrHttp['base_sel'];

$arrHttp['base']    =$base_new;
$arrHttp['nombre']  =$base_new;
if (!isset($arrHttp["checkdup"])) $arrHttp["checkdup"]=0;

?>
<body>
<script>
function Confirmar(){
	document.continuar.checkdup.value=1;
	document.continuar.submit()
}
function Regresar(){
	document.continuar.action='menu_creardb.php'
	document.continuar.submit()
}
function OpenWindow(){
	msgwin=window.open("","testshow","width=800,height=250");
	msgwin.focus()
}
</script>
<?php
include("../common/institutional_info.php");
?>
<div class="sectionInfo">
    <div class="breadcrumb">
        <?php echo $msgstr["copydb"].": " . $base_new. ". ".$msgstr["createfrom"].": ".$base_old?>
    </div>
    <div class="actions">
    <?php include "../common/inc_back.php";?>
	</div>
	<div class="spacer">&#160;</div>
</div>
<?php
include("../common/inc_div-helper.php");
?>
<div class="middle form">
<div class="formContent">
<?php
if (!file_exists($db_path.$base_old)) {
    // In case of corrupt bases.dat
    echo "<p style='color:red'>".$msgstr["fatal"].": ".$msgstr["nosrcfolder"]." (".$base_old.")";
    die;
}
if ($arrHttp["checkdup"]==0){
    ?>
    <form name=continuar action=crearbd_ex_copy.php method=post>
    <?php
    foreach ($_REQUEST as $var=>$value){
        // some values may contain quotes or other "non-standard" values
        $value=htmlspecialchars($value);
        echo "<input type=hidden name=$var value=\"$value\">\n";
    }
    ?>
    <input type=hidden name=checkdup>
    <?php
    $handle = opendir($db_path);
    while (false !== ($file = readdir($handle))) {
        if ($file != "." && $file != ".." && !is_file($db_path."/".$file) && $file==$base_new) {
            ?>
            <div align=center><table>
            <tr><td colspan=2 style="color:red;font-size:150%">
                <?php echo $msgstr["copyfolder"]." '".$base_new."' ".$msgstr["doesexist"]." !!"?></td></tr>
            <tr>
                <td>
                    <input type=button name=continuar value="<?php echo $msgstr["overwritefolder"]?>" onclick=Confirmar()>
                </td>
                <td>
                    <input type=button name=cancelar value="<?php echo $msgstr["cancelar"] ?>" onclick=Regresar()>
                </td>
            </tr></table></div>
            <?php
            $arrHttp["checkdup"]=0;
            break;
        } else {
            $arrHttp["checkdup"]=1;
        }
    }
    closedir($handle);
    ?>
    </form>
    <?php
}
if ($arrHttp["checkdup"]==1 ) {
    // The work is done by abcd_db_copy() in common/inc_db_copy.php
    $copy=abcd_db_copy(array(
        "src_base"      => $base_old,
        "dst_base"      => $base_new,
        "description"   => $descripcion,
        "unicode"       => $arrHttp["UNICODE"],
        "cisis_version" => $arrHttp["CISIS_VERSION"],
        "overwrite"     => true, // confirmed above
    ));
    $button=array();
    $button["dr_path"]=ShowButton($db_path.$base_new."/dr_path.def", "dr_path.def");
    $button["par"]    =ShowButton(abcd_par_new_path($base_new), "&lt;dbn&gt;.par");
    if (file_exists(abcd_def_path($base_old))) {
        $button["def"]=ShowButton(abcd_def_new_path($base_new), "&lt;DBN&gt;.def");
    }
    $step="";
    foreach ($copy["log"] as $entry) {
        if ($step!=$entry["step"]) {
            if (isset($button[$step])) echo $button[$step];
            if ($step!="") echo "<br>";
            $step=$entry["step"];
        }
        ShowEntry($entry);
    }
    if ($copy["ok"]) {
        abcd_allow_new_base($base_new);
        echo "CISIS_VERSION=".htmlspecialchars($arrHttp["CISIS_VERSION"]).", ";
        echo "UNICODE=".htmlspecialchars($arrHttp["UNICODE"])."<br><br>";
        echo "<b>".$msgstr["processok"]."</b><br>";
    }
    echo implode("",$button);
}
?>
</div>
</div>
<?php
include("../common/footer.php");

/* ===================== Functions ==============*/
// Button that shows the content of a parameter file
function ShowButton($file,$name){
    global $msgstr;
    return '&nbsp;&nbsp;&nbsp;&nbsp;<a href="../utilities/show_par_file.php?par_file='.$file.'" target=testshow onclick=OpenWindow()>'.$msgstr["show"].' '.$name.'</a><br>';
}

/* ----------------------------------------------*/
// One line of the log of abcd_db_copy()
function ShowEntry($entry){
    global $msgstr;
    $text=nl2br(str_replace("<","&lt;",$entry["text"]));
    switch ($entry["type"]) {
        case "folder":
            echo "<b>".$text."</b> ".$entry["file"]."<br>";
            break;
        case "created":
        case "updated":
            echo "<b>".$text."</b> '".$entry["file"]."'<br>";
            break;
        case "copied":
        case "linked":
            echo $text." '".$entry["from"]."' &rarr; '".$entry["file"]."' ... ".$msgstr["isok"]."<br>\n";
            break;
        case "warning":
            echo "<span style='color:blue'>".str_replace("<br />","<br>&rarr; ",$text)."</span><br>";
            break;
        case "error":
            echo "<p style='color:red'>".$text."</p>";
            break;
        default:
            echo "<b>".$text."</b><br>";
    }
}
?>
