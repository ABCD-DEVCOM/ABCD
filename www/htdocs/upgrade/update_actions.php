<?php
/**
 * ==============================================================================
 * ABCD Migration Script (update_actions.php)
 * ==============================================================================
 * Executed automatically by update_manager.php during the installation step.
 * Handles structural changes, directory migrations, database injections, and
 * configuration merges across versions (supports both v3.9.x -> v4.x and v4.0.x -> v4.x).
 *
 * Changelog:
 * 2025-12-08 fho4abcd Added error checks
 * 2026-10-07 rogercgui Added v4.0.0 structural migration rules:
 * -- Added PHP 8.1.0+ minimum version check before executing migration tasks.
 * -- Injected new core sources ('www/htdocs/abcd-api', 'www/htdocs/plugin.php') into partial update queue.
 * -- Created and protected the user vault structure ('content/uploads', 'content/plugins', 'content/lang') without overwriting existing user files.
 * -- Removed obsolete files ('info.php') and legacy directories ('odds').
 * -- Implemented safe injection of the 'spectrum' database, 'spectrum.par', and its entry in 'bases.dat'.
 * -- Implemented smart migration of 'central/config.php' from 'config.php.template', preserving OS-dependent paths and CISIS variables while validating PHP syntax.
 * -- Applied shutdown verification hook to ensure 'config.php' is only overwritten if all v4 core dependencies and 'version.php' are in place.
 * -- Replaced hardcoded messages with $msgstr localization variables and English fallbacks.
 * 2026-10-22 rogercgui Added dual-path upgrade compatibility (v3.9.x -> v4.x and v4.0.0 -> v4.0.1+):
 * -- Added detection for 'ABCD_CENTRAL_PATH' in 'central/config.php' to skip template merging and shutdown hooks when the configuration file is already on v4.
 * -- Added localized fallback messages for v4 config detection ('mig_config_v4') and incomplete update rollback ('mig_config_not_applied').
 * 2026-12-22 rogercgui config.php of 4.0/4.1: only the lines that select the databases folder are updated (abcd_db_path_select), the rest is kept
 * 2026-12-25 rogercgui Contexts of the OPAC in central/config_opac.php: copied to content/opac/config_opac_local.php
 * 2026-12-31 rogercgui Columns of the circulation lists (circ_list.tab) added to the databases of the library, never overwritten
 */

if (!defined('ABCD_UPDATE_MODE')) die("Direct access not allowed.");

global $dest, $PARTIAL_UPDATE_SOURCES, $msgstr, $source_root, $os_in_gitname, $backup_dir;

// --- PHP Compatibility Check (v4.0+) ---
if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    $msg_php_error_pt = "O ABCD v4 exige a versão PHP 8.1 ou superior para funcionar corretamente (sua versão atual é " . PHP_VERSION . "). Atualize seu servidor antes de prosseguir com a instalação.";
    $msg_php_error_en = "ABCD v4 requires PHP 8.1 or higher to run properly (your current version is " . PHP_VERSION . "). Please update your server before proceeding with the installation.";

    $display_msg = $msgstr["mig_php_version_error"] ?? "{$msg_php_error_pt}<br><br>{$msg_php_error_en}";
    $blocked_title = $msgstr["mig_update_blocked"] ?? "Update Blocked";

    die("
    <div style='font-family: sans-serif; background: #dc3545; color: white; padding: 20px; max-width: 600px; margin: 50px auto; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
        <h2 style='margin-top: 0;'>{$blocked_title}</h2>
        <p><strong>{$display_msg}</strong></p>
    </div>");
}

// Ensure that the variable $dest exists, otherwise stop before giving a fatal error.
if (!isset($dest) || !is_array($dest)) {
    writeLog($msgstr["mig_err_dest"] ?? "ERROR: Variable \$dest not found in migration script.", "error");
    checkLastError();
    return;
}

