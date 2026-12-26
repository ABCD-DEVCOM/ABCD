<?php
/*
* @file        inc_home_sections.php
* @description Editor of the sections of a home page of the OPAC (text,
*              opening hours, records, external page, featured slides), shared by the home
*              page of a database (presentacion_base.php) and of the site
*              (pagina_inicio.php). See opac/functions/base_home.php.
*
*              bh_editor($sections, $action, $hidden, $bases, $empty_msg)
*                $hidden  fields sent with the form (name => value)
*                $bases   databases offered in the records sections (code => name);
*                         empty on the home page of a database (its own records)
*
* CHANGE LOG:
* 2026-12-03 rogercgui Moved from presentacion_base.php; used also by pagina_inicio.php
* 2026-12-04 rogercgui Featured slides section (image, heading, text, link; images
*                      uploaded to content/opac/uploads/home/). Replaces slide_integrada.php
* 2026-12-25 rogercgui Images of the slides kept in opac_conf/uploads/home/ of the databases folder
*/

include_once($ABCD_scripts_path . $opac_path . "functions/uploads.php");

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

/**
 * Sections sent by the form, in the order of the page.
 */
function bh_posted_sections(){
	$sections=[];
	foreach ((array)($_POST["sections"] ?? []) as $key=>$s){
		if (!is_array($s)) continue;
		array_walk_recursive($s,function(&$v){ $v=bh_to_utf8($v); });
		$s["enabled"]=isset($s["enabled"]);
		if (($s["type"] ?? "")=="slides" and isset($s["rows"]) and is_array($s["rows"])){
			// An image sent with the slide replaces the address typed
			foreach ($s["rows"] as $r=>$row){
				$uploaded=bh_slide_upload((string)$key,(string)$r);
				if ($uploaded!=="") $s["rows"][$r]["image"]=$uploaded;
			}
		}
		if (isset($s["rows"]) and is_array($s["rows"])) $s["rows"]=array_values($s["rows"]);
		$sections[]=$s;
	}
	return $sections;
}

// Messages of the image uploads (shown by the page after saving)
$bh_upload_errors=[];

/**
 * Image of a slide sent in slide_upload[<section>][<row>]: saved in
 * opac_conf/uploads/home/ of the databases folder with a new name. Returns "uploads/home/slide_....jpg"
 * (see opac_home_image_url()) or "" when nothing valid was sent.
 */
function bh_slide_upload($key,$row){
	global $bh_upload_errors,$db_path;
	$f=$_FILES["slide_upload"] ?? null;
	if (!$f or !isset($f["error"][$key][$row]) or $f["error"][$key][$row]==UPLOAD_ERR_NO_FILE) return "";
	$name=(string)$f["name"][$key][$row];
	if ($f["error"][$key][$row]!=UPLOAD_ERR_OK){
		$bh_upload_errors[]=$name;
		return "";
	}
	$ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
	$tmp=$f["tmp_name"][$key][$row];
	// Pictures only (no SVG: it can carry scripts)
	if (!in_array($ext,["jpg","jpeg","png","gif","webp"],true) or @getimagesize($tmp)===false){
		$bh_upload_errors[]=$name;
		return "";
	}
	$dir=opac_uploads_dir($db_path)."home/";
	if (!is_dir($dir)) @mkdir($dir,0755,true);
	$new="slide_".date("Ymd_His")."_".bin2hex(random_bytes(4)).".".$ext;
	if (!is_dir($dir) or !move_uploaded_file($tmp,$dir.$new)){
		$bh_upload_errors[]=$name;
		return "";
	}
	return "uploads/home/".$new;
}

/**
 * Address of an image for the preview in Central (see opac_home_image_url()):
 * a relative path is completed with the address of content/ or of the OPAC.
 */
function bh_image_src($image){
	global $server_url,$opac_path;
	return opac_home_image_url((string)$image,rtrim((string)$server_url,"/")."/".rtrim((string)$opac_path,"/")."/",true);
}

/**
 * One slide of a "slides" section; $row "__ROW__" for the template.
 */
