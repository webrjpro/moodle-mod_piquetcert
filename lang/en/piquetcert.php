<?php
$string['policytitle'] = 'Requisitos e segurança da certificação';
$string['policyhelp'] = 'Novas emissões só são liberadas após aprovação destas regras pelo gestor. Selecione TODOS os módulos obrigatórios, sem depender das matrículas atuais do aluno. Notas são lidas do Moodle, na escala de 0 a 10; não use lançamentos do modelo para liberar emissão. Fontes removidas, notas ausentes/ocultas, frequência sem validação do professor e pendências documentais bloqueiam a emissão. Alterações são auditadas. Certificados existentes mantêm seu código; bloqueios de segurança também suspendem a validação pública.';
$string['policyenabled'] = 'Liberar novas emissões após cumprir os requisitos';
$string['policycourses'] = 'Módulos obrigatórios da formação';
$string['policyformationname'] = 'Formation name on the certificate (empty: module category)';
$string['policyminimum'] = 'Nota mínima por módulo e avaliação (7 a 10)';
$string['policymimum'] = 'Nota mínima';
$string['policytccminimum'] = 'Média mínima do TCC (7 a 10)';
$string['policyallgrades'] = 'Exigir a nota mínima em TODAS as avaliações, além da média do módulo';
$string['policycompletion'] = 'Etapas concluídas';
$string['policytccrequired'] = 'Exigir TCC aprovado e versão definitiva validada';
$string['policyattendancerequired'] = 'Exigir frequência validada';
$string['policydocumentsrequired'] = 'Exigir documentos completos e sem pendências';
$string['policytcccms'] = 'Atividades TCC obrigatórias';
$string['policyattendancecms'] = 'Fontes de frequência: Presença ou Ao Vivo';
$string['policydocumentcms'] = 'Prontuários obrigatórios nas atividades';
$string['policydocumentcategories'] = 'Prontuário administrativo: formações obrigatórias';
$string['policyattendancepercent'] = 'Frequência mínima por fonte (%)';
$string['policydocumentsmode'] = 'Situação mínima dos documentos';
$string['policydocumentssent'] = 'Enviados para análise';
$string['policydocumentsapproved'] = 'Aprovados pela Secretaria';
$string['policydocumentsarchived'] = 'Arquivados pela Secretaria (recomendado)';
$string['policysave'] = 'Aprovar e salvar requisitos';
$string['policysaved'] = 'Requisitos aprovados. As próximas emissões usarão estas regras.';
$string['policyinvalid'] = 'Configuração inválida. Confira os limites e as fontes selecionadas.';
$string['policysources'] = 'Selecione todos os módulos e as fontes de cada requisito ativo. Cada fonte deve pertencer a um módulo obrigatório.';
$string['policynosessions'] = 'A fonte Presença precisa ter sessões cadastradas antes de ser aprovada como requisito.';
$string['policycheck'] = 'Requisitos aprovados pelo gestor';
$string['policypending'] = 'A emissão aguarda a definição e liberação dos requisitos pelo gestor.';
$string['requiredmodule'] = 'Módulo obrigatório #{$a}';
$string['policyenrolment'] = 'Matrícula ativa';
$string['policyenrolmentpending'] = 'É necessária matrícula ativa em todos os módulos obrigatórios.';
$string['policygrades'] = 'Notas oficiais';
$string['policygradespending'] = 'Todas as notas exigidas, publicadas e calculadas precisam ser iguais ou maiores que {$a}/10. Nota ausente, avaliação removida ou nota oculta bloqueia a emissão.';
$string['policycompletionpending'] = 'Conclua todas as atividades acompanhadas no módulo. Etapas removidas ou sem conclusão configurada aguardam revisão do gestor.';
$string['policytcc'] = 'TCC aprovado';
$string['policytccpending'] = 'O TCC precisa ter média igual ou maior que {$a}/10, versão definitiva aprovada e nenhuma correção pendente.';
$string['policyattendance'] = 'Frequência validada';
$string['policyattendancepending'] = 'É necessária frequência de pelo menos {$a}% em cada fonte. Todas as sessões precisam ter terminado e ter lançamento validado pelo professor; presença autodeclarada não libera o certificado.';
$string['policydocuments'] = 'Documentos do Prontuário';
$string['policydocumentspending'] = 'Envie todos os documentos obrigatórios, complete a ficha e resolva as pendências. A Secretaria precisa validar a situação exigida pelo gestor.';
$string['securitycheck'] = 'Sem bloqueio de segurança';
$string['securityheld'] = 'Emissão e obtenção do PDF suspensas pelo gestor. Procure a Secretaria Acadêmica.';
$string['securityownsession'] = 'Use sua própria sessão de gestor para alterar requisitos ou bloqueios.';
$string['securityreason'] = 'Informe uma justificativa de 10 a 2.000 caracteres.';
$string['securityalreadyheld'] = 'Já existe um bloqueio ativo para este destinatário.';
$string['securitychanged'] = 'Segurança da certificação alterada';
$string['securityholds'] = 'Bloqueios de segurança';
$string['securitytarget'] = 'Destinatário';
$string['securityjustification'] = 'Justificativa (restrita à gestão)';
$string['securitywarning'] = 'O bloqueio impede novas emissões e o acesso ao PDF; certificados já emitidos passam a ter validação pública suspensa. A liberação restaura o acesso, mantendo os códigos e exigindo os requisitos para novas emissões.';
$string['securityrelease'] = 'Liberar bloqueio';
$string['securityblock'] = 'Confirmar bloqueio';
$string['securityall'] = 'Toda a certificação';
$string['securitysaved'] = 'Operação de segurança registrada.';
$string['securityback'] = 'Voltar à certificação';
$string['securityblockall'] = 'Bloquear toda a certificação';
$string['securityblocked'] = 'Bloqueado';
$string['securityreleased'] = 'Liberado';
$string['securityindividualhelp'] = 'Para bloquear um aluno, use “Bloquear emissão” na Central de emissão. A lista de alunos é paginada; bloqueios de toda a certificação também atingem certificados existentes.';
$string['securityindividual'] = 'Bloquear emissão';
$string['mycertificates'] = 'Emitir certificado';
$string['mycertificatesdesc'] = 'Acompanhe os requisitos de suas certificações. A emissão é liberada somente após cumprir as regras do gestor e passa por nova conferência no servidor.';
$string['mycertificatesdownload'] = 'Baixar meu certificado';
$string['mycertificatesrequirements'] = 'Ver todos os requisitos';
$string['mycertificatesempty'] = 'Nenhuma certificação disponível para sua matrícula atual. A Secretaria pode informar a atividade de certificação da sua formação.';
$string['policysettingsnote'] = 'As notas e a frequência abaixo são referências legadas do modelo. A liberação de novas emissões é definida em “Requisitos e bloqueios”.';
$string['configurepolicy'] = 'Definir requisitos e aplicar bloqueios de segurança';
$string['piquetcert:configurepolicy'] = 'Definir requisitos e aplicar bloqueios de segurança';
// ==============================================================================
// mod_piquetcert — Language strings (English)
// ==============================================================================
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Lumen10 Certificados';
$string['modulename'] = 'Lumen10 Certificados';
$string['modulenameplural'] = 'Lumen10 Certificados';
$string['pluginadministration'] = 'Lumen10 Certificados Administration';

