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
 * Certificates available to the authenticated student.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
use mod_piquetcert\issuance;
require_login();
if (isguestuser()) {
    throw new moodle_exception('recipientinvalid', 'mod_piquetcert');
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/mod/piquetcert/my.php');
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('mycertificates', 'mod_piquetcert'));
$PAGE->set_heading(get_string('mycertificates', 'mod_piquetcert'));
$PAGE->requires->css('/mod/piquetcert/security.css');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow, noarchive');
$certificates = [];
foreach (enrol_get_my_courses(null, 'c.fullname ASC', 0, [], false) as $course) {
    foreach (get_fast_modinfo($course)->get_instances_of('piquetcert') as $cm) {
        if (
            $cm->uservisible && has_capability('mod/piquetcert:view', $cm->context) &&
                has_capability('mod/piquetcert:receiveissue', $cm->context)
        ) {
            $certificates[] = ['cm' => $cm, 'course' => $course];
        }
    }
}
$page = max(0, optional_param('p', 0, PARAM_INT));
$page = min($page, max(0, (int)ceil(count($certificates) / 12) - 1));
$data = ['academicurl' => (new moodle_url('/mod/piquetcert/academic.php'))->out(false), 'certificates' => []];
$pageentries = array_slice($certificates, $page * 12, 12);
$certids = array_values(array_unique(array_map(static fn($e) => (int)$e['cm']->instance, $pageentries)));
$certrecords = $certids ? $DB->get_records_list('piquetcert', 'id', $certids) : [];
foreach ($pageentries as $entry) {
    $cm = $entry['cm'];
    $certificate = $certrecords[(int)$cm->instance] ?? null;
    if (!$certificate) {
        continue;
    }
    $issue = issuance::existing($certificate, (int)$USER->id);
    $document = $issue ? \mod_piquetcert\academic_registry::for_issue((int)$issue->id) : false;
    $held = \mod_piquetcert\security::held((int)$certificate->id, (int)$USER->id);
    $reasons = $held ? [get_string('securityheld', 'mod_piquetcert')] :
        ($document && $document->status !== 'issued' ? [get_string('academicstatus_' . $document->status, 'mod_piquetcert')] :
        ($issue && $issue->revokedat ? [get_string('certificaterevoked', 'mod_piquetcert')] :
        ($issue ? [] : issuance::pending($certificate, (int)$USER->id))));
    $target = new moodle_url('/mod/piquetcert/view.php', ['id' => $cm->id]);
    $program = \mod_piquetcert\academic_registry::program($certificate);
    $request = !$reasons && !$issue && $program && !in_array($program->kind, \mod_piquetcert\academic_registry::AUTO, true);
    $data['certificates'][] = [
        'id' => $certificate->id, 'name' => $certificate->name, 'coursename' => $entry['course']->fullname,
        'reasons' => array_values(array_slice($reasons, 0, 8)), 'url' => $target->out(false),
        'requesturl' => (new moodle_url('/mod/piquetcert/academic.php', ['id' => $cm->id, 'action' => 'original']))->out(false),
        'request' => $request, 'download' => !$reasons && !$request, 'issued' => (bool)$issue, 'sesskey' => sesskey(),
    ];
}
$data['empty'] = !$certificates;
$data['retained'] = $DB->record_exists('piquetcert_document', ['userid' => $USER->id]);
$data['pagination'] = $OUTPUT->paging_bar(count($certificates), $page, 12, new moodle_url('/mod/piquetcert/my.php'), 'p');
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_piquetcert/my', $data);
echo $OUTPUT->footer();
