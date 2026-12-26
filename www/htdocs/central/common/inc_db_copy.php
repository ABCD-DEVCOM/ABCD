<?php
/*
 * Script:      common/inc_db_copy.php
 * Description: Copies the definition of a database to a new, empty database.
 *              abcd_db_copy()  Used by dbadmin/crearbd_ex_copy.php and by scripts.
 *                              Shows nothing: it returns what was done.
 *
 * The work was done before inside crearbd_ex_copy.php (fho4abcd, 2021-2022).
 *
 * CHANGE LOG:
 * 2026-12-25 rogercgui Created with the code of crearbd_ex_copy.php; other databases
 *                      folder, languages, links instead of copies, lock of bases.dat
 */

/**
 * Options:
 *   src_base       database to copy (required)
 *   dst_base       name of the new database (required)
 *   src_path       databases folder of src_base   (default: $db_path)
 *   dst_path       databases folder of dst_base   (default: src_path)
 *   description    text for bases.dat             (default: dst_base)
 *   unicode        UNICODE of the new database, "0" or "1" (default: as the source)
 *   cisis_version  CISIS_VERSION of the new database       (default: as the source)
 *   langs          languages to copy, e.g. array("pt")     (default null: all)
 *   folders        folders to copy (default: ayudas, cnv, def, loans, pfts)
 *   link_unchanged true: hard link for a file with the same content in both
 *                  databases, or a copy when the link is not possible.
 *                  A linked file is one file: who edits it changes both databases.
 *   overwrite      true: accept a folder that already exists
 *
 * Returns array("ok" => bool, "errors" => texts, "log" => entries). An entry has
 * "step" (folder, bases, dr_path, par, def, files, init), "type" (folder, created,
 * updated, copied, linked, warning, error, ok, text), "text" and, for files,
 * "file" and "from".
 */
function abcd_db_copy(array $o): array
{
	$job = new AbcdDbCopy($o);
	return $job->run();
}

class AbcdDbCopy
{
	private string $src;
	private string $dst;
	private string $old;
	private string $new;
	private string $description;
	private ?string $unicode;
	private ?string $cisis;
	private ?array $langs;
	private array $folders;
	private bool $link;
	private bool $overwrite;
	private int $oldunicode = 0;
	private string $newpar = "";
	private string $step = "folder";
	private array $errors = array();
	private array $log = array();

	public function __construct(array $o)
	{
		$this->src = $this->folder((string) ($o["src_path"] ?? $GLOBALS["db_path"] ?? ""));
		$this->dst = $this->folder((string) ($o["dst_path"] ?? $this->src));
		$this->old = trim((string) ($o["src_base"] ?? ""));
		$this->new = trim((string) ($o["dst_base"] ?? ""));
		$this->description = trim(str_replace(array("\r", "\n", "|"), " ", (string) ($o["description"] ?? $this->new)));
		$this->unicode = isset($o["unicode"]) ? (string) $o["unicode"] : null;
		$this->cisis = isset($o["cisis_version"]) ? (string) $o["cisis_version"] : null;
		$this->langs = isset($o["langs"]) ? array_map("strtolower", (array) $o["langs"]) : null;
		$this->folders = (array) ($o["folders"] ?? array("ayudas", "cnv", "def", "loans", "pfts"));
		$this->link = !empty($o["link_unchanged"]);
		$this->overwrite = !empty($o["overwrite"]);
	}

	public function run(): array
	{
		if ($this->prepare()) {
			$this->basesDat();
			$this->drPath();
			$this->parFile();
			$this->defFile();
			$this->files();
			$this->init();
		}
		return array("ok" => count($this->errors) === 0, "errors" => $this->errors, "log" => $this->log);
	}

	/* ---------------------------------------------- the steps */

