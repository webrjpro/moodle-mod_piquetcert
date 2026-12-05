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
 * Lumen10 Certificates tests course hours test.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();
final class course_hours_test extends \advanced_testcase {
    public function test_install_is_idempotent_and_native_course_data_populates_transcript(): void {
        global $DB, $CFG;
        $this->resetAfterTest();
        $this->setAdminUser();
        require_once($CFG->dirroot . '/mod/piquetcert/lib.php');
        course_hours::ensure_field();
        course_hours::ensure_field();
        $this->assertEquals(1, $DB->count_records('customfield_field', ['shortname' => course_hours::SHORTNAME]));
        $g = $this->getDataGenerator();
        $category = $g->create_category();
        $one = $g->create_course(['category' => $category->id, 'fullname' => 'Disciplina 99h', 'customfield_carga_horaria' => 40]);
        $two = $g->create_course(['category' => $category->id, 'fullname' => 'Disciplina sem horas no nome', 'customfield_carga_horaria' => 20.5]);
        $student = $g->create_user();
        $certificate = (object)['source_mode' => 'category', 'categoryid' => $category->id, 'custom_total_hours' => 0, 'exclude_keywords' => '', 'selected_courses' => ''];
        $transcript = piquetcert_get_student_transcript($certificate, $one->id, $student->id);
        $byid = [];
        foreach ($transcript['items'] as $item) {
            $byid[$item->id] = $item->ch;
        }
        $this->assertEquals(40, $byid[$one->id]);
        $this->assertEquals(20.5, $byid[$two->id]);
        $this->assertEquals(60.5, $transcript['total_ch']);
        $certificate->custom_total_hours = 80;
        $again = piquetcert_get_student_transcript($certificate, $one->id, $student->id);
        $this->assertEquals(80, $again['total_ch']);
        $this->assertEquals($transcript['items'], $again['items']);
    }
    public function test_missing_workload_retains_legacy_titles_and_zero_is_explicit(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        course_hours::ensure_field();
        $g = $this->getDataGenerator();
        $one = $g->create_course(['fullname' => 'Disciplina 40 horas']);
        $two = $g->create_course(['fullname' => 'Disciplina sem carga']);
        $three = $g->create_course(['fullname' => 'Disciplina 60h', 'customfield_carga_horaria' => 0]);
        $hours = course_hours::read([$one, $two, $three]);
        $this->assertEquals(40, $hours[$one->id]);
        $this->assertEquals(0, $hours[$two->id]);
        $this->assertEquals(0, $hours[$three->id]);
    }
    public function test_existing_field_definition_and_course_values_are_preserved(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        course_hours::ensure_field();
        $before = $DB->get_record('customfield_field', ['shortname' => course_hours::SHORTNAME]);
        $g = $this->getDataGenerator();
        $c = $g->create_course(['customfield_carga_horaria' => 30]);
        course_hours::ensure_field();
        $this->assertEquals($before, $DB->get_record('customfield_field', ['id' => $before->id]));
        $this->assertEquals(30, course_hours::read([$c])[$c->id]);
    }
}
