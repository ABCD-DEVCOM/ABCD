<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/layout/html_head.php
 *  Purpose:  <html> and <head> of the OPAC pages, up to the opening <body>.
 *            Included by head.php and head-my.php after the engine has
 *            loaded the configuration and sent the HTTP headers.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Moved from head.php (OPAC themes, part 2: page layout)
 *  2026-12-01 rogercgui records.css of the database themes (OPAC themes, part 7b)
 *  2026-12-17 rogercgui Robots meta tag of the page and canonical link (functions/robots.php)
 * -------------------------------------------------------------------------
 */
?>
<!doctype html>
<html lang="<?php echo $lang; ?>" class="<?php echo isset($_COOKIE['dark_mode']) && $_COOKIE['dark_mode'] === 'true' ? 'dark-mode' : ''; ?>">

<head>
    <title><?php echo htmlspecialchars($TituloPagina, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($Site_Description, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($Site_Keywords, ENT_QUOTES, 'UTF-8'); ?>">
    <meta charset="<?php echo $meta_encoding; ?>">
    <meta name="author" content="<?php echo htmlspecialchars($TituloEncabezado, ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="language" content="<?php echo $lang; ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    // noindex on results, facets and browsing; index on the home pages and permalinks
    $robots_meta = function_exists('opac_robots_meta') ? opac_robots_meta() : 'noindex, follow';
    $canonical_url = function_exists('opac_canonical_url') ? opac_canonical_url() : '';
    ?>
    <meta name="robots" content="<?php echo htmlspecialchars($robots_meta, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($canonical_url !== '') : ?>
        <link rel="canonical" href="<?php echo htmlspecialchars($canonical_url, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>

    <?php foreach (["og", "twitter", "linkedin"] as $prefix) : ?>
        <meta property="<?php echo $prefix; ?>:title" content="<?php echo htmlspecialchars($TituloPagina, ENT_QUOTES, 'UTF-8'); ?>">
        <meta property="<?php echo $prefix; ?>:description" content="<?php echo htmlspecialchars($Site_Description, ENT_QUOTES, 'UTF-8'); ?>">
        <meta property="<?php echo $prefix; ?>:image" content="<?php echo htmlspecialchars($link_logo, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endforeach; ?>

    <?php if (!empty($shortIcon)) : ?>
        <link rel="icon" href="<?php echo htmlspecialchars(opac_image_url($shortIcon), ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>



    <link rel="stylesheet" href="<?php echo $OpacHttp; ?>assets/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $OpacHttp; ?>assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?php echo $OpacHttp; ?>assets/css/styles.css?<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo $OpacHttp; ?>assets/css/jquery-ui.css?<?php echo time(); ?>">
    <?php
    // Theme stylesheet (templates/<theme>/assets/css/theme.css), loaded after the base CSS.
    // The default theme has none, so nothing changes for it.
    $theme_css = theme_asset_url('assets/css/theme.css');
    if ($theme_css !== '') : ?>
        <link rel="stylesheet" href="<?php echo htmlspecialchars($theme_css, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php
    // Records of databases with a theme of their own (assets/css/records.css of those themes).
    foreach (opac_record_theme_stylesheets() as $records_css) : ?>
        <link rel="stylesheet" href="<?php echo htmlspecialchars($records_css, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endforeach; ?>


    <?php foreach (["highlight.js", "lr_trim.js", "selectbox.js", "jquery-3.6.4.min.js", "get_cookies.js", "canvas.js", "autocompletar.js", "script_b.js"] as $script) : ?>
        <script src="<?php echo $OpacHttp; ?>assets/js/<?php echo $script; ?>?<?php echo time(); ?>"></script>
    <?php endforeach; ?>

    <script>
        var OpacHttpPath = "<?php echo $link_logo; ?>/";
        const OpacLang = '<?php echo isset($lang) ? $lang : "pt"; ?>';
        // OPAC base URL from OpacHttp (opac.def): "/opac/", or "/" when the OPAC is the domain root
        const OpacBaseUrl = <?php echo json_encode((string) ($OpacHttp ?? ''), JSON_UNESCAPED_SLASHES); ?>;
        const Msgstr = '<?php echo json_encode($msgstr); ?>';
        const OpacContext = '<?php echo isset($actual_context) ? $actual_context : ""; ?>';
    </script>

    <?php
    // Cloudflare Turnstile script, when CAPTCHA is enabled in opac.def
    if (opac_turnstile_enabled()) {
        echo '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>' . PHP_EOL;
    }
    ?>


    <?php echo $googleAnalyticsCode; ?>
    <?php echo $CustomStyle; ?>

    <?php
    // Add hook for additional head content if the function exists
    if (function_exists('abcd_run_hook')) {
        echo abcd_run_hook('opac_head_end', '');
    }
    ?>
</head>

<body class="<?php echo getDarkModeClass(); ?>">
