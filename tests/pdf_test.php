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
 * Lumen10 Certificates tests pdf test.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_piquetcert;
defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/security_fixture.php');

#[\PHPUnit\Framework\Attributes\CoversClass(pdf_generator::class)]
final class pdf_test extends \advanced_testcase {
    use security_fixture;

    private function fixture(): array {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['enablecompletion' => 0]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $certificate = $this->getDataGenerator()->create_module('piquetcert', [
            'course' => $course->id, 'name' => 'Certificação sintética', 'source_mode' => 'course',
            'min_grade' => 0, 'min_attendance' => 0, 'text_frente' => 'Certificamos {NOME_ALUNO}.',
            'legal_accreditation' => 'Instituição de teste', 'legal_registration_law' => 'Registro acadêmico.',
            'legal_declaration' => 'Histórico de teste.']);
        $this->assessed($course, $student, 80);
        $certificate = $this->publish($certificate, $course);
        academic_registry::create_program($certificate, ['kind' => 'livre', 'categoryid' => $course->category, 'name' => 'Formação PDF sintética',
            'institution' => 'Instituição sintética', 'institutionid' => 'QA-PDF', 'cohort' => 'QA-' . $course->id, 'hours' => 10,
            'start' => time() - 864000, 'end' => time() - 86400, 'reason' => 'Configuração sintética de documento PDF.']);
        academic_registry::nominate($certificate, (int)$GLOBALS['USER']->id, 'director', true, 'Nomeação sintética para revisão acadêmica.');
        academic_registry::enable($certificate, true, 'Autorização acadêmica explícita para o teste PDF.');
        $context = issuance::context($certificate);
        return [$course, $student, $certificate, $context];
    }

    private function signature(\context_module $context): void {
        $image = imagecreatetruecolor(160, 20);
        $background = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $background);
        imagestring($image, 2, 5, 3, 'Secretaria Lumen10', imagecolorallocate($image, 0, 45, 85));
        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        imagedestroy($image);
        get_file_storage()->create_file_from_string(['contextid' => $context->id,
            'component' => 'mod_piquetcert', 'filearea' => 'signature_secretary', 'itemid' => 0,
            'filepath' => '/', 'filename' => 'assinatura.png', 'mimetype' => 'image/png'], $content);
    }

    public function test_secretary_image_keeps_ratio_and_stays_above_line(): void {
        [, , , $context] = $this->fixture();
        $this->signature($context);
        $pdf = new class {
            public array $images = [];
            public function Image(...$arguments): void {
                $this->images[] = $arguments;
            }
        };
        $method = new \ReflectionMethod(pdf_generator::class, 'render_secretary_signature');
        $method->invoke(null, $pdf, $context);
        $this->assertCount(1, $pdf->images);
        [, $x, $y, $width, $height] = $pdf->images[0];
        $this->assertEqualsWithDelta(8, $width / $height, 0.001);
        $this->assertEqualsWithDelta(63, $x + $width / 2, 0.001);
        $this->assertGreaterThanOrEqual(61, $y);
        $this->assertLessThanOrEqual(71, $y + $height);
        $this->assertLessThanOrEqual(75, $width);
    }

    public function test_preview_embeds_secretary_image_without_issuing_record(): void {
        global $DB;
        [$course, $student, $certificate, $context] = $this->fixture();
        $without = pdf_generator::generate($certificate, $course, $student->id, 'S', true);
        $this->assertStringNotContainsString('/Subtype /Image', $without);
        $this->signature($context);
        $with = pdf_generator::generate($certificate, $course, $student->id, 'S', true);
        $this->assertStringStartsWith('%PDF-', $with);
        $this->assertStringContainsString('/Subtype /Image', $with);
        $this->assertSame(2, preg_match_all('~/Type\s*/Page\b~', $with));
        $this->assertSame(0, $DB->count_records('piquetcert_issues'));
        $this->assertCount(0, get_file_storage()->get_area_files($context->id, 'mod_piquetcert', 'issued', false, 'id', false));
    }

    public function test_issued_pdf_handles_nullable_text_and_is_stored_immutably(): void {
        global $DB;
        [$course, $student, $certificate, $context] = $this->fixture();
        foreach (['text_frente', 'legal_accreditation', 'legal_registration_law', 'legal_declaration', 'institution_sub'] as $field) {
            $certificate->$field = null;
        }
        $this->setUser($student);
        $GLOBALS['PAGE'] = new \moodle_page();
        $first = pdf_generator::generate($certificate, $course, $student->id, 'S');
        $this->assertStringStartsWith('%PDF-', $first);
        $issue = $DB->get_record('piquetcert_issues', ['piquetcertid' => $certificate->id, 'userid' => $student->id], '*', MUST_EXIST);
        $file = get_file_storage()->get_file($context->id, 'mod_piquetcert', 'issued', $issue->id, '/', 'certificate.pdf');
        $this->assertSame($first, $file->get_content());
        $certificate->text_frente = 'Texto posteriormente alterado';
        $GLOBALS['PAGE'] = new \moodle_page();
        $this->assertSame($first, pdf_generator::generate($certificate, $course, $student->id, 'S'));
        $this->assertEquals(1, $DB->count_records('piquetcert_issues'));
    }

    public function test_existing_issued_pdf_is_preserved_when_signature_changes(): void {
        [$course, $student, $certificate, $context] = $this->fixture();
        $this->setUser($student);
        $issue = issuance::get_or_create($certificate, $student->id);
        $original = '%PDF-1.4 preserved official document';
        get_file_storage()->create_file_from_string(['contextid' => $context->id, 'component' => 'mod_piquetcert',
            'filearea' => 'issued', 'itemid' => $issue->id, 'filepath' => '/', 'filename' => 'certificate.pdf',
            'userid' => $student->id, 'mimetype' => 'application/pdf'], $original);
        $this->signature($context);
        $this->assertSame($original, pdf_generator::generate($certificate, $course, $student->id, 'S'));
    }

    public function test_utf8_multibyte_transcript_truncation_and_optional_watermark(): void {
        global $DB;
        [$course, $student, $certificate, $context] = $this->fixture();

        $course->fullname = 'Gestão Estratégica da Administração Pública Contemporânea Avançada 60h';
        $DB->update_record('course', $course);
        $prof = $this->getDataGenerator()->create_user(['firstname' => 'João Conceição', 'lastname' => 'Assunção Magalhães']);
        $this->getDataGenerator()->enrol_user($prof->id, $course->id, 'editingteacher');

        $image = imagecreatetruecolor(120, 120);
        imagefill($image, 0, 0, imagecolorallocate($image, 240, 245, 255));
        ob_start();
        imagepng($image);
        $wm = ob_get_clean();
        imagedestroy($image);
        get_file_storage()->create_file_from_string([
            'contextid' => $context->id,
            'component' => 'mod_piquetcert',
            'filearea' => 'watermark',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => 'marca.png',
            'mimetype' => 'image/png',
        ], $wm);

        $preview = pdf_generator::generate($certificate, $course, $student->id, 'S', true);
        $this->assertStringStartsWith('%PDF-', $preview);
        $this->assertStringContainsString('/Subtype /Image', $preview);
        $this->assertStringNotContainsString("\u{FFFD}", $preview);
    }
}
