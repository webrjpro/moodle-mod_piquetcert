<?php
// ==============================================================================
// mod_piquetcert — Restore Activity Task
// Desenvolvido por Carlos Antonio de Oliveira Piquet
// ==============================================================================
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/piquetcert/backup/moodle2/restore_piquetcert_stepslib.php');

class restore_piquetcert_activity_task extends restore_activity_task {
    public static function define_decode_contents() {
        return [new restore_decode_content('piquetcert', ['intro', 'text_frente'], 'piquetcert')];
    }

    /**
     * Define as configurações particulares para a restauração.
     */
    protected function define_my_settings() {
        // Sem configurações extras específicas.
    }

    /**
     * Define as etapas particulares para a restauração.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_piquetcert_activity_structure_step('piquetcert_structure', 'piquetcert.xml'));
    }

    /**
     * Define as regras de decodificação de links no conteúdo.
     */
    static public function define_decode_rules() {
        $rules = [];
        $rules[] = new restore_decode_rule('PIQUETCERTVIEWBYID', '/mod/piquetcert/view.php?id=$1', 'course_module');
        return $rules;
    }

    /**
     * Define as regras de decodificação no log.
     */
    static public function define_restore_log_rules() {
        return [];
    }
}
