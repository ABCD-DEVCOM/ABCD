<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/views/my_account.php
 *  Purpose:  User area (myabcd/index.php): data of the user, loans,
 *            reservations and fines.
 *
 *  Variables (see opac_account_data()):
 *    $user           data of partials/account/user.php
 *    $loans          data of partials/account/loans.php
 *    $renewals       number of renewals, or null
 *    $reservations   data of partials/account/reservations.php
 *    $fines          data of partials/account/fines.php
 *    $suspensions    data of partials/account/suspensions.php (card only when there are any)
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-12-01 rogercgui Moved from myabcd/index.php (OPAC themes, part 6b)
 *  2026-12-21 rogercgui Counts in the card headers, suspensions card, filter hook
 *                       opac_account_sections for loan plugins.
 * -------------------------------------------------------------------------
 */
?>

<div class="container-fluid">
    <div class="row">

        <?php render_template('partials/account/user.php', ['user' => $user]); ?>

        <main class="col-md-12 ms-sm-auto col-lg-12 px-md-4">

            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><?php echo $msgstr["my_account"]; ?></h1>
            </div>

            <?php
            $badge = function ($n, $class = "bg-primary") {
                return $n > 0 ? ' <span class="badge ' . $class . '">' . (int) $n . '</span>' : '';
            };
            ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h3><i class="fas fa-book-reader"></i> <?php echo $msgstr["my_loans"] . $badge(count($loans)); ?></h3>
                </div>
                <div class="card-body">
                    <?php render_template('partials/account/loans.php', ['loans' => $loans, 'renewals' => $renewals]); ?>
                </div>
            </div>

            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h3><i class="fas fa-calendar-check"></i> <?php echo $msgstr["my_reservations"] . $badge(count($reservations)); ?></h3>
                </div>
                <div class="card-body">
                    <?php render_template('partials/account/reservations.php', ['reservations' => $reservations]); ?>
                </div>
            </div>

            <?php if (!empty($suspensions)) { ?>
                <div class="card shadow-sm mb-4 border-warning">
                    <div class="card-header">
                        <h3><i class="fas fa-ban"></i> <?php echo $msgstr["activesuspensions"] . $badge(count($suspensions), "bg-warning text-dark"); ?></h3>
                    </div>
                    <div class="card-body">
                        <?php render_template('partials/account/suspensions.php', ['suspensions' => $suspensions]); ?>
                    </div>
                </div>
            <?php } ?>

            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h3><i class="fas fa-dollar-sign"></i> <?php echo $msgstr["my_fines"] . $badge(count($fines), "bg-warning text-dark"); ?></h3>
                </div>
                <div class="card-body">
                    <?php render_template('partials/account/fines.php', ['fines' => $fines]); ?>
                </div>
            </div>

            <?php
            // Extra sections of loan plugins (HTML), with the data of the account
            if (function_exists('abcd_run_hook')) {
                echo abcd_run_hook('opac_account_sections', '', $user);
            }
            ?>

        </main>
    </div>
</div>