// Auxiliary function for log (if available)
if (!function_exists('migrationLog')) {
    function migrationLog(string $msg, string $type = "info"): void
    {
        if (function_exists('writeLog')) writeLog("MIGRATION: " . $msg, $type);
    }
}

/**
 * Updates the lines of a 4.0/4.1 config.php that select the databases folder, so they use
 * abcd_db_path_select() as config.php.template does. Everything else is kept byte by byte.
 *
 * @return array{status: string, content: string} status:
 *         "current" (nothing to do), "updated" (use content) or "manual" (lines not recognized)
 */
if (!function_exists('abcd_migrate_db_path_block')) {
    function abcd_migrate_db_path_block(string $config): array
    {
        $result = ['status' => 'manual', 'content' => $config];

        // Look only at the code: comments may mention the same names
        $code = '';
        try {
            foreach (token_get_all($config, TOKEN_PARSE) as $token) {
                if (is_array($token) && ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT)) continue;
                $code .= is_array($token) ? $token[1] : $token;
            }
        } catch (Throwable $e) {
            return $result;
        }
        $from_request = '/\$_(?:REQUEST|GET|POST)\s*\[\s*["\']db_path["\']\s*\]/';
        if (!preg_match($from_request, $code)) {
            $result['status'] = 'current';
            return $result;
        }

        // The block as shipped in 4.0 and 4.1. Spaces, quotes and comments may differ.
        $_ = '(?:\s|\/\/[^\r\n]*|\#[^\r\n]*|\/\*.*?\*\/)*+';
        $session = '\$_SESSION' . $_ . '\[' . $_ . '["\']db_path["\']' . $_ . '\]';
        $request = '\$_REQUEST' . $_ . '\[' . $_ . '["\']db_path["\']' . $_ . '\]';
        $pattern = '/(?:\/\/IF THERE ARE MULTIPLE BASES FOLDERS[^\r\n]*\s*)?'
            . 'if' . $_ . '\(' . $_ . 'isset' . $_ . '\(' . $_ . $session . $_ . '\)' . $_ . '(?:and|&&)' . $_ . $session . $_ . '(?:!=|<>|!==)' . $_ . '(?:""|\'\')' . $_ . '\)' . $_
            . '\{?' . $_ . '\$db_path' . $_ . '=' . $_ . $session . $_ . ';' . $_ . '\}?' . $_
            . 'if' . $_ . '\(' . $_ . 'isset' . $_ . '\(' . $_ . $request . $_ . '\)' . $_ . '\)' . $_ . '\{' . $_
            . $request . $_ . '=' . $_ . 'urldecode' . $_ . '\(' . $_ . $request . $_ . '\)' . $_ . ';' . $_
            . '\$db_path' . $_ . '=' . $_ . $request . $_ . ';' . $_
            . 'if' . $_ . '\(' . $_ . 'isset' . $_ . '\(' . $_ . '\$_SESSION' . $_ . '\)' . $_ . '\)' . $_
            . '\{?' . $_ . $session . $_ . '=' . $_ . '\$db_path' . $_ . ';' . $_ . '\}?' . $_
            . '\}/is';

        // is_file(): if the update stops halfway, this config.php also works with the older central/
        $eol = strpos($config, "\r\n") !== false ? "\r\n" : "\n";
        $block = implode($eol, [
            '// Multiple databases folders: the folder chosen at login (htdocs/dbpath.dat)',
            '// or by the OPAC is used only when it is one of the configured folders.',
            '// A db_path sent in the request is never used as it comes.',
            'if (is_file(__DIR__ . "/common/inc_db_path.php")) {',
            "\tinclude_once __DIR__ . \"/common/inc_db_path.php\";",
            "\t\$db_path = abcd_db_path_select(\$db_path);",
            '} elseif (!empty($_SESSION["db_path"])) {',
            "\t\$db_path = \$_SESSION[\"db_path\"];",
            '}',
        ]);

        $content = preg_replace_callback($pattern, function () use ($block) {
            return $block;
        }, $config, -1, $count);
        if ($content === null || $count !== 1) return $result;

        // The new file must be valid and must not read db_path from the request anywhere else
        try {
            $code = '';
            foreach (token_get_all($content, TOKEN_PARSE) as $token) {
                if (is_array($token) && ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT)) continue;
                $code .= is_array($token) ? $token[1] : $token;
            }
        } catch (Throwable $e) {
            return $result;
        }
        if (preg_match($from_request, $code)) return $result;

        return ['status' => 'updated', 'content' => $content];
    }
}

