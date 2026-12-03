<?php
/*
* @file        presentacion_base.php
* @description Home page of a database in the OPAC: sections (text, opening
*              hours, records, external page) in the order chosen here, saved
*              in <base>/opac/<lang>/<base>_home.json (see opac/functions/base_home.php).
*
* CHANGE LOG:
* 2026-12-03 rogercgui Sections editor (OPAC themes, part 9). Saving keeps the form open.
*                      The file name comes from the database, no longer from the request.
*/
include ("conf_opac_top.php");
$wiki_help="OPAC-ABCD_configuraci%C3%B3n_avanzada#P.C3.A1gina_de_inicio_de_la_base_de_datos";
include "../../common/inc_div-helper.php";
include_once($ABCD_scripts_path . $opac_path . "functions/base_home.php");
?>

<script>
	var idPage="db_configuration";
</script>

<div class="middle form row m-0">
	<div class="formContent col-2 m-2 p-0">
			<?php include("conf_opac_menu.php");?>
	</div>
	<div class="formContent col-9 m-2">
	<?php include("menu_dbbar.php");  ?>
	<h3><?php echo $msgstr["base_home"];?></h3>

<?php
if (isset($_REQUEST["lang"])) $_SESSION["lang"]=$_REQUEST["lang"];

if (!isset($_SESSION["permiso"])){
	echo "<p class=\"color-red\">".$msgstr["invalidright"]."</p></div></div>";
	include ("../../common/footer.php");
	die;
}
$lang=basename($_REQUEST["lang"] ?? $lang);
$page_charset=strtoupper($charset ?? "UTF-8");

// Text of the page in UTF-8 (the .json) and back
function bh_to_utf8($text){
	$text=(string)$text;
	return mb_check_encoding($text,"UTF-8") ? $text : mb_convert_encoding($text,"UTF-8","ISO-8859-1");
}
function bh_out($text){
	global $page_charset;
	$text=(string)$text;
	if ($page_charset!="UTF-8") $text=mb_convert_encoding($text,$page_charset,"UTF-8");
	return htmlspecialchars($text,ENT_QUOTES,$page_charset=="UTF-8" ? "UTF-8" : "ISO-8859-1");
}
function bh_msg($key,$default){
	global $msgstr;
	return isset($msgstr[$key]) ? $msgstr[$key] : $default;
}

// Database of the page (must be in bases.dat)
$base="";
$nombre_base="";
if (file_exists($db_path."opac_conf/".$lang."/bases.dat")){
	foreach (file($db_path."opac_conf/".$lang."/bases.dat") as $value){
		$x=explode('|',trim($value));
		if (isset($_REQUEST["base"]) and $x[0]!="" and $x[0]==$_REQUEST["base"]){
			$base=$x[0];
			$nombre_base=$x[1] ?? $x[0];
		}
	}
}else{
	echo "<p class=\"color-red\">".$msgstr["missing"]." opac_conf/".$lang."/bases.dat</p>";
}
if ($base=="" or !opac_base_home_valid_name($base)){
	echo "</div></div>";
	include ("../../common/footer.php");
	die;
}

// Save: the form stays open
$saved=null;
if (isset($_POST["Opcion"]) and $_POST["Opcion"]=="Guardar"){
	$sections=[];
	foreach ((array)($_POST["sections"] ?? []) as $s){
		if (!is_array($s)) continue;
		array_walk_recursive($s,function(&$v){ $v=bh_to_utf8($v); });
		$s["enabled"]=isset($s["enabled"]);
		if (isset($s["rows"]) and is_array($s["rows"])) $s["rows"]=array_values($s["rows"]);
		$sections[]=$s;
	}
	$saved=opac_base_home_write($db_path,$base,$lang,$sections);
}

$config=opac_base_home_read($db_path,$base,$lang);
$sections=$config["sections"];
$opac_url=rtrim($server_url,'/')."/".rtrim($opac_path,'/')."/?lang=".urlencode($lang)."&base=".urlencode($base);

$types=[
	"text"    => bh_msg("bh_type_text","Text"),
	"hours"   => bh_msg("bh_type_hours","Opening hours"),
	"records" => bh_msg("bh_type_records","Records"),
	"link"    => bh_msg("bh_type_link","External page"),
];

/**
 * One section of the form. $key is unique in the page; the order of the
 * sections in the form is the order of the page.
 */
