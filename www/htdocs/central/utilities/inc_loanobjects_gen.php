<?php
/**
 * Creation of loan objects from the records of a catalogue, used by
 * addloanobject.php and addloanobjectcopies.php.
 *
 * The catalogue is read with mx (one line per record) and each loan object is
 * written with actualizar.xis, as the other pages of the Central do. A record
 * that already has a loan object is skipped, so a page can be sent twice.
 */
include_once(__DIR__ . "/../common/inc_par_path.php");

/** Text of the language tables, or the English one */
function lo_msg(string $key, string $english): string
{
    global $msgstr;
    return $msgstr[$key] ?? $english;
}

function lo_h($s): string
{
    global $content_charset;
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, $content_charset ?? "UTF-8");
}

/** "v82" or "82" -> "82"; anything that is not a field number -> "" */
function lo_tag($value): string
{
    $value = ltrim(strtolower(trim((string) $value)), "v");
    return preg_match('/^[0-9]{1,4}$/', $value) ? $value : "";
}

/** "^a" or "a" -> "a"; anything that is not a subfield code -> "" */
function lo_sub($value): string
{
    $value = ltrim(strtolower(trim((string) $value)), "^");
    return preg_match('/^[a-z0-9]$/', $value) ? $value : "";
}

/** PFT of a field, with its subfield when there is one */
function lo_v(string $tag, string $sub): string
{
    return "v" . $tag . ($sub === "" ? "" : "^" . $sub);
}

/**
 * Runs mx on a database with a format and returns the lines, or null when mx
 * fails. The format goes in a file, so that nothing of it passes by the shell.
 */
function lo_mx(string $base, string $pft, int $from = 0, int $to = 0): ?array
{
    global $mx_path, $db_path;
    $file = tempnam($db_path . "wrk", "lo");
    if ($file === false) return null;
    file_put_contents($file, $pft);
    $cmd = escapeshellarg($mx_path) . " " . escapeshellarg($db_path . $base . "/data/" . $base);
    if ($from > 0) $cmd .= " from=" . $from;
    if ($to > 0) $cmd .= " to=" . $to;
    $cmd .= " " . escapeshellarg("pft=@" . $file) . " now";
    $out = array();
    exec($cmd, $out, $status);
    @unlink($file);
    return $status === 0 ? $out : null;
}

/** Last MFN of a database (0 when it is empty or cannot be read) */
function lo_max_mfn(string $base): int
{
    global $mx_path, $db_path;
    $cmd = escapeshellarg($mx_path) . " " . escapeshellarg($db_path . $base . "/data/" . $base) . " +control count=0 now";
    $out = array();
    exec($cmd, $out);
    // The control record: nxtmfn is the first column of the last line
    foreach (array_reverse($out) as $line) {
        $parts = preg_split('/\s+/', trim($line));
        if (count($parts) > 1 && ctype_digit($parts[0])) return max(0, (int) $parts[0] - 1);
    }
    return 0;
}

/** Control numbers of the catalogue that already have a loan object */
function lo_existing(string $base): ?array
{
    $lines = lo_mx("loanobjects", "v10,'~|~',v1/");
    if ($lines === null) return null;
    $found = array();
    foreach ($lines as $line) {
        $p = explode("~|~", $line);
        if (count($p) == 2 && $p[0] === $base) $found[trim($p[1])] = true;
    }
    return $found;
}

/** A value that can be written inside a record */
function lo_clean($value): string
{
    return trim(str_replace(array("<", ">", "^", "\r", "\n"), " ", (string) $value));
}

/**
 * Writes one loan object. $copies is a list of 959 occurrences already built.
 */
function lo_create(string $base, string $cn, array $copies): bool
{
    global $arrHttp, $db_path, $Wxis, $xWxis, $wxisUrl, $actparfolder;
    $record = "<0001 0>" . lo_clean($cn) . "</0001><0010 0>" . $base . "</0010>";
    foreach ($copies as $copy) $record .= "<0959 0>" . $copy . "</0959>";
    $IsisScript = $xWxis . "actualizar.xis";
    $query = "&base=loanobjects&cipar=" . abcd_par_path("loanobjects") . "&login=" . urlencode($_SESSION["login"] ?? "") .
        "&Mfn=New&Opcion=crear&ValorCapturado=" . urlencode($record);
    $contenido = array();
    include(__DIR__ . "/../common/wxis_llamar.php");
    foreach ($contenido as $line) {
        if (substr($line, 0, 4) == "MFN:") return true;
    }
    return false;
}

/** Types of object of the loan policy: code => name */
function lo_item_types(): array
{
    global $db_path, $lang_db;
    $file = $db_path . "circulation/def/" . $_SESSION["lang"] . "/items.tab";
    if (!file_exists($file)) $file = $db_path . "circulation/def/" . $lang_db . "/items.tab";
    $types = array();
    foreach (file_exists($file) ? file($file) : array() as $line) {
        $p = explode("|", trim($line));
        if ($p[0] !== "") $types[$p[0]] = (isset($p[1]) && $p[1] !== "") ? $p[1] : $p[0];
    }
    return $types;
}

/** Result of a run: totals and the records that were left out, by reason */
function lo_report(int $records, int $copies, array $skipped): void
{
    $class = $records > 0 ? "color-green" : "color-red";
    echo "<div class='lo-result'><h3 class='" . $class . "'>" . $records . " " .
        lo_h(lo_msg("lo_records_created", "loan object records created")) . " (" . $copies . " " .
        lo_h(lo_msg("lo_copies", "copies")) . ")</h3>";
    foreach ($skipped as $reason => $mfns) {
        echo "<p><strong>" . count($mfns) . "</strong> " . lo_h($reason) . " (MFN " .
            lo_h(implode(", ", array_slice($mfns, 0, 20))) . (count($mfns) > 20 ? "..." : "") . ")</p>";
    }
    echo "</div>";
}

/** Waiting layer shown while the page works (it goes away with the answer) */
function lo_wait_layer(): string
{
    return "<div id='lo-wait' style='display:none;position:fixed;inset:0;background:rgba(255,255,255,.75);z-index:9999;align-items:center;justify-content:center'>
<img src='../dataentry/img/preloader.gif' alt='Loading...'></div>
<script>
function loWait(form) {
    document.getElementById('lo-wait').style.display = 'flex';
    var b = form.querySelector('input[type=submit]'); if (b) setTimeout(function () { b.disabled = true; }, 0);
    return true;
}
window.addEventListener('pageshow', function () { document.getElementById('lo-wait').style.display = 'none'; });
</script>";
}
