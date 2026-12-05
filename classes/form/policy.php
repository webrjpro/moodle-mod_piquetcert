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
 * Lumen10 Certificates classes form policy.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert\form;
defined('MOODLE_INTERNAL') || die();
require_once($GLOBALS['CFG']->libdir . '/formslib.php');

final class policy extends \moodleform {
    public function definition(): void {
        $m = $this->_form;
        $options = $this->_customdata['options'];
        $m->addElement('header', 'rules', get_string('policytitle', 'mod_piquetcert'));
        $m->addElement('static', 'help', '', get_string('policyhelp', 'mod_piquetcert'));
        $m->addElement('selectyesno', 'enabled', get_string('policyenabled', 'mod_piquetcert'));
        $m->addElement('autocomplete', 'courses', get_string('policycourses', 'mod_piquetcert'), $options['courses'], ['multiple' => true]);
        $m->addElement('text', 'formationname', get_string('policyformationname', 'mod_piquetcert'), ['maxlength' => 255]);
        $m->setType('formationname', PARAM_TEXT);
        foreach (['minimum', 'tccminimum'] as $key) {
            $m->addElement('text', $key, get_string('policy' . $key, 'mod_piquetcert'), ['size' => 6]);
            $m->setType($key, PARAM_RAW_TRIMMED);
        }
        $m->addElement('hidden', 'allgrades', 1);
        $m->setType('allgrades', PARAM_INT);
        $m->addElement('static', 'allgradesinfo', '', get_string('policyallgrades', 'mod_piquetcert'));
        foreach (['completion', 'tccrequired', 'attendancerequired', 'documentsrequired'] as $key) {
            $m->addElement('selectyesno', $key, get_string('policy' . $key, 'mod_piquetcert'));
        }
        foreach (['tcccms', 'attendancecms', 'documentcms', 'documentcategories'] as $key) {
            $m->addElement('autocomplete', $key, get_string('policy' . $key, 'mod_piquetcert'), $options[$key], ['multiple' => true]);
        }
        $m->addElement('text', 'attendancepercent', get_string('policyattendancepercent', 'mod_piquetcert'), ['size' => 6]);
        $m->setType('attendancepercent', PARAM_RAW_TRIMMED);
        $m->addElement('select', 'documentsmode', get_string('policydocumentsmode', 'mod_piquetcert'), [
            'sent' => get_string('policydocumentssent', 'mod_piquetcert'),
            'approved' => get_string('policydocumentsapproved', 'mod_piquetcert'),
            'archived' => get_string('policydocumentsarchived', 'mod_piquetcert')]);
        $m->addElement('textarea', 'reason', get_string('securityjustification', 'mod_piquetcert'), ['rows' => 3, 'maxlength' => 2000]);
        $m->setType('reason', PARAM_TEXT);
        $m->addRule('reason', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string('policysave', 'mod_piquetcert'));
    }
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        try {
            \mod_piquetcert\certification_policy::prepare($this->_customdata['certificate'], $data);
        } catch (\moodle_exception $e) {
            $errors['courses'] = $e->getMessage();
        }
        if (\core_text::strlen(trim($data['reason'] ?? '')) < 10) {
            $errors['reason'] = get_string('securityreason', 'mod_piquetcert');
        }
        return $errors;
    }
}
