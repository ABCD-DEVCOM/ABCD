<?php
/**
 * 20230404 rogercgui Update of this script following the standards used in ABCD version 2.2
 * 20261221 rogercgui EmpWeb (SOAP web services) removed: copies and loans of Central only
 */


include("config_inc_check.php");
include("config.php");
include("common/get_post.php");
include("common/header.php");


if (isset($arrHttp["lang"])){
	$_SESSION["lang"]=$arrHttp["lang"];
	$lang=$arrHttp["lang"];
}else{
	if (!isset($_SESSION["lang"]))
    $_SESSION["lang"]=$lang;
}

require_once("lang/lang.php");
require_once ("lang/mysite.php");

include ("common/css_settings.php");
?>
</head>
	<header class="heading">
		<div class="institutionalInfo">
			<?php

			if (isset($def['LOGO_DEFAULT'])) {
				echo "<img src='/assets/images/logoabcd.png?".time()."' title='$institution_name'>";
			} elseif ((isset($def["LOGO"])) && (!empty($def["LOGO"]))) {
				echo "<img src='".$folder_logo.$def["LOGO"]."?".time()."' title='";
				if (isset($institution_name)) echo $institution_name;
				echo "'>";
			} else {
				echo "<img src='/assets/images/logoabcd.png?".time()."' title='ABCD'>";
			}

			?>
		</div>
		<div class="userInfo" style="margin-left: 80%;"><?php echo $meta_encoding?></div>

		<div class="spacer">&#160;</div>
	</header>

<div class="sectionInfo">
	<div class="breadcrumb">
            <?php 

            if (isset($def["INSTITUTION_NAME"])) {
                echo $def["INSTITUTION_NAME"]; 
            } else {
                echo "ABCD" ;
            }?>
	</div>
	<div class="actions"></div>
    <div class="spacer">&#160;</div>
</div>

<div class="middle form">

<?php


// Copies of the title (loanobjects) and their loans (trans)

    //Search for the data in the loanobjects database 
	$Expresion="CONTROL_".$_GET["copyId"];
	$IsisScript= $xWxis."buscar_ingreso.xis";
	$Pft="v1'|',v10'~',(v959^i'!'v959^v'!'v959^l'!'v959^o'|')/";
	$query = "&base=loanobjects&cipar=" . abcd_par_path("loanobjects") . "&Expresion=$Expresion&Pft=$Pft";
	include("common/wxis_llamar.php");
	$tcopias="";	
	foreach ($contenido as $linea){		
		if (trim($linea)!=""){	
			$splitbycopy=explode("~",$linea);
            if (isset($splitbycopy[1])) $tcopias.=$splitbycopy[1];					
		}
	}
	$copias=explode("|",$tcopias);
	if (count($copias)>7) echo '<div style="background:#FFFFFF; width:100; height:100">';
	//else echo '<div style="background:#FFFFFF; width:100; height:160px">';
	if (count($copias)==1) 
        echo '<h2 class="color-red">'.$msgstr["centralnocopies"]."</h2>";

    
	else
	{	
?>

<table class="striped">
     <tr>
        <td width="85px"><b><?php echo $msgstr["inventory"]; ?></b></td>
        <td width="80px"><b><?php echo $msgstr["volume"]; ?></b></td>
        <td width="80px"><b><?php echo $msgstr["library"]; ?></b></td>
        <td width="80px"><b><?php echo $msgstr["objtype"]; ?></b></td>
        <td width="80px"><b><?php echo $msgstr["status"]; ?></b></td>
        <td width="110px"><b><?php echo $msgstr["loaneduntil"]; ?></b></td>
     </tr>
     
    <?php	       
         for ($i=0;$i<=(count($copias)-2);$i++)
         {
		 $onecopy=explode("!",$copias[$i]);
		 //Search for the record in the trans database 
	     $Expresion="TR_P_".$onecopy[0];
		 $IsisScript= $xWxis."buscar_ingreso.xis";
		 $Pft="v1'|',v10'~',v40'|',v45'|'/";
		 $query = "&base=trans&cipar=" . abcd_par_path("trans") . "&Expresion=$Expresion&Pft=$Pft";
		 include("common/wxis_llamar.php");
		 $Copyloant="";
		 foreach ($contenido as $lineaT){	
			 if (trim($lineaT)!="") {
			 $splitbycopy=explode("~",$lineaT);
            if (isset($splitbycopy[1])) $Copyloant.=$splitbycopy[1];
			 }
		 }
		 $loans=explode("|",$Copyloant);
			 
     ?>

     <tr>
        <td><?php echo $onecopy[0];?></td>
        <td><?php echo $onecopy[1];?></td>
        <td><?php echo $onecopy[2];?></td>
        <td><?php echo $onecopy[3];?></td>
        <td><?php if (count($loans)==1) echo $msgstr["available"]; else echo $msgstr["notavailable"];?></td>
        <td><?php if (count($loans)>1) {echo $loans[0]; if ($loans[1]!="") echo " at ".$loans[1];}?></td>
     </tr>

    <?php
        }       	
	 ?>
</table>
<?php
	 }//else if (count($copias)==0)
	 ?>



</div>
  </div>
  </div>


<?php
include("common/footer.php");
?>
