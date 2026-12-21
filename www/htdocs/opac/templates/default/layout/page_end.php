<?php

/**
 * -------------------------------------------------------------------------
 *  ABCD - Automação de Bibliotecas e Centros de Documentação
 *  https://github.com/ABCD-DEVCOM/ABCD
 * -------------------------------------------------------------------------
 *  Script:   templates/default/layout/page_end.php
 *  Purpose:  Translated strings for the scripts, footer scripts, the opac_footer_end
 *            hook and the end of the document.
 *
 *  Changelog:
 *  -----------------------------------------------------------------------
 *  2026-11-29 rogercgui Moved from views/footer.php (OPAC themes, part 2: page layout)
 *  2026-12-21 rogercgui Strings of the reserve of several selected titles.
 * -------------------------------------------------------------------------
 */
?>
<script>
	var OpacMsgstr = {
		"reserve_confirm_query": "<?php echo addslashes($msgstr["reserve_confirm_query"]); ?>",
		"front_cancelar": "<?php echo addslashes($msgstr["front_cancelar"]); ?>",
		"reserve_confirm_button": "<?php echo addslashes($msgstr["reserve_confirm_button"]); ?>",
		"front_fechar": "<?php echo addslashes($msgstr["front_fechar"]); ?>",
		"err_ajax_communication": "<?php echo addslashes($msgstr["err_ajax_communication"]); ?>",
		"err_ajax_response": "<?php echo addslashes($msgstr["err_ajax_response"]); ?>",
		reserveTitle: "<?php echo $msgstr["reserve"] ?? 'Reservar Item'; ?>",
		cancelTitle: "<?php echo $msgstr["cancel"] ?? 'Cancelar Reserva'; ?>",
		ajaxError: "<?php echo $msgstr["err_ajax_communication"] ?? 'Erro de comunicação com o servidor.'; ?>",
		jsonError: "<?php echo $msgstr["err_ajax_response"] ?? 'O servidor enviou uma resposta inválida.'; ?>",
		closeBtn: "<?php echo $msgstr["front_fechar"] ?? 'Fechar'; ?>",
		reloading: "<?php echo $msgstr["reloading"] ?? 'Atualizando a página...'; ?>",
		reloadingLogin: "<?php echo $msgstr["reloading_login"] ?? 'Redirecionando para o login...'; ?>",
		reserve_wait_days: <?php echo json_encode($msgstr["reserve_wait_days"] ?? "", JSON_UNESCAPED_UNICODE); ?>,
		reserve_selection_query: <?php echo json_encode($msgstr["reserve_selection_query"] ?? "", JSON_UNESCAPED_UNICODE); ?>,
		reserve_selection_none: <?php echo json_encode($msgstr["reserve_selection_none"] ?? "", JSON_UNESCAPED_UNICODE); ?>,
		reserve_selection_done: <?php echo json_encode($msgstr["reserve_selection_done"] ?? "", JSON_UNESCAPED_UNICODE); ?>,
	};
</script>

<script src="<?php echo $OpacHttp; ?>assets/js/jquery-ui.min.js?<?php echo time(); ?>"></script>
<script src="<?php echo $OpacHttp; ?>assets/js/switch.js?<?php echo time(); ?>"></script>
<script src="<?php echo $OpacHttp; ?>assets/js/slick.min.js?<?php echo time(); ?>"></script>
<script src="<?php echo $OpacHttp; ?>assets/js/script_f.js?<?php echo time(); ?>"></script>

<?php
// Add hook for additional footer content if the function exists
if (function_exists('abcd_run_hook')) {
	echo abcd_run_hook('opac_footer_end', '');
}
?>
</body>

</html>