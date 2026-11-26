<?php
$string['policytitle'] = 'Requisitos e segurança da certificação';
$string['policyhelp'] = 'Novas emissões só são liberadas após aprovação destas regras pelo gestor. Selecione TODOS os módulos obrigatórios, sem depender das matrículas atuais do aluno. Notas são lidas do Moodle, na escala de 0 a 10; não use lançamentos do modelo para liberar emissão. Fontes removidas, notas ausentes/ocultas, frequência sem validação do professor e pendências documentais bloqueiam a emissão. Alterações são auditadas. Certificados existentes mantêm seu código; bloqueios de segurança também suspendem a validação pública.';
$string['policyenabled'] = 'Liberar novas emissões após cumprir os requisitos';
$string['policycourses'] = 'Módulos obrigatórios da formação';
$string['policyformationname'] = 'Nome da formação no certificado (vazio: categoria dos módulos)';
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
// mod_piquetcert — Language strings (Português do Brasil)
// ==============================================================================
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Lumen10 Certificados';
$string['modulename'] = 'Lumen10 Certificados';
$string['modulenameplural'] = 'Lumen10 Certificados';
$string['pluginadministration'] = 'Administração do Lumen10 Certificados';

// Origem e Seleção de Cursos
$string['source_section'] = 'Origem das Disciplinas & Seleção de Cursos';
$string['source_mode'] = 'Modo de Mapeamento do Histórico';
$string['source_mode_help'] = 'Selecione como as matérias do histórico escolar serão preenchidas: consolidando cursos de uma categoria, selecionando módulos específicos manualmente, ou puxando itens do curso atual.';
$string['source_mode_category'] = 'Consolidar Cursos da Categoria (Pós-Graduação / Formação)';
$string['source_mode_selected'] = 'Selecionar Módulos / Cursos Específicos Manualmente';
$string['source_mode_course'] = 'Disciplinas do Livro de Notas do Curso Atual';
$string['categoryid'] = 'Categoria de Cursos Vinculada';
$string['selected_courses'] = 'Cursos / Módulos Selecionados para o Histórico';
$string['selected_courses_help'] = 'Selecione apenas os módulos/cursos acadêmicos que devem constar no Histórico Escolar (Verso). Cursos administrativos como Secretaria, Suporte e Boas-Vindas NÃO devem ser selecionados.';
$string['exclude_keywords'] = 'Palavras-Chave para Exclusão Automática';
$string['exclude_keywords_help'] = 'Cursos contendo estas palavras no título (separadas por vírgula) serão ignorados no histórico escolar. Ex: secretaria, suporte, avisos, boas-vindas, coordenação.';

// Permissões
$string['piquetcert:addinstance'] = 'Adicionar um novo Lumen10 Certificado';
$string['piquetcert:view'] = 'Visualizar e emitir Certificado/Diploma';
$string['piquetcert:manage'] = 'Gerenciar Certificados e Diplomas';
$string['piquetcert:receiveissue'] = 'Receber Certificado/Diploma emitido';
$string['piquetcert:verify'] = 'Validar autenticidade do Certificado';

// Seções do Formulário
$string['general_settings'] = 'Configurações Gerais';
$string['visual_identity'] = 'Identidade Visual & Molduras';
$string['front_text_section'] = 'Conteúdo da Frente (Diploma Oficial)';
$string['transcript_section'] = 'Histórico Escolar Oficial (Verso do Certificado)';
$string['legal_signatures'] = 'Assinaturas & Secretaria Acadêmica';

// Molduras
$string['frame_template'] = 'Escolha a Moldura do Certificado';
$string['frame_template_desc'] = 'Selecione uma das 5 molduras nobres integradas ou envie uma arte exclusiva da sua instituição.';
$string['frame_classic_gold'] = '🏅 1. Universitária Clássica (Ouro Imperial)';
$string['frame_institutional_blue'] = '🏛️ 2. Institucional Azul Lumen10';
$string['frame_cyber_tech'] = '⚡ 3. Cyber Tech (Padrão Plataforma Lumen10)';
$string['frame_minimal_royal'] = '💎 4. Minimalista Nobre (Linhas Geométricas)';
$string['frame_emerald_prestige'] = '🌿 5. Esmeralda & Ouro (Prestígio)';
$string['frame_custom'] = '🖼️ 6. Moldura Personalizada (Enviar Imagem)';