function bh_section_form($key,$s){
	global $types;
	$type=$s["type"];
	$name="sections[".$key."]";
	ob_start();
?>
	<div class="bh-section" data-type="<?php echo $type;?>" data-key="<?php echo $key;?>">
		<div class="bh-head">
			<strong class="bh-type"><?php echo $types[$type];?></strong>
			<label class="bh-enabled"><input type="checkbox" name="<?php echo $name;?>[enabled]" value="Y" <?php if (!empty($s["enabled"])) echo "checked";?>> <?php echo bh_msg("bh_enabled","Shown");?></label>
			<span class="bh-tools">
				<button type="button" class="bt bt-gray" onclick="bhMove(this,-1)" title="<?php echo bh_msg("bh_up","Move up");?>">&#9650;</button>
				<button type="button" class="bt bt-gray" onclick="bhMove(this,1)" title="<?php echo bh_msg("bh_down","Move down");?>">&#9660;</button>
				<button type="button" class="bt bt-red" onclick="bhRemove(this)" title="<?php echo bh_msg("bh_remove","Remove");?>">&#10005;</button>
			</span>
		</div>
		<input type="hidden" name="<?php echo $name;?>[type]" value="<?php echo $type;?>">
		<div class="formRow">
			<label><?php echo bh_msg("bh_title","Title (optional)");?></label>
			<input type="text" name="<?php echo $name;?>[title]" value="<?php echo bh_out($s["title"] ?? "");?>">
		</div>
<?php
	switch ($type){
		case "text":
?>
		<textarea class="bh-editor" id="bh-editor-<?php echo $key;?>" name="<?php echo $name;?>[html]" rows="8"><?php echo bh_out($s["html"] ?? "");?></textarea>
<?php
			break;
		case "hours":
			$rows=$s["rows"] ?? [];
			if (empty($rows)) $rows=[["",""]];
?>
		<table class="bh-hours">
			<thead><tr><th><?php echo bh_msg("bh_hours_days","Days");?></th><th><?php echo bh_msg("bh_hours_time","Hours");?></th><th></th></tr></thead>
			<tbody>
			<?php foreach ($rows as $r=>$row){ ?>
				<tr>
					<td><input type="text" name="<?php echo $name;?>[rows][<?php echo $r;?>][0]" value="<?php echo bh_out($row[0]);?>" placeholder="<?php echo bh_msg("bh_hours_days_ph","Mon to Fri");?>"></td>
					<td><input type="text" name="<?php echo $name;?>[rows][<?php echo $r;?>][1]" value="<?php echo bh_out($row[1]);?>" placeholder="<?php echo bh_msg("bh_hours_time_ph","9 am to 5 pm");?>"></td>
					<td><button type="button" class="bt bt-gray" onclick="this.closest('tr').remove()">&#10005;</button></td>
				</tr>
			<?php } ?>
			</tbody>
		</table>
		<button type="button" class="bt bt-blue" onclick="bhAddRow(this)"><?php echo bh_msg("bh_hours_add","Add row");?></button>
		<div class="formRow">
			<label><?php echo bh_msg("bh_hours_note","Note");?></label>
			<textarea name="<?php echo $name;?>[note]" rows="2"><?php echo bh_out($s["note"] ?? "");?></textarea>
		</div>
<?php
			break;
		case "records":
			$source=$s["source"] ?? "latest";
			$display=$s["display"] ?? "grid";
?>
		<div class="formRow bh-source">
			<label><?php echo bh_msg("bh_rec_source","Records");?></label>
			<label class="bh-inline"><input type="radio" name="<?php echo $name;?>[source]" value="latest" <?php if ($source=="latest") echo "checked";?> onchange="bhSource(this)"> <?php echo bh_msg("bh_rec_latest","The latest (highest MFNs)");?></label>
			<label class="bh-inline"><input type="radio" name="<?php echo $name;?>[source]" value="search" <?php if ($source=="search") echo "checked";?> onchange="bhSource(this)"> <?php echo bh_msg("bh_rec_search","Result of a search expression");?></label>
			<label class="bh-inline"><input type="radio" name="<?php echo $name;?>[source]" value="range" <?php if ($source=="range") echo "checked";?> onchange="bhSource(this)"> <?php echo bh_msg("bh_rec_range","Range of MFNs");?></label>
		</div>
		<div class="formRow bh-if-search" <?php if ($source!="search") echo 'style="display:none"';?>>
			<label><?php echo bh_msg("bh_rec_expression","Search expression");?> <small>Ex: TW_mineral, AU_Machado$</small></label>
			<input type="text" name="<?php echo $name;?>[expression]" value="<?php echo bh_out($s["expression"] ?? "");?>">
		</div>
		<div class="formRow bh-if-range" <?php if ($source!="range") echo 'style="display:none"';?>>
			<label><?php echo bh_msg("bh_rec_from","From MFN");?></label>
			<input type="number" min="1" class="w-1" name="<?php echo $name;?>[from]" value="<?php echo (int)($s["from"] ?? 1) ?: 1;?>">
			<label><?php echo bh_msg("bh_rec_to","To MFN");?></label>
			<input type="number" min="1" class="w-1" name="<?php echo $name;?>[to]" value="<?php echo (int)($s["to"] ?? 0) ?: "";?>">
		</div>
		<div class="formRow">
			<label><?php echo bh_msg("bh_rec_count","How many");?></label>
			<input type="number" min="1" max="50" class="w-1" name="<?php echo $name;?>[count]" value="<?php echo (int)($s["count"] ?? 12);?>">
		</div>
		<div class="formRow">
			<label><?php echo bh_msg("bh_rec_display","Display");?></label>
			<label class="bh-inline"><input type="radio" name="<?php echo $name;?>[display]" value="grid" <?php if ($display!="carousel") echo "checked";?>> <?php echo bh_msg("bh_rec_grid","List / grid");?></label>
			<label class="bh-inline"><input type="radio" name="<?php echo $name;?>[display]" value="carousel" <?php if ($display=="carousel") echo "checked";?>> <?php echo bh_msg("bh_rec_carousel","Carousel");?></label>
		</div>
<?php
			break;
		case "link":
?>
		<div class="formRow">
			<label><?php echo bh_msg("bh_link_url","Address (URL)");?> <small>Ex: https://abcd-community.org</small></label>
			<input type="text" name="<?php echo $name;?>[url]" value="<?php echo bh_out($s["url"] ?? "");?>">
		</div>
		<div class="formRow">
			<label><?php echo bh_msg("frame_h","Frame height in pixels");?></label>
			<input type="number" min="100" max="5000" class="w-1" name="<?php echo $name;?>[height]" value="<?php echo (int)($s["height"] ?? 800);?>">
		</div>
<?php
			break;
	}
?>
	</div>
<?php
	return ob_get_clean();
}
?>

