<?php
// ==============================================================================
// mod_piquetcert — Lançamento de Notas, TCC e Cálculo Automático do CR do Aluno
// Plataforma Lumen10 Tecnoeducacional
// ==============================================================================
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course Module ID
$userid = required_param('userid', PARAM_INT); // Student ID

$cm = get_coursemodule_from_id('piquetcert', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$piquetcert = $DB->get_record('piquetcert', ['id' => $cm->instance], '*', MUST_EXIST);
$student = $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);

require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/piquetcert:manage', $context);
\mod_piquetcert\issuance::require_recipient($piquetcert, $userid);

// Buscar registro existente ou criar
$record = $DB->get_record('piquetcert_student_records', [
    'piquetcertid' => $piquetcert->id,
    'userid' => $student->id
]);

// Buscar disciplinas da Categoria ou do Curso
$transcript = piquetcert_get_student_transcript($piquetcert, $course->id, $student->id);
$disciplinas = $transcript['items'];

// Processar Salvamento do Formulário
if (data_submitted()) {
    require_sesskey();
    $tcc_title = optional_param('tcc_title', '', PARAM_TEXT);
    $tcc_concept = optional_param('tcc_concept', '', PARAM_TEXT);
    $input_grades = optional_param_array('grades', [], PARAM_TEXT);

    // Calcular o CR (Coeficiente de Rendimento / Média Ponderada por C.H)
    $saved_grades = [];

    foreach ($disciplinas as $idx => $d) {
        $val_str = isset($input_grades[$idx]) ? trim($input_grades[$idx]) : '';
        $val_num = (float)str_replace(',', '.', $val_str);

        if ($val_str !== '' && (!is_numeric(str_replace(',', '.', $val_str)) || $val_num < 0 || $val_num > 10)) {
            throw new invalid_parameter_exception('Nota deve estar entre 0 e 10.');
        }
        $saved_grades[$idx] = $val_str;

        if ($val_str !== '') {
            $d->gradevalue = $val_num;
        }
    }

    $cr_calculated = \mod_piquetcert\academic::weighted($disciplinas) ?? 0.00;

    if (!$record) {
        $record = new stdClass();
        $record->piquetcertid = $piquetcert->id;
        $record->userid = $student->id;
        $record->tcc_title = $tcc_title;
        $record->tcc_concept = $tcc_concept;
        $record->custom_grades = json_encode($saved_grades, JSON_UNESCAPED_UNICODE);
        $record->cr_calculated = $cr_calculated;
        $record->timecreated = time();
        $record->timemodified = time();
        $DB->insert_record('piquetcert_student_records', $record);
    } else {
        $record->tcc_title = $tcc_title;
        $record->tcc_concept = $tcc_concept;
        $record->custom_grades = json_encode($saved_grades, JSON_UNESCAPED_UNICODE);
        $record->cr_calculated = $cr_calculated;
        $record->timemodified = time();
        $DB->update_record('piquetcert_student_records', $record);
    }

    redirect(new moodle_url('/mod/piquetcert/view.php', ['id' => $cm->id, 'tab' => 'manage']), 'Notas, TCC e CR do aluno salvos com sucesso!', 2);
}

// Configurar página
$PAGE->set_url('/mod/piquetcert/grade_student.php', ['id' => $cm->id, 'userid' => $student->id]);
$PAGE->set_title('Lançamento de Notas & Histórico — ' . fullname($student));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->requires->js_call_amd('mod_piquetcert/grade_student', 'init');

echo $OUTPUT->header();

$existing_tcc = $record ? $record->tcc_title : $piquetcert->tcc_title;
$existing_concept = $record ? $record->tcc_concept : $piquetcert->tcc_concept;
$existing_grades = ($record && !empty($record->custom_grades)) ? json_decode($record->custom_grades, true) : [];
foreach ($disciplinas as $idx => $d) {
    $override = $existing_grades[$idx] ?? '';
    if ($override !== '' && is_numeric(str_replace(',', '.', $override))) {
        $d->gradevalue = (float)str_replace(',', '.', $override);
    }
}
$average = \mod_piquetcert\academic::weighted($disciplinas);
$cr_atual = $average === null ? 'Pendente de notas/C.H' : \mod_piquetcert\academic::format($average);
if ($transcript['tcc']['grade'] !== null) {
    $existing_tcc = $transcript['tcc']['title'];
    $existing_concept = \mod_piquetcert\academic::format($transcript['tcc']['grade']);
}

