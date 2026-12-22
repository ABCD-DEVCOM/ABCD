<?php
/*
20211228 fho4abcd renamed from barcode.php from barcode_search.php. Initial cleanup
20261222 rogercgui Rewrite of the search: split() does not exist since PHP 7, parameters checked and quoted for mx
*/
session_start();
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ;
}
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include("../common/get_post.php");
include("../config.php");
$lang=$_SESSION["lang"];
include("../lang/admin.php");
include("../lang/soporte.php");
include("../config.php");
include("../common/header.php");
?><body>
<script src=../dataentry/js/lr_trim.js></script>
<script>
function Submit(){
    document.maintenance.submit()
}
</script>
<?php
$base=$arrHttp["base"];
$backtoscript="../dbadmin/menu_mantenimiento.php";
include("../common/institutional_info.php");
?>
<div class="sectionInfo">
	<div class="breadcrumb">
    <?php echo $msgstr["barcode_search"].": " . $base?>
	</div>
	<div class="actions">
    <?php include "../common/inc_back.php";?>
	</div>
	<div class="spacer">&#160;</div>
</div>
<?php
$ayuda="menu_mantenimiento_barcode.html";
include "../common/inc_div-helper.php";

$barcode="";
$bd2="marc";
$cnf="1";
$par_error="";
if (isset($arrHttp["barcode"])) $barcode=trim(str_replace('"','',$arrHttp["barcode"]));
if (isset($arrHttp["bd2"]))     $bd2=trim($arrHttp["bd2"]);
if (isset($arrHttp["cnf"]))     $cnf=trim($arrHttp["cnf"]);
if (!preg_match('/^[A-Za-z0-9_-]+$/',$bd2) or !file_exists($db_path.$bd2."/data/".$bd2.".mst")) $par_error="Database not found: ".$bd2;
if (!preg_match('/^[0-9]{1,4}$/',$cnf)) $par_error="Invalid control number field: ".$cnf;
?>
<div class="middle form">
<div class="formContent">
<?php
if ($base=="") {
    echo "NO database selected";
} elseif ($barcode!="" and $par_error!="") {
    echo "<h3><font color='red'>".htmlspecialchars($par_error,ENT_QUOTES,$content_charset)."</font></h3>";
} elseif ($barcode!="") {
    $barcode_h=htmlspecialchars($barcode,ENT_QUOTES,$content_charset);
    echo "<h3>Results for barcode '".$barcode_h."' in database ".$base."</h3><br>";
    $found=SearchMx($base,$barcode,"IN_",$cnf);
    if ($found===false) {
        echo "<h2>Output: <br>process NOT EXECUTED</h2><br>";
    } else {
        echo "<li>Found in ".$base."? ".(count($found)>0 ? "yes" : "no")." </li>";
        foreach ($found as $mfn=>$cn) {
            $cn_h=htmlspecialchars($cn,ENT_QUOTES,$content_charset);
            echo "<li>Mfn= ".$mfn."</li>";
            echo "<li><font color='red'>Control number:".$cn_h."</font></li>";
            if ($cn=="") continue;
            $found2=SearchMx($bd2,$cn,"CN_",$cnf);
            if ($found2===false) {
                echo "<h2>Output: <br>process NOT EXECUTED</h2><br>";
            } elseif (in_array($cn,$found2,true)) {
                echo "<h3>The control number ".$cn_h." is present in the ".$bd2." database</h3><br>";
            } else {
                echo "<h3><font color='red'>The control number ".$cn_h." is NOT present in the ".$bd2." database in the field '".$cnf."'</font></h3>";
            }
        }
    }
}
?>
<form name=maintenance>
    <input type=hidden name=base value=<?php echo $arrHttp["base"]?>>
    <table cellspacing=5 width=400 align=center>
    <tr><td><?php echo $msgstr["barcode_enter"]?></td>
        <td><input type='text' name='barcode'></td>
    </tr>
    <tr><td><?php echo "Enter secondary database"?></td>
        <td><input type='text' name='bd2' value='<?php echo htmlspecialchars($bd2,ENT_QUOTES,$content_charset)?>'></td>
    </tr>
    <tr><td><?php echo "Control Number Field"?></td>
        <td><input type='text' name='cnf' value='<?php echo htmlspecialchars($cnf,ENT_QUOTES,$content_charset)?>'></td>
    </tr>
    <tr><td colspan=2 style='text-align:center'><a class="bt bt-green" href="javascript:Submit()">
             <i class="fas fa-search"></i> <?php echo $msgstr["m_buscar"]?></a></td>
    </tr>
    </table>
</form>
</div></div>
<?php
include("../common/footer.php");

//================
// Search a term, as typed and with the prefix, in the index of a database with mx.
// Returns an array mfn => content of field $tag, or false if mx could not run
function SearchMx($bd,$term,$prefix,$tag) {
    global $db_path,$mx_path;
    // The expression goes in a file: quotes on the command line differ between Windows and Linux
    $term=str_replace('"','',$term);
    $expr=tempnam(sys_get_temp_dir(),"bcs");
    if ($expr===false) return false;
    file_put_contents($expr,'"'.$term.'" + "'.$prefix.$term.'"'."\n");
    $cmd=escapeshellarg($mx_path)." ".escapeshellarg($db_path.$bd."/data/".$bd);
    $cmd.=" ".escapeshellarg("bool=@".$expr)." ".escapeshellarg("pft='#',mfn(1),'|',v".$tag."[1]/")." now";
    exec($cmd,$output,$status);
    unlink($expr);
    if ($status!=0) return false;
    $found=array();
    foreach ($output as $line) {
        if (preg_match('/^#([0-9]+)\|(.*)$/',$line,$m)) $found[(int)$m[1]]=trim($m[2]);
    }
    return $found;
}
?>
