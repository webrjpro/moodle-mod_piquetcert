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
 * Lumen10 Certificates classes form academic form.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert\form;
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');

final class academic_form extends \moodleform {
    public function definition() {
        $m = $this->_form;
        $mode = $this->_customdata['mode'];
        $m->addElement('header', 'academicheader', get_string('academicportal', 'mod_piquetcert'));
        if ($mode === 'setup') {
            $m->addElement('select', 'kind', get_string('programkind', 'mod_piquetcert'), \mod_piquetcert\academic_registry::types());
            foreach (
                ['name' => get_string('officialprogramname', 'mod_piquetcert'), 'institution' => get_string('responsibleinstitution', 'mod_piquetcert'),
                'institutionid' => get_string('institutionofficialid', 'mod_piquetcert'), 'cohort' => get_string('cohortcode', 'mod_piquetcert'),
                'hours' => get_string('curricularhours', 'mod_piquetcert')] as $n => $label
            ) {
                $this->text($n, $label);
            }
            $m->addElement('select', 'categoryid', get_string('programcategory', 'mod_piquetcert'), \core_course_category::make_categories_list());
            $m->addElement('date_selector', 'start', get_string('programstart', 'mod_piquetcert'));
            $m->addElement('date_selector', 'end', get_string('programend', 'mod_piquetcert'));
            foreach (
                ['accreditation' => get_string('accreditationdetails', 'mod_piquetcert'),
                'partners' => get_string('partnerdetails', 'mod_piquetcert')] as $n => $label
            ) {
                $m->addElement('textarea', $n, $label, ['rows' => 4]);
                $m->setType($n, PARAM_TEXT);
            }
            $m->addElement('selectyesno', 'gradesrequired', get_string('requireminimumgrades', 'mod_piquetcert'));
            $m->setDefault('gradesrequired', 1);
            $m->addElement('select', 'partnershipmode', get_string('partnershipresponsibility', 'mod_piquetcert'), ['none' => get_string('nopartnership', 'mod_piquetcert'), 'administrative' => get_string('administrativepartnership', 'mod_piquetcert'), 'joint_credited' => get_string('jointpartnership', 'mod_piquetcert')]);
        } else if ($mode === 'nominate') {
            $m->addElement('select', 'userid', get_string('locateduser', 'mod_piquetcert'), $this->_customdata['users']);
            $m->setType('userid', PARAM_INT);
            $m->addElement('select', 'authority', get_string('academicauthority', 'mod_piquetcert'), \mod_piquetcert\academic_registry::authorities());
            $m->addElement('selectyesno', 'grant', get_string('activeappointment', 'mod_piquetcert'));
            $m->setDefault('grant', 1);
        } else if ($mode === 'bind') {
            $m->addElement('select', 'programid', get_string('existingprogram', 'mod_piquetcert'), $this->_customdata['programs']);
            $m->setType('programid', PARAM_INT);
        } else if ($mode === 'enable') {
            $m->addElement('selectyesno', 'enabled', get_string('authorisenewissues', 'mod_piquetcert'));
            $m->addElement('hidden', 'expectedpolicy', $this->_customdata['policyhash']);
            $m->setType('expectedpolicy', PARAM_ALPHANUMEXT);
            $m->addElement('hidden', 'expectedrevision', $this->_customdata['revision']);
            $m->setType('expectedrevision', PARAM_INT);
        } else if ($mode === 'decide') {
            $m->addElement('select', 'status', get_string('decision', 'mod_piquetcert'), $this->_customdata['transitions'] ?? ['reviewing' => get_string('requeststatus_reviewing', 'mod_piquetcert'), 'approved' => get_string('requeststatus_approved', 'mod_piquetcert'), 'denied' => get_string('requeststatus_denied', 'mod_piquetcert')]);
        } else if ($mode === 'register') {
            foreach (
                ['number' => get_string('copyregistration', 'mod_piquetcert'), 'book' => get_string('registrybookreference', 'mod_piquetcert'),
                'page' => get_string('registrypagereference', 'mod_piquetcert'), 'completion' => get_string('completiondateentry', 'mod_piquetcert'),
                'signers' => get_string('signersandroles', 'mod_piquetcert'), 'faculty' => get_string('facultydetails', 'mod_piquetcert'),
                'verification' => get_string('registrationreviewreference', 'mod_piquetcert'), 'partnerregistrations' => get_string('partnerregistrations', 'mod_piquetcert')] as $n => $label
            ) {
                $m->addElement('textarea', $n, $label, ['rows' => 3]);
                $m->setType($n, PARAM_TEXT);
            }
            $m->addElement('advcheckbox', 'checked', get_string('academicreview', 'mod_piquetcert'), get_string('academicreviewconfirm', 'mod_piquetcert'));
            $m->addElement('advcheckbox', 'signedchecked', get_string('institutionalreview', 'mod_piquetcert'), get_string('institutionalreviewconfirm', 'mod_piquetcert'));
        } else if ($mode === 'archive') {
            $m->addElement('select', 'archivename', get_string('archiveddocument', 'mod_piquetcert'), ['certificate.pdf' => get_string('certificate', 'mod_piquetcert'), 'transcript.pdf' => get_string('transcript', 'mod_piquetcert')]);
            $m->setType('archivename', PARAM_FILE);
            $m->addElement('static', 'archivenotice', '', get_string('archivenotice', 'mod_piquetcert'));
        } else if ($mode === 'publish') {
            foreach (['certdraft' => get_string('signedcertificate', 'mod_piquetcert'), 'transcriptdraft' => get_string('signedtranscript', 'mod_piquetcert')] as $n => $label) {
                $m->addElement('filepicker', $n, $label, null, ['accepted_types' => ['.pdf'], 'maxbytes' => 20971520]);
                $m->addRule($n, null, 'required', null, 'client');
            }
            $m->addElement('static', 'publishingnotice', '', get_string('publishingnotice', 'mod_piquetcert'));
        }
        $m->addElement('textarea', 'reason', get_string('justification', 'mod_piquetcert'), ['rows' => 3]);
        $m->setType('reason', PARAM_TEXT);
        $m->addRule('reason', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string('confirmandrecord', 'mod_piquetcert'));
    }
    private function text(string $name, string $label, $type = PARAM_TEXT): void {
        $this->_form->addElement('text', $name, $label, ['size' => 60]);
        $this->_form->setType($name, $type);
    }
}
