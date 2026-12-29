<?php
/* Modifications
20210413 fho4abcd Redesign. Improved:helper fragment+breadcrumb+feedback+simplified coding,...
20211215 fho4abcd Backbutton by included file. Rename file to protect_db.php. Improve strings
20261229 fho4abcd Test referrer+ radio buttons replace checkbox: better status and feedback+translated
*/
session_start();
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ;
}
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include("../common/get_post.php");
include("../common/inc_check_referrer.php");
include ("../config.php");
$lang=$_SESSION["lang"];
include("../common/header.php");
include("../lang/dbadmin.php");
include("../lang/admin.php");
include("../lang/soporte.php");
//foreach ($arrHttp as $var=>$value) echo "$var=".htmlspecialchars($value)."<br>";//die;

$backtoscript="../dbadmin/menu_mantenimiento.php";
$base=$arrHttp["base"];
$protectfilename=$db_path.$base."/protect_status.def";
if (file_exists($protectfilename)) {
    $protectstatus=1;
    $protectstatusmsg=$msgstr["protect_db_prot"];
} else {
    $protectstatus=0;
    $protectstatusmsg=$msgstr["protect_db_unprot"];
}
echo "<body>";
// Show institutional info
include("../common/institutional_info.php");
?>
<div class="sectionInfo">
	<div class="breadcrumb">
        <?php echo $msgstr["maintenance"]." &rarr; ".$msgstr["protect_db_title"];?>
	</div>
	<div class="actions">
    <?php include "../common/inc_back.php";?>
    </div>
	<div class="spacer">&#160;</div>
</div>
<?php include "../common/inc_div-helper.php" ?>
<div class="middle form">
	<div class="formContent">
    <div align=center>
        <h3><?php echo $msgstr["protect_db_title"]?></h3>
    </div>
<?php
if (!isset($_SESSION["permiso"]["CENTRAL_ALL"])){
	echo "<h4>".$msgstr["invalidright"]."</h4>";die;
}
if (!isset($arrHttp["action"])){
    ?>
    <div align=center>
        <b><?php echo $msgstr["bd"].": ".$arrHttp["base"]." &rarr; ".$msgstr["currentstatus"]." &rarr; ".$protectstatusmsg ?></b><br><br>
    </div>
    <form name=protect method=post>
        <input type=hidden name=base value=<?php echo $arrHttp["base"]?>>
        <table align=center>
            
            <tr><td><input type=radio name=action value=protect_db <?php if ($protectstatus==0) {echo "checked";}?>></td>
                <td><?php echo $msgstr["protect_db"]?></td>
            </tr>
            <tr><td><input type=radio name=action value=unprotect_db <?php if ($protectstatus!=0) {echo "checked";}?>></td>
                <td><?php echo $msgstr["unprotect_db"]?></td>
            </tr>
            <tr><td></td><td><input type=submit class="bt-green" value="<?php echo $msgstr["procesar"]?>" ></td></tr>
        </table>
    </form>
    </div>
</div>
<?php
}else{
    $execstatus="??";$action="none";
    if (isset($_POST['action'])) $action=$_POST['action'];
    if ($action=="protect_db") {
        if (!$handle = fopen($protectfilename, 'w')) {
            $execstatus=$msgstr["notok"]." !!! &rarr;<br>".$msgstr["copenfile"]." '".$protectfilename."'";
        }        
        if ( $handle and fwrite($handle, "PROTECTED") === FALSE) {
            $execstatus=$msgstr["notok"]." !!! &rarr;<br>".$msgstr["cwritefile"]." '".$protectfilename."'";
        }
        if ( $handle and $execstatus=="??") {
            fclose($handle);
            $execstatus=$msgstr["isok"];
        }
    } else if ($action=="unprotect_db") {
        $execstatus=$msgstr["isok"];
        if (file_exists($protectfilename)){
            if (!unlink($protectfilename)) {
                $execstatus=$msgstr["notok"]." !!! &rarr; <br>'".$protectfilename."' ".$msgstr["nodeleted"];
            }
        }
    }
    if (file_exists($protectfilename)) {
        $protectstatusmsg=$msgstr["protect_db_prot"];
    } else {
        $protectstatusmsg=$msgstr["protect_db_unprot"];
    }
?>
    <div align=center>
        <?php if ($execstatus==$msgstr["isok"]) {?>
        <h4><?php echo $arrHttp["base"].": ".$msgstr[$arrHttp["action"]]." &rarr; ".$execstatus?></h4>
        <?php } else { ?>
        <h4 style="color:red"><?php echo $arrHttp["base"].": ".$msgstr[$arrHttp["action"]]." &rarr; ".$execstatus?></h4>
        <?php }?>
        <b><?php echo $msgstr["bd"].": ".$arrHttp["base"]." &rarr; ".$msgstr["currentstatus"]." &rarr; ".$protectstatusmsg ?></b><br><br>
    </div>
</div>
</div>
<?php
}
include("../common/footer.php");
?>

