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
 * Lumen10 Certificates tests issuance test.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/security_fixture.php');
#[\PHPUnit\Framework\Attributes\CoversClass(issuance::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(certification_policy::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(security::class)]
final class issuance_test extends \advanced_testcase {
    use security_fixture;

    public static function grade_denials(): array {
        return array_combine(
            ['6.99', 'absent', 'hidden', 'unrecalculated', 'removed', 'masked-by-average'],
            array_map(fn($x) => [$x], ['6.99', 'absent', 'hidden', 'unrecalculated', 'removed', 'masked-by-average'])
        );
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('grade_denials')]
    public function test_grade_bypass_is_denied(string $mode): void {
        global $DB;
        [$course, $s, $c, $item] = $this->fixture();
        if ($mode === '6.99') {
            $item->update_final_grade($s->id, 69.9, 'test');
            grade_regrade_final_grades($course->id);
        }
        if ($mode === 'absent') {
            $DB->set_field('grade_grades', 'finalgrade', null, ['itemid' => $item->id, 'userid' => $s->id]);
        }
        if ($mode === 'hidden') {
            $DB->set_field('grade_items', 'hidden', 1, ['id' => $item->id]);
        }
        if ($mode === 'unrecalculated') {
            $DB->set_field('grade_items', 'needsupdate', 1, ['id' => $item->id]);
        }
        if ($mode === 'removed') {
            $DB->delete_records('grade_items', ['id' => $item->id]);
        }
        if ($mode === 'masked-by-average') {
            $item->update_final_grade($s->id, 60, 'test');
            $this->assessed($course, $s, 100);
            $c = $this->publish($c, $course);
        }
        $this->denied(fn()=>issuance::get_or_create($c, $s->id));
        $this->assertEquals(0, $DB->count_records('piquetcert_issues'));
    }
    public function test_exactly_seven_allows_idempotent_random_issue_with_official_snapshot(): void {
        global $DB;
        [, $s, $c] = $this->fixture();
        $this->assertSame([], issuance::pending($c, $s->id));
        $a = issuance::get_or_create($c, $s->id);
        $b = issuance::get_or_create($c, $s->id);
        $this->assertEquals($a->id, $b->id);
        $this->assertEquals(1, $DB->count_records('piquetcert_issues'));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{8}-[a-f0-9-]{27}$/', $a->code);
        $x = json_decode($a->snapshotdata, true);
        $this->assertArrayHasKey('evidencehash', $x);
        $this->assertEquals(7, $x['transcript']['items'][0]['gradevalue']);
    }
    public function test_missing_or_invalid_policy_denies_new_issue(): void {
        global $DB;
        [, $s, $c] = $this->fixture();
        foreach ([null, '{invalid json'] as $value) {
            $DB->set_field('piquetcert', 'certpolicy', $value, ['id' => $c->id]);
            $this->denied(fn()=>issuance::get_or_create($c, $s->id));
        }
    }
    public function test_fresh_disabled_policy_overrules_stale_eligible_object(): void {
        [$course, $s, $c] = $this->fixture();
        $this->publish($c, $course, ['enabled' => 0]);
        $this->denied(fn()=>issuance::get_or_create($c, $s->id));
    }
    public function test_unenrolled_required_module_cannot_disappear(): void {
        [$course, $s, $c] = $this->fixture();
        $second = $this->getDataGenerator()->create_course();
        $c = $this->publish($c, $course, ['courses' => [$course->id, $second->id]]);
        $this->denied(fn()=>issuance::get_or_create($c, $s->id));
    }
    public function test_other_and_suspended_recipient_are_denied(): void {
        global $DB;
        [, $s, $c] = $this->fixture();
        $other = $this->getDataGenerator()->create_user();
        $this->denied(fn()=>issuance::require_recipient($c, $other->id), 'recipientinvalid');
        $DB->set_field('user', 'suspended', 1, ['id' => $s->id]);
        $this->denied(fn()=>issuance::get_or_create($c, $s->id), 'recipientinvalid');
    }
    public function test_manager_cannot_issue_hidden_activity_for_student(): void {
        global $DB;
        [, $s, $c] = $this->fixture();
        $this->setAdminUser();
        $DB->set_field('course_modules', 'visible', 0, ['id' => $c->cmid]);
        rebuild_course_cache($c->course, true);
        $this->denied(fn()=>issuance::get_or_create($c, $s->id), 'recipientinvalid');
    }
    public function test_student_cannot_publish_hold_or_release(): void {
        [$course, $s, $c] = $this->fixture();
        $this->denied(fn()=>certification_policy::save($c, ['courses' => [$course->id]]), 'nopermissions');
        $this->denied(fn()=>security::hold($c, $s->id, 'Justificativa falsa do aluno.'), 'nopermissions');
        $this->denied(fn()=>security::release($c, 123, 'Liberação falsa do aluno.'), 'nopermissions');
    }
    public function test_teacher_cannot_change_manager_policy(): void {
        [$course, , $c, , $t] = $this->fixture();
        $this->setUser($t);
        $this->denied(fn()=>certification_policy::save($c, ['courses' => [$course->id]]), 'nopermissions');
    }
    public function test_hold_blocks_existing_record_then_release_keeps_code(): void {
        [, $s, $c] = $this->fixture();
        $issue = issuance::get_or_create($c, $s->id);
        $this->setAdminUser();
        $hold = security::hold($c, $s->id, 'Violação sintética em análise.');
        $this->setUser($s);
        $this->denied(fn()=>issuance::get_or_create($c, $s->id), 'securityheld');
        $this->assertEquals($issue->code, issuance::existing($c, $s->id)->code);
        $this->setAdminUser();
        security::release($c, $hold, 'Análise concluída pela gestão.');
        $this->setUser($s);
        $this->assertEquals($issue->id, issuance::get_or_create($c, $s->id)->id);
    }
    public function test_global_hold_survives_personal_release(): void {
        [, $s, $c] = $this->fixture();
        $this->setAdminUser();
        security::hold($c, 0, 'Toda a formação está em análise.');
        $h = security::hold($c, $s->id, 'Análise individual complementar.');
        security::release($c, $h, 'Análise individual encerrada.');
        $this->setUser($s);
        $this->denied(fn()=>issuance::get_or_create($c, $s->id), 'securityheld');
    }
    public function test_revocation_is_not_undone_by_hold_release(): void {
        global $DB;
        [, $s, $c] = $this->fixture();
        $issue = issuance::get_or_create($c, $s->id);
        $DB->set_field('piquetcert_issues', 'revokedat', time(), ['id' => $issue->id]);
        $this->setAdminUser();
        $h = security::hold($c, $s->id, 'Análise de documento revogado.');
        security::release($c, $h, 'Bloqueio temporário retirado.');
        $this->setUser($s);
        $this->denied(fn()=>issuance::get_or_create($c, $s->id), 'certificaterevoked');
    }
    public function test_rule_changes_do_not_duplicate_historical_issue(): void {
        [$course, $s, $c] = $this->fixture();
        $issue = issuance::get_or_create($c, $s->id);
        $this->publish($c, $course, ['minimum' => 10]);
        $this->assertEquals($issue->id, issuance::get_or_create($c, $s->id)->id);
    }
    public static function attendance_denials(): array {
        return array_map(fn($x)=>[$x], ['self', 'other', 'future', 'removed', 'duplicate', 'low', 'unmarked']);
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('attendance_denials')]
    public function test_attendance_bypass_is_denied(string $mode): void {
        global $DB;
        [$course, $s, $c, , $t] = $this->fixture();
        [$a, $sid, $lid] = $this->attendance_fixture($course, $s, $mode === 'self' ? $s : $t, $mode === 'low' ? .74 : 1);
        $c = $this->publish($c, $course, ['attendancerequired' => 1, 'attendancecms' => [$a->cmid]]);
        if ($mode === 'other') {
            $DB->set_field('attendance_log', 'studentid', $t->id, ['id' => $lid]);
        }
        if ($mode === 'future') {
            $DB->set_field('attendance_sessions', 'sessdate', time() + 3600, ['id' => $sid]);
        }
        if ($mode === 'removed') {
            $DB->delete_records('attendance_sessions', ['id' => $sid]);
        }
        if ($mode === 'unmarked') {
            $DB->delete_records('attendance_log', ['id' => $lid]);
        }
        if ($mode === 'duplicate') {
            $log = $DB->get_record('attendance_log', ['id' => $lid]);
            unset($log->id);
            $DB->insert_record('attendance_log', $log);
        }
        $this->denied(fn()=>issuance::get_or_create($c, $s->id));
    }
    public function test_teacher_validated_seventy_five_percent_unlocks(): void {
        [$course, $s, $c, , $t] = $this->fixture();
        [$a] = $this->attendance_fixture($course, $s, $t, .75);
        $c = $this->publish($c, $course, ['attendancerequired' => 1, 'attendancecms' => [$a->cmid]]);
        $this->assertSame([], issuance::pending($c, $s->id));
        $this->assertNotEmpty(issuance::get_or_create($c, $s->id));
    }
    public function test_completion_is_required_and_then_unlocks(): void {
        [$course, $s, $c] = $this->fixture();
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $c = $this->publish($c, $course, ['completion' => 1]);
        $this->denied(fn()=>issuance::get_or_create($c, $s->id));
        (new \completion_info($course))->update_state(get_coursemodule_from_id('page', $page->cmid), COMPLETION_COMPLETE, $s->id);
        $this->assertSame([], issuance::pending($c, $s->id));
    }
    public static function document_cases(): array {
        return array_map(fn($x)=>[$x], ['valid', 'missing', 'pending', 'hash', 'file', 'draft', 'new-required', 'missing-cep']);
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('document_cases')]
    public function test_document_controls(string $mode): void {
        global $DB;
        [$course, $s, $c] = $this->fixture();
        [$p, $docs] = $this->document_fixture($course, $s, $mode === 'draft' ? 'rascunho' : 'arquivado');
        $c = $this->publish($c, $course, ['documentsrequired' => 1, 'documentcategories' => [$course->category]]);
        if ($mode === 'missing') {
            $DB->delete_records('local_lumen10_prontuario_docs', ['id' => $docs[0]]);
        }
        if ($mode === 'missing-cep') {
            $DB->set_field('local_lumen10_prontuario_dados', 'cep', '', ['processoid' => $p->id]);
        }
        if ($mode === 'pending') {
            $DB->insert_record('local_lumen10_prontuario_pendencias', (object)['processoid' => $p->id, 'categoria' => 'pessoal', 'status' => 'aberta', 'item_afetado' => 'Documento', 'motivo' => 'Pendência sintética']);
        }
        if ($mode === 'hash') {
            $DB->set_field('local_lumen10_prontuario_docs', 'filehash', str_repeat('a', 64), ['id' => $docs[0]]);
        }
        if ($mode === 'file') {
            get_file_storage()->get_file_by_id($DB->get_field('local_lumen10_prontuario_docs', 'fileid', ['id' => $docs[0]]))->delete();
        }
        if ($mode === 'new-required') {
            $types = \local_lumen10_prontuario\document_types::global_types();
            $types['outros']['certificado_novo'] = ['titulo' => 'Novo requisito', 'obrigatorio' => 1, 'ativo' => 1];
            set_config('documenttypes', json_encode($types), 'local_lumen10_prontuario');
        }
        if ($mode === 'valid') {
            $this->assertSame([], issuance::pending($c, $s->id));
            $this->assertNotEmpty(issuance::get_or_create($c, $s->id));
        } else {
            $this->denied(fn()=>issuance::get_or_create($c, $s->id));
        }
    }
    public function test_low_threshold_and_empty_tcc_cannot_be_approved(): void {
        [$course, , $c] = $this->fixture();
        $this->setAdminUser();
        $input = ['enabled' => 1, 'courses' => [$course->id], 'reason' => 'Justificativa sintética de configuração.', 'minimum' => 6.9];
        $this->denied(fn()=>certification_policy::save($c, $input), 'policyminimum');
        $input['minimum'] = 7;
        $input['tccrequired'] = 1;
        $this->denied(fn()=>certification_policy::save($c, $input), 'policysources');
    }
    public static function tcc_cases(): array {
        return array_map(fn($x)=>[$x], ['valid7', 'grade699', 'unfinished', 'other-owner', 'missing-file', 'correction']);
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('tcc_cases')]
    public function test_tcc_requires_real_approved_final_version_and_minimum_grade(string $mode): void {
        if (!\core_component::get_plugin_directory('mod', 'lumen10tcc')) {
            $this->markTestSkipped('Optional capstone integration is not installed.');
        }
        global$DB;
        [$course, $s, $c, , $teacher] = $this->fixture();
        $this->setAdminUser();
        $data = ['course' => $course->id, 'completion' => 2, 'completionapproved' => 1];
        foreach (['proposal', 'orientation', 'board', 'defence', 'minutes', 'signatures', 'archive', 'notifications'] as $off) {
            $data['feature_' . $off] = 0;
        }
        $a = $this->getDataGenerator()->create_module('lumen10tcc', $data);
        $this->setUser($s);
        $p = \mod_lumen10tcc\workflow::save((int)$a->id, 0, ['title' => 'TCC sintético', 'theme' => 'Educação', 'researchline' => 'Educação', 'problem' => 'Problema sintético']);
        \mod_lumen10tcc\workflow::submit((int)$p->id);
        $p = \mod_lumen10tcc\access::project((int)$p->id);
        $v = \mod_lumen10tcc\documents::upload($p, 'final', 'final.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
        $this->setUser($teacher);
        \mod_lumen10tcc\workflow::complete((int)$p->id, (int)$v->id, 7);
        grade_regrade_final_grades($course->id);
        $this->setUser($s);
        $c = $this->publish($c, $course, ['tccrequired' => 1, 'tcccms' => [$a->cmid]]);
        if ($mode === 'grade699') {
            $DB->set_field('lumen10tcc_project', 'finalgrade', 6.99, ['id' => $p->id]);
        }
        if ($mode === 'unfinished') {
            $DB->set_field('lumen10tcc_project', 'status', 'finalsubmitted', ['id' => $p->id]);
        }
        if ($mode === 'other-owner') {
            $DB->set_field('lumen10tcc_member', 'userid', $teacher->id, ['projectid' => $p->id]);
        }
        if ($mode === 'missing-file') {
            \mod_lumen10tcc\documents::file($DB->get_record('lumen10tcc_version', ['id' => $v->id]))->delete();
        }
        if ($mode === 'correction') {
            $DB->insert_record('lumen10tcc_correction', (object)['projectid' => $p->id, 'note' => 'Correção sintética', 'source' => 'review', 'approvedby' => 0]);
        }
        if ($mode === 'valid7') {
            $this->assertSame([], issuance::pending($c, $s->id));
            $this->assertNotEmpty(issuance::get_or_create($c, $s->id));
        } else {
            $this->denied(fn()=>issuance::get_or_create($c, $s->id));
        }
    }
}
