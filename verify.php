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
 * Public verification of minimal certificate issuance records.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
$code = strtolower(optional_param('code', '', PARAM_RAW_TRIMMED));
$validformat = preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D', $code);
$issue = $validformat ? $DB->get_record_sql("SELECT i.*, c.course, c.institution_name, co.fullname AS coursename,
    u.firstname, u.lastname FROM {piquetcert_issues} i JOIN {piquetcert} c ON c.id = i.piquetcertid
    JOIN {course} co ON co.id = c.course JOIN {user} u ON u.id = i.userid
    WHERE i.code = ? AND u.deleted = 0", [$code]) : false;
$held = $issue && \mod_piquetcert\security::held((int)$issue->piquetcertid, (int)$issue->userid);
$document = $issue ? \mod_piquetcert\academic_registry::for_issue((int)$issue->id) : false;
$success = $issue && empty($issue->revokedat) && !$held && \mod_piquetcert\academic_registry::public_valid($issue);
if (optional_param('download', false, PARAM_BOOL) && $success) {
    $certificate = $DB->get_record('piquetcert', ['id' => $issue->piquetcertid], '*', MUST_EXIST);
    \mod_piquetcert\issuance::require_download($certificate, (int)$issue->userid);
    require_sesskey();
    \mod_piquetcert\pdf_generator::generate($certificate, get_course($certificate->course), $issue->userid, 'I');
    exit;
}
$PAGE->set_url('/mod/piquetcert/verify.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('verifycertificate', 'mod_piquetcert'));
$PAGE->set_heading(get_string('certificateauthenticity', 'mod_piquetcert'));
$data = ['verifyurl' => (new moodle_url('/mod/piquetcert/verify.php'))->out(false),
    'homeurl' => $CFG->wwwroot . '/', 'code' => strlen($code) <= 64 ? $code : '',
    'submitted' => $code !== '', 'success' => (bool)$success, 'held' => (bool)$held,
    'invalid' => $code !== '' && !$success && !$held];
if ($success) {
    $snapshot = json_decode($issue->snapshotdata ?? '', true) ?: [];
    $data += ['studentname' => $snapshot['studentname'] ?? fullname($issue),
        'coursename' => $snapshot['coursename'] ?? $issue->coursename,
        'institution' => $snapshot['institution'] ?? $issue->institution_name,
        'issuedate' => userdate($issue->timecreated, '%d/%m/%Y'),
        'register' => $snapshot['registry']['number'] ?? (int)$issue->register_number,
        'registerlabel' => !empty($snapshot['registry']['number']) ? get_string('authority_register', 'mod_piquetcert') : get_string('internalissueidentifier', 'mod_piquetcert'),
        'filehash' => $document ? $document->certificatehash : ''];
}
echo $OUTPUT->header();
if ($document && in_array($document->status, ['cancelled', 'substituted'], true)) {
    echo $OUTPUT->notification(get_string('academicstatus_' . $document->status, 'mod_piquetcert'), 'warning');
    if ($next = $DB->get_record('piquetcert_document', ['previousissueid' => $issue->id, 'status' => 'issued'])) {
        $nextcode = $DB->get_field('piquetcert_issues', 'code', ['id' => $next->issueid]);
        echo html_writer::link(new moodle_url('/mod/piquetcert/verify.php', ['code' => $nextcode]), get_string('newerdocument', 'mod_piquetcert'));
    }
    $data['invalid'] = false;
}
echo $OUTPUT->render_from_template('mod_piquetcert/verify', $data);
echo $OUTPUT->footer();
