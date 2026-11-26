<?php
namespace mod_piquetcert\form;
defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir.'/formslib.php');

final class academic_form extends \moodleform {
    public function definition() {
        $m=$this->_form;$mode=$this->_customdata['mode'];
        $m->addElement('header','academicheader',get_string('academicportal','mod_piquetcert'));
        if ($mode==='setup') {
            $m->addElement('select','kind','Tipo de formação',\mod_piquetcert\academic_registry::TYPES);
            foreach (['name'=>'Nome oficial da formação','institution'=>'Instituição responsável pela oferta e emissão',
                'institutionid'=>'CNPJ / identificação oficial da instituição','cohort'=>'Código estável da turma',
                'hours'=>'Carga horária curricular total']as$n=>$label) { $this->text($n,$label); }
            $m->addElement('select','categoryid','Categoria da formação',\core_course_category::make_categories_list());
            $m->addElement('date_selector','start','Início da formação');$m->addElement('date_selector','end','Término da formação');
            foreach (['accreditation'=>'Ato de credenciamento e sistema de ensino (obrigatório para especialização)',
                'partners'=>'Instituições parceiras, identificações e instrumento de convênio (se houver)']as$n=>$label) {
                $m->addElement('textarea',$n,$label,['rows'=>4]);$m->setType($n,PARAM_TEXT);
            }
            $m->addElement('selectyesno','gradesrequired','Exigir notas mínimas 7 (obrigatório nos perfis regulados)');$m->setDefault('gradesrequired',1);
            $m->addElement('select','partnershipmode','Responsabilidade da parceria',['none'=>'Sem parceria','administrative'=>'Parceria de apoio / administrativa','joint_credited'=>'Oferta conjunta entre instituições credenciadas — registros de ambas']);
        } else if ($mode==='nominate') {
            $m->addElement('select','userid','Usuário localizado',$this->_customdata['users']);$m->setType('userid',PARAM_INT);
            $m->addElement('select','authority','Autoridade acadêmica',\mod_piquetcert\academic_registry::AUTHORITIES);
            $m->addElement('selectyesno','grant','Nomeação ativa');$m->setDefault('grant',1);
        } else if ($mode==='bind') {
            $m->addElement('select','programid','Formação institucional existente',$this->_customdata['programs']);$m->setType('programid',PARAM_INT);
        }
        else if ($mode==='enable') { $m->addElement('selectyesno','enabled','Autorizar novas emissões e solicitações');
            $m->addElement('hidden','expectedpolicy',$this->_customdata['policyhash']);$m->setType('expectedpolicy',PARAM_ALPHANUMEXT);
            $m->addElement('hidden','expectedrevision',$this->_customdata['revision']);$m->setType('expectedrevision',PARAM_INT);
        }
        else if ($mode==='decide') { $m->addElement('select','status','Decisão',$this->_customdata['transitions']??['reviewing'=>'Em análise','approved'=>'Aprovada','denied'=>'Indeferida']); }
        else if ($mode==='register') {
            foreach (['number'=>'Registro institucional desta expedição/via','book'=>'Livro / referência do sistema registrador',
                'page'=>'Folha / referência do registro','completion'=>'Data de conclusão acadêmica (DD/MM/AAAA)',
                'signers'=>'Responsáveis pelas assinaturas e funções','faculty'=>'Disciplinas, cargas horárias, docentes e titulações',
                'verification'=>'Referência da conferência do registro/assinaturas','partnerregistrations'=>'Registros das demais instituições credenciadas da parceria, quando aplicável']as$n=>$label) {
                $m->addElement('textarea',$n,$label,['rows'=>3]);$m->setType($n,PARAM_TEXT);
            }
            $m->addElement('advcheckbox','checked','Conferência acadêmica','Conferi identidade, documentação, notas, frequência, carga horária, TCC aplicável e situação acadêmica.');
            $m->addElement('advcheckbox','signedchecked','Conferência institucional','Conferi competência da instituição, registro e assinaturas exigidas. Este aceite não é um validador de assinatura ICP-Brasil.');
        } else if ($mode==='archive') {
            $m->addElement('select','archivename','Documento arquivado',['certificate.pdf'=>'Certificado','transcript.pdf'=>'Histórico escolar']);$m->setType('archivename',PARAM_FILE);
            $m->addElement('static','archivenotice','','Consulta restrita e auditada. Documento cancelado ou substituído permanece sem validade; consultar o arquivo não o reativa.');
        } else if ($mode==='publish') {
            foreach (['certdraft'=>'Certificado institucional assinado','transcriptdraft'=>'Histórico escolar institucional assinado']as$n=>$label) {
                $m->addElement('filepicker',$n,$label,null,['accepted_types'=>['.pdf'],'maxbytes'=>20971520]);$m->addRule($n,null,'required',null,'client');
            }
            $m->addElement('static','publishingnotice','','Arquivos serão congelados. A imagem de uma assinatura ou um aceite não equivale a assinatura ICP-Brasil. Diplomas regulados exigem integração e validação próprias; não serão emitidos como PDF comum.');
        }
        $m->addElement('textarea','reason','Justificativa',['rows'=>3]);$m->setType('reason',PARAM_TEXT);
        $m->addRule('reason',null,'required',null,'client');$this->add_action_buttons(true,'Confirmar e registrar');
    }
    private function text(string $name,string $label,$type=PARAM_TEXT):void {
        $this->_form->addElement('text',$name,$label,['size'=>60]);$this->_form->setType($name,$type);
    }
}
