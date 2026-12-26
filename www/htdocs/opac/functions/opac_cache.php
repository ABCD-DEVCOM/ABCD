<?php
/**
 * Cache of the ABCD OPAC
 *
 * Files in opac/cache/ for answers that are asked often: record details
 * (JSON), results of a search, facets, counts of external sources and
 * the records sections of the home pages. Each file lives CACHE_TTL
 * seconds (or less, see opac_cache_set()).
 *
 * Use:
 * - opac_cache_get($key): data of the key, or false when missing/expired.
 * - opac_cache_set($key, $data, $ttl = null): writes the data.
 *
 * The folder cleans itself: at most once every CACHE_GC_INTERVAL seconds,
 * a write removes the expired files and, when the folder is larger than
 * CACHE_MAX_MB of opac.def (default 256 MB), the oldest files until it is
 * at 80% of that size. Crawlers that walk all the records of a database
 * used to fill the disk with files that were never read again.
 *
 * @author Roger C. Guilherme
 * @version 1.1
 *
 * Changelog:
 * 2026-12-18 rogercgui Automatic cleaning and size limit (CACHE_MAX_MB),
 *                      writes through a temporary file, statistics and
 *                      clearing for the OPAC settings; comments in English
 * 2026-12-25 rogercgui The databases folder is part of the key: two folders may have a
 *                      database with the same name
 */

define('CACHE_DIR', dirname(dirname(__FILE__)) . '/cache/');
define('CACHE_TTL', 3600); // seconds (1 hour)
define('CACHE_GC_INTERVAL', 900); // seconds between two cleanings
define('CACHE_MAX_MB_DEFAULT', 256);

/**
 * File of a key, without extension. Each databases folder has its own items.
 */
function opac_cache_name($key): string
{
    return CACHE_DIR . md5(($GLOBALS['db_path'] ?? '') . '|' . $key);
}

/**
 * Reads an item of the cache.
 *
 * @param string $key Unique key of the item (e.g. "record_details_marc_123_pt")
 * @return string|false The cached data (JSON/HTML), or false when missing or expired.
 */
function opac_cache_get($key)
{
    $cache_file = opac_cache_name($key) . '.cache';

    $file_time = is_file($cache_file) ? @filemtime($cache_file) : false;
    if ($file_time === false) {
        return false; // Cache "Miss"
    }
    if ((time() - $file_time) < CACHE_TTL) {
        return @file_get_contents($cache_file);
    }
    // Expired: another request may be removing it at the same time
    @unlink($cache_file);
    return false;
}

/**
 * Writes an item to the cache.
 *
 * @param string   $key  The same key used to read it
 * @param string   $data The data (JSON/HTML) to keep.
 * @param int|null $ttl  Lifetime in seconds (default CACHE_TTL). The file time is
 *                       set so that opac_cache_get() expires it after $ttl seconds.
 */
function opac_cache_set($key, $data, $ttl = null)
{
    if (!is_dir(CACHE_DIR) || !is_writable(CACHE_DIR)) {
        return;
    }
    $cache_file = opac_cache_name($key) . '.cache';

    // Written to a temporary file and renamed: a request that reads at the
    // same time never gets half a file
    $tmp = opac_cache_name($key) . '.' . getmypid() . '.tmp';
    if (@file_put_contents($tmp, $data) === false || !@rename($tmp, $cache_file)) {
        @unlink($tmp);
        return;
    }
    if ($ttl !== null && (int) $ttl > 0 && (int) $ttl < CACHE_TTL) {
        // opac_cache_get() expires a file CACHE_TTL seconds after its mtime;
        // moving the mtime back makes it expire after $ttl seconds instead.
        @touch($cache_file, time() - (CACHE_TTL - (int) $ttl));
    }
    opac_cache_maybe_gc();
}

/** Size limit of the folder in bytes (CACHE_MAX_MB of opac.def, 0 = no limit) */
function opac_cache_max_bytes(): int
{
    $value = $GLOBALS['opac_gdef']['CACHE_MAX_MB'] ?? '';
    $mb = trim((string) $value) === '' ? CACHE_MAX_MB_DEFAULT : (int) $value;
    return max(0, $mb) * 1024 * 1024;
}

