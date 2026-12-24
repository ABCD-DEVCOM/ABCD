<?php
/*
 * Script:      common/jobs/backup.php
 * Description: Scheduled backup of the databases folder (task "backup" of tasks.php).
 *
 *   1. The files of data/ of each database are copied to a temporary folder. The copy
 *      is made again when somebody saved a record in the meantime.
 *   2. mx reads every record of the copy, so that a damaged database is known today
 *      and not on the day on which the backup is needed.
 *   3. Databases, formats and settings go in one zip, that is read again completely.
 *   4. A second copy goes to another disk or network folder, when one is given.
 *   5. The oldest automatic backups are removed, only when everything went well.
 *
 *              The databases are found in the folder: there is no list to maintain.
 *              The zip goes to wrk/backups, the folder of settings/admin_backup.php,
 *              where it can be downloaded. Backups made by hand are never removed.
 *              The name has a random part because the databases folder may be readable
 *              by web address, and for the same reason it is not written in the logs.
 *
 * CHANGE LOG:
 * 2026-12-22 rogercgui Created
 */

/** Databases in $db_path: [folder => [master files in data/, without .mst]]. */
function abcd_backup_databases(string $db_path): array
{
	$list = array();
	foreach (glob($db_path . "*/data/*.[mM][sS][tT]") ?: array() as $file) {
		$base = basename(dirname($file, 2));
		if ($base !== "wrk") $list[$base][] = substr(basename($file), 0, -4);
	}
	ksort($list);
	return $list;
}

/** dr_path.def of a database (also the lines that parse_ini_file() does not accept). */
function abcd_backup_dr_path(string $db_path, string $base): array
{
	$def = array();
	$file = $db_path . $base . "/dr_path.def";
	foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES) : array() as $line) {
		$x = explode("=", $line, 2);
		if (count($x) === 2) $def[trim($x[0])] = trim(trim($x[1]), "\"'");
	}
	return $def;
}

/**
 * Folders of digital files of a database: "collection" and the ones of ROOT and
 * COLLECTION in dr_path.def, when they are below the folder of the database.
 * A ROOT that is the folder of the database itself is not one of them.
 *
 * @return array ["inside" => relative to $db_path, "outside" => paths in other places]
 */
function abcd_backup_media(string $db_path, string $base): array
{
	$media = array("inside" => array($base . "/collection"), "outside" => array());
	$def = abcd_backup_dr_path($db_path, $base);
	$root = rtrim(str_replace("\\", "/", $db_path), "/") . "/";
	foreach (array("ROOT", "COLLECTION") as $key) {
		$path = str_replace("\\", "/", $def[$key] ?? "");
		if ($path === "") continue;
		$path = rtrim(preg_replace('#/+#', "/", str_replace("%path_database%", $root, $path)), "/");
		if (strpos($path . "/", $root) !== 0) {
			if (is_dir($path)) $media["outside"][] = $path;
			continue;
		}
		$relative = substr($path, strlen($root));
		$parts = explode("/", $relative);
		// Folders of the system are never digital files, whatever dr_path.def says
		if (count($parts) < 2 || $parts[0] !== $base || in_array(strtolower($parts[1]), array("data", "def", "pfts", "cnv", "loans", "opac", "ayudas"), true)) continue;
		$media["inside"][] = $relative;
	}
	$media["inside"] = array_values(array_unique($media["inside"]));
	return $media;
}

/** mx of the CISIS version of a database, "" when it is not installed. */
function abcd_backup_mx(string $db_path, string $base): string
{
	global $cgibin_path, $mx_exec;
	$system = is_file($db_path . "abcd.def") ? (@parse_ini_file($db_path . "abcd.def", false, INI_SCANNER_RAW) ?: array()) : array();
	$def = abcd_backup_dr_path($db_path, $base);
	$unicode = (string) ($def["UNICODE"] ?? $system["UNICODE"] ?? "0");
	$version = (string) ($def["CISIS_VERSION"] ?? "");
	if ($version === "16-60" || !preg_match('/^[\w.-]*$/', $version)) $version = "";
	$mx = $cgibin_path . ($unicode === "1" ? "utf8/" : "ansi/") . ($version === "" ? "" : $version . "/") . $mx_exec;
	return is_file($mx) ? $mx : "";
}