	private function prepare(): bool
	{
		foreach (array($this->old, $this->new) as $name) {
			if ($name === "" || $name[0] === "." || preg_match('#[/\\\\\0\r\n|`$;<>"\'&%]#', $name)) {
				return $this->error($this->msg("fatal", "Fatal") . ": " . $this->msg("dbn", "database") . " \"" . $name . "\"");
			}
		}
		if (!is_dir($this->src . $this->old)) {
			return $this->error($this->msg("fatal", "Fatal") . ": " . $this->msg("nosrcfolder", "The source folder does not exist") . " (" . $this->old . ")");
		}
		if ($this->src === $this->dst && $this->old === $this->new) {
			return $this->error($this->msg("fatal", "Fatal") . ": " . $this->old . " = " . $this->new);
		}
		$folder = $this->dst . $this->new;
		if (is_dir($folder)) {
			if ($this->overwrite) return true;
			return $this->error($this->msg("copyfolder", "Folder") . " '" . $this->new . "' " . $this->msg("doesexist", "exists"));
		}
		if (!@mkdir($folder)) {
			return $this->error($this->msg("fatal", "Fatal") . ": " . $this->msg("foldernotc", "The folder is not created") . " (" . $this->new . ")");
		}
		$this->add("folder", $this->msg("createdfolder", "Created folder"), $folder);
		return true;
	}

	/** The file is locked while it is read and written: two copies may run at the same time. */
	private function basesDat(): void
	{
		$this->step = "bases";
		$file = $this->dst . "bases.dat";
		$isnew = !file_exists($file);
		$fp = @fopen($file, "c+");
		if ($fp === false) {
			$this->error($this->msg("copenfile", "Cannot open file") . " '" . $file . "'");
			return;
		}
		flock($fp, LOCK_EX);
		$content = "";
		while (($line = fgets($fp)) !== false) {
			if (trim(explode("|", $line)[0]) !== $this->new) $content .= $line;
		}
		$content = ltrim(trim($content) . "\n" . $this->new . "|" . $this->description, "\n");
		rewind($fp);
		$done = ftruncate($fp, 0) && fwrite($fp, $content) !== false;
		fflush($fp);
		flock($fp, LOCK_UN);
		fclose($fp);
		if (!$done) $this->error($this->msg("cwritefile", "Cannot write file") . " '" . $file . "'");
		elseif ($isnew) $this->add("created", $this->msg("createdfile", "Created file"), $file);
		else $this->add("updated", $this->msg("updatedfile", "Updated file"), $file);
	}

