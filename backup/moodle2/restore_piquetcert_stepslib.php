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
 * Lumen10 Certificates backup moodle2 restore piquetcert stepslib.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
class restore_piquetcert_activity_structure_step extends restore_activity_structure_step {
    protected function define_structure() {
        $paths = [new restore_path_element('piquetcert', '/activity/piquetcert')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('piquetcert_issue', '/activity/piquetcert/issues/issue');
            $paths[] = new restore_path_element('piquetcert_studentrecord', '/activity/piquetcert/studentrecords/studentrecord');
            $paths[] = new restore_path_element('piquetcert_securityhold', '/activity/piquetcert/securityholds/securityhold');
        }
        return $this->prepare_activity_structure($paths);
    }
    protected function process_piquetcert($data) {
        global $DB;
        $data = (object)$data;
        $data->course = $this->get_courseid();
        // Cross-course IDs must never silently point at another formation after a restore/copy.
        // The receiving institution must explicitly review and approve all required sources.
        $data->certpolicy = null;
        $data->academicprogram = 0;
        $data->categoryid = $this->get_mappingid('course_category', $data->categoryid) ?: 0;
        $mappedcourses = [];
        foreach (explode(',', $data->selected_courses ?? '') as $oldcourse) {
            if ($mapped = $this->get_mappingid('course', (int)$oldcourse)) {
                $mappedcourses[] = $mapped;
            }
        }
        $data->selected_courses = implode(',', $mappedcourses);
        if (
            ($data->source_mode === 'selected' && !$mappedcourses) ||
                ($data->source_mode === 'category' && !$data->categoryid)
        ) {
            $data->source_mode = 'course';
        }
        $this->apply_activity_instance($DB->insert_record('piquetcert', $data));
    }
    protected function process_piquetcert_issue($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        $data->userid = $this->get_mappingid('user', $data->userid);
        // Never duplicate an official validation code when copying a course in the same site.
        if (!$data->userid || $DB->record_exists('piquetcert_issues', ['code' => $data->code])) {
            return;
        }
        $data->piquetcertid = $this->get_new_parentid('piquetcert');
        $newid = $DB->insert_record('piquetcert_issues', $data);
        $this->set_mapping('piquetcert_issue', $oldid, $newid, true);
    }
    protected function process_piquetcert_studentrecord($data) {
        global $DB;
        $data = (object)$data;
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        $data->piquetcertid = $this->get_new_parentid('piquetcert');
        $DB->insert_record('piquetcert_student_records', $data);
    }
    protected function process_piquetcert_securityhold($data) {
        global $DB;
        $data = (object)$data;
        unset($data->id);
        $olduserid = (int)$data->userid;
        $data->userid = $olduserid ? $this->get_mappingid('user', $olduserid) : 0;
        // If the subject cannot be mapped, an active investigation stays closed for the whole copy.
        // It must never become an unprotected historical certificate in the receiving site.
        if ($olduserid && !$data->userid && !$data->active) {
            return;
        }
        foreach (['blockedby', 'releasedby'] as $field) {
            $data->$field = $data->$field ? ($this->get_mappingid('user', $data->$field) ?: 0) : 0;
        }
        $data->piquetcertid = $this->get_new_parentid('piquetcert');
        $DB->insert_record('piquetcert_holds', $data);
    }
    protected function after_execute() {
        foreach (['logo_left', 'logo_right', 'watermark', 'custom_frame', 'signature_director', 'signature_secretary'] as $area) {
            $this->add_related_files('mod_piquetcert', $area, null);
        }
        $this->add_related_files('mod_piquetcert', 'issued', 'piquetcert_issue');
        $this->add_related_files('mod_piquetcert', 'intro', null);
    }
}