/** Every mx that is installed: a gizmo may come from another CISIS version. */
function abcd_backup_all_mx(): array
{
	global $cgibin_path, $mx_exec;
	$list = array();
	foreach (array("ansi/", "ansi/*/", "utf8/", "utf8/*/") as $folder) $list = array_merge($list, glob($cgibin_path . $folder . $mx_exec) ?: array());
	return $list;
}

/** Runs mx in a folder and gives each line to $line; returns the exit code (-1: could not run). */
function abcd_backup_mx_run(string $mx, string $dir, array $args, callable $line): int
{
	if ($mx === "" || !function_exists("proc_open")) return -1;
	$null = PHP_OS_FAMILY === "Windows" ? "NUL" : "/dev/null";
	$process = @proc_open(array_merge(array($mx), $args), array(array("file", $null, "r"), array("pipe", "w"), array("redirect", 1)), $pipes, $dir);
	if (!is_resource($process)) return -1;
	while (($text = fgets($pipes[1])) !== false) $line(rtrim($text));
	fclose($pipes[1]);
	return proc_close($process);
}

/**
 * Reads all the records of a master file with mx.
 *
 * @return array ["status" => ok|bad|unchecked, "error", "next" => next MFN,
 *               "active" => records that are not deleted, "locks" => locks in the control record]
 */
function abcd_backup_check(string $mx, string $dir, string $name): array
{
	$r = array("status" => "ok", "error" => "", "next" => 0, "active" => 0, "locks" => 0);
	$last = "";
	$status = abcd_backup_mx_run($mx, $dir, array($name, "+control", "count=1", "now"), function ($line) use (&$r, &$last) {
		if (preg_match('/^\s*(\d+)\s+\d+\s+\d+\s+\d+\s+-?\d+\s+-?\d+\s+(-?\d+)\s+(-?\d+)\s+-?\d+\s*$/', $line, $m)) {
			$r["next"] = (int) $m[1];
			$r["locks"] = (int) $m[2] + (int) $m[3];
		}
		if ($line !== "") $last = $line;
	});
	if ($status === -1) return array_merge($r, array("status" => "unchecked"));
	if ($status === 0) {
		$status = abcd_backup_mx_run($mx, $dir, array($name, "pft=mfn/", "now"), function ($line) use (&$r, &$last) {
			if (ctype_digit($line)) $r["active"]++;
			elseif ($line !== "") $last = $line;
		});
	}
	if ($status !== 0 || $r["next"] === 0) {
		$r["status"] = "bad";
		$r["error"] = mb_strcut($last, 0, 200);
	}
	return $r;
}

/** Size and time of the files of a folder, to know if somebody wrote in it. */
function abcd_backup_stamp(string $dir): array
{
	clearstatcache();
	$stamp = array();
	foreach (scandir($dir) ?: array() as $name) {
		if (is_file($dir . "/" . $name)) $stamp[$name] = @filesize($dir . "/" . $name) . "|" . @filemtime($dir . "/" . $name);
	}
	return $stamp;
}

/** Copies the files of data/ as they were at one moment. Files that could not be read go in $unread. */
function abcd_backup_copy_data(string $from, string $to, array &$unread): bool
{
	if (!is_dir($to) && !@mkdir($to, 0700, true)) return false;
	for ($try = 1; ; $try++) {
		$unread = array();
		$before = abcd_backup_stamp($from);
		foreach (array_keys($before) as $name) {
			if (!@copy($from . "/" . $name, $to . "/" . $name)) $unread[] = $name;
		}
		if (abcd_backup_stamp($from) === $before) return true;
		// In use all the time: the last copy stays and mx tells if it is good
		if ($try >= 5) return true;
		sleep(2);
	}
}

