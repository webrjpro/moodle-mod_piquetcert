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
 * Institutional programme, request and document portal.
 *
 * @package    mod_piquetcert
 * @copyright  2026 Carlos Antonio de Oliveira Piquet <carlos.piquet2016@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
use mod_piquetcert\academic_registry as registry;
require_login();
if (\core\session\manager::is_loggedinas()) {
    throw new moodle_exception('securityownsession', 'mod_piquetcert');
}
if (isguestuser()) {
    throw new moodle_exception('academicdenied', 'mod_piquetcert');
}
$id = optional_param('id', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$requestid = optional_param('request', 0, PARAM_INT);
$certificate = $id ? $DB->get_record('piquetcert', ['id' => get_coursemodule_from_id('piquetcert', $id, 0, false, MUST_EXIST)->instance], '*', MUST_EXIST) : false;
$p = $certificate ? registry::program($certificate) : false;
if ($certificate) {
    $context = mod_piquetcert\issuance::context($certificate);
    $authority = false;
    foreach (array_keys(registry::AUTHORITIES) as $name) {
        $authority = $authority || registry::can($p, $name);
    }
    if (
        !is_enrolled($context, $USER->id, '', true) && !$authority &&
            !has_capability('mod/piquetcert:configurepolicy', $context) && !registry::document($certificate, (int)$USER->id)
    ) {
        throw new moodle_exception('academicdenied', 'mod_piquetcert');
    }
}
$url = new moodle_url('/mod/piquetcert/academic.php', $id ? ['id' => $id] : []);
if ($certificate) {
    $course = get_course($certificate->course);
    $PAGE->set_course($course);
    $PAGE->set_cm(get_coursemodule_from_id('piquetcert', $id, 0, false, MUST_EXIST), $course);
}
$PAGE->set_context($id ? mod_piquetcert\issuance::context($certificate) : context_system::instance());
$PAGE->set_url($url);
$PAGE->set_pagelayout('report');
$PAGE->set_title(get_string('academicportal', 'mod_piquetcert'));
$PAGE->set_heading(get_string('academicportal', 'mod_piquetcert'));
$PAGE->requires->css('/mod/piquetcert/security.css');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
if ($action === 'download') {
    $issue = $DB->get_record('piquetcert_issues', ['id' => required_param('issue', PARAM_INT)], '*', MUST_EXIST);
    $doc = registry::for_issue((int)$issue->id);
    if (!$doc) {
        throw new moodle_exception('academicinvalid', 'mod_piquetcert');
    }
    $dp = $DB->get_record('piquetcert_program', ['id' => $doc->programid], '*', MUST_EXIST);
    if ((int)$USER->id !== (int)$issue->userid && !registry::can($dp, 'issue') && !registry::can($dp, 'audit')) {
        throw new moodle_exception('academicdenied', 'mod_piquetcert');
    }
    require_sesskey();
    mod_piquetcert\security::require_clear((int)$issue->piquetcertid, (int)$issue->userid);
    $name = optional_param('transcript', 0, PARAM_BOOL) ? 'transcript.pdf' : 'certificate.pdf';
    $file = registry::official_file($issue, $name);
    registry::download_audit($issue);
    send_stored_file($file, 0, 0, true, ['cacheability' => 'private']);
}
$form = null;
if ($action) {
    if (!$certificate) {
        throw new moodle_exception('academicinvalid', 'mod_piquetcert');
    }
    $allowed = ['setup', 'edit', 'nominate', 'bind', 'enable', 'original', 'reissue', 'decide', 'register', 'publish', 'cancel', 'hold', 'release', 'archive'];
    if (!in_array($action, $allowed, true)) {
        throw new moodle_exception('academicinvalid', 'mod_piquetcert');
    }
    if (in_array($action, ['setup', 'edit', 'nominate', 'bind'], true)) {
        registry::setup_authority($certificate);
    }
    if (in_array($action, ['enable', 'decide', 'register', 'publish', 'cancel', 'hold', 'release'], true)) {
        registry::require_authority($p, ['enable' => 'director', 'decide' => 'review', 'register' => 'register', 'publish' => 'issue', 'cancel' => 'cancel', 'hold' => 'director', 'release' => 'director'][$action]);
    }
    if ($action === 'archive') {
        registry::require_authority($p, 'audit');
    }
    if ($requestid) {
        if (!$p) {
            throw new moodle_exception('academicinvalid', 'mod_piquetcert');
        } $r = $DB->get_record('piquetcert_request', ['id' => $requestid, 'programid' => $p->id], '*', MUST_EXIST);
    }
    if (in_array($action, ['original', 'reissue'], true)) { // Recipients cannot enumerate another student's protocol.
        if (!is_enrolled(mod_piquetcert\issuance::context($certificate), $USER->id, '', true) && !registry::document($certificate, (int)$USER->id)) {
            throw new moodle_exception('academicdenied', 'mod_piquetcert');
        }
    }
    $users = [];
    $query = optional_param('q', '', PARAM_TEXT);
    if ($action === 'nominate' && $query !== '') {
        $like = '%' . $DB->sql_like_escape($query) . '%';
        foreach ($DB->get_records_select('user', 'deleted=0 AND suspended=0 AND (' . $DB->sql_like('firstname', ':n1', false) . ' OR ' . $DB->sql_like('lastname', ':n2', false) . ' OR ' . $DB->sql_like('email', ':n3', false) . ')', ['n1' => $like, 'n2' => $like, 'n3' => $like], 'lastname,firstname', 'id,firstname,lastname,email', 0, 100) as $u) {
            $users[$u->id] = fullname($u) . ' — ' . $u->email;
        }
    }
    $transitions = isset($r) && $r->status === 'requested' ? ['reviewing' => get_string('requeststatus_reviewing', 'mod_piquetcert'), 'denied' => get_string('requeststatus_denied', 'mod_piquetcert')] : ['approved' => get_string('requeststatus_approved', 'mod_piquetcert'), 'denied' => get_string('requeststatus_denied', 'mod_piquetcert')];
    $programs = [];
    if ($action === 'bind') {
        $category = $DB->get_record('course_categories', ['id' => get_course($certificate->course)->category], '*', MUST_EXIST);
        foreach ($DB->get_records_list('piquetcert_program', 'categoryid', array_filter(explode('/', $category->path)), 'name') as $candidate) {
            $programs[$candidate->id] = $candidate->name . ' — ' . registry::configuration($candidate)['institution'] . ' — ' . registry::configuration($candidate)['cohort'];
        }
    }
    $form = new mod_piquetcert\form\academic_form(new moodle_url('/mod/piquetcert/academic.php', ['id' => $id, 'action' => $action, 'request' => $requestid, 'issue' => optional_param('issue', 0, PARAM_INT), 'target' => optional_param('target', 0, PARAM_INT), 'holdid' => optional_param('holdid', 0, PARAM_INT), 'q' => $query]), ['mode' => $action === 'edit' ? 'setup' : $action, 'users' => $users, 'programs' => $programs, 'transitions' => $transitions, 'policyhash' => hash('sha256', $certificate->certpolicy ?? ''), 'revision' => $p ? (int)$p->revision : 0]);
    if ($action === 'edit' && $p) {
        $form->set_data(registry::configuration($p) + ['kind' => $p->kind, 'categoryid' => $p->categoryid]);
    }
    if ($form->is_cancelled()) {
        redirect($url);
    }
    if ($data = $form->get_data()) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new invalid_parameter_exception(get_string('postrequired', 'mod_piquetcert'));
        }
        require_sesskey();
        registry::reason($data->reason);
        switch ($action) {
            case 'setup':
                registry::create_program($certificate, (array)$data);
                break;
            case 'edit':
                registry::edit_program($certificate, (array)$data);
                break;
            case 'bind':
                registry::bind($certificate, (int)$data->programid, $data->reason);
                break;
            case 'nominate':
                registry::nominate($certificate, (int)$data->userid, $data->authority, (bool)$data->grant, $data->reason);
                break;
            case 'enable':
                registry::enable($certificate, (bool)$data->enabled, $data->reason, $data->expectedpolicy, (int)$data->expectedrevision);
                break;
            case 'original':
            case 'reissue':
                registry::request($certificate, (int)$USER->id, $action, $data->reason);
                break;
            case 'decide':
                registry::decide($requestid, $data->status, $data->reason);
                break;
            case 'register':
                registry::register($requestid, (array)$data);
                break;
            case 'publish':
                registry::publish($requestid, (int)$data->certdraft, (int)$data->transcriptdraft);
                break;
            case 'cancel':
                registry::cancel($certificate, required_param('issue', PARAM_INT), $data->reason);
                break;
            case 'hold':
                mod_piquetcert\security::hold($certificate, optional_param('target', 0, PARAM_INT), $data->reason);
                break;
            case 'release':
                mod_piquetcert\security::release($certificate, required_param('holdid', PARAM_INT), $data->reason);
                break;
            case 'archive':
                $doc = $DB->get_record('piquetcert_document', ['issueid' => required_param('issue', PARAM_INT), 'programid' => $p->id], '*', MUST_EXIST);
                $issue = $DB->get_record('piquetcert_issues', ['id' => $doc->issueid], '*', MUST_EXIST);
                $file = registry::archive_file($issue, $data->archivename, $data->reason);
                send_stored_file($file, 0, 0, true, ['cacheability' => 'private']);
                break;
        }
        redirect($url, get_string('changessaved'));
    }
}