/**
 * Contexts of the OPAC written by hand in central/config_opac.php, as the content of
 * content/opac/config_opac_local.php (that file is not replaced by the updates).
 *
 * The code is only read, never run: a value that is not plain (a variable, a function)
 * is not copied.
 *
 * @return array{status: string, content: string} status:
 *         "none" (contexts not in use), "migrated" (use content) or "manual" (not recognized)
 */
if (!function_exists('abcd_migrate_opac_contexts')) {
    function abcd_migrate_opac_contexts(string $config): array
    {
        $names = ['$opac_multi_context', '$opac_strict_mode', '$opac_context_map'];
        $plain = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_ARRAY, T_DOUBLE_ARROW, T_CONSTANT_ENCAPSED_STRING, T_LNUMBER];
        try {
            $tokens = token_get_all($config, TOKEN_PARSE);
        } catch (Throwable $e) {
            return ['status' => 'manual', 'content' => ''];
        }
        $found = [];
        $isplain = [];
        for ($i = 0, $total = count($tokens); $i < $total; $i++) {
            if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_VARIABLE || !in_array($tokens[$i][1], $names, true)) continue;
            $name = $tokens[$i][1];
            $next = $i + 1;
            while (is_array($tokens[$next] ?? null) && $tokens[$next][0] === T_WHITESPACE) $next++;
            if (($tokens[$next] ?? '') !== '=') continue; // read, not set
            $value = '';
            $isplain[$name] = true;
            for ($i = $next + 1; $i < $total && $tokens[$i] !== ';'; $i++) {
                $token = $tokens[$i];
                $value .= is_array($token) ? $token[1] : $token;
                if (is_array($token)
                    ? !in_array($token[0], $plain, true) && !in_array(strtolower($token[1]), ['true', 'false'], true)
                    : !in_array($token, ['(', ')', '[', ']', ','], true)) $isplain[$name] = false;
            }
            $found[$name] = trim($value);
        }
        if (strtolower($found['$opac_multi_context'] ?? 'false') === 'false') return ['status' => 'none', 'content' => ''];
        if (!isset($found['$opac_context_map']) || in_array(false, $isplain, true)) return ['status' => 'manual', 'content' => ''];

        $content = "<?php\n// Contexts of the OPAC. This file is not replaced by the updates of ABCD.\n";
        foreach ($names as $name) {
            if (isset($found[$name])) $content .= $name . ' = ' . $found[$name] . ";\n";
        }
        return ['status' => 'migrated', 'content' => $content];
    }
}

migrationLog($msgstr["mig_checking"] ?? "Checking for structural changes...");

// Copies only the files that do not exist yet at the destination (never overwrites)
$safeCopyNewFiles = function (string $src, string $dst) use (&$safeCopyNewFiles): void {
    if (!is_dir($dst)) {
        @mkdir($dst, 0755, true);
    }
    $iterator = new DirectoryIterator($src);
    foreach ($iterator as $item) {
        if ($item->isDot()) continue;
        $srcPath = $item->getPathname();
        $dstPath = $dst . '/' . $item->getFilename();

        if ($item->isDir()) {
            $safeCopyNewFiles($srcPath, $dstPath);
        } elseif (!file_exists($dstPath)) {
            @copy($srcPath, $dstPath);
        }
    }
};

