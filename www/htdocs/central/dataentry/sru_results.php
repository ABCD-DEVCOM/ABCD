<?php
/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   www/htdocs/central/dataentry/sru_results.php
 *  Purpose:  Results of a search by SRU (form in sru.php). Each MARC
 *            record can be copied to the database being edited: the record
 *            goes, as the same text as a Z39.50 record, to z3950_copy.php,
 *            which applies the conversion table of the database and opens
 *            the data entry form.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-04 rogercgui Created (external sources, part 2)
 * -------------------------------------------------------------------------
 */

session_start();
if (!isset($_SESSION["permiso"])) {
    header("Location: ../common/error_page.php");
    exit;
}
include("../common/get_post.php");
include("../config.php");
include("../lang/admin.php");
include("../lang/dbadmin.php");
require_once __DIR__ . "/../common/external/external.php";
require_once __DIR__ . "/inc_sru.php";

set_time_limit(60);
$h = function ($text) use ($charset) {
    return htmlspecialchars((string) $text, ENT_QUOTES, $charset);
};
$page_utf8 = strtoupper((string) $charset) === "UTF-8";

$base = sru_request_base();
$source_id = (string) ($arrHttp["source"] ?? "");
$source = $source_id !== "" ? abcd_ext_source($source_id, "catalog") : null;
$target_charset = sru_base_charset($base);
$opcion = (string) ($arrHttp["Opcion"] ?? "");
$max = (int) ($arrHttp["max"] ?? 10) === 20 ? 20 : 10;
$start = max(1, (int) ($arrHttp["start"] ?? 1));
$cnvtab = basename((string) ($arrHttp["cnvtab"] ?? ""));
$igntab = basename((string) ($arrHttp["igntab"] ?? ""));
$labels = sru_index_labels();

// Search terms: the form was sent in the charset of the page
$criteria = [];
$asked = [];
for ($i = 1; $i <= 2; $i++) {
    $term = trim((string) ($arrHttp["term$i"] ?? ""));
    $index = (string) ($arrHttp["index$i"] ?? "any");
    if ($term === "" || !isset($labels[$index])) continue;
    $asked[] = $labels[$index] . ": " . $term;
    if (!mb_check_encoding($term, "UTF-8")) $term = mb_convert_encoding($term, "UTF-8", "ISO-8859-1");
    $criteria[] = [$index, $term];
}

$error = "";
$found = null;
if ($base === "") {
    $error = $msgstr["sru_no_base"];
} elseif ($source === null) {
    $error = $msgstr["sru_no_source"];
} elseif (!$criteria) {
    $error = $msgstr["z3950_srch_empty1"];
} else {
    $found = abcd_ext_search($source, $criteria, ["start" => $start, "max" => $max, "format" => "marc", "keep_marc" => true]);
    if (!$found["ok"]) $error = $msgstr["sru_error"] . " " . sru_text($found["error"]);
}

/**
 * Import text of a record in the charset of the page, limited to what the
 * target database can keep.
 */
$import_text = function (array $marc) use ($target_charset, $page_utf8) {
    $text = abcd_ext_marc_to_abcd($marc, $target_charset);
    if ($target_charset !== "UTF-8") {
        // Latin-1 text; shown in a UTF-8 page as UTF-8
        return $page_utf8 ? mb_convert_encoding($text, "UTF-8", "ISO-8859-1") : $text;
    }
    return $page_utf8 ? $text : abcd_ext_to_latin1($text);
};

