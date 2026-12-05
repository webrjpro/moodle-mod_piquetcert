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
 * Lumen10 Certificates backup moodle2 restore piquetcert activity task.class.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/piquetcert/backup/moodle2/restore_piquetcert_stepslib.php');

class restore_piquetcert_activity_task extends restore_activity_task {
    public static function define_decode_contents() {
        return [new restore_decode_content('piquetcert', ['intro', 'text_frente'], 'piquetcert')];
    }

    /**
     * Define activity restore settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Define activity restore steps.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_piquetcert_activity_structure_step('piquetcert_structure', 'piquetcert.xml'));
    }

    /**
     * Define content link decoding rules.
     */
    public static function define_decode_rules() {
        $rules = [];
        $rules[] = new restore_decode_rule('PIQUETCERTVIEWBYID', '/mod/piquetcert/view.php?id=$1', 'course_module');
        return $rules;
    }

    /**
     * Define log decoding rules.
     */
    public static function define_restore_log_rules() {
        return [];
    }
}