// ==================================================================
// CASE 1: NEW FILES AND FOLDERS (Added to partial update queue)
// ==================================================================
// Only CODE goes in this queue: the manager deletes the destination and recopies it.
// content/ is the user's vault and is handled in CASE 1b (never deleted/overwritten).
$new_sources = [
    'www/htdocs/abcd-api',
    'www/htdocs/plugin.php'
];

foreach ($new_sources as $src) {
    if (!in_array($src, $PARTIAL_UPDATE_SOURCES)) {
        $PARTIAL_UPDATE_SOURCES[] = $src;
        migrationLog(sprintf($msgstr["mig_injecting_src"] ?? "Injecting new source into update queue: %s", $src));
    }
}

// ==================================================================
// CASE 1b: USER VAULT - content/ (created here, never overwritten)
// ==================================================================
$content_dir = $dest['htdocs'] . '/content';

foreach (['', '/uploads', '/plugins', '/lang'] as $sub) {
    $dir = $content_dir . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new Exception(sprintf($msgstr["mig_err_mkdir"] ?? "Cannot create directory: %s", $dir));
    }
}
migrationLog($msgstr["mig_content_created"] ?? "content/ structure ensured (uploads, plugins, lang).");

// If the package ships files inside content/, copy only the ones that do not exist yet
$content_src = $source_root . '/www/htdocs/content';
if (is_dir($content_src)) {
    $safeCopyNewFiles($content_src, $content_dir);
}

// ==================================================================
// CASE 1c: CONTEXTS OF THE OPAC - from central/config_opac.php to content/opac/
// ==================================================================
// central/ is still the old one here; it is replaced later
$old_opac_config = $dest['htdocs'] . '/central/config_opac.php';
$opac_local_config = $content_dir . '/opac/config_opac_local.php';

if (is_file($old_opac_config) && !file_exists($opac_local_config)) {
    $opac_contexts = abcd_migrate_opac_contexts((string) file_get_contents($old_opac_config));
    if ($opac_contexts['status'] === 'migrated') {
        if (!is_dir(dirname($opac_local_config))) @mkdir(dirname($opac_local_config), 0755, true);
        if (@file_put_contents($opac_local_config, $opac_contexts['content'], LOCK_EX) === strlen($opac_contexts['content'])) {
            migrationLog($msgstr["mig_opac_contexts"] ?? "The contexts of the OPAC (?ctx=) are now in content/opac/config_opac_local.php.");
        } else {
            @unlink($opac_local_config);
            error_clear_last();
            $opac_contexts['status'] = 'manual';
        }
    }
    if ($opac_contexts['status'] === 'manual') {
        // The old file is about to be replaced: keep a copy for the administrator
        if (isset($backup_dir) && is_dir($backup_dir)) @copy($old_opac_config, rtrim($backup_dir, '/\\') . '/config_opac.php.bak');
        $msg_manual = $msgstr["mig_opac_contexts_manual"] ?? "The contexts of the OPAC (?ctx=) were NOT copied. Write them in content/opac/config_opac_local.php. The old file is in upgrade/backup/config_opac.php.bak.";
        if (isset($logs) && is_array($logs) && function_exists('writeLog')) {
            $logs[] = writeLog($msg_manual, "warning");
        } else {
            migrationLog($msg_manual, "warning");
        }
    }
}

// ==================================================================
// CASE 2: DELETING OBSOLETE FILES AND FOLDERS
// ==================================================================
$files_to_delete = [
    $dest['htdocs'] . '/info.php'
];

foreach ($files_to_delete as $file) {
    if (file_exists($file)) {
        @unlink($file);
        migrationLog(sprintf($msgstr["mig_deleted_file"] ?? "Deleted obsolete file: %s", basename($file)));
    }
}

$folders_to_delete = [
    $dest['htdocs'] . '/odds'
];

