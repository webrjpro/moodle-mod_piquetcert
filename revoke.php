<?php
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
    redirect(new moodle_url('/mod/piquetcert/academic.php',['id'=>$id,'action'=>'cancel','issue'=>$issueid]));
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
$PAGE->set_title('Revogar certificado');
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading('Revogar certificado');
echo '<p>O código <code>' . s($issue->code) . '</code> deixará de ser confirmado na consulta pública. O registro e o PDF serão preservados para auditoria.</p>';
echo '<form method="post"><input type="hidden" name="sesskey" value="' . sesskey() . '">'
    . '<button type="submit" class="btn btn-danger">Confirmar revogação</button> '
    . '<a class="btn btn-outline-secondary" href="' . $returnurl->out() . '">Cancelar</a></form>';
echo $OUTPUT->footer();