	/** dr_path.def, and the folders COLLECTION and ROOT if the source has them */
	private function drPath(): void
	{
		$this->step = "dr_path";
		$oldfile = $this->src . $this->old . "/dr_path.def";
		$this->oldunicode = 0; // an unset UNICODE is 0
		$content = "";
		$create = array();
		if (file_exists($oldfile)) {
			$cisis = null;
			$lines = file($oldfile);
			foreach ($lines as $value) {
				$token = array_map("trim", explode("=", $value));
				if ($token[0] === "UNICODE" && ($token[1] ?? "") !== "") $this->oldunicode = max(0, min(1, intval($token[1])));
				if ($token[0] === "CISIS_VERSION") $cisis = $token[1] ?? "";
			}
			$this->unicode = $this->unicode ?? (string) $this->oldunicode;
			$this->cisis = $this->cisis ?? (string) $cisis;
			$issetcisis = false;
			$issetuni = false;
			foreach ($lines as $value) {
				$token = array_map("trim", explode("=", $value));
				$token1 = $token[1] ?? "";
				if ($token[0] === "CISIS_VERSION") {
					$content .= "CISIS_VERSION=" . $this->cisis . PHP_EOL;
					$issetcisis = true;
				} elseif ($token[0] === "UNICODE") {
					$content .= "UNICODE=" . $this->unicode . PHP_EOL;
					$issetuni = true;
				} elseif (($token[0] === "COLLECTION" || $token[0] === "ROOT") && $token1 !== "") {
					$prefix = $token[0] === "ROOT" ? "root" : "col";
					$oldfolder = str_replace("%path_database%", $this->src . "/", $token1);
					if (is_dir($oldfolder)) {
						$content .= $this->rename($value);
						$create[] = rtrim($this->rename(str_replace("%path_database%", $this->dst . "/", $token1)), "/");
					} else {
						$this->add("warning", $this->msg($prefix . "_folder_org", $token[0]) . ": " . $oldfolder . "\n"
							. $this->msg("notreadable", "Not readable") . "\n" . $this->msg($prefix . "_folder_no_actions", "No actions for this folder"));
					}
				} else {
					$content .= $this->rename($value);
				}
			}
			if (!$issetcisis && $this->cisis !== "") $content = $this->endLine($content) . "CISIS_VERSION=" . $this->cisis . PHP_EOL;
			if (!$issetuni) $content = $this->endLine($content) . "UNICODE=" . $this->unicode . PHP_EOL;
		} else {
			$this->unicode = $this->unicode ?? "0";
			$this->cisis = $this->cisis ?? "";
			$content .= "UNICODE=" . $this->unicode . PHP_EOL;
			$content .= "CISIS_VERSION=" . $this->cisis . PHP_EOL;
			$content .= "DIRTREE_EXT=*.def,*.iso,*.png,*.gif,*.jpg,*.pdf,*.xrf,*.mst,*.n01,*.n02,*.l01,*.l02,*.cnt,*.ifp,*.fmt,*.fdt,*.pft,*.fst,*.tab,*.txt,*.par,*.html,*.zip," . PHP_EOL;
		}
		$this->write($this->dst . $this->new . "/dr_path.def", $content);
		foreach ($create as $folder) {
			if (file_exists($folder)) continue;
			// Intermediate folders are not created: a wrong full path would be made
			if (@mkdir($folder)) {
				$this->add("folder", $this->msg("createdfolder", "Created folder"), $folder);
			} else {
				$this->error($this->msg("error_create_folder", "Error creating folder") . ": " . $folder . "\n" . (error_get_last()["message"] ?? ""));
			}
		}
	}

	/**
	 * <dbn>.par. The tables actab/uctab are kept only when UNICODE does not change:
	 * they belong to the character set.
	 */
	private function parFile(): void
	{
		$this->step = "par";
		$oldfile = abcd_par_path($this->old, $this->src);
		$newfile = abcd_par_new_path($this->new, $this->dst);
		$lines = @file($oldfile);
		if ($lines === false) {
			$this->error($this->msg("copenfile", "Cannot open file") . " '" . $oldfile . "'");
			$lines = array("%B.*=%path_database%%B/data/%B.*\n");
			$lines = str_replace("%B", $this->old, $lines);
		}
		$content = "";
		$tables = array();
		$names = array("isisac.tab" => "actab", "actab" => "actab", "isisuc.tab" => "uctab", "uctab" => "uctab");
		foreach ($lines as $value) {
			$token = array_map("trim", explode("=", $value));
			if (isset($names[$token[0]])) {
				if ((string) $this->oldunicode === $this->unicode && ($token[1] ?? "") !== "") $tables[$names[$token[0]]] = $this->rename($token[1]);
			} else {
				$content .= $this->rename($value);
			}
		}
		foreach (array("actab", "uctab") as $table) {
			if (isset($tables[$table])) {
				$content = $this->endLine($content) . $table . "=" . $tables[$table] . PHP_EOL;
			} else {
				$this->add("warning", $this->msg("parmfile", "Parameter file") . ": " . str_replace($this->dst, "", $newfile) . " "
					. $this->msg("parmdefault", "uses the default value for") . "\n" . $table . "=");
			}
		}
		$this->newpar = $newfile;
		$this->write($newfile, $content);
	}

	/** <DBN>.def, the parameters of iAH */
	private function defFile(): void
	{
		$this->step = "def";
		$oldfile = abcd_def_path($this->old, $this->src);
		if (!file_exists($oldfile)) return;
		$this->write(abcd_def_new_path($this->new, $this->dst), $this->rename((string) file_get_contents($oldfile)));
	}

