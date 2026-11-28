<?php
/*
** inc_par_path.php
** Central resolution of the location of a database parameter file (<base>.par)
**
** Goal: allow each database to carry its own .par file inside its own folder
** (bases/<base>/<base>.par), so a database can be copied to another installation
** without having to "collect" its .par file from bases/par/.
**
** Lookup order (first existing file wins):
**   1. $db_path . $actparfolder . <name>.par   (configured folder, default "par/")
**   2. $db_path . <base>/<name>.par            (the database's own folder)
**   3. $db_path . "par/" . <name>.par          (legacy location)
** If none exists, candidate 1 is returned so error messages stay as before.
**
** 2026-11-28 rogercgui Created (first step of the "par" folder migration)
*/

if (!function_exists('abcd_par_path')) {
	/**
	 * Returns the full path of the .par file of a database.
	 *
	 * @param string      $name    Database name or par file name ("users" or "users.par")
	 * @param string|null $db_path Bases folder. Default: global $db_path
	 * @return string Full path of the .par file
	 */
	function abcd_par_path($name, $db_path = null)
	{
		global $actparfolder;
		if ($db_path === null) {
			$db_path = isset($GLOBALS['db_path']) ? $GLOBALS['db_path'] : '';
		}
		$db_path = str_replace('\\', '/', (string)$db_path);
		if ($db_path !== '' && substr($db_path, -1) != '/') $db_path .= '/';

		$name = basename(trim((string)$name));
		if (strtolower(substr($name, -4)) == '.par') $name = substr($name, 0, -4);
		$file = $name . '.par';

		// Normalise the configured folder: "par", "/par/", "" or "/" -> "par/"
		$folder = isset($actparfolder) ? trim(str_replace('\\', '/', (string)$actparfolder), '/') : '';
		if ($folder === '') $folder = 'par';
		$folder .= '/';

		$candidates = array(
			$db_path . $folder . $file,
			$db_path . $name . '/' . $file,
			$db_path . 'par/' . $file,
		);
		foreach (array_unique($candidates) as $candidate) {
			if (is_file($candidate)) return $candidate;
		}
		return $candidates[0];
	}
}