// Uploads
$string['logo_left'] = 'Logotipo Superior Esquerdo (ex: Brasão Institucional)';
$string['logo_right'] = 'Logotipo Superior Direito (ex: Escola ou Parceiro)';
$string['watermark'] = 'Marca d\'água de Fundo (Translúcida)';
$string['custom_frame'] = 'Arquivo de Imagem da Moldura Personalizada (PNG/JPG)';
$string['signature_director'] = 'Imagem da Assinatura do Diretor/Reitor (Frente)';
$string['signature_secretary'] = 'Imagem da Assinatura da Secretária Acadêmica (Verso)';

// Campos da Frente
$string['institution_name'] = 'Nome Principal da Instituição';
$string['institution_sub'] = 'Subtítulo / Programa / Escola';
$string['main_title'] = 'Título do Documento';
$string['text_frente'] = 'Texto Oficial de Certificação';
$string['text_frente_help'] = 'Você pode usar as tags automáticas: {NOME_ALUNO}, {NACIONALIDADE}, {NATURALIDADE}, {DATA_NASCIMENTO}, {RG}, {ORGAO_RG}, {CPF}, {CURSO}, {CARGA_HORARIA}, {INSTITUICAO}. O sistema substituirá tudo automaticamente para cada aluno!';
$string['city'] = 'Cidade de Emissão';
$string['director_name'] = 'Nome do Diretor / Reitor';
$string['director_role'] = 'Cargo do Diretor';

// Campos do Verso (Histórico)
$string['legal_accreditation'] = 'Credenciamento da Instituição (Caixa Superior)';
$string['legal_accreditation_default'] = 'Credenciada nos termos das normas e legislação educacional vigente de acordo com a Lei de Diretrizes e Bases da Educação Nacional nº 9.394/1996.';
$string['legal_registration_law'] = 'Base Legal do Registro (Caixa de Registro)';
$string['legal_registration_law_default'] = 'Certificado Registrado de acordo com as deliberações e normas acadêmicas institucionais.';
$string['legal_declaration'] = 'Declaração Institucional';
$string['legal_declaration_default'] = 'Declara-se que foram cumpridas todas as disposições regimentais, com frequência e aproveitamento integral das disciplinas constantes no histórico.';
$string['book_number'] = 'Livro de Registro nº';
$string['page_number'] = 'Folha de Registro nº';
$string['secretary_name'] = 'Nome da Secretária Acadêmica';
$string['secretary_role'] = 'Cargo da Secretária';
$string['min_grade'] = 'Média Mínima para Aprovação';
$string['min_attendance'] = 'Frequência Mínima para Aprovação (%)';
$string['custom_total_hours'] = 'Carga Horária Total (Horas)';
$string['custom_total_hours_help'] = 'Deixe 0 para usar a carga horária dos cursos/disciplinas. Em cada curso, abra Configurações → Dados acadêmicos Lumen10 → Carga horária (horas). Este campo do certificado altera somente o total, sem distribuir horas entre as linhas do histórico.';
$string['academiccoursedata'] = 'Dados acadêmicos Lumen10';
$string['coursehours'] = 'Carga horária (horas)';
$string['coursehours_help'] = 'Informe a carga horária desta disciplina, em horas. Exemplo: 40 ou 40,5. O Lumen10 Certificados usa este valor na coluna C.H do histórico quando a disciplina é um curso selecionado ou da categoria. Deixe vazio se ainda não foi definida.';
$string['tcc_title'] = 'Título do Trabalho de Conclusão / TCC (Opcional)';
$string['tcc_concept'] = 'Conceito / Nota do TCC (Opcional)';

// Ações e visualização
$string['download_certificate'] = 'Baixar Certificado Oficial em PDF (Frente e Verso)';
$string['preview_certificate'] = 'Pré-visualizar Certificado (Modo Administrador)';
$string['certificate_not_ready'] = 'Você ainda não concluiu todos os requisitos para a emissão deste certificado.';
$string['congratulations'] = 'Parabéns pela conclusão do curso!';
$string['congratulations_desc'] = 'Seu certificado oficial de 2 páginas (Diploma de Honra + Histórico Escolar Oficial com QR Code) está pronto para emissão e download imediato.';

