<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/pagination.php
 *  Purpose:  Pagination bar of the results, with the format selector.
 *
 *  Variables (opac_pagination_data()): $total_records, $per_page,
 *  $current_page, $total_pages, $base_url, $query_string, $ctx_path,
 *  $desde (first record of the next page), $desde_atual, $select_formato.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from nav_page.php and views/nav_pages.php (OPAC themes, part 3)
 * -------------------------------------------------------------------------
 */

if ($total_records == 0) {
    echo '<div class="row my-4">
    <div class="col-12 text-center text-muted">' . $msgstr["front_page"] . ' 0 de 0</div>
</div>';
    return;
}

// Names used below
$pagina_actual = $current_page;
$total_paginas = $total_pages;
$por_pagina = $per_page;
?>
    <div class="row d-flex align-items-center justify-content-between my-4">

        <div class="col-auto">
            <nav aria-label="Navegação de páginas">
                <ul class="pagination">

                    <li class="page-item <?php echo ($pagina_actual <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $base_url . $query_string . '&desde=1&pagina=1'; ?>"> &laquo;&laquo; </a>
                    </li>

                    <li class="page-item <?php echo ($pagina_actual <= 1) ? 'disabled' : ''; ?>">
                        <?php $desde_anterior = max(1, $desde_atual - $por_pagina); ?>
                        <a class="page-link" href="<?php echo $base_url . $query_string . '&desde=' . $desde_anterior . '&pagina=' . ($pagina_actual - 1) . $ctx_path; ?>"> &laquo; </a>
                    </li>

                    <?php
                    // Lógica para mostrar um intervalo de páginas (ex: 5 páginas)
                    $inicio_loop = max(1, $pagina_actual - 2);
                    $fim_loop = min($total_paginas, $pagina_actual + 2);

                    if ($inicio_loop > 1) {
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }

                    for ($i = $inicio_loop; $i <= $fim_loop; $i++):
                        $desde_pagina = (($i - 1) * $por_pagina) + 1;
                    ?>
                        <li class="page-item <?php echo ($i == $pagina_actual) ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo $base_url . $query_string . '&desde=' . $desde_pagina . '&pagina=' . $i . $ctx_path; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php
                    if ($fim_loop < $total_paginas) {
                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                    }
                    ?>

                    <li class="page-item <?php echo ($pagina_actual >= $total_paginas) ? 'disabled' : ''; ?>">
                        <?php // O $desde para a próxima página já é o valor que foi passado para a função 
                        ?>
                        <a class="page-link" href="<?php echo $base_url . $query_string . '&desde=' . $desde . '&pagina=' . ($pagina_actual + 1) . $ctx_path; ?>"> &raquo; </a>
                    </li>

                    <li class="page-item <?php echo ($pagina_actual >= $total_paginas) ? 'disabled' : ''; ?>">
                        <?php $desde_ultima = (($total_paginas - 1) * $por_pagina) + 1; ?>
                        <a class="page-link" href="<?php echo $base_url . $query_string . '&desde=' . $desde_ultima . '&pagina=' . $total_paginas . $ctx_path; ?>"> &raquo;&raquo; </a>
                    </li>
                </ul>
            </nav>
        </div>

        <div class="col-auto text-center">
            <span class="text-muted">
                <?php echo $msgstr["front_pagina"]; ?> <?php echo $pagina_actual; ?> <?php echo $msgstr["de"]; ?> <?php echo $total_paginas; ?>
            </span>
        </div>
        <?php
        // Só exibe este bloco se o $select_formato foi passado
        if (!empty($select_formato)) :
        ?>
            <div class="col-auto">
                <?php echo $select_formato; ?>
            </div>
        <?php endif; ?>

    </div>
    </div>