/** Files below $dir: [relative name => full path]. Links to folders are followed once. */
function abcd_backup_files(string $dir, string $relative, array $skip, array &$files, array &$unread, array &$seen): void
{
	$real = realpath($dir);
	if ($real === false || isset($seen[$real])) return;
	$seen[$real] = true;
	$names = @scandir($dir);
	if ($names === false) {
		$unread[] = $relative;
		return;
	}
	foreach ($names as $name) {
		if ($name === "." || $name === "..") continue;
		$rel = $relative . $name;
		$path = $dir . "/" . $name;
		if (isset($skip[PHP_OS_FAMILY === "Windows" ? strtolower($rel) : $rel])) continue;
		if (is_dir($path)) abcd_backup_files($path, $rel . "/", $skip, $files, $unread, $seen);
		elseif (is_readable($path)) $files[$rel] = $path;
		else $unread[] = $rel;
	}
}

function abcd_backup_remove_dir(string $dir): void
{
	if (!is_dir($dir)) return;
	foreach (scandir($dir) ?: array() as $name) {
		if ($name === "." || $name === "..") continue;
		if (is_dir($dir . "/" . $name) && !is_link($dir . "/" . $name)) abcd_backup_remove_dir($dir . "/" . $name);
		else @unlink($dir . "/" . $name);
	}
	@rmdir($dir);
}

/** Writes the zip. Pictures, PDF and other compressed files are stored as they are. */
function abcd_backup_zip(string $file, array $files, string $report): string
{
	$zip = new ZipArchive();
	if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) return "open";
	foreach ($files as $name => $path) {
		if (!$zip->addFile($path, $name)) return "add: " . $name;
		if (preg_match('/\.(jpe?g|png|gif|webp|pdf|zip|gz|7z|rar|mp[34]|docx|xlsx|pptx|epub)$/i', $name)) $zip->setCompressionIndex($zip->numFiles - 1, ZipArchive::CM_STORE);
	}
	$zip->addFromString("backup-report.txt", $report);
	return @$zip->close() ? "" : (string) $zip->getStatusString();
}

/** Reads the whole zip again and compares the checksum of each file. */
function abcd_backup_zip_check(string $file, int $count): bool
{
	$zip = new ZipArchive();
	if ($zip->open($file, ZipArchive::CHECKCONS) !== true || $zip->numFiles !== $count) return false;
	for ($i = 0; $i < $count; $i++) {
		$stat = $zip->statIndex($i);
		$in = $stat ? $zip->getStreamIndex($i) : false;
		if (!$in) return false;
		$hash = hash_init("crc32b");
		hash_update_stream($hash, $in);
		fclose($in);
		if (hexdec(hash_final($hash)) !== ($stat["crc"] & 0xFFFFFFFF)) return false;
	}
	return $zip->close();
}

/** Why the folder of the second copy cannot be used ("" when it can). */
function abcd_backup_folder_error(string $folder, string $backups): string
{
	if (!preg_match('#^(/|[A-Za-z]:[\\\\/]|\\\\\\\\)#', $folder)) return abcd_jobs_text("job_bk_absolute");
	// Not created here: the folder of a disk that is not mounted must not be filled
	$real = realpath($folder);
	if ($real === false || !is_dir($real) || !is_writable($real)) return abcd_jobs_text("job_bk_folder");
	$real = str_replace("\\", "/", $real) . "/";
	$web = str_replace("\\", "/", (string) realpath(dirname(__DIR__, 3))) . "/";
	$here = str_replace("\\", "/", (string) realpath($backups)) . "/";
	if (stripos($real, $web) === 0 || $real === $here) return abcd_jobs_text("job_bk_absolute");
	return "";
}

/** Removes the oldest automatic backups of a folder. */
function abcd_backup_rotate(string $dir, int $keep): int
{
	$list = array();
	foreach (scandir($dir) ?: array() as $name) {
		if (preg_match('/^(?:Lin|Win)_AUTO_[A-Z]+_(\d{8}_\d{6})_[0-9a-f]+\.zip$/', $name, $m)) $list[$m[1] . $name] = $name;
	}
	krsort($list);
	$removed = 0;
	foreach (array_slice($list, $keep) as $name) if (@unlink($dir . "/" . $name)) $removed++;
	return $removed;
}