/**
 * Cleans the folder when the last cleaning is older than CACHE_GC_INTERVAL.
 * Only one request cleans at a time (lock on cache/.gc); the others go on.
 */
function opac_cache_maybe_gc(): void
{
    $marker = CACHE_DIR . '.gc';
    $last = is_file($marker) ? @filemtime($marker) : false;
    if ($last !== false && time() - $last < CACHE_GC_INTERVAL) {
        return;
    }
    $fp = @fopen($marker, 'c+');
    if ($fp === false) {
        return;
    }
    if (flock($fp, LOCK_EX | LOCK_NB)) {
        // The file holds the time of the last cleaning. Checked again with
        // the lock: another request may have just cleaned.
        $done = (int) stream_get_contents($fp);
        if (time() - $done >= CACHE_GC_INTERVAL) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string) time());
            fflush($fp);
            opac_cache_gc();
        }
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

/** Names of the files of the cache folder that end with one of $endings */
function opac_cache_files(array $endings): array
{
    $files = [];
    $dir = @opendir(CACHE_DIR);
    if ($dir === false) {
        return $files;
    }
    while (($name = readdir($dir)) !== false) {
        foreach ($endings as $ending) {
            if (str_ends_with($name, $ending)) {
                $files[] = $name;
                break;
            }
        }
    }
    closedir($dir);
    return $files;
}

/**
 * Removes the expired files, the temporary files left by a failed write
 * and, above the size limit, the oldest files.
 * @return array ['removed' => files removed, 'files' => files kept, 'bytes' => size kept]
 */
function opac_cache_gc(?int $max_bytes = null): array
{
    $max_bytes = $max_bytes ?? opac_cache_max_bytes();
    $now = time();
    $kept = [];
    $bytes = 0;
    $removed = 0;
    foreach (opac_cache_files(['.cache', '.tmp']) as $name) {
        $file = CACHE_DIR . $name;
        $mtime = @filemtime($file);
        if ($mtime === false) {
            continue;
        }
        $is_cache = str_ends_with($name, '.cache');
        // Expired files; temporary files older than a minute
        if (($is_cache && $now - $mtime >= CACHE_TTL) || (!$is_cache && $now - $mtime > 60)) {
            if (@unlink($file)) {
                $removed++;
            }
            continue;
        }
        if ($is_cache) {
            $size = (int) @filesize($file);
            $kept[] = [$mtime, $size, $file];
            $bytes += $size;
        }
    }

    if ($max_bytes > 0 && $bytes > $max_bytes) {
        // Oldest first, down to 80% of the limit
        usort($kept, static fn(array $a, array $b): int => $a[0] <=> $b[0]);
        $target = (int) ($max_bytes * 0.8);
        foreach ($kept as $i => [$mtime, $size, $file]) {
            if ($bytes <= $target) {
                break;
            }
            if (@unlink($file)) {
                $bytes -= $size;
                $removed++;
                unset($kept[$i]);
            }
        }
    }
    return ['removed' => $removed, 'files' => count($kept), 'bytes' => $bytes];
}

/**
 * Files and size of the cache, for the OPAC settings.
 * @return array ['files', 'bytes', 'expired', 'last_gc' (time, 0 = never)]
 */
function opac_cache_stats(): array
{
    $marker = CACHE_DIR . '.gc';
    $stats = ['files' => 0, 'bytes' => 0, 'expired' => 0, 'last_gc' => is_file($marker) ? (int) @file_get_contents($marker) : 0];
    $now = time();
    foreach (opac_cache_files(['.cache']) as $name) {
        $file = CACHE_DIR . $name;
        $stats['files']++;
        $stats['bytes'] += (int) @filesize($file);
        if ($now - (int) @filemtime($file) >= CACHE_TTL) {
            $stats['expired']++;
        }
    }
    return $stats;
}

/** Removes every file of the cache (and the sitemaps). Returns the number of files removed. */
function opac_cache_clear(): int
{
    $removed = 0;
    foreach (opac_cache_files(['.cache', '.tmp', '.xml']) as $name) {
        if (@unlink(CACHE_DIR . $name)) {
            $removed++;
        }
    }
    return $removed;
}