<style>
	.bh-section { border: 1px solid #d0d7de; border-radius: 6px; padding: 12px 16px; margin: 0 0 16px; background: #fff; }
	.bh-section[data-type="text"] { border-left: 4px solid #0d6efd; }
	.bh-section[data-type="hours"] { border-left: 4px solid #198754; }
	.bh-section[data-type="records"] { border-left: 4px solid #fd7e14; }
	.bh-section[data-type="link"] { border-left: 4px solid #6f42c1; }
	.bh-head { display: flex; align-items: center; gap: 16px; margin-bottom: 8px; }
	.bh-head .bh-type { font-size: 1.1em; }
	.bh-head .bh-tools { margin-left: auto; }
	.bh-head label { width: auto; margin: 0; font-weight: normal; }
	.bh-inline { display: inline-block; width: auto !important; margin-right: 16px; font-weight: normal; }
	.bh-hours input { width: 100%; }
	.bh-hours td, .bh-hours th { padding: 2px 6px 2px 0; }
	.bh-add { display: flex; gap: 8px; align-items: center; margin: 16px 0; }
	.bh-add select { width: auto; }
	.bh-msg { padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; }
	.bh-msg.ok { background: #d1e7dd; color: #0f5132; }
	.bh-msg.err { background: #f8d7da; color: #842029; }
</style>

<h2><?php echo bh_out($base." - ".$nombre_base);?></h2>
<p><?php echo bh_msg("bh_help","The home page of the database in the OPAC is made of the sections below, in this order. Sections that are not shown are kept for later.");?>
	<a href="<?php echo htmlspecialchars($opac_url);?>" target="_blank"><?php echo bh_msg("bh_view","View in the OPAC");?> &#8599;</a></p>

<?php
if ($saved===true) echo '<div class="bh-msg ok">'.bh_msg("bh_saved","Home page saved.").' <small>('.$base.'/opac/'.$lang.'/'.$base.'_home.json)</small></div>';
if ($saved===false) echo '<div class="bh-msg err">'.bh_msg("bh_not_saved","The home page could not be saved. Check the permissions of the folder").' '.$base.'/opac/'.$lang.'</div>';
if ($saved===null and $config["origin"]=="info") echo '<div class="bh-msg ok">'.bh_msg("bh_old_info","This database uses the older home page file (opac_conf/".$lang."/".$base."_home.info). When you save, it is kept in the new format.").'</div>';
?>

<form name="homeFrm" method="post" action="presentacion_base.php">
	<input type="hidden" name="Opcion" value="Guardar">
	<input type="hidden" name="base" value="<?php echo $base;?>">
	<input type="hidden" name="lang" value="<?php echo $lang;?>">
	<?php if (isset($_REQUEST["conf_level"])) echo '<input type="hidden" name="conf_level" value="'.htmlspecialchars($_REQUEST["conf_level"]).'">';?>

	<div id="bh-sections">
		<?php
		foreach ($sections as $ix=>$s) echo bh_section_form("s".$ix,$s);
		?>
	</div>
	<p id="bh-empty" <?php if (!empty($sections)) echo 'style="display:none"';?>><em><?php echo bh_msg("bh_empty","No sections: the OPAC shows the home page of the site.");?></em></p>

	<div class="bh-add">
		<select id="bh-new-type">
			<?php foreach ($types as $t=>$label) echo '<option value="'.$t.'">'.$label.'</option>'; ?>
		</select>
		<button type="button" class="bt bt-blue" onclick="bhAdd()"><?php echo bh_msg("bh_add","Add section");?></button>
	</div>

	<button type="submit" class="bt bt-green"><?php echo $msgstr["save"];?></button>
</form>

<?php
// Empty sections of each type, copied by "Add section"
foreach ($types as $t=>$label){
	$empty=["type"=>$t,"enabled"=>true];
	echo '<template id="bh-tpl-'.$t.'">'.bh_section_form("__KEY__",$empty).'</template>';
}
?>
</div>
</div>

<?php include ("../../common/footer.php"); ?>

<script src="<?php echo $server_url."/".$app_path;?>/ckeditor/ckeditor.js"></script>
<script>
var bhCount = 0;

function bhEditor(textarea) {
	if (textarea && !CKEDITOR.instances[textarea.id]) {
		CKEDITOR.replace(textarea.id, { height: 300 });
	}
}

function bhAdd() {
	var type = document.getElementById('bh-new-type').value;
	var key = 'n' + Date.now() + (bhCount++);
	var html = document.getElementById('bh-tpl-' + type).innerHTML.split('__KEY__').join(key);
	var box = document.getElementById('bh-sections');
	box.insertAdjacentHTML('beforeend', html);
	document.getElementById('bh-empty').style.display = 'none';
	var section = box.lastElementChild;
	bhEditor(section.querySelector('.bh-editor'));
	section.scrollIntoView({ behavior: 'smooth' });
}

function bhRemove(btn) {
	var section = btn.closest('.bh-section');
	if (!confirm('<?php echo addslashes(bh_msg("bh_remove_confirm","Remove this section?"));?>')) return;
	var ta = section.querySelector('.bh-editor');
	if (ta && CKEDITOR.instances[ta.id]) CKEDITOR.instances[ta.id].destroy(true);
	section.remove();
	if (!document.querySelector('#bh-sections .bh-section')) document.getElementById('bh-empty').style.display = '';
}

// Moving an editor in the page reloads its frame: it is closed and opened again
function bhMove(btn, dir) {
	var section = btn.closest('.bh-section');
	var other = dir < 0 ? section.previousElementSibling : section.nextElementSibling;
	if (!other) return;
	var editors = [section, other].map(function (s) { return s.querySelector('.bh-editor'); }).filter(Boolean);
	editors.forEach(function (ta) { if (CKEDITOR.instances[ta.id]) CKEDITOR.instances[ta.id].destroy(); });
	if (dir < 0) other.before(section); else other.after(section);
	editors.forEach(bhEditor);
}

function bhAddRow(btn) {
	var section = btn.closest('.bh-section');
	var key = section.getAttribute('data-key');
	var tbody = section.querySelector('.bh-hours tbody');
	var r = 'r' + Date.now();
	var name = 'sections[' + key + '][rows][' + r + ']';
	tbody.insertAdjacentHTML('beforeend',
		'<tr><td><input type="text" name="' + name + '[0]"></td>' +
		'<td><input type="text" name="' + name + '[1]"></td>' +
		'<td><button type="button" class="bt bt-gray" onclick="this.closest(\'tr\').remove()">&#10005;</button></td></tr>');
}

function bhSource(radio) {
	var section = radio.closest('.bh-section');
	section.querySelector('.bh-if-search').style.display = (radio.value == 'search') ? '' : 'none';
	section.querySelector('.bh-if-range').style.display = (radio.value == 'range') ? '' : 'none';
}

document.querySelectorAll('#bh-sections .bh-editor').forEach(bhEditor);
</script>
