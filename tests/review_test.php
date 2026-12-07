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
 * Activity events, translated output and independent issuance regression tests.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/security_fixture.php');

#[\PHPUnit\Framework\Attributes\CoversFunction('piquetcert_view')]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_piquetcert\event\course_module_viewed::class)]
final class review_test extends \advanced_testcase {
    use security_fixture;

    public function test_view_logs_event_and_completes_view_tracking_without_issuing(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/piquetcert/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 1]);
        $certificate = $this->getDataGenerator()->create_module('piquetcert', [
            'course' => $course->id, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionview' => 1,
        ]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        $cm = get_coursemodule_from_instance('piquetcert', $certificate->id);
        $context = \context_module::instance($cm->id);
        $sink = $this->redirectEvents();
        piquetcert_view($certificate, $course, $cm, $context);
        $events = array_values(array_filter(
            $sink->get_events(),
            static fn($event) => $event instanceof \mod_piquetcert\event\course_module_viewed
        ));
        $this->assertCount(1, $events);
        $event = $events[0];
        $this->assertEquals($context->id, $event->contextid);
        $this->assertEquals($certificate->id, $event->objectid);
        $this->assertEquals($student->id, $event->userid);
        $this->assertEquals($certificate->id, $event->get_record_snapshot('piquetcert', $certificate->id)->id);
        $this->assertEquals(['db' => 'piquetcert', 'restore' => 'piquetcert'], $event::get_objectid_mapping());
        $this->assertEquals(COMPLETION_COMPLETE, (new \completion_info($course))->get_data($cm)->completionstate);
        $this->assertEquals(0, $DB->count_records('piquetcert_issues'));
        $sink->close();
    }

    public function test_native_issuance_requires_no_optional_integrations(): void {
        [$course, $student, $certificate] = $this->fixture();
        $policy = certification_policy::decode($certificate);
        foreach (['tccrequired', 'attendancerequired', 'documentsrequired'] as $integration) {
            $this->assertEmpty($policy[$integration]);
        }
        $this->assertSame([], issuance::pending($certificate, (int)$student->id));
        $issue = issuance::get_or_create($certificate, (int)$student->id);
        $pdf = pdf_generator::generate($certificate, $course, $student->id, 'S');
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame($pdf, pdf_generator::generate($certificate, $course, $student->id, 'S'));
        $this->assertEquals($issue->id, issuance::existing($certificate, (int)$student->id)->id);
        $this->assertNotEmpty(academic_registry::for_issue((int)$issue->id)->certificatehash);
    }

    public function test_templates_translate_and_escape_untrusted_data(): void {
        global $OUTPUT;
        $this->resetAfterTest();
        $this->setAdminUser();
        foreach (['en', 'pt_br'] as $language) {
            force_current_language($language);
            $html = $OUTPUT->render_from_template('mod_piquetcert/index', [
                'hascertificates' => true, 'certificates' => [['name' => 'Safe certificate', 'url' => '/course']],
            ]);
            $this->assertStringContainsString(get_string('documentname', 'mod_piquetcert'), $html);
            $this->assertStringNotContainsString('[[', $html);
            $html = $OUTPUT->render_from_template('mod_piquetcert/my', [
                'certificates' => [['name' => '<script>alert(1)</script>', 'coursename' => 'Synthetic course']],
            ]);
            $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
            $this->assertStringContainsString('&lt;script&gt;', $html);
            $html = $OUTPUT->render_from_template('mod_piquetcert/dashboard', [
                'single' => true, 'hasrequirements' => true, 'hasrequired' => true, 'eligible' => true, 'issued' => true,
                'met' => 1, 'required' => 2, 'progress' => 50,
            ]);
            $this->assertStringContainsString(get_string('requirementscount', 'mod_piquetcert', (object)['met' => 1, 'required' => 2]), $html);
            $this->assertStringContainsString(get_string('mycertificatesdownload', 'mod_piquetcert'), $html);
            $this->assertStringNotContainsString('[[', $html);
            $html = $OUTPUT->render_from_template('mod_piquetcert/verify', ['success' => true]);
            $this->assertStringContainsString(get_string('recordconfirmed', 'mod_piquetcert'), $html);
            $this->assertStringNotContainsString('[[', $html);
        }
        force_current_language(null);
    }

    public function test_category_transcript_streams_via_recordset_and_filters_excluded_courses(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/piquetcert/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category(['name' => 'Pos-Graduacao QA']);
        $module1 = $this->getDataGenerator()->create_course([
            'category' => $category->id, 'fullname' => 'Arquitetura de Sistemas 40h',
        ]);
        $module2 = $this->getDataGenerator()->create_course([
            'category' => $category->id, 'fullname' => 'Seguranca Aplicada 20h',
        ]);
        $excluded = $this->getDataGenerator()->create_course([
            'category' => $category->id, 'fullname' => 'Secretaria Academica',
        ]);
        $DB->set_field('course', 'sortorder', 101, ['id' => $module1->id]);
        $DB->set_field('course', 'sortorder', 102, ['id' => $module2->id]);
        $DB->set_field('course', 'sortorder', 103, ['id' => $excluded->id]);
        $student = $this->getDataGenerator()->create_user();
        foreach ([$module1, $module2, $excluded] as $c) {
            $this->getDataGenerator()->enrol_user($student->id, $c->id, 'student');
        }
        $certificate = $this->getDataGenerator()->create_module('piquetcert', [
            'course' => $module1->id,
            'source_mode' => 'category',
            'categoryid' => $category->id,
            'exclude_keywords' => 'secretaria, suporte',
        ]);
        $transcript = piquetcert_get_student_transcript($certificate, $module1->id, $student->id);
        $names = array_map(static fn($i) => $i->name, $transcript['items']);
        $this->assertSame(['Arquitetura de Sistemas 40h', 'Seguranca Aplicada 20h'], $names);
        $this->assertEquals(60.0, (float)$transcript['total_ch']);
    }

    public function test_missing_optional_prontuario_integration_is_cleanly_refused(): void {
        [$course, , $certificate] = $this->fixture();
        $this->setAdminUser();
        if (class_exists('\\local_lumen10_prontuario\\document_types')) {
            $this->assertNotEmpty(get_string('policyprontuariomissing', 'mod_piquetcert'));
            $this->assertNotEmpty(get_string('policytccmissing', 'mod_piquetcert'));
            return;
        }
        $this->denied(fn() => certification_policy::save($certificate, [
            'enabled' => 1,
            'courses' => [$course->id],
            'documentsrequired' => 1,
            'documentcategories' => [$course->category],
            'reason' => 'Synthetic policy check without optional prontuario integration.',
        ]), 'policyprontuariomissing');
    }
}
