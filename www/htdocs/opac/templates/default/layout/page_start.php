<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/layout/page_start.php
 *  Purpose:  Opening of the page body: top bar, main containers, sidebar
 *            (facets) and the search box. The page content follows, and
 *            views/footer.php closes the containers.
 *
 *  Variables from head.php: $is_search_page, $show_sidebar, $sidebar,
 *  $container, $search_form_file.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Moved from head.php (OPAC themes, part 2: page layout)
 *  2026-12-03 rogercgui Bar of the theme preview (administrators)
 * -------------------------------------------------------------------------
 */
?>
    <?php
    $theme_preview = opac_theme_preview_data();
    if ($theme_preview !== null) {
        render_template('partials/theme_preview.php', $theme_preview);
    }
    ?>
    <?php include get_template_file("views/topbar.php"); ?>

    <div class="container<?php echo $container; ?>">

        <main>
            <div class="container-fluid"> <?php
                                            // =========================================================================
                                            // LAYOUT 1: FULL-WIDTH SEARCH (Layout 'SL' or 'N' / Home)
                                            // Occupies 100% of the width, staying above the sidebar
                                            // =========================================================================
                                            if ($sidebar === 'SL' || !$show_sidebar): ?>
                    <div class="row">
                        <div class="col-12 px-4 mt-4">
                            <?php if ($is_search_page): ?><div class="collapse" id="collapseSearchForm"><?php endif; ?>

                                <?php include get_template_file("partials/search_box.php"); ?>

                                <?php if ($is_search_page): ?>
                                </div><?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row">

                    <?php if ($show_sidebar) : ?>
                        <div class="col-12 d-md-none mb-3">
                            <button class="btn btn-primary w-100" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar" aria-expanded="false" aria-controls="sidebar">
                                <i class="fas fa-filter"></i> <?php echo $msgstr['sidebar_toggle'] ?? 'Filtros / Menu'; ?>
                            </button>
                        </div>

                        <?php include get_template_file("views/sidebar.php"); ?>

                        <div id="page" class="col-12 col-md-9 p-0">
                        <?php else : ?>
                            <div id="page" class="col-12">
                            <?php endif; ?>

                            <div class="pt-0" id="content">

                                <?php
                                // =========================================================================
                                // LAYOUT 2: CONTAINED SEARCH (Layout 'Y')
                                // Occupies only the space of the main column, following the loop
                                // =========================================================================
                                if ($sidebar === 'Y' && $show_sidebar): ?>
                                    <?php if ($is_search_page): ?><div class="collapse" id="collapseSearchForm"><?php endif; ?>

                                        <?php include get_template_file("partials/search_box.php"); ?>

                                        <?php if ($is_search_page): ?>
                                        </div><?php endif; ?>
                                <?php endif; ?>