// Course selection
$string['source_section'] = 'Disciplines Origin & Course Selection';
$string['source_mode'] = 'Transcript Mapping Mode';
$string['source_mode_help'] = 'Choose how disciplines are gathered: from an entire category, specifically selected courses, or current course gradebook.';
$string['source_mode_category'] = 'Consolidate Category Courses (Postgrad / Full Track)';
$string['source_mode_selected'] = 'Manually Select Specific Modules / Courses';
$string['source_mode_course'] = 'Current Course Gradebook Items';
$string['categoryid'] = 'Linked Course Category';
$string['selected_courses'] = 'Modules / Courses Included in Transcript';
$string['selected_courses_help'] = 'Select only the academic modules that should appear on the transcript. Administrative courses (e.g. Secretary, Support, Welcome) should NOT be selected.';
$string['exclude_keywords'] = 'Keywords for Automatic Exclusion';
$string['exclude_keywords_help'] = 'Courses containing these words in their title (comma-separated) will be excluded. E.g. secretaria, suporte, avisos, boas-vindas, coordenação.';

// Capabilities
$string['piquetcert:addinstance'] = 'Add a new Lumen10 Certificado';
$string['piquetcert:view'] = 'View and issue Certificate/Diploma';
$string['piquetcert:manage'] = 'Manage Certificates and Diplomas';
$string['piquetcert:receiveissue'] = 'Receive issued Certificate/Diploma';
$string['piquetcert:verify'] = 'Verify Certificate authenticity';

