<?php
// ==============================================================================
// mod_piquetcert — View Page (Interface do Aluno & Painel em Lote do Professor)
// Plataforma Lumen10 Tecnoeducacional
// ==============================================================================
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course Module ID
$action = optional_param('action', '', PARAM_ALPHANUMEXT);
$tab = optional_param('tab', 'single', PARAM_ALPHA);

$cm = get_coursemodule_from_id('piquetcert', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$piquetcert = $DB->get_record('piquetcert', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/piquetcert:view', $context);

$is_teacher = has_capability('mod/piquetcert:manage', $context);

// =============================================================================
// PROCESSAMENTO DE AÇÕES DE DOWNLOAD
// =============================================================================

// 1. Download do Certificado Individual do Aluno
if ($action === 'download') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { throw new invalid_parameter_exception('Use the certificate issuance form'); }
    require_sesskey();
    \mod_piquetcert\pdf_generator::generate($piquetcert, $course, $USER->id, 'D');
    exit();
}

// 2. Pré-visualização do Administrador / Professor
if ($action === 'preview' && $is_teacher) {
    \mod_piquetcert\pdf_generator::generate($piquetcert, $course, $USER->id, 'I', true);
    exit();
}

// 3. Download do Certificado de um Aluno Específico pelo Professor
if ($action === 'viewuser' && $is_teacher) {
    require_sesskey();
    $target_uid = required_param('userid', PARAM_INT);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !\mod_piquetcert\issuance::existing($piquetcert, $target_uid)) {
        throw new invalid_parameter_exception('Use the certificate issuance form');
    }
    \mod_piquetcert\pdf_generator::generate($piquetcert, $course, $target_uid, 'I');
    exit();
}

// 4. Download em Lote em Arquivo .ZIP
if ($action === 'bulk_zip' && $is_teacher) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { throw new invalid_parameter_exception('Use the certificate issuance form'); }
    require_sesskey();
    $single_user = optional_param('single_user', 0, PARAM_INT);
    if ($single_user) {
        \mod_piquetcert\pdf_generator::generate($piquetcert, $course, $single_user, 'D');
        exit();
    }
    $selected_users = optional_param_array('selected_users', [], PARAM_INT);
    
    // Se nenhum aluno específico foi marcado ou se clicou em baixar tudo, selecionar todos os alunos inscritos
    if (optional_param('download_all', 0, PARAM_INT)) {
        $enrolled = get_enrolled_users($context, 'mod/piquetcert:receiveissue');
        $selected_users = array_keys($enrolled);
    }

    \mod_piquetcert\bulk_exporter::download_zip($piquetcert, $course, $selected_users);
    exit();
}

// =============================================================================
// RENDERIZAÇÃO DA PÁGINA WEB
// =============================================================================
$PAGE->set_url('/mod/piquetcert/view.php', ['id' => $cm->id, 'tab' => $tab]);
$PAGE->set_title(format_string($piquetcert->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$page = max(0, optional_param('page', 0, PARAM_INT));
$tab = $tab === 'manage' && $is_teacher ? 'manage' : 'single';
$PAGE->requires->js_call_amd('mod_piquetcert/dashboard', 'init');
$data = \mod_piquetcert\output\dashboard::data($piquetcert, $course, $cm, $is_teacher, $tab, $page);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_piquetcert/dashboard', $data);
echo $OUTPUT->footer();
