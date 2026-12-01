<?php
/*
* SelectionButtons
*
* @author Roger C. Guilherme
* @date 2023-10-04
* @description Class to generate selection buttons based on the correct record_toolbar.tab hierarchy.
* 2026-12-01: moved to functions/selection.php and templates/default/partials/selection/toolbar.php
* (OPAC themes, part 5).
*/

class SelectionButtons
{
    private $db_path;
    private $lang;
    private $msgstr;

    public function __construct($db_path, $lang, $msgstr = [])
    {
        $this->db_path = $db_path;
        $this->lang = $lang;
        $this->msgstr = $msgstr;
    }

    /**
     * Rendering the full toolbar html to the selection page.
     * The buttons come from opac_selection_toolbar_data() (functions/selection.php)
     * and are printed by the theme template partials/selection/toolbar.php.
     */
    public function render($showReserveButton = false)
    {
        $buttons = opac_selection_toolbar_data($this->db_path, $this->lang, (bool) $showReserveButton);
        return render_template('partials/selection/toolbar.php', ['buttons' => $buttons], true);
    }
}
