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
 * Lumen10 Certificates backup moodle2 backup piquetcert stepslib.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
class backup_piquetcert_activity_structure_step extends backup_activity_structure_step {
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');
        $certificate = new backup_nested_element('piquetcert', ['id'], ['name', 'intro', 'introformat', 'source_mode', 'categoryid', 'selected_courses', 'exclude_keywords', 'frame_template', 'institution_name', 'institution_sub', 'main_title', 'text_frente', 'legal_accreditation', 'legal_registration_law', 'legal_declaration', 'book_number', 'page_number', 'city', 'director_name', 'director_role', 'secretary_name', 'secretary_role', 'min_grade', 'min_attendance', 'custom_total_hours', 'tcc_title', 'tcc_concept', 'certpolicy', 'timecreated', 'timemodified']);
        $issues = new backup_nested_element('issues');
        $issue = new backup_nested_element('issue', ['id'], ['userid', 'code', 'revokedat', 'snapshotdata', 'register_number', 'timecreated']);
        $records = new backup_nested_element('studentrecords');
        $record = new backup_nested_element('studentrecord', ['id'], ['userid', 'tcc_title', 'tcc_concept', 'custom_grades', 'cr_calculated', 'timecreated', 'timemodified']);
        $certificate->add_child($issues);
        $issues->add_child($issue);
        $certificate->add_child($records);
        $records->add_child($record);
        $holds = new backup_nested_element('securityholds');
        $hold = new backup_nested_element('securityhold', ['id'], ['userid', 'active', 'reason', 'blockedby', 'timecreated', 'releasedby', 'timereleased']);
        $certificate->add_child($holds);
        $holds->add_child($hold);
        $certificate->set_source_table('piquetcert', ['id' => backup::VAR_ACTIVITYID]);
        if ($userinfo) {
            $issue->set_source_table('piquetcert_issues', ['piquetcertid' => backup::VAR_PARENTID]);
            $record->set_source_table('piquetcert_student_records', ['piquetcertid' => backup::VAR_PARENTID]);
            $hold->set_source_table('piquetcert_holds', ['piquetcertid' => backup::VAR_PARENTID]);
        }
        $issue->annotate_ids('user', 'userid');
        $record->annotate_ids('user', 'userid');
        foreach (['userid', 'blockedby', 'releasedby'] as $field) {
            $hold->annotate_ids('user', $field);
        }
        $issue->annotate_files('mod_piquetcert', 'issued', 'id');
        foreach (['logo_left', 'logo_right', 'watermark', 'custom_frame', 'signature_director', 'signature_secretary'] as $area) {
            $certificate->annotate_files('mod_piquetcert', $area, null);
        }
        $certificate->annotate_files('mod_piquetcert', 'intro', null);
        return $this->prepare_activity_structure($certificate);
    }
}