// Form sections
$string['general_settings'] = 'General Settings';
$string['visual_identity'] = 'Visual Identity & Frames';
$string['front_text_section'] = 'Front Side Content (Official Diploma)';
$string['transcript_section'] = 'Academic Transcript (Back Side)';
$string['legal_signatures'] = 'Signatures & Academic Registry';

// Frames
$string['frame_template'] = 'Choose Certificate Frame';
$string['frame_template_desc'] = 'Select one of the 5 built-in noble frames or upload custom artwork.';
$string['frame_classic_gold'] = '🏅 1. Classic University (Imperial Gold)';
$string['frame_institutional_blue'] = '🏛️ 2. Lumen10 Institutional Blue';
$string['frame_cyber_tech'] = '⚡ 3. Cyber Tech (Lumen10 Platform Standard)';
$string['frame_minimal_royal'] = '💎 4. Noble Minimalist (Geometric Lines)';
$string['frame_emerald_prestige'] = '🌿 5. Emerald & Gold (Prestige)';
$string['frame_custom'] = '🖼️ 6. Custom Frame (Upload Image)';

// Uploads
$string['logo_left'] = 'Top Left Logo (e.g. Institutional Coat of Arms)';
$string['logo_right'] = 'Top Right Logo (e.g. School or Partner)';
$string['watermark'] = 'Background Watermark (Translucent)';
$string['custom_frame'] = 'Custom Frame Image File (PNG/JPG)';
$string['signature_director'] = 'Director/Dean Signature Image (Front)';
$string['signature_secretary'] = 'Academic Secretary Signature Image (Back)';

// Front fields
$string['institution_name'] = 'Institution Name';
$string['institution_sub'] = 'Subtitle / School / Program';
$string['main_title'] = 'Document Title';
$string['text_frente'] = 'Official Certification Text';
$string['text_frente_help'] = 'Available placeholder tags: {NOME_ALUNO}, {NACIONALIDADE}, {NATURALIDADE}, {DATA_NASCIMENTO}, {RG}, {ORGAO_RG}, {CPF}, {CURSO}, {CARGA_HORARIA}, {INSTITUICAO}.';
$string['city'] = 'City of Issuance';
$string['director_name'] = 'Director / Dean Name';
$string['director_role'] = 'Director Role';

// Back fields
$string['legal_accreditation'] = 'Institutional Accreditation Text';
$string['legal_accreditation_default'] = 'Accredited in accordance with educational legislation and standards.';
$string['legal_registration_law'] = 'Legal Basis of Registration';
$string['legal_registration_law_default'] = 'Certificate registered in compliance with academic regulations.';
$string['legal_declaration'] = 'Institutional Declaration';
$string['legal_declaration_default'] = 'Certified that all curriculum requirements and course hours have been fulfilled.';
$string['book_number'] = 'Registry Book No.';
$string['page_number'] = 'Registry Page No.';
$string['secretary_name'] = 'Academic Secretary Name';
$string['secretary_role'] = 'Academic Secretary Role';
$string['min_grade'] = 'Minimum Passing Grade';
$string['min_attendance'] = 'Minimum Attendance Required (%)';
$string['custom_total_hours'] = 'Total Workload (Hours)';
$string['custom_total_hours_help'] = 'Leave as 0 to use course workload. Edit each course under Lumen10 academic data → Workload (hours). This certificate setting overrides only the total and does not distribute hours across transcript rows.';
$string['academiccoursedata'] = 'Lumen10 academic data';
$string['coursehours'] = 'Workload (hours)';
$string['coursehours_help'] = 'Enter the workload of this discipline in hours, for example 40 or 40.5. Lumen10 Certificates uses it in transcript rows for selected courses or courses from a category. Leave empty if it has not been defined.';
$string['tcc_title'] = 'Thesis / Capstone Title (Optional)';
$string['tcc_concept'] = 'Thesis Concept / Grade (Optional)';

