<?php
/*
** inc_par_path.php
** Central resolution of the location of database parameter files
** (<base>.par and the iAH file <BASE>.def)
**
** Goal: allow each database to carry its own .par file inside its own folder
** (bases/<base>/<base>.par), so a database can be copied to another installation
** without having to "collect" its .par file from bases/par/.
**
** Two modes, selected by $actparfolder in config.php:
**   $actparfolder = "par/";   (default) shared folder bases/par/ is preferred
**   $actparfolder = "";       each database keeps its files in bases/<base>/
**                             (any value other than "par/" selects this mode)
** In both modes existing files are found in either location, so databases
** can be migrated one by one. New files are created according to the mode.
**
** 2026-11-28 rogercgui Created (first step of the "par" folder migration)
** 2026-11-29 rogercgui Modes, abcd_par_new_path() and the <BASE>.def helpers
*/

if (!function_exists('abcd_par_own_folder_mode')) {
	/**
	 * True when databases keep their .par in their own folder
	 * ($actparfolder is anything other than "par/").
	 */
	function abcd_par_own_folder_mode()
	{
		global $actparfolder;
		$folder = isset($actparfolder) ? trim(str_replace('\\', '/', (string)$actparfolder), '/') : 'par';
		return strtolower($folder) !== 'par';
	}
}

if (!function_exists('abcd_par_base_path')) {
	/** Normalised bases folder with trailing slash. Default: global $db_path */
	function abcd_par_base_path($db_path = null)
	{
		if ($db_path === null) {
			$db_path = isset($GLOBALS['db_path']) ? $GLOBALS['db_path'] : '';
		}
		$db_path = str_replace('\\', '/', (string)$db_path);
		if ($db_path !== '' && substr($db_path, -1) != '/') $db_path .= '/';
		return $db_path;
	}
}

if (!function_exists('abcd_par_candidates')) {
	/**
	 * Candidate locations of a parameter file, in lookup order.
	 * @param string $base     Database name (folder name)
	 * @param string $file     File name (e.g. "users.par" or "USERS.def")
	 */
	function abcd_par_candidates($base, $file, $db_path = null)
	{
		$db_path = abcd_par_base_path($db_path);
		$shared = $db_path . 'par/' . $file;
		$own    = $db_path . $base . '/' . $file;
		return abcd_par_own_folder_mode() ? array($own, $shared) : array($shared, $own);
	}
}

if (!function_exists('abcd_par_normalise_name')) {
	/** "users", "users.par" or a path -> "users" */
	function abcd_par_normalise_name($name)
	{
		$name = basename(str_replace('\\', '/', trim((string)$name)));
		if (strtolower(substr($name, -4)) == '.par') $name = substr($name, 0, -4);
		return $name;
	}
}

if (!function_exists('abcd_par_path')) {
	/**
	 * Full path of the existing .par file of a database.
	 * If the file does not exist, returns the path where it would be created.
	 *
	 * @param string      $name    Database name or par file name ("users" or "users.par")
	 * @param string|null $db_path Bases folder. Default: global $db_path
	 * @return string Full path of the .par file
	 */
	function abcd_par_path($name, $db_path = null)
	{
		$name = abcd_par_normalise_name($name);
		$candidates = abcd_par_candidates($name, $name . '.par', $db_path);
		foreach ($candidates as $candidate) {
			if (is_file($candidate)) return $candidate;
		}
		return $candidates[0];
	}
}

if (!function_exists('abcd_par_new_path')) {
	/**
	 * Full path where a NEW .par file must be created (database creation/copy),
	 * according to the configured mode. Does not check existence.
	 */
	function abcd_par_new_path($name, $db_path = null)
	{
		$name = abcd_par_normalise_name($name);
		$candidates = abcd_par_candidates($name, $name . '.par', $db_path);
		return $candidates[0];
	}
}

if (!function_exists('abcd_def_path')) {
	/**
	 * Full path of the existing iAH definition file <BASE>.def of a database.
	 * If it does not exist, returns the path where it would be created.
	 */
	function abcd_def_path($name, $db_path = null)
	{
		$name = abcd_par_normalise_name($name);
		$candidates = abcd_par_candidates($name, strtoupper($name) . '.def', $db_path);
		foreach ($candidates as $candidate) {
			if (is_file($candidate)) return $candidate;
		}
		return $candidates[0];
	}
}

if (!function_exists('abcd_def_new_path')) {
	/** Full path where a NEW <BASE>.def must be created, according to the mode. */
	function abcd_def_new_path($name, $db_path = null)
	{
		$name = abcd_par_normalise_name($name);
		$candidates = abcd_par_candidates($name, strtoupper($name) . '.def', $db_path);
		return $candidates[0];
	}
}
