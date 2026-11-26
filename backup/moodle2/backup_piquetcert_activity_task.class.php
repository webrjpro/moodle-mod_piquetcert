<?php
// ==============================================================================
// mod_piquetcert — Backup Activity Task
// Desenvolvido por Carlos Antonio de Oliveira Piquet
// ==============================================================================
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/piquetcert/backup/moodle2/backup_piquetcert_stepslib.php');

class backup_piquetcert_activity_task extends backup_activity_task {

    /**
     * Define as configurações particulares para o backup da atividade.
     */
    protected function define_my_settings() {
        // Sem configurações extras específicas.
    }

    /**
     * Define as etapas particulares para o backup da atividade.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_piquetcert_activity_structure_step('piquetcert_structure', 'piquetcert.xml'));
    }

    /**
     * Codifica URLs de arquivos no conteúdo para posterior restauração.
     */
    static public function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot . '/mod/piquetcert', '#');
        $pattern = "#(" . $base . "\/view\.php\?id\=)([0-9]+)#";
        $content = preg_replace($pattern, '$@PIQUETCERTVIEWBYID*$2@$', $content);

        return $content;
    }
}
