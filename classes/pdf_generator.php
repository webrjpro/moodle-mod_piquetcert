<?php
// ==============================================================================
// mod_piquetcert — Motor de Geração de PDF Oficial (Frente & Verso)
// Plataforma Lumen10 Tecnoeducacional
// ==============================================================================
namespace mod_piquetcert;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/pdflib.php');
require_once($CFG->libdir . '/tcpdf/tcpdf_barcodes_2d.php');

class pdf_generator {

    /**
     * Gera o PDF completo de 2 páginas (Diploma Frente + Histórico Escolar Verso)
     */
    public static function generate($piquetcert, $course, $userid, $output_mode = 'I', bool $preview = false) {
        global $CFG, $DB;

        // Imported and restored instances may legitimately contain nullable optional text.
        $piquetcert = clone $piquetcert;
        foreach (['institution_name', 'institution_sub', 'text_frente', 'legal_accreditation',
                'legal_registration_law', 'legal_declaration', 'book_number', 'page_number', 'city',
                'director_name', 'director_role', 'secretary_name', 'secretary_role', 'tcc_title', 'tcc_concept'] as $field) {
            $piquetcert->$field = (string)($piquetcert->$field ?? '');
        }

        // 1. Obter dados do aluno, curso e emissão
        $student = piquetcert_get_student_data($userid);
        if ($preview) {
            require_capability('mod/piquetcert:manage', issuance::context($piquetcert));
            $issue = (object)['code' => 'PREVIEW', 'register_number' => 0, 'timecreated' => time()];
        } else {
            issuance::require_download($piquetcert, (int)$userid);
            $issue = piquetcert_get_or_create_issue($piquetcert, $userid);
            if ($official = academic_registry::official_file($issue)) {
                academic_registry::download_audit($issue);
                if ($output_mode === 'S') { return $official->get_content(); }
                send_stored_file($official, 0, 0, $output_mode === 'D', ['cacheability'=>'private']);
            }
            $piquetcert = $DB->get_record('piquetcert', ['id'=>$issue->piquetcertid], '*', MUST_EXIST);
            $fs = get_file_storage();
            $stored = $fs->get_file(issuance::context($piquetcert)->id, 'mod_piquetcert', 'issued', $issue->id, '/', 'certificate.pdf');
            if ($stored) {
                security::require_clear((int)$piquetcert->id, (int)$userid);
                academic_registry::freeze_common($piquetcert, $issue, $stored);
                academic_registry::download_audit($issue);
                if ($output_mode === 'S') { return $stored->get_content(); }
                send_stored_file($stored, 0, 0, $output_mode === 'D', ['cacheability' => 'private']);
            }
        }
        $cm = get_coursemodule_from_instance('piquetcert', $piquetcert->id);
        $context = \context_module::instance($cm->id);

        $snapshot = !$preview ? json_decode($issue->snapshotdata ?? '', true) : null;
        if (!empty($snapshot['policy']) && !empty($snapshot['coursename'])) {
            $course = clone $course; $course->fullname = $snapshot['coursename'];
            $student->fullname = $snapshot['studentname'];
        }
        if (!empty($snapshot['certificate'])) {
            $currentid = $piquetcert->id; $currentcourse = $piquetcert->course;
            $piquetcert = (object)$snapshot['certificate'];
            // A restore remaps storage identity, while the issued document keeps its original content.
            $piquetcert->id = $currentid; $piquetcert->course = $currentcourse;
        }
        // 2. Obter histórico escolar e disciplinas
        $transcript = piquetcert_get_student_transcript($piquetcert, $course->id, $userid,
            (int)userdate($issue->timecreated, '%Y'));

        // 2.1 Obter dados específicos lançados pelo professor para este aluno (TCC, notas customizadas e CR)
        $student_rec = $DB->get_record('piquetcert_student_records', [
            'piquetcertid' => $piquetcert->id,
            'userid' => $userid
        ]);

        if (!empty($snapshot['transcript'])) {
            $transcript = $snapshot['transcript'];
            $transcript['items'] = array_map(static fn($item) => (object)$item, $transcript['items']);
            $student_rec = null; // Official source grades and TCC cannot be replaced by display overrides.
        }
        if ($student_rec && !empty($student_rec->custom_grades)) {
            $custom_grades = json_decode($student_rec->custom_grades, true);
            if (is_array($custom_grades)) {
                foreach ($transcript['items'] as $idx => $item) {
                    if (isset($custom_grades[$idx]) && $custom_grades[$idx] !== '') {
                        $raw = str_replace(',', '.', (string)$custom_grades[$idx]);
                        $item->gradevalue = is_numeric($raw) && (float)$raw >= 0 && (float)$raw <= 10 ? (float)$raw : null;
                        $item->nota = academic::format($item->gradevalue);
                    }
                }
            }
        }

        $transcript['weighted_average'] = academic::weighted($transcript['items']);
        // 3. Inicializar TCPDF em formato A4 Paisagem (297mm x 210mm)
        $pdf = new \pdf('L', 'mm', 'A4', true, 'UTF-8', false);

        // Configurações do documento
        $pdf->SetCreator('Plataforma Lumen10 Tecnoeducacional');
        $pdf->SetAuthor($piquetcert->institution_name);
        $pdf->SetTitle('Certificado Oficial - ' . $student->fullname);
        $pdf->SetSubject('Diploma e Histórico Escolar');

        // Remover cabeçalhos e rodapés padrão do TCPDF
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->SetMargins(0, 0, 0);

        // =====================================================================
        // PÁGINA 1: A FRENTE (DIPLOMA OFICIAL DE HONRA)
        // =====================================================================
        $pdf->AddPage('L', 'A4');

        // 1.1 Renderizar a Moldura e eventual Marca d'água institucional
        self::render_frame($pdf, $piquetcert, $context);
        self::render_watermark($pdf, $context);

        // 1.2 Renderizar Logos
        self::render_logos($pdf, $context);

        // 1.3 Cabeçalho Institucional
        $pdf->SetTextColor(0, 45, 85); // Azul clássico nobre
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetXY(55, 20);
        $pdf->Cell(187, 6, mb_strtoupper($piquetcert->institution_name, 'UTF-8'), 0, 1, 'C');

        if (!empty($piquetcert->institution_sub)) {
            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetTextColor(0, 75, 135);
            $pdf->SetX(55);
            $pdf->Cell(187, 5, $piquetcert->institution_sub, 0, 1, 'C');
        }

        // 1.4 Título Grande
        $pdf->SetTextColor(15, 23, 42); // Obsidian Night
        $pdf->SetFont('helvetica', 'B', 28);
        $pdf->SetXY(20, 52);
        $pdf->Cell(257, 12, $piquetcert->main_title, 0, 1, 'C');

        // 1.5 "Certificamos que"
        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('helvetica', '', 14);
        $pdf->SetXY(20, 68);
        $pdf->Cell(257, 8, 'Certificamos que', 0, 1, 'C');

        // 1.6 Nome do Aluno em Destaque
        $pdf->SetTextColor(9, 13, 22);
        $pdf->SetFont('helvetica', 'B', 18);
        $pdf->SetXY(20, 78);
        $pdf->Cell(257, 10, mb_strtoupper($student->fullname, 'UTF-8'), 0, 1, 'C');

        // 1.7 Texto Oficial da Certificação com Substituição de Tags
        $total_ch = !empty($piquetcert->custom_total_hours) ? $piquetcert->custom_total_hours : $transcript['total_ch'];

        $tags = [
            '{NOME_ALUNO}'       => mb_strtoupper($student->fullname, 'UTF-8'),
            '{NACIONALIDADE}'    => $student->nacionalidade,
            '{NATURALIDADE}'     => $student->naturalidade,
            '{DATA_NASCIMENTO}'  => $student->data_nascimento,
            '{RG}'               => $student->rg,
            '{ORGAO_RG}'         => $student->orgao_rg,
            '{CPF}'              => $student->cpf,
            '{CURSO}'            => mb_strtoupper($course->fullname, 'UTF-8'),
            '{CARGA_HORARIA}'    => ($total_ch > 0 ? $total_ch : 'Não informado'),
            '{INSTITUICAO}'      => $piquetcert->institution_name,
        ];

        $texto = str_replace(array_keys($tags), array_values($tags), $piquetcert->text_frente);

        $pdf->SetTextColor(30, 41, 59);
        $pdf->SetFont('helvetica', '', 11.5);
        $pdf->SetXY(26, 92);
        // Texto justificado com margens elegantes
        $pdf->MultiCell(245, 6.2, $texto, 0, 'J', false, 1);

        // 1.8 Data por Extenso
        $data_emissao = self::format_date_pt((int)$issue->timecreated, $piquetcert->city);
        $pdf->SetFont('helvetica', '', 11);
        $pdf->SetXY(20, 142);
        $pdf->Cell(257, 7, $data_emissao, 0, 1, 'C');

        // 1.9 Assinatura do Diretor
        self::render_signature_director($pdf, $piquetcert, $context, (int)$issue->timecreated);


        // =====================================================================
        // PÁGINA 2: O VERSO (HISTÓRICO ESCOLAR OFICIAL COM QR CODE)
        // =====================================================================
        $pdf->AddPage('L', 'A4');

        // 2.1 QR Code e Código de Autenticidade (Topo Direito)
        $clean_base = rtrim($CFG->wwwroot, '/');
        $verify_url = $clean_base . '/mod/piquetcert/verify.php?code=' . $issue->code;
        self::render_qrcode($pdf, $issue->code, $verify_url);

        // 2.2 Caixas Institucionais da Coluna Esquerda
        self::render_left_boxes($pdf, $piquetcert, $issue, $course, $total_ch, $context, $student_rec, $transcript);

        // 2.3 Caixa com Dados Pessoais do Aluno (Topo Direito)
        self::render_student_box($pdf, $student);

        // 2.4 Título do Histórico Escolar
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.3);
        $pdf->Rect(118, 62, 165, 14, 'DF');