	private function files(): void
	{
		$this->step = "files";
		$from = $this->src . $this->old;
		$to = $this->dst . $this->new;
		// .tab files of the top folder, with the same name
		foreach ($this->entries($from) as $file) {
			if (is_file("$from/$file") && $this->extension($file) === "tab") $this->copyFile("$from/$file", "$to/$file");
		}
		foreach ($this->folders as $folder) {
			$folder = trim((string) $folder, "/");
			if ($folder === "" || $folder === "data" || strpos($folder, "..") !== false) continue;
			$this->copyDir("$from/$folder", "$to/$folder", true);
		}
		if (!is_dir("$to/data")) {
			if (@mkdir("$to/data")) $this->add("folder", $this->msg("createdfolder", "Created folder"), "$to/data");
			else $this->error($this->msg("error_create_folder", "Error creating folder") . ": $to/data");
		}
		// fst, stw, iso (load files of a gizmo) and tab (local actab/uctab) of the data folder
		foreach ($this->entries("$from/data") as $file) {
			if (!in_array($this->extension($file), array("fst", "stw", "iso", "tab"), true)) continue;
			$this->copyFile("$from/data/$file", "$to/data/" . $this->rename($file));
		}
		$this->write("$to/data/control_number.cn", "0");
	}

	/** Creates the master file and the inverted file, without records */
	private function init(): void
	{
		$this->step = "init";
		$result = $this->wxis("administrar.xis", "&base=" . $this->new . "&cipar=" . $this->newpar . "&Opcion=inicializar");
		foreach ($result as $line) {
			if ($line === "OK") {
				$this->add("ok", $this->msg("init", "Initialized") . " " . $this->new . " (" . $this->description . ")");
				continue;
			}
			$this->error($line . "\n" . $this->msg("mnt_ibd", "Initialize database") . " " . $this->new . " FAILED");
			return;
		}
		if (count($result) === 0) $this->error($this->msg("mnt_ibd", "Initialize database") . " " . $this->new . " FAILED");
	}

	/* ---------------------------------------------- tools */

	/** wxis_llamar.php reads and changes global variables: they are put back afterwards */
	private function wxis(string $script, string $query): array
	{
		$names = array("def_db", "unicode", "charset", "wxisUrl", "arrHttp");
		$before = array();
		foreach ($names as $name) $before[$name] = $GLOBALS[$name] ?? null;
		unset($GLOBALS["arrHttp"]["lock"]);
		$xWxis = $GLOBALS["xWxis"];
		$db_path = $this->dst;
		$IsisScript = $xWxis . $script;
		$contenido = array();
		ob_start();
		include __DIR__ . "/wxis_llamar.php";
		$shown = trim(strip_tags((string) ob_get_clean()));
		foreach ($names as $name) $GLOBALS[$name] = $before[$name];
		if ($shown !== "" && $err_wxis !== "") return array($shown);
		return $contenido;
	}

	private function copyDir(string $from, string $to, bool $top = false): void
	{
		if (!is_dir($from)) return;
		if (!is_dir($to)) {
			if (!@mkdir($to)) {
				$this->error($this->msg("error_create_folder", "Error creating folder") . ": " . $to);
				return;
			}
			$this->add("folder", $this->msg("createdfolder", "Created folder"), $to);
		}
		foreach ($this->entries($from) as $file) {
			if (is_dir("$from/$file")) {
				// def/, pfts/, ayudas/...: one folder per language
				if ($top && $this->langs !== null && preg_match('/^[a-z]{2}$/i', $file) && !in_array(strtolower($file), $this->langs, true)) continue;
				$this->copyDir("$from/$file", "$to/" . $this->newName($file));
			} else {
				$this->copyFile("$from/$file", "$to/" . $this->newName($file));
			}
		}
	}

	/** "<base>.*" and "<text>_<base>.*" (validation of records) have the name of the database */
	private function newName(string $file): string
	{
		if (strpos($file, $this->old . ".") === 0) return $this->rename($file);
		return str_replace("_" . $this->old . ".", "_" . $this->new . ".", $file);
	}