// Actions
$string['download_certificate'] = 'Download Official Certificate (Front & Back PDF)';
$string['preview_certificate'] = 'Preview Certificate (Admin Mode)';
$string['certificate_not_ready'] = 'You have not yet met all the requirements to receive this certificate.';
$string['congratulations'] = 'Congratulations on completing the course!';
$string['congratulations_desc'] = 'Your 2-page official certificate (Diploma + Academic Transcript with QR Code) is ready for download.';

// Bulk emission & ZIP
$string['tab_single'] = 'My Certificate';
$string['tab_manage'] = 'Students Roster & Bulk Issuance (.ZIP)';
$string['select_all'] = 'Select All';
$string['select_approved'] = 'Select Approved Only';
$string['deselect_all'] = 'Deselect All';
$string['selected_students'] = 'Selected Students';
$string['student'] = 'Student';
$string['email'] = 'Email';
$string['status'] = 'Status';
$string['status_ready'] = 'Eligible for Certificate';
$string['status_pending'] = 'Requirements Pending';
$string['last_issued'] = 'Last Issued';
$string['never_issued'] = 'Not yet issued';
$string['download_selected_zip'] = '📦 Generate & Download Selected Certificates (.ZIP)';
$string['download_all_zip'] = '📦 Download All Approved (.ZIP)';
$string['no_students_selected'] = 'Please select at least one student from the list.';
$string['generating_zip'] = 'Generating PDFs and packaging ZIP file... Please wait.';

// Verification
$string['verification_title'] = 'Certificate Authenticity Verification';
$string['certificate_valid'] = 'AUTHENTIC AND REGISTERED OFFICIAL CERTIFICATE';
$string['certificate_invalid'] = 'CERTIFICATE NOT FOUND OR INVALID';
$string['verification_subtitle'] = 'Official document issued and digitally verified by Lumen10 Platform.';
$string['issued_to'] = 'Issued to';
$string['course_name'] = 'Course';
$string['issue_date'] = 'Issue Date';
$string['workload'] = 'Total Workload';
$string['register_number'] = 'Registration No.';
$string['verification_code'] = 'Authentication Hash Code';
$string['view_pdf'] = 'View Original Document';

$string['recipientinvalid'] = 'Somente alunos ativos com permissão de certificação podem receber este documento.';
$string['issuancebusy'] = 'Emissão em andamento. Tente novamente em alguns segundos.';
$string['issuancepending'] = 'Os requisitos para emissão ainda não foram cumpridos.';
$string['pendinggrade'] = 'Nota mínima exigida: {$a} (escala de 0 a 10).';
$string['pendingcompletion'] = 'Conclua os requisitos de conclusão do curso.';
$string['pendingattendance'] = 'Presença mínima exigida: {$a}%.';
$string['certificaterevoked'] = 'Este certificado foi revogado.';

$string['bulklimit'] = 'Selecione entre 1 e 100 alunos por lote.';

$string['invalidimage'] = 'Envie uma imagem PNG ou JPG válida de até 15 MB e 40 megapixels.';

$string['privacy:userid'] = 'Usuário associado ao certificado.';
$string['privacy:code'] = 'Código de autenticidade do certificado.';
$string['privacy:records'] = 'Registros de emissão, notas, TCC e metadados acadêmicos.';
$string['privacy:files'] = 'Arquivos PDF emitidos.';

