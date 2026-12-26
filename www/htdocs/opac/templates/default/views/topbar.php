<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   topbar.php
 *  Purpose:  Displays the top navigation bar in the OPAC
 *  Author:   Roger C. Guilherme
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2025-10-22 rogercgui Created
 *  2026-09-29 rogercgui Added a hook for additional topbar menu items if the function exists.
 *  2026-11-29 rogercgui Menu, Home link and login data come from the engine (functions/layout.php).
 *  2026-12-02 rogercgui Theme selector (THEME_SWITCH in opac.def).
 *  2026-12-25 rogercgui Address of the logo by opac_image_url().
 * -------------------------------------------------------------------------
 */



// The restricted OPAC redirect is done by head.php (opac_require_login_if_restricted()).
?>

<header id="header" class="navbar navbar-primary custom-top-link <?php if ($topbar == "sticky-top") echo "sticky-top"; ?> p-1 mb-3 d-flex shadow bg-white">
  <div class="container<?php echo $container; ?>">
    <a id="logo" href="<?php echo MontarUrlOpac($link_logo); ?>" class="navbar-brand p-0 me-0 me-lg-2">
      <?php if (!empty($logo)) { ?>
        <img class="p-2" style="max-height:70px;" src="<?php echo htmlspecialchars(opac_image_url((string) $logo), ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo $TituloEncabezado; ?>">
      <?php } else { ?>
        <span class="fs-4"><?php echo $TituloEncabezado; ?></span>
      <?php } ?></a>

    <?php
    if (!isset($mostrar_menu) or (isset($mostrar_menu) and $mostrar_menu == "S")) {
    ?>
      <ul id="menu-wrapper" class="nav nav-pills">
        <?php
        // Home link keeps the current context and database
        $url_inicio = opac_home_query();
        ?>

        <li class="nav-item">
          <a href="javascript:clearAndRedirect('<?php echo $url_inicio; ?>')" class="nav-link text-dark custom-top-link" aria-current="page">
            <?php echo $msgstr["front_inicio"] ?>
          </a>
        </li>

        <?php
        // Menu items from opac_conf/<lang>/menu.info
        foreach (opac_menu_items($db_path, $lang) as $item) {
          echo '<li class="nav-item">';
          echo '<a class="nav-link text-dark custom-top-link" href="' . htmlspecialchars($item['url']) . '"';
          if ($item['new_window']) {
            echo ' target="_blank"';
          }
          echo '>' . htmlspecialchars($item['label']) . '</a>';
          echo '</li>';
        }
        ?>

        <?php
        // Add hook for additional topbar menu items if the function exists
        if (function_exists('abcd_run_hook')) {
          echo abcd_run_hook('opac_topbar_menu', '');
        }
        ?>

      </ul> 
      
      <?php darkMode(); ?>
      <?php fontSize() ?>
      <?php selectLang() ?>
      <?php
      $theme_switch = opac_theme_switch_data();
      if ($theme_switch !== null) {
        render_template('partials/theme_switch.php', $theme_switch);
      }
      ?>

      <?php

      $servicos_online_ativos = opac_online_services_enabled();

      if ($servicos_online_ativos) {
        if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
          // --- LOGGED-IN USER ---
          $primeiro_nome = opac_user_first_name();
      ?>
          <a class="nav-link text-dark custom-top-link mx-2" href="<?php echo $link_logo; ?>/myabcd/index.php?lang=<?php echo $lang; ?><?php echo isset($ctx_path) ? $ctx_path : ''; ?>" title="<?php echo $msgstr['my_account']; ?>">
            <i class="fas fa-user"></i> <?php echo $msgstr['front_hello']; ?>, <?php echo htmlspecialchars($primeiro_nome); ?>
          </a>
          <a class="nav-link text-dark custom-top-link " href="<?php echo $link_logo; ?>/logout.php?lang=<?php echo $lang; ?>" title="<?php echo $msgstr['front_logout']; ?>">
            <i class="fas fa-sign-out-alt"></i> <?php echo $msgstr['front_logout']; ?>
          </a>
        <?php
        } else {
          // --- LOGGED-OUT USER (TRIGGERS THE MODAL) ---
        ?>
          <a class="nav-link text-dark custom-top-link  mx-2" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
            <i class="fas fa-sign-in-alt"></i> <?php echo $msgstr['front_login']; ?>
          </a>
    <?php
        }
      }
      // --- END OF AUTHENTICATION LOGIC ---
    } ?>

  </div>
</header>