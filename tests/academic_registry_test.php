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
 * Lumen10 Certificates tests academic registry test.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/security_fixture.php');
require_once($GLOBALS['CFG']->libdir . '/upgradelib.php');
#[\PHPUnit\Framework\Attributes\CoversClass(academic_registry::class)]
final class academic_registry_test extends \advanced_testcase {
    use security_fixture;

    private function institution(string $kind = 'lato'): array {
        global $DB;
        [$course, $student, $c] = $this->fixture();
        $this->setAdminUser();
        $DB->set_field('piquetcert_program', 'kind', $kind, ['id' => $c->academicprogram]);
        foreach (['review', 'register', 'issue', 'cancel', 'audit'] as $a) {
            academic_registry::nominate($c, (int)$GLOBALS['USER']->id, $a, true, 'Nomeação sintética de autoridade institucional.');
        }
        $this->setUser($student);
        return [$course, $student, $c];
    }
    private function protocol($c, $student): int {
        $this->setUser($student);
        return academic_registry::request($c, $student->id, 'original', 'Pedido sintético de certificação institucional.');
    }
    private function registered(int $id, string $number = 'QA-REG-1'): void {
        global $DB;
        $request = $DB->get_record('piquetcert_request', ['id' => $id], '*', MUST_EXIST);
        $program = $DB->get_record('piquetcert_program', ['id' => $request->programid], '*', MUST_EXIST);
        $completion = userdate(academic_registry::configuration($program)['end'], '%d/%m/%Y', 99, false);
        $this->setAdminUser();
        academic_registry::decide($id, 'reviewing', 'Conferência sintética da solicitação acadêmica.');
        academic_registry::decide($id, 'approved', 'Requisitos sintéticos conferidos e aprovados.');
        academic_registry::register($id, ['number' => $number, 'book' => 'QA-BOOK', 'page' => 'QA-PAGE', 'signers' => 'Signatários sintéticos — sem validade documental',
            'completion' => $completion, 'faculty' => 'Disciplina sintética; 360h; Docente QA; Doutorado sintético',
            'verification' => 'Conferência de documentos sintéticos exclusiva de QA', 'reason' => 'Registro sintético de homologação, sem documento real.',
            'checked' => 1, 'signedchecked' => 1]);
    }
    private function pdfs(): array {
        global $USER, $CFG;
        require_once($CFG->libdir . '/pdflib.php');
        $pdf = new \pdf();
        $pdf->AddPage();
        $pdf->Write(0, 'DOCUMENTO SINTETICO — SEM VALIDADE ACADEMICA');
        $bytes = $pdf->Output('qa.pdf', 'S');
        $out = [];
        foreach ([1, 2] as $i) {
            $draft = file_get_unused_draft_itemid();
            get_file_storage()->create_file_from_string(['contextid' => \context_user::instance($USER->id)->id, 'component' => 'user', 'filearea' => 'draft',
                'itemid' => $draft, 'filepath' => '/', 'filename' => 'qa' . $i . '.pdf', 'mimetype' => 'application/pdf'], $bytes);
            $out[] = $draft;
        }return $out;
    }
    public function test_unconfigured_blocks_new_original_despite_approved_grade_policy(): void {
        global $DB;
        [, $s, $c] = $this->fixture();
        $DB->set_field('piquetcert', 'academicprogram', 0, ['id' => $c->id]);
        $c->academicprogram = 0;
        $this->denied(fn()=>issuance::get_or_create($c, $s->id), 'academicinstitutional');
        $this->assertEquals(0, $DB->count_records('piquetcert_issues'));
    }
    public function test_lato_student_can_only_request_and_duplicate_post_reuses_protocol(): void {
        global $DB;
        [, $s, $c] = $this->institution();
        $this->denied(fn()=>issuance::get_or_create($c, $s->id), 'academicinstitutional');
        $id = $this->protocol($c, $s);
        $this->assertEquals($id, $this->protocol($c, $s));
        $this->assertEquals(1, $DB->count_records('piquetcert_request'));
        $this->assertEquals(0, $DB->count_records('piquetcert_issues'));
    }
    public function test_technical_admin_has_no_implicit_academic_authority(): void {
        [, $s, $c] = $this->fixture();
        $this->setAdminUser();
        $p = academic_registry::program($c);
        $this->assertFalse(academic_registry::can($p, 'issue'));
        $this->denied(fn()=>academic_registry::require_authority($p, 'issue'), 'academicdenied');
    }
    public function test_recipient_cannot_submit_protocol_for_someone_else(): void {
        [, $s, $c] = $this->institution();
        $other = $this->getDataGenerator()->create_user();
        $this->denied(fn()=>academic_registry::request($c, $other->id, 'original', 'Tentativa sintética de troca do destinatário.'), 'academicdenied');
    }
    public function test_secretariat_cannot_skip_review_or_register_without_attestations(): void {
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->setAdminUser();
        $this->denied(fn()=>academic_registry::decide($id, 'approved', 'Tentativa sintética de pular a conferência.'), 'academicinvalid');
        $this->denied(fn()=>academic_registry::register($id, []), 'academicinvalid');
    }
    public static function registration_scopes(): array {
        return [[false], [true]];
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('registration_scopes')]
    public function test_registration_number_is_reserved_before_publication(bool $anotherprogram): void {
        global $DB;
        [$course, $student, $certificate] = $this->institution();
        $first = $this->protocol($certificate, $student);
        $this->registered($first, 'QA-RESERVED');
        $this->assertEquals(0, $DB->count_records('piquetcert_document'));
        if ($anotherprogram) {
            [$course, $other, $certificate] = $this->institution();
        } else {
            $other = $this->getDataGenerator()->create_user();
            $this->getDataGenerator()->enrol_user($other->id, $course->id, 'student');
            $grade = \grade_item::fetch(['courseid' => $course->id, 'itemtype' => 'manual']);
            $grade->update_final_grade($other->id, 70, 'registration-test');
            grade_regrade_final_grades($course->id);
        }
        $second = $this->protocol($certificate, $other);
        $this->denied(fn()=>$this->registered($second, 'QA-RESERVED'), 'academicduplicate');
        $this->assertSame('approved', $DB->get_field('piquetcert_request', 'status', ['id' => $second]));
        $this->assertEquals(1, $DB->count_records('piquetcert_request', ['status' => 'registered']));
    }
    public function test_different_institutions_can_reserve_the_same_registration_number(): void {
        global $DB;
        [, $student, $certificate] = $this->institution();
        $first = $this->protocol($certificate, $student);
        $this->registered($first, 'QA-INDEPENDENT');
        [, $student, $certificate] = $this->institution();
        $program = academic_registry::program($certificate);
        $config = academic_registry::configuration($program);
        $config['institutionid'] = 'OTHER-QA-INSTITUTION';
        $DB->set_field('piquetcert_program', 'configdata', json_encode($config), ['id' => $program->id]);
        $second = $this->protocol($certificate, $student);
        $this->registered($second, 'QA-INDEPENDENT');
        $this->assertEquals(2, $DB->count_records('piquetcert_request', ['status' => 'registered']));
    }
    public function test_reservation_has_a_database_unique_constraint_even_without_application_lock(): void {
        global $DB;
        [, $student, $certificate] = $this->institution();
        $first = $this->protocol($certificate, $student);
        $this->registered($first, 'QA-DB-UNIQUE');
        $request = $DB->get_record('piquetcert_request', ['id' => $first], '*', MUST_EXIST);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $request->registrationkey);
        unset($request->id);
        $request->status = 'approved';
        $this->expectException(\dml_write_exception::class);
        $DB->insert_record('piquetcert_request', $request);
    }
    public function test_registration_upgrade_backfills_legacy_metadata_idempotently(): void {
        global $DB;
        [, $student, $certificate] = $this->institution();
        $first = $this->protocol($certificate, $student);
        $this->registered($first, 'QA-MIGRATION');
        $key = $DB->get_field('piquetcert_request', 'registrationkey', ['id' => $first]);
        $DB->set_field('piquetcert_request', 'registrationkey', null, ['id' => $first]);
        registry_schema::upgrade_registration_keys();
        registry_schema::upgrade_registration_keys();
        $this->assertSame($key, $DB->get_field('piquetcert_request', 'registrationkey', ['id' => $first]));
    }
    public function test_registration_upgrade_refuses_legacy_duplicate_reservations(): void {
        global $DB;
        [, $student, $certificate] = $this->institution();
        $first = $this->protocol($certificate, $student);
        $this->registered($first, 'QA-MIGRATION-DUP');
        $request = $DB->get_record('piquetcert_request', ['id' => $first], '*', MUST_EXIST);
        unset($request->id);
        $request->registrationkey = null;
        $DB->insert_record('piquetcert_request', $request);
        $this->expectException(\upgrade_exception::class);
        registry_schema::upgrade_registration_keys();
    }
    public function test_student_cannot_approve_register_or_publish(): void {
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->denied(fn()=>academic_registry::decide($id, 'reviewing', 'Tentativa sintética sem autoridade acadêmica.'), 'academicdenied');
        $this->denied(fn()=>academic_registry::register($id, []), 'academicdenied');
        $this->denied(fn()=>academic_registry::publish($id, 0, 0), 'academicdenied');
    }
    public function test_publish_stores_distinct_signed_document_inputs_and_hashes(): void {
        global $DB;
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->registered($id);
        [$a, $b] = $this->pdfs();
        $issueid = academic_registry::publish($id, $a, $b);
        $doc = academic_registry::for_issue($issueid);
        $issue = $DB->get_record('piquetcert_issues', ['id' => $issueid]);
        $this->assertEquals('issued', $doc->status);
        $this->assertSame(64, strlen($doc->certificatehash));
        $this->assertTrue(academic_registry::public_valid($issue));
        $this->assertSame($doc->certificatehash, hash('sha256', academic_registry::official_file($issue)->get_content()));
        $this->assertSame($doc->transcripthash, hash('sha256', academic_registry::official_file($issue, 'transcript.pdf')->get_content()));
        $this->assertEquals($issueid, academic_registry::publish($id, $a, $b));
        $this->assertEquals(1, $DB->count_records('piquetcert_issues'));
    }
    public function test_missing_files_do_not_publish_and_do_not_create_issue(): void {
        global $DB;
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->registered($id);
        $this->denied(fn()=>academic_registry::publish($id, 0, 0), 'academicfiles');
        $this->assertEquals(0, $DB->count_records('piquetcert_issues'));
    }
    public function test_new_bad_grade_after_approval_blocks_publication(): void {
        global $DB;
        [$course, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->registered($id);
        $item = $DB->get_record('grade_items', ['courseid' => $course->id, 'itemtype' => 'manual']);
        $g = \grade_item::fetch(['id' => $item->id]);
        $g->update_final_grade($s->id, 60, 'regulatory-test');
        grade_regrade_final_grades($course->id);
        [$a, $b] = $this->pdfs();
        $this->denied(fn()=>academic_registry::publish($id, $a, $b), 'issuancepending');
        $this->assertEquals(0, $DB->count_records('piquetcert_issues'));
    }
    public function test_graduation_and_stricto_cannot_be_published_as_common_pdf(): void {
        global $DB;
        [, $s, $c] = $this->institution('graduacao');
        $id = $this->protocol($c, $s);
        $this->registered($id);
        [$a, $b] = $this->pdfs();
        $this->denied(fn()=>academic_registry::publish($id, $a, $b), 'academicexternal');
        $DB->set_field('piquetcert_program', 'kind', 'stricto', ['id' => $c->academicprogram]);
        $this->denied(fn()=>academic_registry::publish($id, $a, $b), 'academicexternal');
        $this->assertEquals(0, $DB->count_records('piquetcert_issues'));
    }
    public function test_reissue_preserves_original_and_marks_it_substituted(): void {
        global $DB;
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->registered($id);
        [$a, $b] = $this->pdfs();
        $first = academic_registry::publish($id, $a, $b);
        $old = $DB->get_record('piquetcert_issues', ['id' => $first]);
        $bytes = academic_registry::official_file($old)->get_content();
        $this->setUser($s);
        $r = academic_registry::request($c, $s->id, 'reissue', 'Correção sintética formal de dados do titular.');
        $this->registered($r, 'QA-REG-2');
        [$a, $b] = $this->pdfs();
        $second = academic_registry::publish($r, $a, $b);
        $new = academic_registry::for_issue($second);
        $this->assertEquals(2, $new->via);
        $this->assertEquals($first, $new->previousissueid);
        $this->assertSame('substituted', academic_registry::for_issue($first)->status);
        $this->assertFalse(academic_registry::public_valid($old));
        $stored = get_file_storage()->get_file(\context_system::instance()->id, 'mod_piquetcert', 'official', $first, '/', 'certificate.pdf');
        $this->assertSame($bytes, $stored->get_content());
        $this->assertEquals(2, $DB->count_records('piquetcert_issues'));
        $this->setUser($s);
        $this->assertEquals($second, issuance::existing($c, $s->id)->id);
    }
    public function test_cancellation_does_not_delete_official_document(): void {
        global $DB;
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->registered($id);
        [$a, $b] = $this->pdfs();
        $issueid = academic_registry::publish($id, $a, $b);
        academic_registry::cancel($c, $issueid, 'Cancelamento sintético por procedimento administrativo.');
        $issue = $DB->get_record('piquetcert_issues', ['id' => $issueid]);
        $this->assertFalse(academic_registry::public_valid($issue));
        $this->assertEquals(1, $DB->count_records('piquetcert_issues'));
        $this->denied(fn()=>academic_registry::official_file($issue), 'certificaterevoked');
    }
    public function test_corrupt_file_blocks_download_without_silent_regeneration(): void {
        global $DB;
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->registered($id);
        [$a, $b] = $this->pdfs();
        $issueid = academic_registry::publish($id, $a, $b);
        $issue = $DB->get_record('piquetcert_issues', ['id' => $issueid]);
        academic_registry::official_file($issue)->delete();
        $this->denied(fn()=>academic_registry::official_file($issue), 'academiccorrupt');
        $this->assertEquals(1, $DB->count_records('piquetcert_issues'));
    }
    public function test_common_first_issue_is_global_to_program_across_activities(): void {
        global $DB;
        [$course, $s, $c] = $this->fixture();
        $first = issuance::get_or_create($c, $s->id);
        $this->setAdminUser();
        $another = $this->getDataGenerator()->create_module('piquetcert', ['course' => $course->id]);
        academic_registry::bind($another, $c->academicprogram, 'Vinculação sintética da mesma formação e turma.');
        $this->setUser($s);
        $GLOBALS['PAGE'] = new \moodle_page();
        $second = issuance::get_or_create($another, $s->id);
        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(1, $DB->count_records('piquetcert_issues'));
    }
    public function test_authority_revocation_removes_access_even_for_site_admin(): void {
        [, $s, $c] = $this->institution();
        $this->setAdminUser();
        $p = academic_registry::program($c);
        $this->assertTrue(academic_registry::can($p, 'issue'));
        academic_registry::nominate($c, (int)$GLOBALS['USER']->id, 'issue', false, 'Revogação sintética de autoridade acadêmica.');
        $this->assertFalse(academic_registry::can($p, 'issue'));
    }
    public function test_changed_policy_requires_new_academic_approval(): void {
        global $DB;
        [$course, $s, $c] = $this->fixture();
        $this->setAdminUser();
        $policy = json_decode($c->certpolicy, true);
        $policy['minimum'] = 7.5;
        $DB->set_field('piquetcert', 'certpolicy', json_encode($policy), ['id' => $c->id]);
        $c = $DB->get_record('piquetcert', ['id' => $c->id]);
        $this->assertNotEmpty(academic_registry::pending($c, $s->id));
        $this->denied(fn()=>academic_registry::enable($c, true, 'Tentativa sintética com uma política antiga.', str_repeat('0', 64), 1), 'academicinvalid');
    }
    public function test_draft_edit_cannot_reinterpret_a_reserved_original(): void {
        global $DB;
        [, $s, $c] = $this->fixture();
        issuance::get_or_create($c, $s->id);
        $this->setAdminUser();
        academic_registry::enable($c, false, 'Suspensão sintética para revisão da configuração.');
        $p = academic_registry::program($c);
        $data = academic_registry::configuration($p) + ['kind' => 'lato', 'categoryid' => $p->categoryid, 'reason' => 'Tentativa sintética de alterar o regime de um original.'];
        $this->denied(fn()=>academic_registry::edit_program($c, $data), 'academicimmutable');
    }
    public function test_audit_chain_detects_record_tampering(): void {
        global $DB;
        [, $s, $c] = $this->fixture();
        $this->assertTrue(academic_registry::verify_audit((int)$c->academicprogram));
        $row = $DB->get_record_sql('SELECT * FROM {piquetcert_audit} WHERE programid=? ORDER BY id', [$c->academicprogram], IGNORE_MULTIPLE);
        $DB->set_field('piquetcert_audit', 'metadata', '{"tampered":true}', ['id' => $row->id]);
        $this->assertFalse(academic_registry::verify_audit((int)$c->academicprogram));
    }
    public function test_authority_does_not_cross_institutions_in_the_same_category(): void {
        global $DB;
        [$course, $s, $c] = $this->institution();
        $this->setAdminUser();
        $other = $this->getDataGenerator()->create_module('piquetcert', ['course' => $course->id]);
        academic_registry::create_program($other, ['kind' => 'livre', 'categoryid' => $course->category, 'name' => 'Segunda instituição sintética',
            'institution' => 'Instituição B', 'institutionid' => 'QA-INSTITUTION-B', 'cohort' => 'QA-B', 'hours' => 10,
            'start' => time() - 864000, 'end' => time() - 86400, 'reason' => 'Configuração isolada da segunda instituição.']);
        $this->assertTrue(academic_registry::can(academic_registry::program($c), 'issue'));
        $this->assertFalse(academic_registry::can(academic_registry::program($other), 'issue'));
    }
    public function test_invalid_hours_do_not_create_orphan_program(): void {
        global $DB;
        [$course, $s, $c] = $this->fixture();
        $this->setAdminUser();
        $other = $this->getDataGenerator()->create_module('piquetcert', ['course' => $course->id]);
        $before = $DB->count_records('piquetcert_program');
        $this->denied(fn()=>academic_registry::create_program($other, ['kind' => 'livre', 'categoryid' => $course->category, 'name' => 'Inválido',
            'institution' => 'Instituição sintética', 'institutionid' => 'QA-B', 'cohort' => 'QA-INVALID', 'hours' => '360abc',
            'start' => time() - 864000, 'end' => time() - 86400, 'reason' => 'Teste de entrada numérica inválida.']), 'academicinvalid');
        $this->assertEquals($before, $DB->count_records('piquetcert_program'));
    }
    public function test_privacy_erasure_cannot_break_registered_document(): void {
        global $DB;
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->registered($id);
        [$a, $b] = $this->pdfs();
        $issueid = academic_registry::publish($id, $a, $b);
        $context = issuance::context($c);
        $this->denied(fn()=>\mod_piquetcert\privacy\provider::delete_data_for_all_users_in_context($context), 'retainedofficialrecords');
        $this->assertTrue($DB->record_exists('piquetcert_issues', ['id' => $issueid]));
    }
    public function test_only_explicit_auditor_can_consult_cancelled_historical_file(): void {
        global $DB;
        [, $s, $c] = $this->institution();
        $id = $this->protocol($c, $s);
        $this->registered($id);
        [$a, $b] = $this->pdfs();
        $iid = academic_registry::publish($id, $a, $b);
        $issue = $DB->get_record('piquetcert_issues', ['id' => $iid]);
        $hash = academic_registry::for_issue($iid)->certificatehash;
        academic_registry::cancel($c, $iid, 'Cancelamento sintético para conferência de arquivo.');
        $this->assertSame($hash, hash('sha256', academic_registry::archive_file($issue, 'certificate.pdf', 'Consulta sintética da auditoria institucional.')->get_content()));
        $this->setUser($s);
        $this->denied(fn()=>academic_registry::archive_file($issue, 'certificate.pdf', 'Tentativa sintética sem autoridade de auditoria.'), 'academicdenied');
    }
    public function test_lato_dashboard_directs_to_protocol_instead_of_automatic_issue(): void {
        [$course, $student, $c] = $this->institution();
        $cm = get_coursemodule_from_instance('piquetcert', $c->id);
        $data = \mod_piquetcert\output\dashboard::data($c, $course, $cm, false, 'single', 0);
        $this->assertFalse($data['eligible']);
        $this->assertTrue($data['institutional']);
        $this->assertSame(get_string('institutionalprocessing', 'mod_piquetcert'), $data['status']);
    }
}
