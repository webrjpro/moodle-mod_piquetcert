<?php
require_once(__DIR__ . '/../../config.php');
use mod_piquetcert\issuance;
require_login();
if (isguestuser()) { throw new moodle_exception('recipientinvalid', 'mod_piquetcert'); }
$PAGE->set_context(context_system::instance()); $PAGE->set_url('/mod/piquetcert/my.php');
$PAGE->set_pagelayout('report'); $PAGE->set_title(get_string('mycertificates', 'mod_piquetcert'));
$PAGE->set_heading(get_string('mycertificates', 'mod_piquetcert')); $PAGE->requires->css('/mod/piquetcert/security.css');
header('Cache-Control: no-store, private'); header('X-Robots-Tag: noindex, nofollow, noarchive');
$certificates = [];
foreach (enrol_get_my_courses(null, 'c.fullname ASC', 0, [], false) as $course) {
    foreach (get_fast_modinfo($course)->get_instances_of('piquetcert') as $cm) {
        if ($cm->uservisible && has_capability('mod/piquetcert:view', $cm->context) &&
                has_capability('mod/piquetcert:receiveissue', $cm->context)) {
            $certificates[] = ['cm' => $cm, 'course' => $course];
        }
    }
}
$page = max(0, optional_param('p', 0, PARAM_INT));
$page = min($page, max(0, (int)ceil(count($certificates) / 12) - 1));
echo $OUTPUT->header(); echo '<div class="pc-security"><p>' . s(get_string('mycertificatesdesc', 'mod_piquetcert')) . '</p>';
echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php'),'Meus documentos, protocolos e novas vias',['class'=>'btn btn-outline-primary mb-3']);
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
    $document=$issue?\mod_piquetcert\academic_registry::for_issue((int)$issue->id):false;
    $held = \mod_piquetcert\security::held((int)$certificate->id, (int)$USER->id);
    $reasons = $held ? [get_string('securityheld', 'mod_piquetcert')] :
        ($document && $document->status!=='issued' ? [get_string('academicstatus_'.$document->status,'mod_piquetcert')] :
        ($issue && $issue->revokedat ? [get_string('certificaterevoked', 'mod_piquetcert')] :
        ($issue ? [] : issuance::pending($certificate, (int)$USER->id))));
    $target = new moodle_url('/mod/piquetcert/view.php', ['id' => $cm->id]);
    echo '<article class="pc-security-panel" data-certificate="' . $certificate->id . '"><h2>' . s($certificate->name) . '</h2>';
    echo '<p>' . s($entry['course']->fullname) . '</p>';
    if ($reasons) { echo '<ul>'; foreach (array_slice($reasons, 0, 8) as $reason) { echo '<li>' . s($reason) . '</li>'; } echo '</ul>'; }
    else if (!$issue && ($program=\mod_piquetcert\academic_registry::program($certificate)) && !in_array($program->kind,\mod_piquetcert\academic_registry::AUTO,true)) {
        echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['id'=>$cm->id,'action'=>'original']),'Solicitar certificado de conclusão',['class'=>'btn btn-primary']);
    } else {
        echo '<form method="post" action="' . s($target->out(false)) . '"><input type="hidden" name="action" value="download"><input type="hidden" name="sesskey" value="' . s(sesskey()) . '">';
        echo '<button type="submit" class="btn btn-primary">' . s(get_string($issue ? 'mycertificatesdownload' : 'mycertificates', 'mod_piquetcert')) . '</button></form>';
    }
    echo html_writer::link($target, get_string('mycertificatesrequirements', 'mod_piquetcert'), ['class' => 'btn btn-outline-primary mt-2']);
    echo '</article>';
}
if (!$certificates) { echo $OUTPUT->notification($DB->record_exists('piquetcert_document',['userid'=>$USER->id]) ?
    'Seus documentos liberados permanecem disponíveis em Meus documentos, protocolos e novas vias, inclusive após o término da matrícula.' : get_string('mycertificatesempty', 'mod_piquetcert'), 'info'); }
echo $OUTPUT->paging_bar(count($certificates), $page, 12, new moodle_url('/mod/piquetcert/my.php'), 'p');
echo '</div>'; echo $OUTPUT->footer();
