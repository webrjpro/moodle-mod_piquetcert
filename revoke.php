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
 * Confirmation and recording of certificate revocation.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
$id = required_param('id', PARAM_INT);
$issueid = required_param('issue', PARAM_INT);
$cm = get_coursemodule_from_id('piquetcert', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, false, $cm);
$context = context_module::instance($id);
require_capability('mod/piquetcert:manage', $context);
$issue = $DB->get_record('piquetcert_issues', ['id' => $issueid, 'piquetcertid' => $cm->instance], '*', MUST_EXIST);
if (\mod_piquetcert\academic_registry::for_issue((int)$issueid)) {
    redirect(new moodle_url('/mod/piquetcert/academic.php', ['id' => $id, 'action' => 'cancel', 'issue' => $issueid]));
}
$returnurl = new moodle_url('/mod/piquetcert/view.php', ['id' => $id, 'tab' => 'manage']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_sesskey();
    if (empty($issue->revokedat)) {
        $DB->set_field('piquetcert_issues', 'revokedat', time(), ['id' => $issueid]);
        \mod_piquetcert\event\certificate_revoked::create([
            'context' => $context, 'objectid' => $issueid, 'relateduserid' => $issue->userid])->trigger();
    }
    redirect($returnurl);
}
$PAGE->set_url('/mod/piquetcert/revoke.php', ['id' => $id, 'issue' => $issueid]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('revokecertificate', 'mod_piquetcert'));
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_piquetcert/revoke', [
    'code' => $issue->code, 'sesskey' => sesskey(), 'returnurl' => $returnurl->out(false),
]);
echo $OUTPUT->footer();