foreach ($folders_to_delete as $folder) {
    if (is_dir($folder)) {
        recursiveDelete($folder);
        migrationLog(sprintf($msgstr["mig_deleted_dir"] ?? "Deleted obsolete directory tree: %s", basename($folder)));
    }
}

// ==================================================================
// CASE 3: SMART INJECTION OF NEW BASES (Spectrum only)
// ==================================================================
migrationLog($msgstr["mig_checking_bases"] ?? "Checking for missing files in bases directory...");

$bases_src_dir = $source_root . '/www/bases-examples_' . $os_in_gitname;
$bases_dst_dir = rtrim($dest['bases'], '/\\');

// Inject 'spectrum' database
$spectrum_src = $bases_src_dir . '/spectrum';
$spectrum_dst = $bases_dst_dir . '/spectrum';
if (is_dir($spectrum_src)) {
    $safeCopyNewFiles($spectrum_src, $spectrum_dst);
    migrationLog($msgstr["mig_spectrum_copied"] ?? "Spectrum database structure injected safely.");
}

// Inject spectrum.par (unless the installation already has it in bases/par/ or in bases/spectrum/)
$par_src = $bases_src_dir . '/par/spectrum.par';
$par_dst = $bases_dst_dir . '/par/spectrum.par';
$par_own = $bases_dst_dir . '/spectrum/spectrum.par';
if (file_exists($par_src) && !file_exists($par_dst) && !file_exists($par_own)) {
    if (!is_dir(dirname($par_dst))) @mkdir(dirname($par_dst), 0755, true);
    @copy($par_src, $par_dst);
}

