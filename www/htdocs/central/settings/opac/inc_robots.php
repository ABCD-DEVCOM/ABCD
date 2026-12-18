<?php
/*
* @file        inc_robots.php
* @description Settings of robots.txt, robots meta tag and sitemap of the OPAC,
*              used by robots.php and by the diagnostics (inc_diagnostics.php).
*              Kept in opac.def:
*                ROBOTS_INDEX        Y | N   search engines may index the OPAC
*                SITEMAP             Y | N   opac/sitemap.php answers
*                OPAC_URL            public address of the OPAC (optional)
*                ROBOTS_TXT          recommended | allow_all | block_all
*                ROBOTS_BLOCK_AI     Y | N   block the AI crawlers
*                ROBOTS_BLOCK_SEO    Y | N   block the SEO crawlers
*                ROBOTS_CRAWL_DELAY  seconds asked to the other crawlers
*              Lines added by the institution: opac_conf/robots_extra.txt.
*              The text itself comes from opac/functions/robots.php.
* CHANGE LOG:
* 2026-12-17 rogercgui Created (protection against crawlers)
* 2026-12-17 rogercgui Crawler check of the OPAC: opac_conf/bot_guard.json
* 2026-12-18 rogercgui Limits per address and pages at the same time
* 2026-12-18 rogercgui robots.txt can be written in the opac folder (OPAC at the root of its domain)
*/

require_once dirname(__DIR__, 3) . "/opac/functions/robots.php";
require_once dirname(__DIR__, 3) . "/opac/functions/bot_guard.php";

const OPAC_CFG_ROBOTS_KEYS = ["ROBOTS_INDEX", "SITEMAP", "OPAC_URL", "ROBOTS_TXT", "ROBOTS_BLOCK_AI", "ROBOTS_BLOCK_SEO", "ROBOTS_CRAWL_DELAY"];

/**
 * Settings from the values of opac.def, with the defaults of the package
 * (the same that produced the robots.txt of the package).
 */
function opac_cfg_robots_settings(array $def): array
{
	$yes = static fn(string $key, string $default): bool => strtoupper(trim((string) ($def[$key] ?? $default))) !== "N";
	$mode = trim((string) ($def["ROBOTS_TXT"] ?? "recommended"));
	$url = trim((string) ($def["OPAC_URL"] ?? ""));
	return [
		"index"       => $yes("ROBOTS_INDEX", "Y"),
		"sitemap"     => strtoupper(trim((string) ($def["SITEMAP"] ?? "N"))) === "Y",
		"opac_url"    => opac_cfg_robots_valid_url($url) ? $url : "",
		"mode"        => in_array($mode, ["recommended", "allow_all", "block_all"], true) ? $mode : "recommended",
		"block_ai"    => $yes("ROBOTS_BLOCK_AI", "Y"),
		"block_seo"   => $yes("ROBOTS_BLOCK_SEO", "Y"),
		"crawl_delay" => max(0, min(60, (int) ($def["ROBOTS_CRAWL_DELAY"] ?? 5))),
	];
}

/** http(s) address with a host and no query */
function opac_cfg_robots_valid_url(string $url): bool
{
	return (bool) preg_match('#^https?://[^\s/?\#]+(/[^\s?\#]*)?$#i', $url);
}

/** File with the lines added by the institution */
function opac_cfg_robots_extra_file(string $db_path): string
{
	return $db_path . "opac_conf/robots_extra.txt";
}

/**
 * Path of Central in the site ("/central/"), from the address of this page.
 */
function opac_cfg_robots_central_path(): string
{
	$self = str_replace("\\", "/", (string) ($_SERVER["SCRIPT_NAME"] ?? ""));
	$pos = strpos($self, "/central/");
	return $pos === false ? "/central/" : substr($self, 0, $pos) . "/central/";
}

/**
 * Text of the robots.txt for these settings. When the OPAC must not be
 * indexed, every crawler is asked to stay out.
 */
function opac_cfg_robots_text(array $set, string $db_path, string $opac_http): string
{
	$text = opac_robots_txt([
		"mode"         => $set["index"] ? $set["mode"] : "block_all",
		"opac_path"    => $set["opac_url"] !== "" ? $set["opac_url"] : ($opac_http !== "" ? $opac_http : "/opac/"),
		"central_path" => opac_cfg_robots_central_path(),
		"block_ai"     => $set["block_ai"],
		"block_seo"    => $set["block_seo"],
		"crawl_delay"  => $set["crawl_delay"],
		"sitemap"      => ($set["index"] && $set["sitemap"]) ? opac_public_url() . "sitemap.php" : "",
	]);
	$extra_file = opac_cfg_robots_extra_file($db_path);
	$extra = is_file($extra_file) ? trim(str_replace("\r", "", (string) file_get_contents($extra_file))) : "";
	if ($extra !== "" && $set["index"]) {
		$text .= "\n# Rules of the institution\n" . $extra . "\n";
	}
	return $text;
}

