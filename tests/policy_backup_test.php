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
 * Lumen10 Certificates tests policy backup test.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/security_fixture.php');
#[\PHPUnit\Framework\Attributes\CoversClass(certification_policy::class)]
#[\PHPUnit\Framework\Attributes\Group('mod_piquetcert')]
final class policy_backup_test extends \advanced_testcase {
    use security_fixture;

    public function test_portuguese_decimal_threshold_and_disabled_component(): void {
        global $DB;
        [$course, $s, $c] = $this->fixture();
        $c = $this->publish($c, $course, ['minimum' => '7,5']);
        $this->assertSame(7.5, certification_policy::decode($c)['minimum']);
        $this->denied(fn() => issuance::get_or_create($c, $s->id));
        $DB->set_field('modules', 'visible', 0, ['name' => 'piquetcert']);
        $this->denied(fn() => issuance::get_or_create($c, $s->id), 'recipientinvalid');
    }
    public function test_malformed_policy_flag_cannot_disable_a_requirement(): void {
        [$course, $s, $c] = $this->fixture();
        $p = certification_policy::decode($c);
        $p['tccrequired'] = null;
        $c->certpolicy = json_encode($p);
        $this->assertNull(certification_policy::decode($c));
        $this->setAdminUser();
        $this->denied(fn() => certification_policy::save($c, ['courses' => [$course->id], 'allgrades' => 0,
            'reason' => 'Tentativa sintética de ignorar as notas individuais.']), 'policyinvalid');
    }
    public function test_erasing_manager_identity_preserves_students_security_hold(): void {
        global $DB;
        [$course, $s, $c] = $this->fixture();
        $this->setAdminUser();
        $hold = security::hold($c, $s->id, 'Investigação sintética da certificação.');
        $context = issuance::context($c);
        \mod_piquetcert\privacy\provider::delete_data_for_user(new \core_privacy\local\request\approved_contextlist(
            get_admin(),
            'mod_piquetcert',
            [$context->id]
        ));
        $this->assertTrue(security::held($c->id, $s->id));
        $this->assertEquals(0, $DB->get_field('piquetcert_holds', 'blockedby', ['id' => $hold]));
        $this->assertEquals($s->id, $DB->get_field('piquetcert_holds', 'userid', ['id' => $hold]));
    }
    public function test_native_backup_restores_holds_and_requires_policy_reapproval(): void {
        global $CFG, $DB, $USER;
        [$course, $s, $c] = $this->fixture();
        $issue = issuance::get_or_create($c, $s->id);
        $this->setAdminUser();
        security::hold($c, $s->id, 'Investigação individual sintética mantida na cópia.');
        security::hold($c, 0, 'Investigação geral sintética mantida na cópia.');
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(true);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();
        $copyid = \restore_dbops::create_new_course($course->fullname, $course->shortname . '_copy', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $copyid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        $copy = $DB->get_record('piquetcert', ['course' => $copyid], '*', MUST_EXIST);
        $this->assertNull($copy->certpolicy);
        $this->assertEquals(2, $DB->count_records('piquetcert_holds', ['piquetcertid' => $copy->id, 'active' => 1]));
        $this->assertTrue(security::held($copy->id, $s->id));
        $this->assertEquals(1, $DB->count_records('piquetcert_issues', ['code' => $issue->code]));
        $this->assertEquals($issue->code, issuance::existing($c, $s->id)->code);
    }
    public function test_ordinary_activity_deletion_preserves_security_investigation(): void {
        global $DB, $CFG;
        [$course, $s, $c] = $this->fixture();
        $this->setAdminUser();
        security::hold($c, $s->id, 'Investigação que não pode desaparecer ao excluir a atividade.');
        require_once($CFG->dirroot . '/mod/piquetcert/lib.php');
        $this->denied(fn() => piquetcert_delete_instance($c->id), 'retainedofficialrecords');
        $this->assertTrue($DB->record_exists('piquetcert', ['id' => $c->id]));
        $this->assertTrue(security::held($c->id, $s->id));
    }
    public static function activity_documents(): array {
        return [['valid'], ['missing-file'], ['pending']];
    }
    #[\PHPUnit\Framework\Attributes\DataProvider('activity_documents')]
    public function test_activity_prontuario_documents_are_also_verified(string $mode): void {
        global $DB, $CFG;
        [$course, $s, $c] = $this->fixture();
        $this->setAdminUser();
        if (!\core_component::get_plugin_directory('mod', 'lumen10prontuario')) {
            $this->markTestSkipped('Optional academic record activity integration is not installed.');
        }
        require_once($CFG->dirroot . '/mod/lumen10prontuario/lib.php');
        $a = $this->getDataGenerator()->create_module('lumen10prontuario', ['course' => $course->id]);
        $ctx = \context_module::instance($a->cmid);
        $this->setUser($s);
        $p = lumen10prontuario_get_or_create_processo($a->id, $s->id, $course->id);
        $data = lumen10prontuario_get_dados($p->id, $s->id);
        foreach (['cpf', 'rg_cnh', 'data_nasc', 'telefone', 'endereco', 'cidade', 'uf', 'cep'] as $key) {
            $data->$key = 'QA';
        }
        $DB->update_record('lumen10prontuario_dados', $data);
        $docs = [];
        foreach (lumen10prontuario_get_pastas($p->id) as $folder => $config) {
            foreach ($config['tipos_permitidos'] as $type => $spec) {
                if ($spec['ativo'] && $spec['obrigatorio']) {
                    $docs[] = lumen10prontuario_adicionar_doc(
                        $p->id,
                        $s->id,
                        $ctx,
                        $folder,
                        $type,
                        $spec['titulo'],
                        1,
                        ['filename' => $type . '.pdf', 'filecontent' => "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n"]
                    );
                }
            }
        }
        $DB->set_field('lumen10prontuario_proc', 'status', 'arquivado', ['id' => $p->id]);
        $c = $this->publish($c, $course, ['documentsrequired' => 1, 'documentcms' => [$a->cmid]]);
        if ($mode === 'missing-file') {
            get_file_storage()->get_file_by_id($DB->get_field('lumen10prontuario_docs', 'fileid', ['id' => $docs[0]]))->delete();
        }
        if ($mode === 'pending') {
            $DB->insert_record('lumen10prontuario_pend', (object)['processoid' => $p->id, 'categoria' => 'pessoal', 'status' => 'aberta', 'item_afetado' => 'Documento QA', 'motivo' => 'Pendência sintética']);
        }
        // Uploading to the Prontuario and issuing a certificate are separate HTTP requests.
        $GLOBALS['PAGE'] = new \moodle_page();
        if ($mode === 'valid') {
            $this->assertSame([], issuance::pending($c, $s->id));
            $this->assertNotEmpty(issuance::get_or_create($c, $s->id));
        } else {
            $this->denied(fn() => issuance::get_or_create($c, $s->id));
        }
    }
}
