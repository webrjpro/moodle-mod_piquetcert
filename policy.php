<?php
require_once(__DIR__ . '/../../config.php');
use mod_piquetcert\{issuance, certification_policy as P, security as S};
$id = required_param('id', PARAM_INT);
$cm = get_coursemodule_from_id('piquetcert', $id, 0, false, MUST_EXIST);
$certificate = $DB->get_record('piquetcert', ['id' => $cm->instance], '*', MUST_EXIST);
require_login(get_course($cm->course), false, $cm);
S::require_manager($certificate);
$action = optional_param('action', 'policy', PARAM_ALPHA);
if (!in_array($action, ['policy', 'hold', 'release'], true)) { throw new invalid_parameter_exception('Unknown security action'); }
$target = optional_param('target', 0, PARAM_INT);
$holdid = optional_param('holdid', 0, PARAM_INT);
$url = new moodle_url('/mod/piquetcert/policy.php', ['id' => $id, 'action' => $action, 'target' => $target, 'holdid' => $holdid]);
$back = new moodle_url('/mod/piquetcert/policy.php', ['id' => $id]);
$PAGE->set_context(issuance::context($certificate)); $PAGE->set_url($url);
$PAGE->set_pagelayout('report'); $PAGE->set_title(get_string('policytitle', 'mod_piquetcert'));
$PAGE->set_heading($certificate->name); $PAGE->requires->css('/mod/piquetcert/security.css');
header('Cache-Control: no-store, private'); header('X-Robots-Tag: noindex, nofollow');
if ($action === 'policy') {
    $options = ['courses' => [], 'tcccms' => [], 'attendancecms' => [], 'documentcms' => [], 'documentcategories' => []];
    $allcategories = $DB->get_records_menu('course_categories', null, '', 'id, name');
    foreach ($DB->get_records_select('course', 'id<>?', [SITEID], 'fullname') as $course) {
        if (has_capability('moodle/course:manageactivities', context_course::instance($course->id))) {
            $options['courses'][$course->id] = $course->fullname;
            if (isset($allcategories[$course->category])) {
                $options['documentcategories'][$course->category] = $allcategories[$course->category];
            }
        }
    }
    if ($options['courses']) {
        [$in, $params] = $DB->get_in_or_equal(array_keys($options['courses']));
        $modules = $DB->get_records_sql("SELECT cm.*,m.name AS modname FROM {course_modules} cm JOIN {modules} m ON m.id=cm.module WHERE cm.course $in AND cm.deletioninprogress=0 AND m.name IN ('lumen10tcc','attendance','aulaonline','lumen10prontuario')", $params);
        $idsbymod = [];
        foreach ($modules as $source) {
            $idsbymod[$source->modname][] = (int)$source->instance;
        }
        $namesbymod = [];
        foreach ($idsbymod as $modname => $instanceids) {
            $namesbymod[$modname] = $DB->get_records_list($modname, 'id', array_values(array_unique($instanceids)), '', 'id, name');
        }
        foreach ($modules as $source) {
            $inst = $namesbymod[$source->modname][(int)$source->instance] ?? null;
            if (!$inst) {
                continue;
            }
            $field = ['lumen10tcc' => 'tcccms', 'attendance' => 'attendancecms', 'aulaonline' => 'attendancecms', 'lumen10prontuario' => 'documentcms'][$source->modname];
            $options[$field][$source->id] = '[' . $options['courses'][$source->course] . '] ' . $inst->name;
        }
    }
    $form = new \mod_piquetcert\form\policy($url, ['options' => $options, 'certificate' => $certificate]);
    $form->set_data(P::decode($certificate) ?? P::DEFAULTS);
    if ($form->is_cancelled()) { redirect(new moodle_url('/mod/piquetcert/view.php', ['id' => $id])); }
    if ($data = $form->get_data()) {
        require_sesskey(); P::save($certificate, (array)$data);
        redirect($back, get_string('policysaved', 'mod_piquetcert'));
    }
} else {
    $name = get_string('securityall', 'mod_piquetcert');
    if ($action === 'release') {
        $hold = $DB->get_record('piquetcert_holds', ['id' => $holdid, 'piquetcertid' => $certificate->id, 'active' => 1], '*', MUST_EXIST);
        $target = (int)$hold->userid;
    }
    if ($target) {
        if (!is_enrolled(issuance::context($certificate), $target) &&
                !$DB->record_exists('piquetcert_issues', ['piquetcertid' => $certificate->id, 'userid' => $target])) {
            throw new moodle_exception('recipientinvalid', 'mod_piquetcert');
        }
        $name = fullname($DB->get_record('user', ['id' => $target], '*', MUST_EXIST));
    }
    $form = new \mod_piquetcert\form\hold($url, ['target' => $name, 'release' => $action === 'release']);
    if ($form->is_cancelled()) { redirect($back); }
    if ($data = $form->get_data()) {
        require_sesskey();
        if ($action === 'hold') { S::hold($certificate, $target, $data->reason); }
        else { S::release($certificate, $holdid, $data->reason); }
        redirect($back, get_string('securitysaved', 'mod_piquetcert'));
    }
}
echo $OUTPUT->header(); echo '<div class="pc-security">';
echo html_writer::link(new moodle_url('/mod/piquetcert/view.php', ['id' => $id, 'tab' => 'manage']), get_string('securityback', 'mod_piquetcert'), ['class' => 'btn btn-outline-primary mb-3']);
$form->display();
if ($action === 'policy') {
    echo '<section class="pc-security-panel"><h2>' . s(get_string('securityholds', 'mod_piquetcert')) . '</h2>';
    echo html_writer::link(new moodle_url('/mod/piquetcert/policy.php', ['id' => $id, 'action' => 'hold']), get_string('securityblockall', 'mod_piquetcert'), ['class' => 'btn btn-outline-danger mb-3']);
    $p = max(0, optional_param('p', 0, PARAM_INT));
    $holds = $DB->get_records('piquetcert_holds', ['piquetcertid' => $certificate->id], 'active DESC,id DESC', '*', $p * 25, 25);
    $holduserids = array_values(array_unique(array_filter(array_map(static fn($h) => (int)$h->userid, $holds))));
    $holdusers = $holduserids ? $DB->get_records_list('user', 'id', $holduserids) : [];
    $table = new html_table(); $table->head = [get_string('securitytarget', 'mod_piquetcert'), get_string('securityjustification', 'mod_piquetcert'), get_string('status'), get_string('actions')];
    foreach ($holds as $hold) {
        $user = $hold->userid ? ($holdusers[(int)$hold->userid] ?? null) : null;
        $name = $hold->userid ? ($user ? fullname($user) : '#' . $hold->userid) : get_string('securityall', 'mod_piquetcert');
        $table->data[] = [s($name), nl2br(s($hold->reason)), s(get_string($hold->active ? 'securityblocked' : 'securityreleased', 'mod_piquetcert')),
            $hold->active ? html_writer::link(new moodle_url('/mod/piquetcert/policy.php', ['id' => $id, 'action' => 'release', 'holdid' => $hold->id]), get_string('securityrelease', 'mod_piquetcert')) : userdate($hold->timereleased)];
    }
    echo '<div class="table-responsive">' . html_writer::table($table) . '</div>';
    echo $OUTPUT->paging_bar($DB->count_records('piquetcert_holds', ['piquetcertid' => $certificate->id]), $p, 25, $back, 'p');
    echo '<p>' . s(get_string('securityindividualhelp', 'mod_piquetcert')) . '</p></section>';
}
echo '</div>'; echo $OUTPUT->footer();
