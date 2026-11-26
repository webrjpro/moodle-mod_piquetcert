<?php
// ==============================================================================
// mod_piquetcert — Index Page (Listagem de Certificados do Curso)
// Plataforma Lumen10 Tecnoeducacional
// ==============================================================================
require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT); // Course ID

$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_login($course);

$PAGE->set_url('/mod/piquetcert/index.php', ['id' => $id]);
$PAGE->set_title(format_string($course->fullname) . ': Certificados');
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context(context_course::instance($course->id));

echo $OUTPUT->header();

$piquetcerts = get_all_instances_in_course('piquetcert', $course);

if (empty($piquetcerts)) {
    echo $OUTPUT->notification('Nenhum certificado configurado neste curso.', 'info');
} else {
    echo '<div class="table-responsive">';
    echo '<table class="table table-hover align-middle">';
    echo '  <thead class="table-light"><tr><th>Nome do Documento</th><th class="text-end">Ação</th></tr></thead>';
    echo '  <tbody>';
    foreach ($piquetcerts as $pc) {
        echo '  <tr>';
        echo '    <td><a href="view.php?id=' . $pc->coursemodule . '" class="fw-bold text-decoration-none"><i class="fa fa-award text-primary me-2"></i>' . format_string($pc->name) . '</a></td>';
        echo '    <td class="text-end"><a href="view.php?id=' . $pc->coursemodule . '" class="btn btn-sm btn-outline-primary rounded-pill px-3">Acessar</a></td>';
        echo '  </tr>';
    }
    echo '  </tbody>';
    echo '</table>';
    echo '</div>';
}

echo $OUTPUT->footer();
