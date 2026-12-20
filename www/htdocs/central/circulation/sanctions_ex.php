<?php
/**
 * @program:   ABCD - ABCD-Central - https://abcd-community.org/
 * @file:      sanctions_ex.php
 * @desc:      Stores suspenctions and fines
 * @author:    Guilda Ascencio
 * @since:     20091203
 * @version:   2.2
*/
////////////////////////////////////////////////////////////////////////////////////
//  Register suspensions and fines to a user
///////////////////////////////////////////////////////////////////////////////////
session_start();
include_once("inc_access.php");
circ_access(array("CIRC_SUSPEND"));
if (!isset($_SESSION["permiso"])){
	header("Location: ../common/error_page.php") ; exit;
}
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include("../common/get_post.php");
include("../config.php");
include("../config_loans.php");
$lang=$_SESSION["lang"];
include("../lang/prestamo.php");
include("fecha_de_devolucion.php");
//Horario de la biblioteca, unidades de multa, moneda
include("locales_read.php");

include("functions.php"); 

///////////////////////////////////////////////////////////////////////////////////////////



$valortag = Array();
//foreach ($arrHttp as $var => $value) echo "$var = $value<br>";

// ------------------------------------------------------

include("../common/header.php");
?>
<script language="JavaScript" type="text/javascript"  src="../dataentry/js/lr_trim.js"></script>
<script>

document.onkeypress =
  function (evt) {
    var c = document.layers ? evt.which
            : document.all ? event.keyCode
            : evt.keyCode;
	if (c==13)
		self.location.href='start-loans.php?encabezado=s'
    return true;
  };

function ColocarFecha(){
// si es una suspension, se coloca la fecha a partir del vencimiento de la ultima suspension
// si es una multa, se coloca la fecha del dia
	ix=document.sanctions.type.selectedIndex
	if (ix<1){
		alert("<?php echo $msgstr["missst"]?>")
		return
	}
	type=document.sanctions.type.options[ix].value
	switch(type){
		case "S":
			document.sanctions.date.value=fecha_susp
			break
		case "M":
		case "N":
			document.sanctions.date.value=fecha_dia
			break
	}
	document.sanctions.units.focus()
}

function EnviarForma(){
	ix=document.sanctions.type.selectedIndex
	if (ix<1){
		alert("<?php echo $msgstr["missst"]?>")
		return
	}
	if (Trim(document.sanctions.date.value=="")){
		alert("<?php echo $msgstr["missdt"]?>")
		return
	}
	if (Trim(document.sanctions.units.value)=="" && (document.sanctions.type.options[ix].value=="M" || document.sanctions.type.options[ix].value=="S") ){
		alert("<?php echo $msgstr["missper"]?>")
		return
	}
	if (Trim(document.sanctions.reason.value)==""){
		alert("<?php echo $msgstr["missreason"]?>")
		return
	}
	document.sanctions.target=top;
	document.sanctions.submit();
}

</script>
<?php  //include("../common/institutional_info.php"); ?>


<form name="sanctions" method="post" action="sanctions_update.php" onSubmit="return false">
	<input type="hidden" name="lang" value="<?php echo $_SESSION["lang"];?>">
<?php

// se presenta la  informacion del usuario
	$formato_us=$db_path."users/loans/".$_SESSION["lang"]."/loans_usdisp.pft";
    if (!isset($formato_us)) $formato_us=$db_path."users/loans/".$lang_db."/loans_usdisp.pft";
   	$query = "&Expresion=CO_".$arrHttp["usuario"]."&base=users&cipar=" . abcd_par_path("users") . "&Formato=".$formato_us;
	$contenido="";
	$IsisScript=$xWxis."cipres_usuario.xis";
	include("../common/wxis_llamar.php");
	foreach ($contenido as $linea){
		echo $linea."\n";
	}
	include("sanctions_read.php");//se incluye el procedimiento para leer las sanciones
	$fecha_exp="";
	$fecha_dia=PrepararFechaSanciones(date("Ymd"));
	$fecha_exp=$fecha_dia;
	if (count($susp)>0 and $AC_SUSP=="Y"){          // se determina el vencimiento de la �ltima sanci�n
		$sancion=$susp[count($susp)-1];
		$p=explode("|",$sancion);
		if ($p[6]>$fecha_dia){
			$exp_date=mktime(0,0,0,substr($p[6],4,2),substr($p[6],6,2)+1,substr($p[6],0,4));
			$exp_date=date("Ymd",$exp_date);
			$fecha_exp=PrepararFechaSanciones($exp_date);
		}
	}
//se determina la fecha de la pr�xima suspensi�n en base al vencimiento de la �ltima suspensi�n
	echo "<script>\n";
	echo "fecha_dia='".$fecha_dia."'\n";
	echo "fecha_susp='".$fecha_exp."'";
	echo "\n</script>\n";
?>

<table>
		<td>
			<strong><?php echo $msgstr["sanctiontype"]?></strong>
		</td>
		<td>
			<select name="type" value="" class="textEntry" onchange=ColocarFecha()>
			<option value="">
<?php
$file=$db_path."suspml/def/".$_SESSION["lang"]."/sanctions.tab";
if (!file_exists($file)) $file=$db_path."suspml/def/".$lang_db."/sanctions.tab";
$fp=file($file);
foreach ($fp as $value) {
	$val=explode('|',$value);
	echo "<option value='".$val[0]."'>".$val[1]."\n";
}
?>
			</select>
        </td>
	<tr>
   		<td>
           	<strong><?php echo $msgstr["date"]?></strong>
     	</td>
     	<td>
<!-- Se coloca la fecha de expiracion a partir de la fecha de la ultima suspension -->
     		<input type="text" name="date" value="" size=10 ONFOCUS="this.blur()"/>
		</td>
	<tr>
		<td>
           	<strong><?php echo $msgstr["fines_days"]?></strong>
     	</td>
     	<td>
     		<input type="text" name="units" size=3 value=""  />
		</td>
	<tr>
		<td>
           	<strong><?php echo $msgstr["reason"]?></strong>
     	</td>
     	<td>
     		<input type="text" name="reason" size=100 value=""  />
		</td>
	<tr>
		<td>
           	<strong><?php echo $msgstr["comments"]?></strong>
     	</td>
     	<td>
     		<input type="text" name="comments" size=100 value=""  />
		</td>
	<tr>
		<td colspan=2>
			<input class="bt bt-green" type="submit" name="update" value="<?php echo $msgstr["update"]?>" xclass="submitAdvanced" onclick="javascript:EnviarForma()"/>
        </td>
</table>

<input type="hidden" name="usuario" value="<?php echo $arrHttp["usuario"];?>" >
</form>

<form name="devolver" action="devolver_ex.php">
<input type="hidden" name="searchExpr">
<input type="hidden" name="usuario" value="<?php echo $arrHttp["usuario"];?>" >
<input type="hidden" name="vienede" value="ecta">
</form>

</div>
</div>

<?php //include("../common/footer.php"); ?>