$staff = $p && (registry::can($p, 'review') || registry::can($p, 'register') || registry::can($p, 'issue') ||
    registry::can($p, 'audit') || registry::can($p, 'director') || registry::can($p, 'cancel'));
$setup = $certificate && has_capability('mod/piquetcert:configurepolicy', mod_piquetcert\issuance::context($certificate)) &&
    has_capability('moodle/category:manage', context_coursecat::instance(get_course($certificate->course)->category));
$link = static function (string $action, string $label, array $params = [], string $style = 'primary') use ($id): array {
    return ['url' => (new moodle_url('/mod/piquetcert/academic.php', ['id' => $id, 'action' => $action] + $params))->out(false),
        'label' => $label, 'style' => $style];
};
$data = ['certificate' => (bool)$certificate, 'hasprogram' => (bool)$p, 'actions' => [],
    'nominate' => $action === 'nominate', 'id' => $id, 'query' => $query ?? '', 'form' => $form ? $form->render() : '',
    'showrecords' => !$form, 'requests' => [], 'documents' => []];
if ($certificate) {
    $data['name'] = $certificate->name;
    $data['description'] = $p ? registry::types()[$p->kind] . ' · ' . $p->name . ' · ' . registry::configuration($p)['institution']
        : get_string('academicunconfigured', 'mod_piquetcert');
    if ($p) {
        $data['programid'] = $p->id;
        $data['enabled'] = (bool)$p->enabled;
    }
    if ($p && ($staff || $setup)) {
        $config = registry::configuration($p);
        $policy = mod_piquetcert\certification_policy::decode($certificate);
        $data['showconfiguration'] = true;
        $fields = ['institutionid' => 'institutionidentifier', 'cohort' => 'cohortcode', 'hours' => 'totalhours',
            'accreditation' => 'accreditation', 'partners' => 'partners'];
        $data['configuration'] = [];
        foreach ($fields as $field => $label) {
            $data['configuration'][] = ['label' => get_string($label, 'mod_piquetcert'),
                'value' => $config[$field] ?: get_string('notprovided', 'mod_piquetcert')];
        }
        $data['configuration'][] = ['label' => get_string('programperiod', 'mod_piquetcert'),
            'value' => userdate($config['start']) . ' – ' . userdate($config['end'])];
        $data['configuration'][] = ['label' => get_string('assessment', 'mod_piquetcert'),
            'value' => get_string(empty($config['gradesrequired']) ? 'completionorattendance' : 'allminimumgrades', 'mod_piquetcert')];
        $data['haspolicy'] = (bool)$policy;
        $data['policyurl'] = (new moodle_url('/mod/piquetcert/policy.php', ['id' => $id]))->out(false);
        if ($policy) {
            $data['policyfields'] = [
                ['label' => get_string('policymimum', 'mod_piquetcert'), 'value' => $policy['minimum']],
                ['label' => get_string('policytcc', 'mod_piquetcert'), 'value' => $policy['tccrequired'] ? $policy['tccminimum'] : get_string('requirementoptional', 'mod_piquetcert')],
                ['label' => get_string('policyattendance', 'mod_piquetcert'), 'value' => $policy['attendancerequired'] ? $policy['attendancepercent'] . '%' : get_string('requirementoptional', 'mod_piquetcert')],
                ['label' => get_string('requirementcompletion', 'mod_piquetcert'), 'value' => get_string($policy['completion'] ? 'required' : 'requirementoptional', 'mod_piquetcert')],
                ['label' => get_string('policydocuments', 'mod_piquetcert'), 'value' => $policy['documentsrequired'] ? get_string('policydocuments' . $policy['documentsmode'], 'mod_piquetcert') : get_string('requirementoptional', 'mod_piquetcert')],
            ];
            $data['courses'] = array_map(static fn($courseid) => ['name' => get_course($courseid)->fullname], $policy['courses']);
        }
    }
    $labels = ['setup' => 'setupprogram', 'edit' => 'editprogram', 'bind' => 'bindprogram', 'nominate' => 'nominateauthorities',
        'enable' => 'enableprogram', 'hold' => 'investigationhold'];
    foreach ($labels as $a => $label) {
        if ($a === 'edit' && (!$p || $p->enabled)) {
            continue;
        }
        if ($a === 'hold' && (!$p || !registry::can($p, 'director'))) {
            continue;
        }
        if (
            (in_array($a, ['enable', 'hold'], true) && $p && registry::can($p, 'director')) ||
                (!in_array($a, ['enable', 'hold'], true) && $setup && ($a === 'setup' ? !$p : (bool)$p || $a === 'bind'))
        ) {
            $data['actions'][] = $link($a, get_string($label, 'mod_piquetcert'));
        }
    }
    if ($p && $p->enabled && is_enrolled(mod_piquetcert\issuance::context($certificate), $USER->id, 'mod/piquetcert:receiveissue', true)) {
        $old = registry::document($certificate, (int)$USER->id);
        if ($old || !in_array($p->kind, registry::AUTO, true)) {
            $data['actions'][] = $link($old ? 'reissue' : 'original', get_string($old ? 'requestreissue' : 'requestcertificate', 'mod_piquetcert'));
        }
    }
    $data['external'] = $p && in_array($p->kind, ['graduacao', 'stricto', 'tecnico', 'basica', 'outro'], true);
}
if (!$form) {
    $params = $staff ? ['programid' => $p->id] : ['userid' => $USER->id];
    $page = max(0, optional_param('page', 0, PARAM_INT));
    $size = 25;
    $requests = $DB->get_records('piquetcert_request', $params, 'id DESC', '*', $page * $size, $size);
    foreach ($requests as $r) {
        $entry = ['id' => $r->id, 'status' => get_string('requeststatus_' . $r->status, 'mod_piquetcert'),
            'kind' => get_string($r->kind === 'reissue' ? 'newcopy' : 'firstissue', 'mod_piquetcert'),
            'date' => userdate($r->timecreated), 'actions' => [], 'staff' => (bool)$staff];
        if ($staff) {
            $entry['studentname'] = fullname($DB->get_record('user', ['id' => $r->userid], 'id,firstname,lastname', MUST_EXIST));
            $entry['reason'] = $r->reason;
            if ($r->status === 'registered') {
                $meta = json_decode($r->metadata, true);
                $entry['registered'] = true;
                $entry['number'] = $meta['number'] ?? '';
                if (!empty($meta['validationcode'])) {
                    $entry['validationurl'] = (new moodle_url('/mod/piquetcert/verify.php', ['code' => $meta['validationcode']]))->out(false);
                }
            }
        }
        foreach (['decide' => 'reviewrequest', 'register' => 'registerreview', 'publish' => 'publishdocuments'] as $a => $label) {
            $auth = ['decide' => 'review', 'register' => 'register', 'publish' => 'issue'][$a];
            $states = ['decide' => ['requested', 'reviewing'], 'register' => ['approved'], 'publish' => ['registered']];
            if (
                $p && registry::can($p, $auth) && in_array($r->status, $states[$a], true) &&
                    ($a !== 'publish' || !in_array($p->kind, ['graduacao', 'stricto', 'tecnico', 'basica', 'outro'], true))
            ) {
                $entry['actions'][] = $link($a, get_string($label, 'mod_piquetcert'), ['request' => $r->id]);
            }
        }
        $data['requests'][] = $entry;
    }
    $data['requestpagination'] = $OUTPUT->paging_bar($DB->count_records('piquetcert_request', $params), $page, $size, $url);
    $docparams = $staff ? ['programid' => $p->id] : ['userid' => $USER->id];
    $docpage = max(0, optional_param('dpage', 0, PARAM_INT));
    foreach ($DB->get_records('piquetcert_document', $docparams, 'id DESC', '*', $docpage * 25, 25) as $d) {
        $entry = ['issueid' => $d->issueid, 'via' => $d->via,
            'status' => get_string('academicstatus_' . $d->status, 'mod_piquetcert'), 'actions' => []];
        if ($d->status === 'issued') {
            $canread = (int)$USER->id === (int)$d->userid || ($p && (registry::can($p, 'issue') || registry::can($p, 'audit')));
            foreach ($canread ? ['certificate.pdf' => 'downloadcertificate', 'transcript.pdf' => 'downloadtranscript'] : [] as $name => $label) {
                if ($name === 'transcript.pdf' && !$d->transcripthash) {
                    continue;
                }
                $entry['actions'][] = $link(
                    'download',
                    get_string($label, 'mod_piquetcert'),
                    ['issue' => $d->issueid, 'sesskey' => sesskey(), 'transcript' => (int)($name === 'transcript.pdf')]
                );
            }
            if ($p && registry::can($p, 'cancel')) {
                $entry['actions'][] = $link('cancel', get_string('canceldocument', 'mod_piquetcert'), ['issue' => $d->issueid], 'danger');
            }
        }
        if (!$staff) {
            $ic = $DB->get_record('piquetcert_issues', ['id' => $d->issueid], 'piquetcertid', MUST_EXIST);
            $doccm = get_coursemodule_from_instance('piquetcert', $ic->piquetcertid);
            if ($doccm) {
                $entry['actions'][] = ['url' => (new moodle_url('/mod/piquetcert/academic.php', ['id' => $doccm->id, 'action' => 'reissue']))->out(false),
                    'label' => get_string('requestreissue', 'mod_piquetcert'), 'style' => 'primary'];
            }
        }
        if ($p && registry::can($p, 'audit')) {
            $entry['actions'][] = $link('archive', get_string('archiveaudit', 'mod_piquetcert'), ['issue' => $d->issueid], 'secondary');
        }
        $data['documents'][] = $entry;
    }
    $data['documentpagination'] = $OUTPUT->paging_bar($DB->count_records('piquetcert_document', $docparams), $docpage, 25, $url, 'dpage');
    if ($p && registry::can($p, 'director')) {
        $data['showholds'] = true;
        $data['holds'] = [];
        $holds = $DB->get_recordset_sql(
            'SELECT h.id, h.piquetcertid, h.userid, h.reason
               FROM {piquetcert_holds} h
               JOIN {piquetcert} c ON c.id=h.piquetcertid
              WHERE c.academicprogram=? AND h.active=1
           ORDER BY h.id',
            [$p->id]
        );
        try {
            foreach ($holds as $h) {
                $holdcm = get_coursemodule_from_instance('piquetcert', $h->piquetcertid);
                $data['holds'][] = ['target' => $h->userid ? get_string('studentnumber', 'mod_piquetcert', $h->userid) : get_string('entireprogram', 'mod_piquetcert'),
                    'reason' => $h->reason, 'url' => $holdcm ? (new moodle_url(
                        '/mod/piquetcert/academic.php',
                        ['id' => $holdcm->id, 'action' => 'release', 'holdid' => $h->id]
                    ))->out(false) : ''];
            }
        } finally {
            $holds->close();
        }
    }
    if ($p && registry::can($p, 'audit')) {
        $apage = max(0, optional_param('apage', 0, PARAM_INT));
        $data['showaudit'] = true;
        $data['auditvalid'] = registry::verify_audit((int)$p->id);
        $data['events'] = [];
        foreach ($DB->get_records('piquetcert_audit', ['programid' => $p->id], 'id DESC', '*', $apage * 25, 25) as $event) {
            $data['events'][] = ['id' => $event->id, 'action' => $event->action, 'date' => userdate($event->timecreated),
                'userid' => $event->userid, 'targetid' => $event->targetid, 'ip' => $event->ip, 'metadata' => $event->metadata];
        }
        $data['auditpagination'] = $OUTPUT->paging_bar($DB->count_records('piquetcert_audit', ['programid' => $p->id]), $apage, 25, $url, 'apage');
    }
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_piquetcert/academic', $data);
echo $OUTPUT->footer();
