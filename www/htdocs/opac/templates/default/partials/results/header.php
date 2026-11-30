<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/partials/results/header.php
 *  Purpose:  Header of the results: number of records, searched term,
 *            records per database and the button that shows the search form.
 *
 *  Variables (opac_results_header_data()): $total, $term,
 *  $details (list of ['name' => database name, 'total' => records]).
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-30 rogercgui Moved from views/search_header.php (OPAC themes, part 3)
 * -------------------------------------------------------------------------
 */

$detalhes_html = "";
if (!empty($details)) {
    $detalhes_array = [];
    foreach ($details as $detail) {
        $detalhes_array[] = $detail['name'] . ": <strong>" . $detail['total'] . "</strong>";
    }
    $detalhes_html = '<p class="text-muted mb-0 mt-1" style="font-size: 0.9em;">'
        . ($msgstr["front_detalhes"] ?? "Detalhes") . ": " . implode(' | ', $detalhes_array)
        . '</p>';
}

// Term protected for the HTML data attribute
$termo_escapado = htmlspecialchars($term, ENT_QUOTES, 'UTF-8');
?>

    <div class="alert alert-light shadow-sm mb-4 py-3" role="alert" style="border-left: 5px solid #007bff;">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            
            <div class="col-12 col-md-8">
                <h5 class="alert-heading mb-1 text-primary">
                    <i class="fas fa-search"></i> <?php echo $total . " " . ($msgstr["front_registros_encontrados"] ?? "registros encontrados"); ?>

                </h5>
                
                <p class="text-muted mb-1" style="font-size: 0.9em;">
                    <?php echo $msgstr["front_termo_pesquisado"] ?? "Termo pesquisado"; ?>: 
                    <code class="text-dark bg-light px-2 py-1 border rounded" style="cursor: copy; text-transform: uppercase; transition: all 0.2s ease;" data-termo="<?php echo $termo_escapado; ?>" onclick="copiarTermoExperto(this)" title="Clique para copiar a expressão">
                        <?php echo $term; ?> <i class="far fa-copy text-secondary ms-1"></i>
                    </code>
                </p>
                
                <?php echo $detalhes_html; ?>

            </div>

            <div class="col-12 col-md-4 text-md-end mt-3 mt-md-0 d-flex flex-column flex-md-row justify-content-md-end gap-2">
            <button class="btn btn-primary btn-sm" type="button" onclick="toggleSearchPanels()">
                <i class="fas fa-sliders-h"></i> <?php echo $msgstr["front_nova_pesquisa"] ?? "Detalhes da pesquisa"; ?>

            </button>
                <!--<a href="<?php echo MontarUrlOpac("index.php"); ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> <?php echo $msgstr["front_nova_pesquisa"] ?? "Nova Pesquisa"; ?>

                </a>-->
            </div>

        </div>
    </div>
    
    <script>
    function copiarTermoExperto(el) {
        var termo = el.getAttribute("data-termo");
        navigator.clipboard.writeText(termo).then(function() {
            var icone = el.querySelector("i");
            if (icone) {
                // Feedback visual de sucesso
                icone.classList.remove("fa-copy", "far", "text-secondary");
                icone.classList.add("fa-check", "fas", "text-success");
                el.classList.replace("bg-light", "bg-white");
                
                // Restaura o ícone original após 2 segundos
                setTimeout(function() {
                    icone.classList.remove("fa-check", "fas", "text-success");
                    icone.classList.add("fa-copy", "far", "text-secondary");
                    el.classList.replace("bg-white", "bg-light");
                }, 2000);
            }
        }).catch(function(err) {
            console.error("Erro ao copiar expressão: ", err);
        });
    }
    </script>
    