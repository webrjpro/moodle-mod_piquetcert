<?php
// ==============================================================================
// mod_piquetcert — Activity Settings Form (Formulário do Professor / Admin)
// Plataforma Lumen10 Tecnoeducacional
// ==============================================================================
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

class mod_piquetcert_mod_form extends moodleform_mod {

    public function definition() {
        global $DB, $CFG;

        $mform = $this->_form;
        $mform->addElement('header', 'academicregime', get_string('academicportal', 'mod_piquetcert'));
        $academichelp = 'Defina o tipo de formação, a instituição e as autoridades responsáveis. Pós-graduação e diplomas seguem análise institucional; baixar um documento existente não cria uma nova emissão.';
        if (!empty($this->_cm->id)) {
            $academichelp .= ' ' . html_writer::link(new moodle_url('/mod/piquetcert/academic.php', ['id' => $this->_cm->id]), 'Configurar formação, parcerias e nomeações');
        } else {
            $academichelp .= ' Salve a atividade para abrir a configuração institucional.';
        }
        $mform->addElement('static', 'academicregimehelp', '', $academichelp);

        // =====================================================================
        // 1. GERAL
        // =====================================================================
        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->setDefault('name', 'Lumen10 Certificados');

        $this->standard_intro_elements(get_string('description'));

        // =====================================================================
        // 2. ORIGEM DOS DADOS & SELEÇÃO DE CURSOS (HISTÓRICO ESCOLAR)
        // =====================================================================
        $mform->addElement('header', 'source_section', get_string('source_section', 'mod_piquetcert'));

        $sourcemodes = [
            'category' => get_string('source_mode_category', 'mod_piquetcert'),
            'selected' => get_string('source_mode_selected', 'mod_piquetcert'),
            'course'   => get_string('source_mode_course', 'mod_piquetcert'),
        ];
        $mform->addElement('select', 'source_mode', get_string('source_mode', 'mod_piquetcert'), $sourcemodes);
        $mform->setDefault('source_mode', 'category');
        $mform->addHelpButton('source_mode', 'source_mode', 'mod_piquetcert');

        // Carregar categorias de cursos respeitando visibilidade e permissões do usuário
        $categories = \core_course_category::make_categories_list();
        $mform->addElement('select', 'categoryid', get_string('categoryid', 'mod_piquetcert'), [0 => 'Selecione uma categoria'] + $categories);
        $mform->setDefault('categoryid', 0);
        $mform->hideIf('categoryid', 'source_mode', 'eq', 'course');

        // Preservar cursos já vinculados na instância atual para não perder seleção ao editar
        $existingselected = [];
        if (!empty($this->current->selected_courses)) {
            $rawselected = is_array($this->current->selected_courses)
                ? $this->current->selected_courses
                : explode(',', (string)$this->current->selected_courses);
            $existingselected = array_values(array_filter(array_map('intval', $rawselected)));
        }

        // Carregar cursos da plataforma filtrando cursos ocultos sem permissão de visualização
        $allcourses = $DB->get_records_sql("
            SELECT c.id, c.fullname, c.category, c.visible, cat.name as categoryname
            FROM {course} c
            LEFT JOIN {course_categories} cat ON cat.id = c.category
            WHERE c.id != ?
            ORDER BY cat.name ASC, c.sortorder ASC, c.fullname ASC
        ", [SITEID]);

        $course_options = [];
        foreach ($allcourses as $c) {
            $cid = (int)$c->id;
            if (empty($c->visible) && !in_array($cid, $existingselected, true) &&
                    !has_capability('moodle/course:viewhiddencourses', context_course::instance($cid))) {
                continue;
            }
            $catname = $categories[$c->category] ?? (!empty($c->categoryname) ? $c->categoryname : 'Sem categoria');
            $course_options[$cid] = "[{$catname}] " . format_string($c->fullname);
        }

        // Campo de seleção de cursos específicos
        $mform->addElement('autocomplete', 'selected_courses', get_string('selected_courses', 'mod_piquetcert'), $course_options, [
            'multiple' => true,
            'placeholder' => 'Clique para selecionar os módulos que devem sair no certificado...'
        ]);
        $mform->addHelpButton('selected_courses', 'selected_courses', 'mod_piquetcert');
        $mform->hideIf('selected_courses', 'source_mode', 'eq', 'course');

        // Filtro de exclusão automática por palavras-chave
        $mform->addElement('text', 'exclude_keywords', get_string('exclude_keywords', 'mod_piquetcert'), ['size' => '64']);
        $mform->setType('exclude_keywords', PARAM_TEXT);
        $mform->setDefault('exclude_keywords', 'secretaria, suporte, avisos, boas-vindas, coordenação, tutoria');
        $mform->addHelpButton('exclude_keywords', 'exclude_keywords', 'mod_piquetcert');
        $mform->hideIf('exclude_keywords', 'source_mode', 'eq', 'course');

        // =====================================================================
        // 3. IDENTIDADE VISUAL & AS 5 MOLDURAS
        // =====================================================================
        $mform->addElement('header', 'visual_identity', get_string('visual_identity', 'mod_piquetcert'));

        $frames = [
            'classic_gold'       => get_string('frame_classic_gold', 'mod_piquetcert'),
            'institutional_blue' => get_string('frame_institutional_blue', 'mod_piquetcert'),
            'cyber_tech'         => get_string('frame_cyber_tech', 'mod_piquetcert'),
            'minimal_royal'      => get_string('frame_minimal_royal', 'mod_piquetcert'),
            'emerald_prestige'   => get_string('frame_emerald_prestige', 'mod_piquetcert'),
            'custom'             => get_string('frame_custom', 'mod_piquetcert'),
        ];
        $mform->addElement('select', 'frame_template', get_string('frame_template', 'mod_piquetcert'), $frames);
        $mform->setDefault('frame_template', 'classic_gold');

        // Upload Moldura Personalizada
        $mform->addElement('filemanager', 'custom_frame', get_string('custom_frame', 'mod_piquetcert'), null, [
            'subdirs' => 0,
            'maxbytes' => 15728640,
            'maxfiles' => 1,
            'accepted_types' => ['.png', '.jpg', '.jpeg']
        ]);
        $mform->hideIf('custom_frame', 'frame_template', 'neq', 'custom');

        // Upload Logo Esquerda
        $mform->addElement('filemanager', 'logo_left', get_string('logo_left', 'mod_piquetcert'), null, [
            'subdirs' => 0,
            'maxbytes' => 10485760,
            'maxfiles' => 1,
            'accepted_types' => ['.png', '.jpg', '.jpeg']
        ]);

        // Upload Logo Direita
        $mform->addElement('filemanager', 'logo_right', get_string('logo_right', 'mod_piquetcert'), null, [
            'subdirs' => 0,
            'maxbytes' => 10485760,
            'maxfiles' => 1,
            'accepted_types' => ['.png', '.jpg', '.jpeg']
        ]);

        // Upload Marca d'água
        $mform->addElement('filemanager', 'watermark', get_string('watermark', 'mod_piquetcert'), null, [
            'subdirs' => 0,
            'maxbytes' => 10485760,
            'maxfiles' => 1,
            'accepted_types' => ['.png', '.jpg', '.jpeg']
        ]);

        // =====================================================================
        // 4. CONTEÚDO DA FRENTE (DIPLOMA OFICIAL)
        // =====================================================================
        $mform->addElement('header', 'front_text_section', get_string('front_text_section', 'mod_piquetcert'));

        $mform->addElement('text', 'institution_name', get_string('institution_name', 'mod_piquetcert'), ['size' => '64']);
        $mform->setType('institution_name', PARAM_TEXT);
        $mform->setDefault('institution_name', 'Plataforma Lumen10 Tecnoeducacional');

        $mform->addElement('text', 'institution_sub', get_string('institution_sub', 'mod_piquetcert'), ['size' => '64']);
        $mform->setType('institution_sub', PARAM_TEXT);
        $mform->setDefault('institution_sub', 'Escola Superior de Tecnologia e Formação Continuada');

        $mform->addElement('text', 'main_title', get_string('main_title', 'mod_piquetcert'), ['size' => '32']);
        $mform->setType('main_title', PARAM_TEXT);
        $mform->setDefault('main_title', 'CERTIFICADO');

        $default_texto_frente = "Certificamos que {NOME_ALUNO}, {NACIONALIDADE}, natural do Estado do {NATURALIDADE}, nascido(a) em {DATA_NASCIMENTO}, cédula de identidade RG nº {RG} {ORGAO_RG}, CPF nº {CPF}, concluiu com êxito e aproveitamento o curso de {CURSO}, com carga horária total de {CARGA_HORARIA} horas, nesta {INSTITUICAO}, estando apto(a) a gozar de todos os direitos e prerrogativas legais conferidas por esta certificação.";

        $mform->addElement('textarea', 'text_frente', get_string('text_frente', 'mod_piquetcert'), ['rows' => 5, 'cols' => 64]);
        $mform->setType('text_frente', PARAM_RAW);
        $mform->setDefault('text_frente', $default_texto_frente);
        $mform->addHelpButton('text_frente', 'text_frente', 'mod_piquetcert');

        $mform->addElement('text', 'city', get_string('city', 'mod_piquetcert'), ['size' => '32']);
        $mform->setType('city', PARAM_TEXT);
        $mform->setDefault('city', 'Rio de Janeiro');

        // Assinatura do Diretor
        $mform->addElement('text', 'director_name', get_string('director_name', 'mod_piquetcert'), ['size' => '64']);
        $mform->setType('director_name', PARAM_TEXT);
        $mform->setDefault('director_name', 'Carlos Antonio de Oliveira Piquet');

        $mform->addElement('text', 'director_role', get_string('director_role', 'mod_piquetcert'), ['size' => '64']);
        $mform->setType('director_role', PARAM_TEXT);
        $mform->setDefault('director_role', 'Diretor Geral');

        $mform->addElement('filemanager', 'signature_director', get_string('signature_director', 'mod_piquetcert'), null, [
            'subdirs' => 0,
            'maxbytes' => 5242880,
            'maxfiles' => 1,
            'accepted_types' => ['.png', '.jpg', '.jpeg']
        ]);

        // =====================================================================
        // 5. HISTÓRICO ESCOLAR OFICIAL (VERSO DO CERTIFICADO)
        // =====================================================================
        $mform->addElement('header', 'transcript_section', get_string('transcript_section', 'mod_piquetcert'));

        $mform->addElement('textarea', 'legal_accreditation', get_string('legal_accreditation', 'mod_piquetcert'), ['rows' => 3, 'cols' => 64]);
        $mform->setType('legal_accreditation', PARAM_RAW);
        $mform->setDefault('legal_accreditation', get_string('legal_accreditation_default', 'mod_piquetcert'));

        $mform->addElement('textarea', 'legal_registration_law', get_string('legal_registration_law', 'mod_piquetcert'), ['rows' => 3, 'cols' => 64]);
        $mform->setType('legal_registration_law', PARAM_RAW);
        $mform->setDefault('legal_registration_law', get_string('legal_registration_law_default', 'mod_piquetcert'));

        $mform->addElement('textarea', 'legal_declaration', get_string('legal_declaration', 'mod_piquetcert'), ['rows' => 3, 'cols' => 64]);
        $mform->setType('legal_declaration', PARAM_RAW);
        $mform->setDefault('legal_declaration', get_string('legal_declaration_default', 'mod_piquetcert'));

        $mform->addElement('text', 'book_number', get_string('book_number', 'mod_piquetcert'), ['size' => '10']);
        $mform->setType('book_number', PARAM_TEXT);
        $mform->setDefault('book_number', '01');

        $mform->addElement('text', 'page_number', get_string('page_number', 'mod_piquetcert'), ['size' => '10']);
        $mform->setType('page_number', PARAM_TEXT);
        $mform->setDefault('page_number', '48');

        $mform->addElement('text', 'custom_total_hours', get_string('custom_total_hours', 'mod_piquetcert'), ['size' => '10']);
        $mform->setType('custom_total_hours', PARAM_INT);
        $mform->setDefault('custom_total_hours', 0);
        $mform->addHelpButton('custom_total_hours', 'custom_total_hours', 'mod_piquetcert');

        $mform->addElement('text', 'min_grade', get_string('min_grade', 'mod_piquetcert'), ['size' => '10']);
        $mform->addElement('static', 'security_policy_note', '', get_string('policysettingsnote', 'mod_piquetcert'));
        if ($this->current->instance && has_capability('mod/piquetcert:configurepolicy', context_module::instance($this->current->coursemodule))) {
            $mform->addElement('static', 'security_policy_link', '', html_writer::link(
                new moodle_url('/mod/piquetcert/policy.php', ['id' => $this->current->coursemodule]), get_string('policytitle', 'mod_piquetcert')));
        }
        $mform->setType('min_grade', PARAM_FLOAT);
        $mform->setDefault('min_grade', 7.00);

        $mform->addElement('text', 'min_attendance', get_string('min_attendance', 'mod_piquetcert'), ['size' => '10']);
        $mform->setType('min_attendance', PARAM_INT);
        $mform->setDefault('min_attendance', 75);

        $mform->addElement('text', 'tcc_title', get_string('tcc_title', 'mod_piquetcert'), ['size' => '64']);
        $mform->setType('tcc_title', PARAM_TEXT);

        $mform->addElement('text', 'tcc_concept', get_string('tcc_concept', 'mod_piquetcert'), ['size' => '20']);
        $mform->setType('tcc_concept', PARAM_TEXT);

        // Assinatura da Secretaria
        $mform->addElement('text', 'secretary_name', get_string('secretary_name', 'mod_piquetcert'), ['size' => '64']);
        $mform->setType('secretary_name', PARAM_TEXT);
        $mform->setDefault('secretary_name', 'Secretaria de Registro Acadêmico');

        $mform->addElement('text', 'secretary_role', get_string('secretary_role', 'mod_piquetcert'), ['size' => '64']);
        $mform->setType('secretary_role', PARAM_TEXT);
        $mform->setDefault('secretary_role', 'Secretária Acadêmica');

        $mform->addElement('filemanager', 'signature_secretary', get_string('signature_secretary', 'mod_piquetcert'), null, [
            'subdirs' => 0,
            'maxbytes' => 5242880,
            'maxfiles' => 1,
            'accepted_types' => ['.png', '.jpg', '.jpeg']
        ]);

        // Elementos padrão do Moodle (Grupos, Restrição de Acesso, Conclusão de Atividade)
        $this->standard_coursemodule_elements();

        // Botões de Ação
        $this->add_action_buttons();
    }

    public function data_preprocessing(&$default_values) {
        if (str_starts_with($default_values['frame_template'] ?? '', 'legal_')) {
            $default_values['frame_template'] = 'institutional_blue';
        }
        if ($this->current->instance) {
            $context = context_module::instance($this->current->coursemodule);

            $fileareas = [
                'logo_left',
                'logo_right',
                'watermark',
                'custom_frame',
                'signature_director',
                'signature_secretary'
            ];

            foreach ($fileareas as $area) {
                $draftitemid = file_get_submitted_draft_itemid($area);
                file_prepare_draft_area(
                    $draftitemid,
                    $context->id,
                    'mod_piquetcert',
                    $area,
                    0,
                    ['subdirs' => 0, 'maxfiles' => 1]
                );
                $default_values[$area] = $draftitemid;
            }

            if (!empty($default_values['selected_courses']) && is_string($default_values['selected_courses'])) {
                $default_values['selected_courses'] = explode(',', $default_values['selected_courses']);
            }
        }
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if ($data['min_grade'] < 0 || $data['min_grade'] > 10) {
            $errors['min_grade'] = 'Use a escala de 0 a 10.';
        }
        if ($data['min_attendance'] < 0 || $data['min_attendance'] > 100) {
            $errors['min_attendance'] = 'Use uma porcentagem de 0 a 100.';
        }
        if ($data['custom_total_hours'] < 0) {
            $errors['custom_total_hours'] = 'Informe uma carga horária positiva.';
        }
        return $errors;
    }
}