function bh_slide_form($name,$key,$r,$slide){
	$image=(string)($slide["image"] ?? "");
	ob_start();
?>
		<div class="bh-slide">
			<div class="bh-slide-img"><?php if ($image!==""){ ?><img src="<?php echo bh_out(bh_image_src($image));?>" alt=""><?php } ?></div>
			<div class="bh-slide-fields">
				<div class="formRow">
					<label><?php echo bh_msg("bh_slide_image","Image");?> <small><?php echo bh_msg("bh_slide_image_help","Send a file (JPG, PNG, GIF, WebP) or type an address");?></small></label>
					<input type="file" name="slide_upload[<?php echo $key;?>][<?php echo $r;?>]" accept="image/jpeg,image/png,image/gif,image/webp">
					<input type="text" name="<?php echo $name;?>[rows][<?php echo $r;?>][image]" value="<?php echo bh_out($image);?>" placeholder="uploads/home/... , https://...">
				</div>
				<div class="formRow">
					<label><?php echo bh_msg("bh_slide_heading","Heading");?></label>
					<input type="text" name="<?php echo $name;?>[rows][<?php echo $r;?>][heading]" value="<?php echo bh_out($slide["heading"] ?? "");?>">
				</div>
				<div class="formRow">
					<label><?php echo bh_msg("bh_slide_text","Text");?></label>
					<textarea name="<?php echo $name;?>[rows][<?php echo $r;?>][text]" rows="2"><?php echo bh_out($slide["text"] ?? "");?></textarea>
				</div>
				<div class="formRow">
					<label><?php echo bh_msg("bh_slide_link","Link (optional)");?> <small>Ex: https://..., index.php?base=biblo</small></label>
					<input type="text" name="<?php echo $name;?>[rows][<?php echo $r;?>][link]" value="<?php echo bh_out($slide["link"] ?? "");?>">
				</div>
			</div>
			<div class="bh-slide-tools">
				<button type="button" class="bt bt-gray" onclick="bhMoveSlide(this,-1)" title="<?php echo bh_msg("bh_up","Move up");?>">&#9650;</button>
				<button type="button" class="bt bt-gray" onclick="bhMoveSlide(this,1)" title="<?php echo bh_msg("bh_down","Move down");?>">&#9660;</button>
				<button type="button" class="bt bt-red" onclick="this.closest('.bh-slide').remove()" title="<?php echo bh_msg("bh_remove","Remove");?>">&#10005;</button>
			</div>
		</div>
<?php
	return ob_get_clean();
}

$bh_types=[
	"text"    => bh_msg("bh_type_text","Text"),
	"hours"   => bh_msg("bh_type_hours","Opening hours"),
	"records" => bh_msg("bh_type_records","Records"),
	"link"    => bh_msg("bh_type_link","External page"),
	"slides"  => bh_msg("bh_type_slides","Featured slides"),
];
$bh_bases=[];

/**
 * One section of the form. $key is unique in the page; the order of the
 * sections in the form is the order of the page.
 */