/** Link to another page of results. */
$page_link = function (int $from) use ($arrHttp) {
    $params = [];
    foreach (["base", "cipar", "Opcion", "Mfn", "test", "source", "cnvtab", "igntab", "max", "term1", "index1", "term2", "index2"] as $name) {
        if (isset($arrHttp[$name])) $params[$name] = $arrHttp[$name];
    }
    $params["start"] = $from;
    return "sru_results.php?" . http_build_query($params);
};
?>
<!DOCTYPE html>
<html lang="<?php echo $h($_SESSION["lang"] ?? "en"); ?>">
<head>
    <meta charset="<?php echo $h($charset); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SRU</title>
    <link rel="stylesheet" href="/assets/css/template.css" type="text/css">
    <link rel="stylesheet" href="/assets/css/all.min.css">
    <style>
        body { padding: 1rem; }
        .sru-summary { margin: 0 0 1rem; line-height: 1.6; }
        .sru-summary dt { float: left; clear: left; width: 8rem; font-weight: 600; }
        .sru-summary dd { margin-left: 8.5rem; word-break: break-all; }
        .sru-error { padding: .75rem 1rem; border-left: 4px solid #dc2626; background: #fef2f2; }
        .sru-warn { padding: .5rem 1rem; border-left: 4px solid #d97706; background: #fffbeb; }
        .sru-record { border: 1px solid #d1d5db; border-radius: .5rem; padding: .75rem 1rem; margin: 0 0 .75rem; background: #fff; }
        .sru-record h3 { margin: 0 0 .25rem; font-size: 1.05rem; }
        .sru-record .meta { color: #444; margin: 0 0 .5rem; }
        .sru-record .sru-actions { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; }
        .sru-record pre { white-space: pre-wrap; word-break: break-word; font-size: .85rem; background: #f9fafb; padding: .5rem; margin: .5rem 0 0; max-height: 24rem; overflow: auto; }
        .sru-record.copied { border-color: #16a34a; }
        .sru-pages { display: flex; gap: .5rem; flex-wrap: wrap; margin: 1rem 0; }
        .sru-pages a, .sru-pages strong { padding: .2rem .6rem; border: 1px solid #9ca3af; border-radius: .3rem; text-decoration: none; }
        .sru-pages strong { background: #e5e7eb; }
    </style>
</head>
<body>
<?php if ($source !== null) { ?>
    <dl class="sru-summary">
        <dt><?php echo $msgstr["sru_source"]; ?></dt><dd><?php echo $h(sru_text($source["name"])); ?></dd>
        <dt><?php echo $msgstr["z3950_search"]; ?></dt><dd><?php echo $h(implode(" AND ", $asked)); ?></dd>
        <?php if ($found !== null) { ?>
            <dt>CQL</dt><dd><code><?php echo $h(sru_text($found["query"])); ?></code></dd>
        <?php } ?>
        <?php if ($found !== null && $found["ok"]) { ?>
            <dt><?php echo $msgstr["registros"]; ?></dt><dd><strong><?php echo (int) $found["total"]; ?></strong> (<?php echo $h($found["time"]); ?> s)</dd>
        <?php } ?>
    </dl>
    <?php if ($source["marc_format"] === "UNIMARC") { ?>
        <p class="sru-warn"><?php echo $msgstr["sru_unimarc"]; ?></p>
    <?php } ?>
<?php } ?>

<?php if ($error !== "") { ?>
    <p class="sru-error"><?php echo $h($error); ?></p>
<?php } elseif ($found["total"] === 0) { ?>
    <p><?php echo $msgstr["sru_none"]; ?></p>
<?php } else {
    foreach ($found["records"] as $n => $record) {
        $text = isset($record["marc"]) ? $import_text($record["marc"]) : "";
        $meta = array_filter([
            $record["authors"] ? sru_text(implode("; ", array_slice($record["authors"], 0, 3))) : "",
            sru_text($record["publisher"]),
            $record["year"],
            $record["isbn"] ? "ISBN " . implode(", ", $record["isbn"]) : "",
            $record["issn"] ? "ISSN " . implode(", ", $record["issn"]) : "",
        ]);
        ?>
        <article class="sru-record" id="rec-<?php echo $n; ?>">
            <h3><?php echo (int) $record["position"]; ?>. <?php echo $h(sru_text($record["title"] !== "" ? $record["title"] : "[" . $record["id"] . "]")); ?></h3>
            <?php if ($meta) { ?><p class="meta"><?php echo implode(" &middot; ", array_map($h, $meta)); ?></p><?php } ?>
            <div class="sru-actions">
                <?php if ($text !== "") { ?>
                    <button type="button" class="bt bt-green" onclick="sruCopy(<?php echo $n; ?>)"><i class="fas fa-file-import"></i> <?php echo $msgstr["z3950_copytodb"]; ?></button>
                    <button type="button" class="bt bt-gray" onclick="sruToggle(<?php echo $n; ?>)" aria-expanded="false" aria-controls="marc-<?php echo $n; ?>"><i class="fas fa-code"></i> <?php echo $msgstr["sru_show_marc"]; ?></button>
                <?php } ?>
                <?php if ($record["link"] !== "") { ?>
                    <a href="<?php echo $h($record["link"]); ?>" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt"></i> <?php echo $msgstr["sru_open_link"]; ?></a>
                <?php } ?>
            </div>
            <?php if ($text !== "") { ?>
                <textarea id="text-<?php echo $n; ?>" hidden><?php echo $h($text); ?></textarea>
                <pre id="marc-<?php echo $n; ?>" hidden><?php echo $h($text); ?></pre>
            <?php } ?>
        </article>
    <?php }

    // Pages of results
    if ($found["total"] > $max) {
        $last = min($found["total"], 10000);
        echo '<nav class="sru-pages" aria-label="' . $h($msgstr["registros"]) . '">';
        for ($from = 1, $shown = 0; $from <= $last && $shown < 30; $from += $max, $shown++) {
            $to = min($from + $max - 1, $found["total"]);
            if ($from === $start) echo "<strong aria-current=\"page\">$from-$to</strong>";
            else echo '<a href="' . $h($page_link($from)) . "\">$from-$to</a>";
        }
        echo '</nav>';
    }
} ?>

<script>
    function sruToggle(n) {
        var pre = document.getElementById('marc-' + n);
        pre.hidden = !pre.hidden;
        document.querySelector('#rec-' + n + ' [aria-controls]').setAttribute('aria-expanded', pre.hidden ? 'false' : 'true');
    }
    function sruCopy(n) {
        var text = document.getElementById('text-' + n).value;
        if (text.trim() === '') {
            alert(<?php echo sru_js($msgstr["z3950_empty"]); ?>);
            return;
        }
        var opcion = <?php echo json_encode($opcion); ?>;
        // The database receives the text in its own charset
        var value = <?php echo json_encode($target_charset); ?> === 'UTF-8' ? encodeURIComponent(text) : escape(text).replace(/\+/g, '%2B');
        var url = 'z3950_copy.php?base=' + encodeURIComponent(<?php echo json_encode($base); ?>)
            + '&cipar=' + encodeURIComponent(<?php echo json_encode((string) ($arrHttp["cipar"] ?? "")); ?>)
            + '&ValorCapturado=' + value
            <?php if ($cnvtab !== "") { ?>+ '&cnvtab=' + encodeURIComponent(<?php echo json_encode($cnvtab); ?>)<?php } ?>
            <?php if ($igntab !== "") { ?>+ '&igntab=' + encodeURIComponent(<?php echo json_encode($igntab); ?>)<?php } ?>;
        if (opcion === 'edit') {
            url += '&Mfn=' + <?php echo json_encode((string) (int) ($arrHttp["Mfn"] ?? 0)); ?>;
        } else if (opcion === 'new') {
            url += '&Mfn=New';
        } else {
            alert(<?php echo sru_js($msgstr["z3950_test"]); ?> + opcion);
            return;
        }
        if (!window.opener || window.opener.closed) {
            alert(<?php echo sru_js($msgstr["sru_no_opener"]); ?>);
            return;
        }
        window.opener.top.main.location = url;
        window.opener.top.main.focus();
        document.getElementById('rec-' + n).classList.add('copied');
    }
</script>
</body>
</html>