        $pdf->SetFont('helvetica', 'B', 8.5);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY(118, 63.5);
        $pdf->MultiCell(165, 4, 'HISTÓRICO ESCOLAR DO CURSO DE ' . mb_strtoupper($course->fullname, 'UTF-8'),
            0, 'C', false, 1, '', '', true, 0, false, true, 8, 'M', true);

        $pdf->SetFont('helvetica', '', 7.5);
        $pdf->SetXY(119, 71);
        $pdf->Cell(163, 4, 'Turma: ' . $transcript['turma_label'], 0, 1, 'C', false, '', 1);
        // 2.5 Tabela Dinâmica do Histórico de Disciplinas e Notas
        self::render_transcript_table($pdf, $transcript, $total_ch, $student->fullname, $issue->code, $verify_url);

        // 2.6 Rodapé do Verso
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(50, 50, 50);
        $pdf->SetXY(14, 194);
        $pdf->Cell(269, 4, 'Autenticidade institucional: consulte o código de verificação do documento.', 0, 1, 'L');
        $pdf->SetXY(14, 198);
        $pdf->Cell(269, 4, 'Validar documento oficial em: ' . $verify_url, 0, 1, 'L');

        // Saída do PDF
        if ($preview) {
            for ($previewpage=1;$previewpage<=$pdf->getNumPages();$previewpage++) {
            $pdf->setPage($previewpage);
            $pdf->SetTextColor(180, 20, 20);
            $pdf->SetFont('helvetica', 'B', 14);
            $pdf->SetXY(40, 180);
            $pdf->Cell(217, 10, 'PRÉ-VISUALIZAÇÃO — SEM VALIDADE PARA CERTIFICAÇÃO', 0, 0, 'C');
            }
        } else {
            $content = $pdf->Output('certificate.pdf', 'S');
            $lock = \core\lock\lock_config::get_lock_factory('mod_piquetcert')->get_lock('pdf:' . $issue->id, 10);
            if (!$lock) { throw new \moodle_exception('issuancebusy', 'mod_piquetcert'); }
            try {
                $contextid = issuance::context($piquetcert)->id;
                $stored = $fs->get_file($contextid, 'mod_piquetcert', 'issued', $issue->id, '/', 'certificate.pdf');
                if (!$stored) {
                    $stored = $fs->create_file_from_string(['contextid' => $contextid, 'component' => 'mod_piquetcert',
                        'filearea' => 'issued', 'itemid' => $issue->id, 'filepath' => '/', 'filename' => 'certificate.pdf',
                        'userid' => $userid, 'mimetype' => 'application/pdf'], $content);
                }
            } finally { $lock->release(); }
            academic_registry::freeze_common($piquetcert, $issue, $stored);
            academic_registry::download_audit($issue);
            security::require_clear((int)$piquetcert->id, (int)$userid);
            if ($output_mode === 'S') { return $stored->get_content(); }
            send_stored_file($stored, 0, 0, $output_mode === 'D', ['cacheability' => 'private']);
        }
        $filename = 'Certificado_' . clean_filename($student->fullname) . '.pdf';
        if ($output_mode === 'S') {
            return $pdf->Output($filename, 'S'); // String (para empacotar em ZIP)
        } else {
            $pdf->Output($filename, $output_mode); // 'I' = Inline, 'D' = Download
            exit();
        }
    }

    /**
     * Renderiza as 5 molduras com precisão milimétrica
     */
    private static function render_frame($pdf, $piquetcert, $context) {
        $frame = $piquetcert->frame_template;
        // Também reconhece molduras institucionais de backups anteriores.
        if (str_starts_with($frame, 'legal_')) {
            $frame = 'institutional_blue';
        }

        // Se for personalizada, buscar arquivo enviado
        if ($frame === 'custom') {
            $fs = get_file_storage();
            $files = $fs->get_area_files($context->id, 'mod_piquetcert', 'custom_frame', 0, 'itemid', false);
            if (!empty($files)) {
                $file = reset($files);
                $imagepath = $file->copy_content_to_temp();
                $pdf->Image($imagepath, 0, 0, 297, 210, '', '', '', false, 300, '', false, false, 0);
                @unlink($imagepath);
                return;
            }
        }

        // Desenhar molduras vetoriais de altíssima resolução
        switch ($frame) {
            case 'institutional_blue':
                // Moldura Institucional Azul Lumen10.
                $pdf->SetDrawColor(0, 45, 85);
                $pdf->SetLineWidth(1.2);
                $pdf->Rect(10, 10, 277, 190);
                $pdf->SetLineWidth(0.4);
                $pdf->Rect(12, 12, 273, 186);
                $pdf->SetDrawColor(0, 90, 146);
                $pdf->SetLineWidth(0.2);
                $pdf->Rect(14, 14, 269, 182);

                // Cantoneiras elegantes
                self::draw_corner_brackets($pdf, 14, 14, 269, 182, [0, 45, 85]);
                break;

            case 'cyber_tech':
                // Moldura Cyber Tech (Identidade Plataforma Lumen10 - Electric Indigo)
                $pdf->SetDrawColor(79, 70, 229);
                $pdf->SetLineWidth(1.4);
                $pdf->Rect(10, 10, 277, 190);
                $pdf->SetDrawColor(124, 58, 237);
                $pdf->SetLineWidth(0.4);
                $pdf->Rect(13, 13, 271, 184);
                $pdf->SetDrawColor(6, 182, 212);
                $pdf->SetLineWidth(0.2);
                $pdf->Rect(15, 15, 267, 180);
                break;

            case 'minimal_royal':
                // Moldura Minimalista Nobre
                $pdf->SetDrawColor(15, 23, 42);
                $pdf->SetLineWidth(0.8);
                $pdf->Rect(12, 12, 273, 186);
                $pdf->SetLineWidth(0.2);
                $pdf->Rect(14, 14, 269, 182);
                break;

            case 'emerald_prestige':
                // Moldura Esmeralda e Ouro
                $pdf->SetDrawColor(16, 185, 129);
                $pdf->SetLineWidth(1.2);
                $pdf->Rect(10, 10, 277, 190);
                $pdf->SetDrawColor(245, 158, 11);
                $pdf->SetLineWidth(0.5);
                $pdf->Rect(13, 13, 271, 184);
                break;

            case 'classic_gold':
            default:
                // Moldura Universitária Clássica (Ouro Imperial)
                $pdf->SetDrawColor(180, 130, 40);
                $pdf->SetLineWidth(1.6);
                $pdf->Rect(10, 10, 277, 190);
                $pdf->SetDrawColor(218, 165, 32);
                $pdf->SetLineWidth(0.5);
                $pdf->Rect(12.5, 12.5, 272, 185);
                $pdf->SetDrawColor(140, 95, 25);
                $pdf->SetLineWidth(0.2);
                $pdf->Rect(14.5, 14.5, 268, 181);
                self::draw_corner_brackets($pdf, 14.5, 14.5, 268, 181, [180, 130, 40]);
                break;
        }
    }

    /**
     * Desenha cantoneiras ornamentais clássicas
     */
    private static function draw_corner_brackets($pdf, $x, $y, $w, $h, $color) {
        $pdf->SetDrawColor($color[0], $color[1], $color[2]);
        $pdf->SetLineWidth(0.8);
        $size = 8;
        // Top Left
        $pdf->Line($x, $y + $size, $x, $y);
        $pdf->Line($x, $y, $x + $size, $y);
        // Top Right
        $pdf->Line($x + $w - $size, $y, $x + $w, $y);
        $pdf->Line($x + $w, $y, $x + $w, $y + $size);
        // Bottom Left
        $pdf->Line($x, $y + $h - $size, $x, $y + $h);
        $pdf->Line($x, $y + $h, $x + $size, $y + $h);
        // Bottom Right
        $pdf->Line($x + $w - $size, $y + $h, $x + $w, $y + $h);
        $pdf->Line($x + $w, $y + $h - $size, $x + $w, $y + $h);
    }

    /**
     * Renderiza marca d'água central sutil quando configurada na atividade
     */
    private static function render_watermark($pdf, $context): void {
        $files = get_file_storage()->get_area_files($context->id, 'mod_piquetcert', 'watermark', 0, 'itemid', false);
        if (empty($files)) {
            return;
        }
        $file = reset($files);
        $info = $file->get_imageinfo();
        if (!$info || empty($info['width']) || empty($info['height'])) {
            return;
        }
        $scale = min(130 / $info['width'], 110 / $info['height']);
        $width = $info['width'] * $scale;
        $height = $info['height'] * $scale;
        $img = $file->copy_content_to_temp();
        try {
            if (method_exists($pdf, 'SetAlpha')) {
                $pdf->SetAlpha(0.08);
            }
            $pdf->Image($img, 148.5 - ($width / 2), 105 - ($height / 2), $width, $height, '', '', '', false, 300);
        } finally {
            if (method_exists($pdf, 'SetAlpha')) {
                $pdf->SetAlpha(1);
            }
            @unlink($img);
        }
    }

    /**
     * Renderiza logos nos cantos superiores
     */
    private static function render_logos($pdf, $context) {
        $fs = get_file_storage();

        // Logo Esquerda
        $files_left = $fs->get_area_files($context->id, 'mod_piquetcert', 'logo_left', 0, 'itemid', false);
        if (!empty($files_left)) {
            $file = reset($files_left);
            $img = $file->copy_content_to_temp();
            try {
                $pdf->Image($img, 20, 18, 32, 0, '', '', '', false, 300);
            } finally {
                @unlink($img);
            }
        }

        // Logo Direita
        $files_right = $fs->get_area_files($context->id, 'mod_piquetcert', 'logo_right', 0, 'itemid', false);
        if (!empty($files_right)) {
            $file = reset($files_right);
            $img = $file->copy_content_to_temp();
            try {
                $pdf->Image($img, 245, 18, 32, 0, '', '', '', false, 300);
            } finally {
                @unlink($img);
            }
        }
    }

    /**
     * Renderiza o bloco de assinatura do Diretor com carimbo digital
     */
    private static function render_signature_director($pdf, $piquetcert, $context, int $timestamp = 0) {
        $fs = get_file_storage();
        $files = $fs->get_area_files($context->id, 'mod_piquetcert', 'signature_director', 0, 'itemid', false);

        $sig_y = 158;
        if (!empty($files)) {
            $file = reset($files);
            $img = $file->copy_content_to_temp();
            try {
                $pdf->Image($img, 126, $sig_y - 12, 45, 14, '', '', '', false, 300);
            } finally {
                @unlink($img);
            }
        }

        $issuedtime = $timestamp > 0 ? $timestamp : time();
        $dt = (new \DateTimeImmutable('@' . $issuedtime))->setTimezone(\core_date::get_server_timezone_object());

        // Carimbo digital
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->SetXY(110, $sig_y - 2);
        $pdf->Cell(77, 3, 'Digitally signed by ' . mb_strtoupper($piquetcert->director_name, 'UTF-8'), 0, 1, 'C');
        $pdf->SetX(110);
        $pdf->Cell(77, 3, 'Date: ' . $dt->format('Y.m.d H:i:s T'), 0, 1, 'C');

        // Linha
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.4);
        $pdf->Line(115, $sig_y + 6, 182, $sig_y + 6);

        // Nome e Cargo
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY(110, $sig_y + 7.5);
        $pdf->Cell(77, 4.5, $piquetcert->director_name, 0, 1, 'C');

        $pdf->SetFont('helvetica', '', 9);
        $pdf->SetX(110);
        $pdf->Cell(77, 4, $piquetcert->director_role, 0, 1, 'C');
    }

    /**
     * Renderiza o QR Code dinâmico com link de autenticidade
     */
    private static function render_qrcode($pdf, $code, $url) {
        $style = [
            'border' => 0,
            'vpadding' => 0,
            'hpadding' => 0,
            'fgcolor' => [0, 0, 0],
            'bgcolor' => false,
            'module_width' => 1,
            'module_height' => 1
        ];

        // QR Code de 22mm x 22mm no topo direito
        $pdf->write2DBarcode($url, 'QRCODE,H', 260, 10, 22, 22, $style, 'N');

        $pdf->SetFont('helvetica', '', 5.5);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->SetXY(255, 32.5);
        $pdf->Cell(32, 3, $code, 0, 1, 'C');
    }

    /** Place the stored secretary image above its line without stretching or crossing the box. */
    private static function render_secretary_signature($pdf, $context): void {
        $files = get_file_storage()->get_area_files($context->id, 'mod_piquetcert',
            'signature_secretary', 0, 'id', false);
        if (!$files) {
            return;
        }
        $file = reset($files);
        $info = $file->get_imageinfo();
        if (!$info || empty($info['width']) || empty($info['height'])) {
            return;
        }
        $scale = min(75 / $info['width'], 10 / $info['height']);
        $width = $info['width'] * $scale;
        $height = $info['height'] * $scale;
        $imagepath = $file->copy_content_to_temp();
        try {
            $pdf->Image($imagepath, 63 - $width / 2, 71 - $height, $width, $height,
                '', '', '', false, 300);
        } finally {
            @unlink($imagepath);
        }
    }

    /**
     * Renderiza as caixas oficiais da coluna esquerda do Verso
     */
    private static function render_left_boxes($pdf, $piquetcert, $issue, $course, $total_ch, $context, $student_rec, $transcript) {
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.3);

        // Caixa 1: Credenciamento
        $pdf->Rect(14, 12, 98, 26);
        $pdf->SetFont('helvetica', 'B', 7.5);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY(15.5, 13.5);
        $pdf->MultiCell(95, 3.8, $piquetcert->institution_name . ' — ' . $piquetcert->legal_accreditation, 0, 'L');

        // Caixa 2: Registro do Certificado
        $pdf->Rect(14, 41, 98, 38);
        $pdf->SetFont('helvetica', '', 7.5);
        $pdf->SetXY(15.5, 42.5);
        $pdf->MultiCell(95, 3.5, $piquetcert->legal_registration_law, 0, 'L');

        $pdf->SetFont('helvetica', 'B', 7.5);
        $pdf->SetX(15.5);
        $pdf->Cell(95, 3.5, 'Registro nº ' . sprintf('%03d', $issue->register_number), 0, 1, 'L');
        $pdf->SetX(15.5);
        $pdf->Cell(95, 3.5, 'Livro nº ' . $piquetcert->book_number . ' Folha nº ' . $piquetcert->page_number, 0, 1, 'L');
        $issueddt = (new \DateTimeImmutable('@' . (int)$issue->timecreated))
            ->setTimezone(\core_date::get_server_timezone_object());
        $pdf->SetX(15.5);
        $pdf->Cell(95, 3.5, $piquetcert->city . ', ' . $issueddt->format('d/m/Y'), 0, 1, 'L');

        // Assinatura enviada pela Secretaria, mantendo a proporção no espaço acima da linha.
        self::render_secretary_signature($pdf, $context);
        $pdf->Line(20, 72, 106, 72);
        $pdf->SetFont('helvetica', 'B', 7.5);
        $pdf->SetXY(14, 73);
        $pdf->Cell(98, 4, $piquetcert->secretary_name . ' — ' . $piquetcert->secretary_role, 0, 1, 'C');

        // Caixa 3: Declaração Legal
        $pdf->Rect(14, 82, 98, 18);
        $pdf->SetFont('helvetica', 'B', 7.5);
        $pdf->SetXY(15.5, 83.5);
        $pdf->MultiCell(95, 3.5, $piquetcert->legal_declaration, 0, 'L');

        // Caixa 4: Período, C.H, Média, Frequência e CR Calculado
        $pdf->Rect(14, 103, 98, 23);
        $pdf->SetFont('helvetica', '', 7.5);
        $pdf->SetXY(15.5, 104.5);
        $pdf->Cell(95, 3.6, 'Carga horária total: ' . ($total_ch > 0 ? $total_ch . 'h' : 'Não informado'), 0, 1, 'L');
        $pdf->SetX(15.5);
        $pdf->Cell(95, 3.6, 'Média mínima para aprovação: ' . number_format($piquetcert->min_grade, 1, ',', '.'), 0, 1, 'L');
        $pdf->SetX(15.5);
        $pdf->Cell(95, 3.6, 'Frequência mínima para aprovação: ' . $piquetcert->min_attendance . '%', 0, 1, 'L');

        if ($transcript['weighted_average'] !== null) {
            $pdf->SetFont('helvetica', 'B', 7.5);
            $pdf->SetX(15.5);
            $pdf->Cell(95, 3.6, 'Média ponderada (C.H): ' . academic::format($transcript['weighted_average']), 0, 1, 'L');
        } else {
            $pdf->SetX(15.5);
            $pdf->Cell(95, 3.6, 'Média ponderada: pendente de notas/carga horária', 0, 1, 'L');
        }

        // Caixa 5: TCC (se houver)
        $tcc_title = ($student_rec && !empty($student_rec->tcc_title)) ? $student_rec->tcc_title : $piquetcert->tcc_title;
        $tcc_concept = ($student_rec && !empty($student_rec->tcc_concept)) ? $student_rec->tcc_concept : $piquetcert->tcc_concept;

        if ($transcript['tcc']['grade'] !== null) {
            $tcc_title = $transcript['tcc']['title'];
        }
        if (!empty($tcc_title)) {
            $pdf->Rect(14, 129, 98, 24);
            $pdf->SetFont('helvetica', 'B', 7.5);
            $pdf->SetXY(15.5, 130.5);
            $pdf->Cell(95, 3.5, 'Título do Trabalho de Conclusão:', 0, 1, 'L');
            $pdf->SetFont('helvetica', '', 7);
            $pdf->SetX(15.5);
            $pdf->MultiCell(95, 3.5, $tcc_title, 0, 'L');
            if ($transcript['tcc']['grade'] !== null) {
                $pdf->SetFont('helvetica', 'B', 7.5);
                $pdf->SetX(15.5);
                $pdf->Cell(95, 3.5, 'Nota média do TCC: ' . academic::format($transcript['tcc']['grade']), 0, 1, 'L');
            }
            if (!empty($tcc_concept)) {
                $pdf->SetFont('helvetica', 'B', 7.5);
                $pdf->SetX(15.5);
                $pdf->Cell(95, 3.5, 'Conceito: ' . $tcc_concept, 0, 1, 'L');
            }
        }
    }

    /**
     * Renderiza caixa com dados civis do aluno
     */
    private static function render_student_box($pdf, $student) {
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.3);
        $pdf->Rect(118, 12, 138, 26);

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY(120, 13.5);
        $pdf->Cell(134, 4, 'Nome: ' . $student->fullname, 0, 1, 'L');

        $pdf->SetFont('helvetica', '', 7.5);
        $pdf->SetX(120);
        $pdf->Cell(134, 3.8, 'Documento de Identidade: ' . $student->rg . '  Expedido por: ' . $student->orgao_rg . '  CPF: ' . $student->cpf, 0, 1, 'L');

        $pdf->SetX(120);
        $pdf->Cell(134, 3.8, 'Data de Nascimento: ' . $student->data_nascimento, 0, 1, 'L');

        $pdf->SetX(120);
        $pdf->Cell(134, 3.8, 'Cidade: ' . $student->city . '   Estado: ' . $student->estado . '   País: ' . $student->country . '   Nacionalidade: ' . $student->nacionalidade, 0, 1, 'L');
    }

    /**
     * Renderiza a Tabela de Disciplinas do Histórico Escolar
     */
    private static function render_transcript_table($pdf, $transcript, $total_ch, $studentname, $code, $verifyurl) {
        $start_x = 118;
        $start_y = 78;
        $w_disc = 82;
        $w_ch = 12;
        $w_turma = 18;
        $w_nota = 12;
        $w_prof = 41;
        $row_h = 5.2;

        // Cabeçalho da Tabela
        $pdf->SetFont('helvetica', 'B', 7.5);
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.2);

        $y = $start_y;
        $header = function() use ($pdf, &$start_x, &$y, $w_disc, $w_ch, $w_turma, $w_nota, $w_prof, $row_h) {
        $pdf->SetFont('helvetica', 'B', 7.5);
        $pdf->SetXY($start_x, $y);
        $pdf->Cell($w_disc, $row_h, 'Disciplinas / Módulos', 1, 0, 'L');
        $pdf->Cell($w_ch, $row_h, 'C.H', 1, 0, 'C');
        $pdf->Cell($w_turma, $row_h, 'Turma/Ano', 1, 0, 'C');
        $pdf->Cell($w_nota, $row_h, 'Nota', 1, 0, 'C');
        $pdf->Cell($w_prof, $row_h, 'Professor - Titulação', 1, 1, 'L');
        $y += $row_h;
        };
        $header();

        // Linhas de Disciplinas
        $pdf->SetFont('helvetica', '', 7);

        foreach ($transcript['items'] as $item) {
            if ($y + $row_h > 185) {
                $pdf->AddPage('L', 'A4');
                self::render_qrcode($pdf, $code, $verifyurl);
                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->SetXY(14, 12);
                $pdf->Cell(165, 4, 'HISTÓRICO ESCOLAR — CONTINUAÇÃO', 0, 1, 'L');
                $pdf->SetFont('helvetica', '', 7.5);
                $pdf->SetX(14);
                $pdf->Cell(165, 4, 'Nome: ' . $studentname, 0, 1, 'L', false, '', 1);
                $pdf->SetX(14);
                $pdf->Cell(165, 4, 'Turma: ' . $transcript['turma_label'], 0, 1, 'L', false, '', 1);
                $start_x = 14; $y = 28;
                $header();
                $pdf->SetFont('helvetica', '', 7);
            }

            $pdf->SetXY($start_x, $y);
            $pdf->Cell($w_disc, $row_h, \core_text::substr((string)$item->name, 0, 52), 1, 0, 'L', false, '', 1);
            $pdf->Cell($w_ch, $row_h, $item->ch > 0 ? $item->ch : '—', 1, 0, 'C');
            $pdf->Cell($w_turma, $row_h, $item->turma, 1, 0, 'C', false, '', 1);
            $pdf->Cell($w_nota, $row_h, $item->nota, 1, 0, 'C');
            $pdf->Cell($w_prof, $row_h, \core_text::substr((string)$item->professor, 0, 26), 1, 1, 'L', false, '', 1);
            $y += $row_h;
        }

        // Linha TOTAL
        $pdf->SetFont('helvetica', 'B', 7.5);
        $pdf->SetXY($start_x, $y);
        $pdf->Cell($w_disc, $row_h, 'TOTAL', 1, 0, 'L');
        $pdf->Cell($w_ch, $row_h, $total_ch > 0 ? $total_ch . 'h' : '—', 1, 0, 'C');
        $pdf->Cell($w_turma + $w_nota + $w_prof, $row_h, '', 1, 1, 'L');
    }

    /**
     * Formata data por extenso em português usando o fuso institucional do servidor Moodle
     */
    private static function format_date_pt($timestamp, $city = 'Rio de Janeiro') {
        $meses = [
            1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
            5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
            9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro'
        ];

        $dt = (new \DateTimeImmutable('@' . (int)$timestamp))->setTimezone(\core_date::get_server_timezone_object());
        $dia = $dt->format('j');
        $mes = $meses[(int)$dt->format('n')];
        $ano = $dt->format('Y');

        return $city . ', ' . $dia . ' de ' . $mes . ' de ' . $ano . '.';
    }
}
