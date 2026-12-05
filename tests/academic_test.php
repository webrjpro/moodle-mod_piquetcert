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
 * Lumen10 Certificates tests academic test.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();
final class academic_test extends \advanced_testcase {
    public function test_three_examiner_tcc_native_grades_hours_and_category_drive_weighted_transcript(): void {
        if (!\core_component::get_plugin_directory('mod', 'lumen10tcc')) {
            $this->markTestSkipped('Optional capstone integration is not installed.');
        }
        global $CFG, $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->redirectMessages();
        require_once($CFG->dirroot . '/mod/piquetcert/lib.php');
        require_once($CFG->libdir . '/gradelib.php');
        course_hours::ensure_field();
        $g = $this->getDataGenerator();
        $category = $g->create_category(['name' => 'Tecnologia Educacional e Plataformas EAD', 'idnumber' => 'TEP']);
        $a = $g->create_course(['category' => $category->id, 'fullname' => 'Disciplina A', 'customfield_carga_horaria' => 40]);
        $b = $g->create_course(['category' => $category->id, 'fullname' => 'Disciplina B', 'customfield_carga_horaria' => 20]);
        $c = $g->create_course(['category' => $category->id, 'fullname' => 'Trabalho de conclusão', 'enablecompletion' => 1]);
        $student = $g->create_user();
        foreach ([$a, $b, $c] as $course) {
            $g->enrol_user($student->id, $course->id, 'student');
        }
        $teachers = [];for ($i = 0; $i < 3; $i++) {
            $t = $g->create_user();
            $g->enrol_user($t->id, $c->id, 'editingteacher');
            $teachers[] = $t;
        }
        foreach ([[$a, 80], [$b, 60]] as [$course, $grade]) {
            $item = new \grade_item((object)['courseid' => $course->id, 'itemname' => 'Avaliação nativa', 'itemtype' => 'manual', 'gradetype' => GRADE_TYPE_VALUE, 'grademin' => 0, 'grademax' => 100]);
            $item->insert();
            $item->update_final_grade($student->id, $grade, 'qa');
            grade_regrade_final_grades($course->id);
        }
        $settings = ['course' => $c->id, 'minimumboard' => 3, 'formula' => 'equal', 'workloadhours' => 60, 'grade' => 10];
        foreach (['proposal', 'orientation', 'defence', 'minutes', 'signatures', 'archive'] as $feature) {
            $settings['feature_' . $feature] = 0;
        }
        $tcc = $g->create_module('lumen10tcc', $settings);
        $cert = $g->create_module('piquetcert', ['course' => $c->id, 'source_mode' => 'selected', 'selected_courses' => implode(',', [$a->id, $b->id, $c->id]), 'min_grade' => 0]);
        $this->setUser($student);
        $p = \mod_lumen10tcc\workflow::save($tcc->id, 0, ['title' => 'TCC sintético com três avaliadores']);
        \mod_lumen10tcc\workflow::submit($p->id);
        $p = \mod_lumen10tcc\access::project($p->id);
        $bytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $v = \mod_lumen10tcc\documents::upload($p, 'board', 'banca.pdf', $bytes);
        $this->setUser($teachers[0]);
        foreach ($teachers as $i => $teacher) {
            \mod_lumen10tcc\board::add($p->id, $teacher->id, '', '', $i === 0 ? 'chair' : 'evaluator');
        }
        \mod_lumen10tcc\workflow::release($p->id, $v->id);
        foreach ($teachers as $i => $teacher) {
            $this->setUser($teacher);
            $points = (8 + $i) / 5;
            \mod_lumen10tcc\board::evaluate($p->id, [$points, $points, $points, $points, $points], 'passed', 'Parecer sintético');
        }
        $this->setUser($teachers[0]);
        \mod_lumen10tcc\board::finalize($p->id);
        $this->assertEqualsWithDelta(9, (float)\mod_lumen10tcc\access::project($p->id)->finalgrade, .00001);
        $this->setUser($student);
        $final = \mod_lumen10tcc\documents::upload(\mod_lumen10tcc\access::project($p->id), 'final', 'final.pdf', $bytes);
        $this->setUser($teachers[0]);
        \mod_lumen10tcc\workflow::complete($p->id, $final->id);
        grade_regrade_final_grades($c->id);
        $transcript = piquetcert_get_student_transcript($cert, $c->id, $student->id, 2026);
        $this->assertCount(3, $transcript['items']);
        $this->assertEquals(120, $transcript['total_ch']);
        $this->assertEqualsWithDelta((8 * 40 + 6 * 20 + 9 * 60) / 120, $transcript['weighted_average'], .00001);
        $this->assertSame('8,17', academic::format($transcript['weighted_average']));
        $this->assertEquals(9, $transcript['tcc']['grade']);
        $this->assertEquals(60, $transcript['tcc']['hours']);
        $this->assertSame('Tecnologia Educacional e Plataformas EAD - TEP', $transcript['turma_label']);
        foreach ($transcript['items'] as $item) {
            $this->assertSame('TEP/2026', $item->turma);
        }
        $this->assertSame('9,00', academic::format($transcript['tcc']['grade']));
        // Weight is the workload, not the maximum grade or the number of examiners.
        $this->assertEquals(60, course_hours::read([$c])[$c->id]);
    }
    public function test_missing_weight_or_grade_does_not_publish_partial_average_and_zero_grade_counts(): void {
        $this->resetAfterTest();
        $items = [(object)['ch' => 20, 'gradevalue' => 0], (object)['ch' => 40, 'gradevalue' => 9]];
        $this->assertEquals(6, academic::weighted($items));
        $items[0]->gradevalue = null;
        $this->assertNull(academic::weighted($items));
        $items[0]->gradevalue = 7;
        $items[0]->ch = 0;
        $this->assertNull(academic::weighted($items));
    }
}