// Emissão e Download em Lote (ZIP)
$string['tab_single'] = 'Meu Certificado';
$string['tab_manage'] = 'Painel de Alunos & Emissão em Lote (ZIP)';
$string['select_all'] = 'Selecionar Todos';
$string['select_approved'] = 'Selecionar Somente Aprovados';
$string['deselect_all'] = 'Desmarcar Todos';
$string['selected_students'] = 'Alunos Selecionados';
$string['student'] = 'Aluno';
$string['email'] = 'E-mail';
$string['status'] = 'Situação';
$string['status_ready'] = 'Apto para Certificação';
$string['status_pending'] = 'Requisitos Pendentes';
$string['last_issued'] = 'Última Emissão';
$string['never_issued'] = 'Ainda não emitido';
$string['download_selected_zip'] = '📦 Gerar e Baixar Certificados Selecionados (.ZIP)';
$string['download_all_zip'] = '📦 Baixar Todos os Aprovados (.ZIP)';
$string['no_students_selected'] = 'Por favor, selecione ao menos um aluno na lista para gerar o arquivo ZIP.';
$string['generating_zip'] = 'Gerando PDFs e empacotando arquivo ZIP... Por favor, aguarde.';

// Verificação
$string['verification_title'] = 'Verificação de Autenticidade de Certificado';
$string['certificate_valid'] = 'CERTIFICADO AUTÊNTICO E REGISTRADO';
$string['certificate_invalid'] = 'CERTIFICADO NÃO LOCALIZADO OU INVÁLIDO';
$string['verification_subtitle'] = 'Documento oficial emitido e validado eletronicamente pela Plataforma Lumen10.';
$string['issued_to'] = 'Aluno(a) Diplomado(a)';
$string['course_name'] = 'Curso Concluído';
$string['issue_date'] = 'Data de Emissão';
$string['workload'] = 'Carga Horária Total';
$string['register_number'] = 'Registro nº';
$string['verification_code'] = 'Código Hash de Autenticidade';
$string['view_pdf'] = 'Visualizar Documento Original';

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
$string['requirementgrade'] = 'Nota do curso';
$string['requirementcompletion'] = 'Conclusão do curso';
$string['requirementattendance'] = 'Presença nas aulas';
$string['requirementmet'] = 'Atendido';
$string['requirementpending'] = 'Pendente';
$string['requirementoptional'] = 'Não exigido';
$string['requirementnotconfigured'] = 'Este requisito não é exigido nesta certificação.';
$string['attendanceunavailable'] = 'Aguardando dados de presença das aulas. Frequência mínima exigida: {$a}%.';
$string['dashboardready'] = 'Pronto para emitir';
$string['dashboardpending'] = 'Requisitos pendentes';
$string['dashboardissued'] = 'Certificado emitido';
$string['dashboardrevoked'] = 'Certificado revogado';
$string['dashboardtitleready'] = 'Sua próxima conquista está pronta.';
$string['dashboardtitlepending'] = 'Cada aula aproxima você da conquista.';
$string['dashboardtitleissued'] = 'Seu aprendizado ganhou reconhecimento.';
$string['dashboardtitlerevoked'] = 'Este registro foi revogado.';
$string['dashboarddetailready'] = 'Os requisitos configurados foram atendidos. Emita seu documento quando quiser.';
$string['dashboarddetailpending'] = 'Acompanhe os requisitos e descubra o que falta para emitir seu certificado.';
$string['dashboarddetailissued'] = 'Seu documento está disponível para download e consulta de autenticidade.';
$string['dashboarddetailrevoked'] = 'A emissão está bloqueada. Consulte a equipe responsável pelo curso para saber mais.';

$string['modulename_help'] = 'Conecte aprendizado e reconhecimento: acompanhe nota, conclusão e presença, identifique pendências, emita PDFs individuais ou em lote e consulte a autenticidade dos registros.';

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
