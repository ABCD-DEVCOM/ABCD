<?php
/* Modifications
20210314 fho4abcd Replaced helper code fragment by included file
20210314 fho4abcd html move body and remove win.close + sanitize html
20210314 fho4abcd Replaced dbinfo code by included file
20210324 fho4abcd Catch error after database deletion, display also long name of the database
20210415 fho4abcd use charset from config.php
20210803 fho4abcd added language file
20211214 fho4abcd Backbutton by included file
20220203 fho4abcd better reaction if no database is given
20220613 fho4abcd Removed unused frame
*/
session_start();

$Permiso=$_SESSION["permiso"];
if (!isset($_SESSION["lang"]))  $_SESSION["lang"]="en";
include ("../common/get_post.php");
include("../common/inc_check_referrer.php");

if (!isset($arrHttp["base"])) $arrHttp["base"]="";

if (strpos($arrHttp["base"],"|")===false){

}   else{
		$ix=explode('|',$arrHttp["base"]);
		$arrHttp["base"]=$ix[0];
}
$db=$arrHttp["base"];
include ("../config.php");
$lang=$_SESSION["lang"];
include("../lang/admin.php");
include("../lang/soporte.php");
include("../lang/dbadmin.php");
include("../lang/importdoc.php");

if (!isset($_SESSION["permiso"]["CENTRAL_ALL"]) and
    !isset($_SESSION["permiso"]["CENTRAL_DBUTILS"]) and
    !isset($_SESSION["permiso"][$db."_CENTRAL_ALL"]) and
    !isset($_SESSION["permiso"][$db."_CENTRAL_DBUTILS"])
    ){
	echo "<script>
	      alert('".$msgstr["invalidright"]."')
          history.back();
          </script>";
    die;
}


//SEE IF THE DATABASE IS LINKED TO COPIES
$copies="N";
$fp=file($db_path."bases.dat");
foreach ($fp as $value){
	$value=trim($value);
	$x=explode("|",$value);
	if ($x[0]==$arrHttp["base"]){
		if (isset($x[2]) and $x[2]=="Y"){
			$copies="Y";
		}
		break;
	}
}
//foreach ($arrHttp as $var=>$value) echo "$var = $value<br>";
include("../common/header.php");
?>
<body>
<script language="JavaScript" type="text/javascript" src=../dataentry/js/lr_trim.js></script>
<?php
include("../common/institutional_info.php");
$encabezado="&encabezado=s";
?>
<?php
$mnt_h = function ($s) use ($content_charset) {
	return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, $content_charset ?? "UTF-8", false);
};
?>
<!-- One title bar for the whole area: it follows the page shown below, as in the circulation -->
<div class="sectionInfo mnt-title">
    <div class="breadcrumb">
        <?php echo $msgstr["maintenance"]. ": " . $arrHttp["base"]; ?>
    </div>
    <div class="actions">
    <?php include "../common/inc_back.php";?>
    </div>
   <div class="spacer">&#160;</div> 
</div>
<div class="mnt-help"><?php include "../common/inc_div-helper.php"; ?></div>