/** The task. With "dry" it only checks the databases where they are. */
function abcd_job_backup(array $options, array $ctx): array
{
	global $db_path;
	$ignore = preg_split('/\s*[,;\n]\s*/', trim($options["ignore"]), -1, PREG_SPLIT_NO_EMPTY) ?: array();
	$counts = array("bases" => 0, "files" => 0, "mb" => 0, "bad" => 0);
	$fail = function (string $error, array $lines = array()) use (&$counts): array {
		return array("ok" => false, "error" => $error, "counts" => $counts, "lines" => $lines);
	};
	if (!class_exists("ZipArchive")) return $fail(abcd_jobs_text("job_bk_no_zip"));
	$root = rtrim(str_replace("\\", "/", $db_path), "/");
	$dir = $root . "/wrk/backups";
	if (!is_dir($dir) && !$ctx["dry"]) @mkdir($dir, 0770, true);
	if (!$ctx["dry"] && !is_writable($dir)) return $fail(abcd_jobs_text("job_bk_write"));
	$databases = abcd_backup_databases($root . "/");
	$counts["bases"] = array_sum(array_map("count", $databases));

	// What goes in the backup
	$skip = array("wrk" => true, "log" => true);
	$outside = array();
	foreach (array_keys($databases) as $base) {
		$media = abcd_backup_media($root . "/", $base);
		foreach ($options["media"] ? array() : $media["inside"] as $path) $skip[PHP_OS_FAMILY === "Windows" ? strtolower($path) : $path] = true;
		if ($options["media"]) $outside = array_merge($outside, $media["outside"]);
	}
	$files = array();
	$unread = array();
	$seen = array();
	abcd_backup_files($root, "", $skip, $files, $unread, $seen);
	$counts["files"] = count($files);
	$total = 0;
	$data = 0;
	foreach ($files as $name => $path) {
		$size = (int) @filesize($path);
		$total += $size;
		if (preg_match('#^[^/]+/data/[^/]+$#', $name)) $data += $size;
	}

	$memory_file = abcd_jobs_dir() . "backup.json";
	$memory = abcd_jobs_read($memory_file);
	$problems = array();
	$tmp = "";
	if (!$ctx["dry"]) {
		// Left by a run that was interrupted (only one runs at a time)
		foreach (glob($dir . "/tmp_*", GLOB_ONLYDIR) ?: array() as $old) abcd_backup_remove_dir($old);
		foreach (glob($dir . "/*.zip.part*") ?: array() as $old) @unlink($old);
		$need = $data + (isset($memory["size"]) && ($memory["media"] ?? null) === $options["media"] ? $memory["size"] * 1.3 : $total * 0.7);
		$free = @disk_free_space($dir);
		if ($free !== false && $free < $need) {
			return $fail(strtr(abcd_jobs_text("job_bk_space"), array("{need}" => (string) ceil($need / 1048576), "{free}" => (string) floor($free / 1048576))));
		}
		$tmp = $dir . "/tmp_" . bin2hex(random_bytes(6));
		if (!@mkdir($tmp, 0700)) return $fail(abcd_jobs_text("job_bk_write"));
		// Also when the task ends with an error
		register_shutdown_function("abcd_backup_remove_dir", $tmp);
	}

	$rows = array();
	$bad = array();
	$drop = array();
	$unchecked = array();
	$other = array();
	$records = array();
	$position = 0;
	foreach ($databases as $base => $names) {
		abcd_jobs_progress($base . " (" . ++$position . "/" . count($databases) . ")");
		$from = $root . "/" . $base . "/data";
		if ($tmp !== "") {
			$lost = array();
			$to = $tmp . "/" . $base;
			if (!abcd_backup_copy_data($from, $to, $lost)) {
				abcd_backup_remove_dir($tmp);
				return $fail(abcd_jobs_text("job_bk_write"));
			}
			// The zip gets the copy that mx checked
			foreach (array_keys($files) as $name) {
				if (strpos($name, $base . "/data/") === 0 && strpos($name, "/", strlen($base) + 6) === false) unset($files[$name]);
			}
			foreach (scandir($to) as $name) if (is_file($to . "/" . $name) && !in_array($name, $lost, true)) $files[$base . "/data/" . $name] = $to . "/" . $name;
			foreach ($lost as $name) $unread[] = $base . "/data/" . $name;
			$from = $to;
		}
		$mx = abcd_backup_mx($root . "/", $base);
		foreach ($names as $name) {
			$label = $base === $name ? $base : $base . "/" . $name;
			$c = abcd_backup_check($mx, $from, $name);
			// Not the database of the folder (gizmos, lists): perhaps of another CISIS version
			if ($c["status"] === "bad" && $base !== $name) {
				foreach (abcd_backup_all_mx() as $try) {
					$c2 = $try === $mx ? $c : abcd_backup_check($try, $from, $name);
					if ($c2["status"] === "ok") {
						$c = $c2;
						break;
					}
				}
			}
			$known = isset($memory["records"][$label]);
			if ($c["status"] === "bad" && in_array($label, $ignore, true)) {
				$c["status"] = "ignored";
			} elseif ($c["status"] === "bad" && $base !== $name && !$known) {
				// It was never read here, so it did not become damaged now
				$c["status"] = "other";
			}
			if ($c["status"] === "bad") {
				// Perhaps a record was being saved: look again before giving the alarm
				sleep(2);
				if ($tmp !== "") abcd_backup_copy_data($root . "/" . $base . "/data", $from, $lost);
				$c = abcd_backup_check($mx, $from, $name);
			}
			$note = "";
			if ($c["status"] === "bad") {
				$bad[] = $label;
				$note = $c["error"];
			} elseif ($c["status"] === "other" || $c["status"] === "ignored") {
				if ($c["status"] === "other") $other[] = $label;
				$note = $c["error"];
			} elseif ($c["status"] === "unchecked") {
				$unchecked[] = $label;
			} else {
				$records[$label] = $c["next"] - 1;
				$before = (int) ($memory["records"][$label] ?? 0);
				if ($before - $records[$label] >= 10 && $records[$label] < $before * 0.9) {
					$drop[] = $label . " (" . $before . " > " . $records[$label] . ")";
					$note = "MFN: " . $before . " > " . $records[$label];
				}
				if ($c["locks"] > 0) $note = trim($note . " locks=" . $c["locks"]);
			}
			$size = (int) @filesize($from . "/" . $name . ".mst") ?: (int) @filesize($from . "/" . $name . ".MST");
			$rows[] = str_pad($label, 24) . " " . str_pad($c["status"], 9) . " MFN " . str_pad((string) max(0, $c["next"] - 1), 8, " ", STR_PAD_LEFT)
				. "  " . str_pad((string) $c["active"], 8, " ", STR_PAD_LEFT) . "  " . str_pad(number_format($size / 1024, 0, ".", ""), 9, " ", STR_PAD_LEFT) . " KB" . ($note === "" ? "" : "  " . $note);
		}
	}
	$counts["bad"] = count($bad);
	$unread = array_values(array_diff($unread, $ignore));
	$list = function (array $names): string {
		return implode(", ", array_slice($names, 0, 15)) . (count($names) > 15 ? " (+" . (count($names) - 15) . ")" : "");
	};
	if ($bad) $problems[] = abcd_jobs_text("job_bk_bad") . ": " . $list($bad) . ".";
	if ($drop) $problems[] = abcd_jobs_text("job_bk_drop") . ": " . $list($drop) . ".";
	if ($unread) $problems[] = abcd_jobs_text("job_bk_unread") . ": " . $list($unread) . ".";
	$lines = $rows;
	if ($other) $lines[] = abcd_jobs_text("job_bk_other") . ": " . $list($other) . ".";
	if ($unchecked) $lines[] = abcd_jobs_text("job_bk_unchecked") . ": " . $list($unchecked) . ".";
	if ($outside) $lines[] = abcd_jobs_text("job_bk_outside") . ": " . $list(array_unique($outside)) . ".";
	if ($ctx["dry"]) {
		$counts["mb"] = (int) ceil($total / 1048576);
		$error = $options["folder"] === "" ? "" : abcd_backup_folder_error($options["folder"], $dir);
		if ($error !== "") $problems[] = $error . " " . $options["folder"];
		return array("ok" => !$problems, "error" => implode(" ", $problems), "counts" => $counts, "lines" => $lines);
	}

	$report = "ABCD backup " . date("Y-m-d H:i:s T") . "\r\n"
		. "Digital files: " . ($options["media"] ? "yes" : "no") . "\r\n\r\n"
		. "Database, result, last MFN, records that are not deleted, size\r\n" . implode("\r\n", $rows) . "\r\n\r\n"
		. ($unread ? "Files that could not be read: " . implode(", ", $unread) . "\r\n\r\n" : "")
		. "To restore a database: stop the web server and extract its folder from this file\r\n"
		. "to the databases folder. Only databases with the result \"ok\" were read completely. \"other\" is a file\r\n"
		. "that is not the database of its folder (a gizmo, for example) and that mx never read.\r\n";
	$name = (PHP_OS_FAMILY === "Windows" ? "Win" : "Lin") . "_AUTO_" . ($options["media"] ? "MEDIA" : "NOMEDIA") . "_" . date("Ymd_His") . "_" . bin2hex(random_bytes(6)) . ".zip";
	$zip = $dir . "/" . $name;
	abcd_jobs_progress(abcd_jobs_text("job_bk_step_zip"), true);
	$error = abcd_backup_zip($zip . ".part", $files, $report);
	if ($error !== "") {
		// A file (a log, for example) was removed since the list was made
		foreach ($files as $key => $path) if (!is_readable($path)) unset($files[$key]);
		$error = abcd_backup_zip($zip . ".part", $files, $report);
	}
	abcd_backup_remove_dir($tmp);
	abcd_jobs_progress(abcd_jobs_text("job_bk_step_check"), true);
	if ($error === "" && !abcd_backup_zip_check($zip . ".part", count($files) + 1)) $error = "checksum";
	if ($error === "" && !@rename($zip . ".part", $zip)) $error = "rename";
	if ($error !== "") {
		foreach (glob($zip . ".part*") ?: array() as $old) @unlink($old);
		return $fail(trim(implode(" ", $problems) . " " . abcd_jobs_text("job_bk_zip") . " (" . $error . ")"), $lines);
	}
	@chmod($zip, 0660);
	$counts["files"] = count($files);
	$counts["mb"] = (int) ceil(filesize($zip) / 1048576);
	abcd_jobs_write($memory_file, array("records" => $records + ($memory["records"] ?? array()), "size" => filesize($zip), "media" => $options["media"], "last" => time()));

	$second = false;
	if ($options["folder"] !== "") {
		$error = abcd_backup_folder_error($options["folder"], $dir);
		if ($error === "") {
			abcd_jobs_progress(abcd_jobs_text("job_bk_step_copy"), true);
			$target = rtrim($options["folder"], "/\\") . "/" . $name;
			$second = @copy($zip, $target . ".part") && hash_file("sha256", $target . ".part") === hash_file("sha256", $zip) && @rename($target . ".part", $target);
			if (!$second) {
				@unlink($target . ".part");
				$error = abcd_jobs_text("job_bk_copy");
			}
		}
		if ($error !== "") $problems[] = $error . " " . $options["folder"];
	}
	// With a problem the older backups may be the only good ones
	if (!$bad && !$drop && !$unread) {
		abcd_backup_rotate($dir, $options["keep"]);
		if ($second) abcd_backup_rotate($options["folder"], $options["keep"]);
	}
	return array("ok" => !$problems, "error" => implode(" ", $problems), "counts" => $counts, "lines" => $lines, "items" => array_slice(array_merge($bad, $unread), 0, 15),
		"only_items" => count($problems) === ($bad ? 1 : 0) + ($unread ? 1 : 0));
}