// Update bases.dat safely
$bases_dat_path = $bases_dst_dir . '/bases.dat';
if (file_exists($bases_dat_path)) {
    $bases_content = file($bases_dat_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $has_spectrum = false;
    $insert_index = -1;

    foreach ($bases_content as $index => $line) {
        $parts = explode('|', trim($line));
        $base_name = strtolower(trim($parts[0]));
        if ($base_name === 'spectrum') {
            $has_spectrum = true;
            break;
        }
        // Identify where system modules start to inject Spectrum right above them
        if (in_array($base_name, ['acces', 'users', 'logtrans', 'providers'])) {
            if ($insert_index === -1) {
                $insert_index = $index;
            }
        }
    }

    if (!$has_spectrum) {
        $new_line = "spectrum|SPECTRUM - Museum Management Standard";
        if ($insert_index !== -1) {
            array_splice($bases_content, $insert_index, 0, $new_line);
        } else {
            $bases_content[] = $new_line;
        }
        @file_put_contents($bases_dat_path, implode(PHP_EOL, $bases_content) . PHP_EOL);
        migrationLog($msgstr["mig_bases_dat_updated"] ?? "Updated bases.dat with spectrum entry.");
    }
}

// ==================================================================
// CASE 3b: COLUMNS OF THE CIRCULATION LISTS (4.2)
// ==================================================================
// Only where the database has the language and not the file yet: the columns of
// the library are never overwritten. Without the file the lists use the same columns.
$circ_list_copied = 0;
$circ_list_failed = [];
foreach (['trans', 'suspml', 'reserve', 'users'] as $circ_base) {
    foreach ((array) glob($bases_src_dir . '/' . $circ_base . '/pfts/*/circ_list.tab') as $circ_src) {
        $circ_dir = $bases_dst_dir . '/' . $circ_base . '/pfts/' . basename(dirname($circ_src));
        if (!is_dir($circ_dir) || file_exists($circ_dir . '/circ_list.tab')) continue;
        if (@copy($circ_src, $circ_dir . '/circ_list.tab')) {
            $circ_list_copied++;
        } else {
            error_clear_last();
            $circ_list_failed[] = $circ_dir;
        }
    }
}
if ($circ_list_copied > 0) {
    migrationLog($msgstr["mig_circ_list_copied"] ?? "Columns of the circulation lists (circ_list.tab) added to the databases.");
}
if (count($circ_list_failed) > 0) {
    migrationLog(($msgstr["mig_circ_list_failed"] ?? "circ_list.tab could not be copied. The lists use the default columns:") . " " . implode(", ", $circ_list_failed), "warning");
}

// ==================================================================
// CASE 4: SMART CONFIG.PHP UPDATE (v4.0+)
// ==================================================================
$old_config_path = $dest['htdocs'] . '/central/config.php';
$template_path   = $source_root . '/www/htdocs/central/config.php.template';

if (!file_exists($old_config_path)) {
    migrationLog($msgstr["mig_config_skip"] ?? "Skipping config.php update: Old config not found.");
} elseif (strpos(file_get_contents($old_config_path), 'ABCD_CENTRAL_PATH') !== false) {
    // Already a v4 config (4.0.x -> 4.x): the user's config.php is kept. Only the block that
    // selects the databases folder is updated, when it is still the one of 4.0/4.1.
    $v4_config = file_get_contents($old_config_path);
    $v4_result = abcd_migrate_db_path_block($v4_config);

    if ($v4_result['status'] === 'updated') {
        $bkp_folder = (isset($backup_dir) && is_dir($backup_dir)) ? rtrim($backup_dir, '/\\') : '';
        $saved_name = 'config.php.bak_' . date('Ymd_His');

        // The manager puts <backup>/config.php in place right after it replaces central/, so the
        // updated file goes there. The current config.php is not touched before that moment.
        if ($bkp_folder === ''
            || !@copy($old_config_path, $bkp_folder . '/' . $saved_name)
            || @file_put_contents($bkp_folder . '/config.php', $v4_result['content'], LOCK_EX) !== strlen($v4_result['content'])) {
            // Never leave an incomplete file to be restored
            if ($bkp_folder !== '') @copy($old_config_path, $bkp_folder . '/config.php');
            error_clear_last();
            $v4_result['status'] = 'manual';
        } else {
            migrationLog(sprintf($msgstr["mig_config_backup"] ?? "Backed up old config.php to %s", $saved_name));
            migrationLog($msgstr["mig_config_dbpath"] ?? "config.php: databases folder selection updated. Your settings were kept.");
        }
    }

    if ($v4_result['status'] === 'manual') {
        $msg_manual = $msgstr["mig_config_dbpath_manual"] ?? "config.php was NOT updated. Copy the lines that set \$db_path with abcd_db_path_select() from config.php.template to your config.php.";
        // Shown on the screen too: the administrator has to act
        if (isset($logs) && is_array($logs) && function_exists('writeLog')) {
            $logs[] = writeLog($msg_manual, "warning");
        } else {
            migrationLog($msg_manual, "warning");
        }
    } elseif ($v4_result['status'] === 'current') {
        migrationLog($msgstr["mig_config_v4"] ?? "config.php is already v4: kept as is.");
    }
} elseif (!file_exists($template_path)) {
    throw new Exception($msgstr["mig_config_err_template"] ?? "config.php.template not found in the package (www/htdocs/central/).");
} else {
    migrationLog($msgstr["mig_config_start"] ?? "Starting smart migration of config.php...");

    // Verify that the extracted package has all required v4 dependencies before merging config.php
    $pkg_htdocs = $source_root . '/www/htdocs';
    foreach (['/central/common/LanguageManager.php', '/central/common/hooks.php', '/central/common/PluginBridge.php'] as $required) {
        if (!file_exists($pkg_htdocs . $required)) {
            throw new Exception(sprintf($msgstr["mig_config_err_pkg"] ?? "Required v4 file missing in package: %s", $required));
        }
    }

    $old_content        = file_get_contents($old_config_path);
    $new_config_content = file_get_contents($template_path);

    // Settings preserved from the user's config.php. Everything else comes from the template.
    $preserve = [
        'os_block'          => '/\/\/\s*Set operation system depending variables.*?\}\s*else\s*\{.*?\}/s',
        'ABCD_scripts_path' => '/(?<![\w$])\$ABCD_scripts_path\s*=(?!=)[^;]*;/',
        'cgibin_path'       => '/(?<![\w$])\$cgibin_path\s*=(?!=)[^;]*;/',
        'xWxis'             => '/(?<![\w$])\$xWxis\s*=(?!=)[^;]*;/',
    ];

    foreach ($preserve as $name => $pattern) {
        if (!preg_match($pattern, $old_content, $matches)) {
            if ($name === 'os_block') {
                throw new Exception($msgstr["mig_config_err_match"] ?? "Could not locate the expected user settings block in the old config.php.");
            }
            migrationLog(sprintf($msgstr["mig_config_warn_setting"] ?? "Setting '\$%s' not found in the old config.php. Template default kept.", $name), "warning");
            continue;
        }
        $user_value = $matches[0];
        $merged = preg_replace_callback($pattern, function ($m) use ($user_value) {
            return $user_value;
        }, $new_config_content, 1, $replaced);

        if ($merged === null || $replaced !== 1) {
            throw new Exception(sprintf($msgstr["mig_config_err_regex_var"] ?? "Failed to inject user settings ('%s') into config.php.template.", $name));
        }
        $new_config_content = $merged;
    }

    // Never write a config.php with a syntax error
    try {
        token_get_all($new_config_content, TOKEN_PARSE);
    } catch (Throwable $e) {
        throw new Exception(sprintf($msgstr["mig_config_err_syntax"] ?? "The merged config.php has a syntax error: %s", $e->getMessage()));
    }

    // Timestamped safety backup of the previous config
    $bkp_folder  = (isset($backup_dir) && is_dir($backup_dir)) ? rtrim($backup_dir, '/\\') : dirname($old_config_path);
    $backup_name = $bkp_folder . '/config.php.bak_' . date('Ymd_His');
    @copy($old_config_path, $backup_name);
    migrationLog(sprintf($msgstr["mig_config_backup"] ?? "Backed up old config.php to %s", basename($backup_name)));

    // The merged config is applied at the END of the request (after central/ was replaced and
    // restoreConfigs() ran) and only if the update really finished (version.php is the last item copied).
    // Writing it now would leave v3 code with a v4 config (site down) if the update stops halfway.
    $final_version_src = is_file($pkg_htdocs . '/version.php') ? file_get_contents($pkg_htdocs . '/version.php') : false;
    $final_htdocs      = $dest['htdocs'];
    $msg_cfg_ok   = $msgstr["mig_config_success"] ?? "Successfully updated config.php with user settings and v4.0+ variables.";
    $msg_cfg_skip = $msgstr["mig_config_not_applied"] ?? "config.php v4 NOT applied: the update did not complete. The previous config.php was kept.";
    $msg_cfg_fail = $msgstr["mig_config_err_write"] ?? "FAILED to write the new config.php. Merge it manually from config.php.template.";

    register_shutdown_function(function () use ($old_config_path, $new_config_content, $final_version_src, $final_htdocs, $msg_cfg_ok, $msg_cfg_skip, $msg_cfg_fail) {
        $ok = ($final_version_src !== false)
            && is_file($final_htdocs . '/version.php')
            && file_get_contents($final_htdocs . '/version.php') === $final_version_src;

        foreach (['/central/common/LanguageManager.php', '/central/common/hooks.php', '/central/common/PluginBridge.php', '/plugin.php', '/abcd-api'] as $required) {
            if (!file_exists($final_htdocs . $required)) $ok = false;
        }

        if (!$ok) {
            migrationLog($msg_cfg_skip, "error");
        } elseif (file_put_contents($old_config_path, $new_config_content) === false) {
            migrationLog($msg_cfg_fail, "error");
        } else {
            migrationLog($msg_cfg_ok);
        }
    });
}

error_clear_last();
migrationLog($msgstr["mig_completed"] ?? "Migration tasks completed.");