/**
 * true when the public address of the OPAC is the root of a domain
 * (https://library.example.org/): the site serves only the opac folder.
 */
function opac_cfg_robots_opac_at_root(array $set): bool
{
	if ($set["opac_url"] === "") return false;
	$path = (string) parse_url($set["opac_url"], PHP_URL_PATH);
	return $path === "" || $path === "/";
}

/**
 * Folders where robots.txt can be written: the root of the site of this
 * address (DOCUMENT_ROOT), the htdocs folder of ABCD and the opac folder,
 * when they differ. Crawlers only read robots.txt at the root of the
 * domain: when the OPAC is at the root of its domain ($opac_at_root), the
 * opac folder comes first, because that is where the domain points.
 * @return array id => full path of robots.txt
 */
function opac_cfg_robots_targets(string $abcd_htdocs, bool $opac_at_root = false): array
{
	$targets = [];
	$opac = realpath($abcd_htdocs . "opac");
	$opac_file = $opac !== false && is_dir($opac) ? rtrim(str_replace("\\", "/", $opac), "/") . "/robots.txt" : "";
	if ($opac_at_root && $opac_file !== "") {
		$targets["opac"] = $opac_file;
	}
	$doc_root = realpath((string) ($_SERVER["DOCUMENT_ROOT"] ?? ""));
	if ($doc_root !== false && is_dir($doc_root)) {
		$targets["docroot"] = rtrim(str_replace("\\", "/", $doc_root), "/") . "/robots.txt";
	}
	$htdocs = realpath($abcd_htdocs);
	if ($htdocs !== false && is_dir($htdocs)) {
		$file = rtrim(str_replace("\\", "/", $htdocs), "/") . "/robots.txt";
		if (!in_array($file, $targets, true)) {
			$targets["htdocs"] = $file;
		}
	}
	if (!$opac_at_root && $opac_file !== "" && !in_array($opac_file, $targets, true)) {
		$targets["opac"] = $opac_file;
	}
	return $targets;
}

/** Same text, whatever the line endings */
function opac_cfg_robots_same(string $file, string $text): bool
{
	if (!is_file($file)) return false;
	$norm = static fn(string $s): string => trim(str_replace("\r", "", $s));
	return $norm((string) file_get_contents($file)) === $norm($text);
}

/**
 * Saves the settings of the crawler check (opac_conf/bot_guard.json) from
 * the form of robots.php. Lists come one item per line.
 * @return array ['ok' => bool, 'file' => string, 'invalid' => list of address lines ignored]
 */
function opac_cfg_bot_guard_save(string $db_path, array $post): array
{
	$lines = static function (string $name) use ($post): array {
		$text = str_replace("\r", "", (string) ($post[$name] ?? ""));
		$out = [];
		foreach (explode("\n", $text) as $line) {
			$line = trim(str_replace(["\t", "|"], [" ", ""], $line));
			if ($line !== "" && strlen($line) <= 200) $out[] = $line;
		}
		return array_values(array_unique(array_slice($out, 0, 500)));
	};
	$invalid = [];
	$networks = static function (string $name) use ($lines, &$invalid): array {
		$valid = [];
		foreach ($lines($name) as $entry) {
			[$ip, $bits] = array_pad(explode("/", $entry, 2), 2, null);
			$bin = @inet_pton(trim($ip));
			$max = $bin === false ? 0 : strlen($bin) * 8;
			if ($bin !== false && ($bits === null || (ctype_digit($bits) && (int) $bits <= $max))) {
				$valid[] = $entry;
			} else {
				$invalid[] = $entry;
			}
		}
		return $valid;
	};
	$config = [];
	foreach (opac_bot_guard_defaults() as $key => $default) {
		if (is_bool($default)) {
			$config[$key] = !empty($post["guard_" . $key]);
		} elseif (is_int($default)) {
			$value = trim((string) ($post["guard_" . $key] ?? ""));
			$config[$key] = ctype_digit($value) ? min(100000, (int) $value) : $default;
		}
	}
	$config["blocked"] = $lines("guard_blocked");
	$config["allowed"] = $lines("guard_allowed");
	$config["trusted_proxies"] = $networks("guard_trusted_proxies");
	$config["rate_exempt"] = $networks("guard_rate_exempt");

	$file = opac_bot_guard_file($db_path);
	$json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
	$ok = $json !== false && file_put_contents($file, $json . "\n") !== false;
	return ["ok" => $ok, "file" => $file, "invalid" => $invalid];
}
