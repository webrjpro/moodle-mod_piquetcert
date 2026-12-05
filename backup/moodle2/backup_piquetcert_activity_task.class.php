<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Lumen10 Certificates backup moodle2 backup piquetcert activity task.class.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/piquetcert/backup/moodle2/backup_piquetcert_stepslib.php');

class backup_piquetcert_activity_task extends backup_activity_task {
    /**
     * Define activity backup settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Define as etapas particulares para o backup da atividade.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_piquetcert_activity_structure_step('piquetcert_structure', 'piquetcert.xml'));
    }

    /**
     * Encode content file URLs for subsequent restoration.
     */
    public static function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot . '/mod/piquetcert', '#');
        $pattern = "#(" . $base . "\/view\.php\?id\=)([0-9]+)#";
        $content = preg_replace($pattern, '$@PIQUETCERTVIEWBYID*$2@$', $content);

        return $content;
    }
}