<style>
/* Same look as the side menu of the configuration of the circulation */
.mnt-side { background: #fff; align-self: flex-start; }
.mnt-main { min-width: 0; }
.mnt-main iframe { display: none; width: 100%; height: 400px; border: 0; }
.mnt-nav, .mnt-nav * { text-align: left !important; }
.mnt-nav a { color: #334960; text-decoration: none; }
.mnt-home { display: block; padding: 12px 15px; font-size: 15px; background: var(--abcd-light, #eef3f8); color: var(--abcd-blue, #1f4e79) !important; }
.mnt-home:hover { background: #ddd; }
.mnt-nav summary { cursor: pointer; padding: 12px 15px; font-size: 15px; background: #f1f1f1; color: #444; border-top: 1px solid #ddd; }
.mnt-nav ul { list-style: none; margin: 0; padding: 6px 0; border: 1px solid #ddd; border-top: none; }
.mnt-nav li a { display: flex; gap: 4px; padding: 9px 16px; }
.mnt-nav li a i { flex: 0 0 1.4em; margin-top: 3px; color: #6b7c93; }
.mnt-nav li a:hover { background: #e7f3fe; color: #0056b3; }
.mnt-nav li a.active-menu-item { font-weight: bold; background: var(--abcd-gray-200, #e9ecef); border-left: 4px solid var(--abcd-blue, #1f4e79); }
</style>
<div class="middle form row m-0">
<div class="formContent col-2 m-2 p-0 mnt-side">
<?php include("menu_bar.php"); ?>
</div>
<div class="formContent col-9 m-2 mnt-main">
<iframe name="mnt_content" id="mnt_content" title="<?php echo $mnt_h($msgstr["maintenance"] ?? ""); ?>"></iframe>
<div id="mnt_info">
<div style="min-height:300px;">
	<div class="log_base">
	<?php
	// Get info about the current database from the database(if there is a database)
	if ( isset($arrHttp["base"]) and $arrHttp["base"]!="" and file_exists($db_path.$arrHttp["base"])) {
	    include ("../common/inc_get-dbinfo.php");
	    include "../common/inc_get-dblongname.php";
	    // Display info about current database
	    echo "<span><b>".$msgstr["bd"]."</b>: ".$arrHttp["base"]." (".$arrHttp["dblongname"].")</span>";
	} else {
	    if ( isset($arrHttp["base"])){
	        echo "<span>".$arrHttp["base"]."</span>";
	    }
	    echo "<span>".$msgstr["dbnex"]."<br></span>";
	    $arrHttp["MAXMFN"]="?"."</span>";
	}
	echo "<span>".$charset."</span>";
	echo "<span><b>".$msgstr["maxmfn"]."</b>: ".$arrHttp["MAXMFN"]."</span>";

	if (isset($arrHttp["BD"]) and $arrHttp["BD"]=="N")
		echo "<span>".$msgstr["database"]." ".$msgstr["ne"]."</span>";

	if (isset($arrHttp["IF"]) and $arrHttp["IF"]=="N")
		echo "<span>".$msgstr["if"]." ".$msgstr["ne"]."</span>";

	if (isset($arrHttp["EXCLUSIVEWRITELOCK"]) and $arrHttp["EXCLUSIVEWRITELOCK"]!=0) {
		echo "<br><span style='color:red;'><strong>".$msgstr["database"]." ".$msgstr["exwritelock"]." =".$arrHttp["EXCLUSIVEWRITELOCK"]." ".$msgstr["contactdbadm"]."
		<script>top.lock_db='Y'</script></strong></span>";

	}

	if ($wxisUrl!=""){
		echo "<br><span><b>CISIS version:</b>".$wxisUrl."</span>";
	}else{
		$ix=strpos($Wxis,"cgi-bin");
		$wxs=substr($Wxis,$ix);
	    echo "<span><b>CISIS version: ".$wxs."</span>";
	}
	?>
	</div>


	</div>
</div> <!--./mnt_info-->
</div> <!--./mnt-main-->
</div> <!--./middle-->
<script>
(function () {
	var frame = document.getElementById("mnt_content"), info = document.getElementById("mnt_info");
	var links = document.querySelectorAll(".mnt-nav li a");
	var groups = document.querySelectorAll(".mnt-nav details");
	var bar = document.querySelector(".mnt-title"), help = document.querySelector(".mnt-help");
	var crumb = bar.querySelector(".breadcrumb"), actions = bar.querySelector(".actions");
	var home = { crumb: crumb.innerHTML, actions: actions.innerHTML, help: help.innerHTML };
	var watcher = null;

	// The open group is remembered
	var open = sessionStorage.getItem("mnt_group") || "0";
	groups.forEach(function (g, i) {
		g.open = String(i) === open;
		g.addEventListener("toggle", function () { if (g.open) sessionStorage.setItem("mnt_group", String(i)); });
	});

	function select(link) {
		links.forEach(function (l) { l.classList.remove("active-menu-item"); });
		if (link) link.classList.add("active-menu-item");
	}
	// Back to the information about the database
	function showHome() {
		if (watcher) watcher.disconnect();
		select(null);
		frame.style.display = "none";
		info.style.display = "block";
		crumb.innerHTML = home.crumb;
		actions.innerHTML = home.actions;
		help.innerHTML = home.help;
	}
	// A copy of a button or link of the page in the frame; a click on it clicks the original
	function copyOf(original) {
		var copy = document.importNode(original, true);
		[copy].concat(Array.from(copy.querySelectorAll("*"))).forEach(function (el) {
			Array.from(el.attributes).forEach(function (a) {
				if (a.name.indexOf("on") === 0 || a.name === "id") el.removeAttribute(a.name);
			});
		});
		if (original.tagName === "A" && original.target === "_blank") {
			copy.href = original.href;
			return copy;
		}
		if (copy.tagName === "A") copy.href = "#";
		copy.addEventListener("click", function (event) {
			event.preventDefault();
			original.click();
		});
		return copy;
	}
	function mirror(source, target) {
		target.textContent = "";
		source.childNodes.forEach(function (node) {
			if (node.nodeType === 3) target.appendChild(document.createTextNode(node.textContent));
			else if (node.nodeType === 1 && node.tagName !== "SCRIPT") {
				if (node.matches("a, button, input")) target.appendChild(copyOf(node));
				else if (node.querySelector("a, button, input")) {
					var box = target.appendChild(document.createElement(node.tagName));
					box.className = node.className;
					mirror(node, box);
				} else target.appendChild(document.importNode(node, true));
			}
		});
	}
	// The frame is as tall as the page in it: one scroll bar only
	function fit(doc) {
		var bottom = 0;
		Array.from(doc.body.children).forEach(function (el) {
			var box = el.getBoundingClientRect();
			if (box.height) bottom = Math.max(bottom, box.bottom + doc.defaultView.scrollY);
		});
		frame.style.height = Math.max(400, Math.ceil(bottom) + 20) + "px";
		// Floated or absolute content the children do not measure
		var full = doc.documentElement.scrollHeight;
		if (full > frame.clientHeight) frame.style.height = full + "px";
	}
	frame.addEventListener("load", function () {
		var doc, path;
		try { doc = frame.contentDocument; path = doc.location.pathname; } catch (e) { return; }
		if (path === "blank" || !doc.body) return;
		// The back button of a page leads here again
		if (/\/menu_mantenimiento\.php$/.test(path)) { showHome(); return; }
		var section = doc.querySelector(".sectionInfo");
		var title = section && section.querySelector(".breadcrumb");
		var buttons = section && section.querySelector(".actions");
		var helper = doc.querySelector(".helper");
		var active = document.querySelector(".mnt-nav a.active-menu-item");
		if (title) mirror(title, crumb);
		else crumb.textContent = active ? active.textContent.trim() : "";
		if (buttons) mirror(buttons, actions);
		else actions.innerHTML = home.actions;
		help.textContent = "";
		if (helper) {
			var line = help.appendChild(document.createElement("div"));
			line.className = "helper";
			mirror(helper, line);
		}
		if (watcher) watcher.disconnect();
		watcher = new ResizeObserver(function () { fit(doc); });
		watcher.observe(doc.body);
		Array.from(doc.body.children).forEach(function (el) { watcher.observe(el); });
		fit(doc);
		window.scrollTo(0, 0);
	});
	links.forEach(function (link) {
		link.addEventListener("click", function (event) {
			event.preventDefault();
			select(link);
			info.style.display = "none";
			frame.style.display = "block";
			EnviarFormaMNT(link.dataset.option, link.dataset.message);
		});
	});
	document.querySelector(".mnt-home").addEventListener("click", function (event) {
		event.preventDefault();
		showHome();
	});
})();
</script>
<?php include("../common/footer.php");?>