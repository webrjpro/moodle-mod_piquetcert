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
 * Lumen10 Certificates tests security fixture.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();
require_once($GLOBALS['CFG']->libdir . '/gradelib.php');
require_once($GLOBALS['CFG']->libdir . '/completionlib.php');
trait security_fixture {
    private function assessed($course, $student, float $value = 70): \grade_item {
        $item = new \grade_item(['courseid' => $course->id, 'itemtype' => 'manual', 'itemname' => 'Avaliação oficial',
            'gradetype' => GRADE_TYPE_VALUE, 'grademin' => 0, 'grademax' => 100], false);
        $item->insert();
        $item->update_final_grade($student->id, $value, 'certification-tests');
        grade_regrade_final_grades($course->id);
        return $item;
    }
    private function publish($certificate, $course, array $changes = []): \stdClass {
        global $DB, $USER;
        $actor = clone $USER;
        $this->setAdminUser();
        $input = ['enabled' => 1, 'courses' => [(int)$course->id], 'minimum' => 7, 'allgrades' => 1,
            'completion' => 0, 'tccrequired' => 0, 'attendancerequired' => 0, 'documentsrequired' => 0,
            'reason' => 'Configuração sintética dos critérios de certificação.'];
        certification_policy::save($certificate, array_replace($input, $changes));
        $updated = $DB->get_record('piquetcert', ['id' => $certificate->id], '*', MUST_EXIST);
        if (!empty($updated->academicprogram)) {
            academic_registry::enable($updated, true, 'Revisão sintética explícita da política acadêmica alterada.');
        }
        $this->setUser($actor);
        $fresh = $DB->get_record('piquetcert', ['id' => $certificate->id], '*', MUST_EXIST);
        $fresh->cmid = get_coursemodule_from_instance('piquetcert', $fresh->id)->id;
        return $fresh;
    }
    private function fixture(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $g = $this->getDataGenerator();
        $course = $g->create_course(['enablecompletion' => 1]);
        $student = $g->create_user();
        $teacher = $g->create_user();
        $g->enrol_user($student->id, $course->id, 'student');
        $g->enrol_user($teacher->id, $course->id, 'editingteacher');
        $c = $g->create_module('piquetcert', ['course' => $course->id, 'source_mode' => 'course', 'min_grade' => 0, 'min_attendance' => 0]);
        $item = $this->assessed($course, $student);
        $c = $this->publish($c, $course);
        academic_registry::create_program($c, ['kind' => 'livre', 'categoryid' => $course->category, 'name' => 'Formação sintética — QA',
            'institution' => 'Instituição sintética de testes', 'institutionid' => 'QA-INSTITUTION', 'cohort' => 'QA-' . $course->id,
            'hours' => 360, 'start' => time() - 864000, 'end' => time() - 86400, 'accreditation' => 'Ato fictício exclusivo do teste',
            'partners' => '', 'reason' => 'Configuração sintética expressamente autorizada.']);
        academic_registry::nominate($c, (int)$GLOBALS['USER']->id, 'director', true, 'Nomeação sintética para gestão acadêmica.');
        academic_registry::enable($c, true, 'Política sintética revisada e autorizada.');
        $this->setUser($student);
        return [$course, $student, $c, $item, $teacher];
    }
    private function attendance_fixture($course, $student, $teacher, float $ratio = 1): array {
        if (!\core_component::get_plugin_directory('mod', 'attendance')) {
            $this->markTestSkipped('Optional Attendance integration is not installed.');
        }
        global $DB;
        $actor = clone $GLOBALS['USER'];
        $this->setAdminUser();
        $a = $this->getDataGenerator()->create_module('attendance', ['course' => $course->id, 'grade' => 0]);
        $status = $DB->get_record_sql('SELECT * FROM {attendance_statuses} WHERE attendanceid=? AND deleted=0 ORDER BY grade DESC', [$a->id], IGNORE_MULTIPLE);
        if ($ratio !== 1.0) {
            $status->id = $DB->insert_record('attendance_statuses', (object)['attendanceid' => $a->id,
                'acronym' => 'Q', 'description' => 'Status sintético', 'grade' => $status->grade * $ratio, 'setnumber' => 0]);
        }
        $sid = $DB->insert_record('attendance_sessions', (object)['attendanceid' => $a->id,
            'sessdate' => time() - 7200, 'duration' => 3600, 'description' => 'Sessão sintética']);
        $lid = $DB->insert_record('attendance_log', (object)['sessionid' => $sid, 'studentid' => $student->id,
            'statusid' => $status->id, 'takenby' => $teacher->id, 'timetaken' => time() - 1000]);
        $this->setUser($actor);
        return [$a, $sid, $lid];
    }
    private function document_fixture($course, $student, string $status = 'arquivado'): array {
        if (!\core_component::get_plugin_directory('local', 'lumen10_prontuario')) {
            $this->markTestSkipped('Optional academic record integration is not installed.');
        }
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/lumen10_prontuario/lib.php');
        $actor = clone $GLOBALS['USER'];
        $this->setUser($student);
        $p = local_lumen10_prontuario_get_or_create_processo($student->id, $course->category, $course->id);
        $data = local_lumen10_prontuario_get_dados($p->id, $student->id);
        foreach (['cpf', 'rg_cnh', 'data_nasc', 'telefone', 'endereco', 'cidade', 'uf', 'cep'] as $key) {
            $data->$key = 'QA';
        }
        $data->uf = 'SP';
        $DB->update_record('local_lumen10_prontuario_dados', $data);
        $bytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
        $docs = [];
        foreach (local_lumen10_prontuario_get_pastas($p->id) as $folder => $config) {
            foreach ($config['tipos_permitidos'] as $type => $spec) {
                if ($spec['ativo'] && $spec['obrigatorio']) {
                    $docs[] = local_lumen10_prontuario_adicionar_doc(
                        $p->id,
                        $student->id,
                        $folder,
                        $type,
                        $spec['titulo'],
                        1,
                        ['filename' => $type . '.pdf', 'filecontent' => $bytes, 'filesize' => strlen($bytes), 'mimetype' => 'application/pdf']
                    );
                }
            }
        }
        $DB->set_field('local_lumen10_prontuario_processo', 'status', $status, ['id' => $p->id]);
        $this->setUser($actor);
        return [$p, $docs];
    }
    private function denied(callable $action, string $code = 'issuancepending'): void {
        try {
            $action();
            $this->fail('An unauthorised certificate operation was allowed');
        } catch (\moodle_exception $e) {
            $this->assertSame($code, $e->errorcode);
        }
    }
}