function bh_section_form($key,$s){
	global $bh_types,$bh_bases;
	$types=$bh_types;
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
		<?php if (!empty($bh_bases)){ ?>
		<div class="formRow">
			<label><?php echo bh_msg("bh_rec_base","Database");?></label>
			<select name="<?php echo $name;?>[base]">
			<?php foreach ($bh_bases as $code=>$label){ ?>
				<option value="<?php echo bh_out($code);?>" <?php if (($s["base"] ?? "")==$code) echo "selected";?>><?php echo bh_out($label);?></option>
			<?php } ?>
			</select>
		</div>
		<?php } ?>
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
		case "slides":
			$slides=$s["rows"] ?? [];
			if (empty($slides)) $slides=[[]];
?>
		<div class="bh-slides">
			<?php foreach ($slides as $r=>$slide) echo bh_slide_form($name,$key,"r".$r,$slide); ?>
		</div>
		<template class="bh-slide-tpl"><?php echo bh_slide_form($name,$key,"__ROW__",[]);?></template>
		<button type="button" class="bt bt-blue" onclick="bhAddSlide(this)"><?php echo bh_msg("bh_slide_add","Add slide");?></button>
		<div class="bh-slide-opts">
			<label><?php echo bh_msg("bh_slide_interval","Change every (seconds, 0 = only by the arrows)");?></label>
			<input type="number" min="0" max="30" class="w-1" name="<?php echo $name;?>[interval]" value="<?php echo (int)($s["interval"] ?? 6);?>">
			<label><?php echo bh_msg("bh_slide_height","Height in pixels");?></label>
			<input type="number" min="150" max="800" class="w-1" name="<?php echo $name;?>[height]" value="<?php echo (int)($s["height"] ?? 380);?>">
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

/**
 * The form with its sections, the "Add section" box and the scripts.
 */
function bh_editor($sections,$action,$hidden,$bases,$empty_msg){
	global $bh_types,$bh_bases,$msgstr,$server_url,$app_path;
	$bh_bases=$bases;
	$types=$bh_types;
?>
<style>
	.bh-section { border: 1px solid #d0d7de; border-radius: 6px; padding: 12px 16px; margin: 0 0 16px; background: #fff; }
	.bh-section[data-type="text"] { border-left: 4px solid #0d6efd; }
	.bh-section[data-type="hours"] { border-left: 4px solid #198754; }
	.bh-section[data-type="records"] { border-left: 4px solid #fd7e14; }
	.bh-section[data-type="link"] { border-left: 4px solid #6f42c1; }
	.bh-section[data-type="slides"] { border-left: 4px solid #d63384; }
	.bh-slide { display: flex; gap: 12px; align-items: flex-start; border: 1px dashed #d0d7de; border-radius: 6px; padding: 8px; margin-bottom: 8px; }
	.bh-slide-img { flex: 0 0 160px; height: 100px; background: #f3f4f6; border-radius: 4px; overflow: hidden; display: flex; align-items: center; justify-content: center; }
	.bh-slide-img img { max-width: 100%; max-height: 100%; object-fit: cover; }
	.bh-slide-fields { flex: 1; }
	.bh-slide-fields .formRow { display: block; margin-bottom: 8px; }
	.bh-slide-fields .formRow label { display: block; width: auto; margin-bottom: 2px; }
	.bh-slide-fields .formRow label small { font-weight: normal; color: #555; }
	.bh-slide-fields .formRow input[type=text], .bh-slide-fields .formRow textarea { width: 100%; }
	.bh-slide-opts { display: flex; flex-wrap: wrap; gap: 8px 24px; align-items: center; margin-top: 8px; }
	.bh-slide-opts label { width: auto; margin: 0; }
	.bh-slide-fields input[type=file] { margin-bottom: 4px; }
	.bh-slide-tools { display: flex; flex-direction: column; gap: 4px; }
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

<form name="homeFrm" method="post" enctype="multipart/form-data" action="<?php echo htmlspecialchars($action);?>">
	<input type="hidden" name="Opcion" value="Guardar">
	<?php foreach ($hidden as $field=>$value) echo '<input type="hidden" name="'.htmlspecialchars($field).'" value="'.htmlspecialchars($value).'">';?>

	<div id="bh-sections">
		<?php
		foreach ($sections as $ix=>$s) echo bh_section_form("s".$ix,$s);
		?>
	</div>
	<p id="bh-empty" <?php if (!empty($sections)) echo 'style="display:none"';?>><em><?php echo $empty_msg;?></em></p>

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

function bhAddSlide(btn) {
	var section = btn.closest('.bh-section');
	var html = section.querySelector('.bh-slide-tpl').innerHTML.split('__ROW__').join('r' + Date.now());
	section.querySelector('.bh-slides').insertAdjacentHTML('beforeend', html);
}

function bhMoveSlide(btn, dir) {
	var slide = btn.closest('.bh-slide');
	var other = dir < 0 ? slide.previousElementSibling : slide.nextElementSibling;
	if (!other) return;
	if (dir < 0) other.before(slide); else other.after(slide);
}

function bhSource(radio) {
	var section = radio.closest('.bh-section');
	section.querySelector('.bh-if-search').style.display = (radio.value == 'search') ? '' : 'none';
	section.querySelector('.bh-if-range').style.display = (radio.value == 'range') ? '' : 'none';
}

document.querySelectorAll('#bh-sections .bh-editor').forEach(bhEditor);
</script>
<?php
}