echo '<div class="container py-3" style="max-width: 960px;">';
echo '  <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">';
echo '    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 pb-3 border-bottom">';
echo '      <div>';
echo '        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 mb-2 fw-semibold">Boletim Oficial de Certificação</span>';
echo '        <h3 class="fw-bold text-dark mb-1">Lançamento de Histórico: ' . s(fullname($student)) . '</h3>';
echo '        <p class="text-muted mb-0 small">Lance ou ajuste as notas das matérias da categoria e o Trabalho de Conclusão (TCC). O sistema calcula o CR automaticamente.</p>';
echo '      </div>';
echo '      <div class="text-end">';
echo '        <span class="text-muted d-block small">CR Atual:</span>';
echo '        <span class="fs-4 fw-bold text-success" id="cr-display">' . s($cr_atual) . '</span>';
echo '      </div>';
echo '    </div>';

echo '    <form method="post" action="grade_student.php?id=' . $cm->id . '&userid=' . $student->id . '">';
echo '      <input type="hidden" name="sesskey" value="' . s(sesskey()) . '">';

// Bloco do TCC
echo '      <div class="row g-3 my-3 p-3 bg-light rounded-3">';
echo '        <div class="col-md-9">';
echo '          <label class="form-label fw-bold small text-dark"><i class="fa fa-book me-1 text-primary"></i> Título do Trabalho de Conclusão de Curso (TCC):</label>';
echo '          <textarea name="tcc_title" class="form-control" rows="2" placeholder="Ex: OS PROGRAMAS DE INTEGRIDADE NAS CONTRATAÇÕES PÚBLICAS...">' . s($existing_tcc) . '</textarea>';
echo '        </div>';
echo '        <div class="col-md-3">';
echo '          <label class="form-label fw-bold small text-dark"><i class="fa fa-award me-1 text-warning"></i> Nota / Conceito do TCC:</label>';
echo '          <input type="text" name="tcc_concept" class="form-control form-control-lg text-center fw-bold" placeholder="Ex: 8,7" value="' . s($existing_concept) . '">';
echo '        </div>';
echo '      </div>';

// Tabela de Disciplinas da Categoria
echo '      <h5 class="fw-bold mt-4 mb-3 text-dark"><i class="fa fa-table-list text-primary me-2"></i> Disciplinas do Curso / Categoria</h5>';
echo '      <div class="table-responsive">';
echo '        <table class="table table-hover align-middle">';
echo '          <thead class="table-light">';
echo '            <tr>';
echo '              <th>Disciplina / Módulo</th>';
echo '              <th width="100" class="text-center">C.H</th>';
echo '              <th width="140" class="text-center">Nota do Aluno</th>';
echo '              <th>Professor - Titulação</th>';
echo '            </tr>';
echo '          </thead>';
echo '          <tbody>';

$total_ch_acumulada = 0;
foreach ($disciplinas as $idx => $d) {
    $nota_salva = isset($existing_grades[$idx]) && $existing_grades[$idx] !== ''
        ? $existing_grades[$idx]
        : (isset($d->gradevalue) ? \mod_piquetcert\academic::format($d->gradevalue) : '');
    $total_ch_acumulada += $d->ch;

    echo '          <tr>';
    echo '            <td><strong class="text-dark">' . s($d->name) . '</strong></td>';
    echo '            <td class="text-center"><span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">' . $d->ch . 'h</span></td>';
    echo '            <td class="text-center">';
    echo '              <input type="text" name="grades[' . $idx . ']" class="form-control text-center fw-bold grade-input" data-ch="' . $d->ch . '" value="' . s($nota_salva) . '" placeholder="Ex: 9,5" style="max-width: 110px; margin: 0 auto;">';
    echo '            </td>';
    echo '            <td class="text-muted small">' . s($d->professor) . '</td>';
    echo '          </tr>';
}

echo '          </tbody>';
echo '          <tfoot class="table-light fw-bold">';
echo '            <tr>';
echo '              <td>TOTAL DE HORAS:</td>';
echo '              <td class="text-center text-primary fs-6">' . $total_ch_acumulada . 'h</td>';
echo '              <td colspan="2" class="text-muted small">Cálculo ponderado do Coeficiente de Rendimento (CR)</td>';
echo '            </tr>';
echo '          </tfoot>';
echo '        </table>';
echo '      </div>';

// Botões de Ação
echo '      <div class="d-flex align-items-center justify-content-between pt-4 mt-3 border-top">';
echo '        <a href="view.php?id=' . $cm->id . '&tab=manage" class="btn btn-outline-secondary rounded-pill px-4">Voltar ao Painel</a>';
echo '        <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow-sm">';
echo '          <i class="fa fa-floppy-disk me-2"></i> Salvar Notas & Calcular CR';
echo '        </button>';
echo '      </div>';

echo '    </form>';
echo '  </div>';
echo '</div>';

echo $OUTPUT->footer();
