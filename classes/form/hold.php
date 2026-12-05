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
 * Lumen10 Certificates classes form hold.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert\form;
defined('MOODLE_INTERNAL') || die();
require_once($GLOBALS['CFG']->libdir . '/formslib.php');
final class hold extends \moodleform {
    public function definition(): void {
        $m = $this->_form;
        $m->addElement('header', 'security', get_string('securityholds', 'mod_piquetcert'));
        $m->addElement('static', 'target', get_string('securitytarget', 'mod_piquetcert'), s($this->_customdata['target']));
        $m->addElement('static', 'warning', '', get_string('securitywarning', 'mod_piquetcert'));
        $m->addElement('textarea', 'reason', get_string('securityjustification', 'mod_piquetcert'), ['rows' => 4, 'maxlength' => 2000]);
        $m->setType('reason', PARAM_TEXT);
        $m->addRule('reason', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string($this->_customdata['release'] ? 'securityrelease' : 'securityblock', 'mod_piquetcert'));
    }
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (\core_text::strlen(trim($data['reason'] ?? '')) < 10 || \core_text::strlen($data['reason'] ?? '') > 2000) {
            $errors['reason'] = get_string('securityreason', 'mod_piquetcert');
        }
        return $errors;
    }
}
