<?php
/**
 * -------------------------------------------------------------------------
 *  partials/record/ip_denied.php
 *  Message shown in place of the page of a database that the address of the
 *  visitor may not use (VALID_IP of dr_path.def), see head.php.
 *  Available: $message (text), $home (URL of the OPAC)
 * -------------------------------------------------------------------------
 */
?>
<div class="alert alert-danger m-3" role="alert">
    <i class="fas fa-lock"></i> <?php echo htmlspecialchars($message); ?>
    <p class="mt-2 mb-0"><a class="alert-link" href="<?php echo htmlspecialchars($home); ?>"><?php echo $msgstr["front_inicio"] ?? "Home"; ?></a></p>
</div>