// Certification dashboard.
$string['requirementgrade'] = 'Course grade';
$string['requirementcompletion'] = 'Course completion';
$string['requirementattendance'] = 'Class attendance';
$string['requirementmet'] = 'Met';
$string['requirementpending'] = 'Pending';
$string['requirementoptional'] = 'Not required';
$string['requirementnotconfigured'] = 'This requirement is not enabled for this certificate.';
$string['attendanceunavailable'] = 'Waiting for class attendance evidence. Required attendance: {$a}%.';
$string['dashboardready'] = 'Ready to issue';
$string['dashboardpending'] = 'Requirements pending';
$string['dashboardissued'] = 'Certificate issued';
$string['dashboardrevoked'] = 'Certificate revoked';
$string['dashboardtitleready'] = 'Your next achievement is ready.';
$string['dashboardtitlepending'] = 'Every class brings you closer.';
$string['dashboardtitleissued'] = 'Your learning has earned recognition.';
$string['dashboardtitlerevoked'] = 'This record has been revoked.';
$string['dashboarddetailready'] = 'The configured requirements have been met. You can now issue your document.';
$string['dashboarddetailpending'] = 'Review your requirements and the next steps to issue your certificate.';
$string['dashboarddetailissued'] = 'Your document is available for download and verification.';
$string['dashboarddetailrevoked'] = 'Issuance is blocked. Contact the course team for more information.';

$string['modulename_help'] = 'Connect learning and recognition: review grades, completion and attendance, identify pending requirements, issue individual or batch PDFs and verify certificate records.';

$string['retainedofficialrecords']='Esta atividade contém registros oficiais ou processos enviados. Preserve a atividade ou trate a exclusão pelo fluxo de privacidade aprovado antes de removê-la.';

// Explicit institutional governance.
$string['academicportal'] = 'Certificação e registro institucional';
$string['academicdenied'] = 'Esta operação exige nomeação acadêmica explícita para a formação. Administração técnica e cargos de outros plugins não concedem essa autoridade.';
$string['academicinvalid'] = 'Dados ou transição de estado inválidos. Confira formação, responsáveis, período e registro institucional.';
$string['academicduplicate'] = 'Já existe registro para esta formação, turma ou documento. Utilize o vínculo existente ou o procedimento formal de nova via.';
$string['academicunconfigured'] = 'Aguardando configuração institucional da formação e definição dos responsáveis. Nenhuma nova emissão está autorizada.';
$string['academicsuspended'] = 'Novas emissões e solicitações aguardam autorização do gestor acadêmico desta formação.';
$string['academicperiod'] = 'O período configurado para a formação ainda não terminou.';
$string['academicinstitutional'] = 'A certificação exige autorização institucional. O aluno deve solicitar e acompanhar o protocolo.';
$string['academicexternal'] = 'Este perfil exige integração e validação institucional próprias para o documento regulado. Não é permitido substituí-lo por um PDF comum.';
$string['academicfiles'] = 'Envie exatamente um PDF válido, de até 20 MB, para o certificado e outro para o histórico.';
$string['academicimmutable'] = 'O documento já foi congelado. Uma correção exige solicitação e expedição formal de nova via.';
$string['academiccorrupt'] = 'O arquivo oficial está ausente ou sua integridade não confere. A entrega foi bloqueada; procure a Secretaria. Nenhum documento será recriado silenciosamente.';
$string['academicstatus_issued'] = 'Emitido';
$string['academicstatus_cancelled'] = 'DOCUMENTO CANCELADO';
$string['academicstatus_substituted'] = 'DOCUMENTO SUBSTITUÍDO';
$string['mycertificates'] = 'Certificados e solicitações';
$string['mycertificatesdesc'] = 'Acompanhe requisitos, solicite a certificação institucional e acesse os documentos já liberados. Baixar novamente o mesmo arquivo não gera uma nova emissão.';
$string['piquetcert:academicdirector'] = 'Gerir formação e autoridades acadêmicas';
$string['piquetcert:academicreview'] = 'Analisar solicitações de certificação';
$string['piquetcert:academicregister'] = 'Registrar documentos institucionais';
$string['piquetcert:academicissue'] = 'Expedir e liberar documentos institucionais';
$string['piquetcert:academiccancel'] = 'Cancelar documentos por procedimento formal';
$string['piquetcert:academicaudit'] = 'Auditar registros de certificação';