	private function copyFile(string $from, string $to): void
	{
		$content = $this->newContent($from);
		$text = $this->msg("copyfrom", "Copy from");
		// "wb" and copy() would write inside a file that is linked to another database
		if ((file_exists($to) || is_link($to)) && !@unlink($to)) {
			$this->error($this->msg("error", "Error") . ": " . $to . " " . $this->msg("isnotcopied", "is not copied"));
			return;
		}
		if ($this->link && $content === null && @link($from, $to)) {
			$this->add("linked", $text, $to, $from);
			return;
		}
		if (!@copy($from, $to)) {
			$this->error($this->msg("error", "Error") . ": " . $from . " " . $this->msg("isnotcopied", "is not copied"));
			return;
		}
		@touch($to, (int) filemtime($from));
		$this->add("copied", $text, $to, $from);
		if ($content !== null) $this->write($to, $content);
	}

	/**
	 * Content of a file with the name of the new database, or null when nothing
	 * changes. Only the places where the name of a database is expected.
	 */
	private function newContent(string $file): ?string
	{
		// Help files, tables and validation have no name of the database to change
		if (in_array($this->extension($file), array("html", "htm", "iso", "stw", "tab", "cfg", "val", "beg", "end"), true)) return null;
		$lines = @file($file);
		if ($lines === false) return null;
		$changed = false;
		foreach ($lines as $i => $value) {
			$line = str_replace(
				array("/" . $this->old . "/", "['" . $this->old . "']", "|" . $this->old . "|"), // pft, pft, fmt and fdt
				array("/" . $this->new . "/", "['" . $this->new . "']", "|" . $this->new . "|"),
				$value
			);
			if (trim(explode("|", $value)[0]) === $this->old) $line = $this->rename($line); // wks and dat
			$line = str_replace("cipar=" . $this->old . ".par", "cipar=" . $this->new . ".par", $line);
			if ($line !== $value) {
				$lines[$i] = $line;
				$changed = true;
			}
		}
		return $changed ? implode("", $lines) : null;
	}

	private function write(string $file, string $content): void
	{
		$type = file_exists($file) ? "updated" : "created";
		$fp = @fopen($file, "w");
		if ($fp === false) {
			$this->error($this->msg("copenfile", "Cannot open file") . " '" . $file . "'");
			return;
		}
		$done = fwrite($fp, $content);
		fclose($fp);
		if ($done === false) $this->error($this->msg("cwritefile", "Cannot write file") . " '" . $file . "'");
		else $this->add($type, $type === "created" ? $this->msg("createdfile", "Created file") : $this->msg("updatedfile", "Updated file"), $file);
	}

	private function rename(string $text): string
	{
		return str_replace($this->old, $this->new, $text);
	}

	private function endLine(string $content): string
	{
		return $content === "" || substr($content, -1) === "\n" ? $content : $content . PHP_EOL;
	}

	private function entries(string $folder): array
	{
		return is_dir($folder) ? array_diff((array) scandir($folder), array(".", "..")) : array();
	}

	private function extension(string $file): string
	{
		return pathinfo($file, PATHINFO_EXTENSION);
	}

	private function folder(string $path): string
	{
		return $path === "" ? "" : rtrim(str_replace("\\", "/", $path), "/") . "/";
	}

	/** Text of the interface, or the English text when no language is loaded (scripts) */
	private function msg(string $key, string $default): string
	{
		return (string) ($GLOBALS["msgstr"][$key] ?? $default);
	}

	private function add(string $type, string $text, string $file = "", string $from = ""): void
	{
		$entry = array("step" => $this->step, "type" => $type, "text" => $text);
		if ($file !== "") $entry["file"] = $file;
		if ($from !== "") $entry["from"] = $from;
		$this->log[] = $entry;
	}

	private function error(string $text): bool
	{
		$this->errors[] = $text;
		$this->add("error", $text);
		return false;
	}
}
