<?php
require_once(__DIR__.'/../../config.php');
use mod_piquetcert\academic_registry as registry;
require_login();
if (\core\session\manager::is_loggedinas()) { throw new moodle_exception('securityownsession','mod_piquetcert'); }
if (isguestuser()) { throw new moodle_exception('academicdenied','mod_piquetcert'); }
$id=optional_param('id',0,PARAM_INT);$action=optional_param('action','',PARAM_ALPHA);$requestid=optional_param('request',0,PARAM_INT);
$certificate=$id?$DB->get_record('piquetcert',['id'=>get_coursemodule_from_id('piquetcert',$id,0,false,MUST_EXIST)->instance],'*',MUST_EXIST):false;
$p=$certificate?registry::program($certificate):false;
if ($certificate) {
    $context=mod_piquetcert\issuance::context($certificate);
    $authority=false;
    foreach (array_keys(registry::AUTHORITIES) as $name) { $authority=$authority||registry::can($p,$name); }
    if (!is_enrolled($context,$USER->id,'',true) && !$authority &&
            !has_capability('mod/piquetcert:configurepolicy',$context) && !registry::document($certificate,(int)$USER->id)) {
        throw new moodle_exception('academicdenied','mod_piquetcert');
    }
}
$url=new moodle_url('/mod/piquetcert/academic.php',$id?['id'=>$id]:[]);
if ($certificate) {
    $course=get_course($certificate->course);
    $PAGE->set_course($course);
    $PAGE->set_cm(get_coursemodule_from_id('piquetcert',$id,0,false,MUST_EXIST),$course);
}
$PAGE->set_context($id?mod_piquetcert\issuance::context($certificate):context_system::instance());
$PAGE->set_url($url);$PAGE->set_pagelayout('report');$PAGE->set_title(get_string('academicportal','mod_piquetcert'));
$PAGE->set_heading(get_string('academicportal','mod_piquetcert'));$PAGE->requires->css('/mod/piquetcert/security.css');
header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
if ($action==='download') {
    $issue=$DB->get_record('piquetcert_issues',['id'=>required_param('issue',PARAM_INT)],'*',MUST_EXIST);
    $doc=registry::for_issue((int)$issue->id);if (!$doc) { throw new moodle_exception('academicinvalid','mod_piquetcert'); }
    $dp=$DB->get_record('piquetcert_program',['id'=>$doc->programid],'*',MUST_EXIST);
    if ((int)$USER->id!==(int)$issue->userid && !registry::can($dp,'issue') && !registry::can($dp,'audit')) { throw new moodle_exception('academicdenied','mod_piquetcert'); }
    require_sesskey();mod_piquetcert\security::require_clear((int)$issue->piquetcertid,(int)$issue->userid);
    $name=optional_param('transcript',0,PARAM_BOOL)?'transcript.pdf':'certificate.pdf';
    $file=registry::official_file($issue,$name);registry::download_audit($issue);send_stored_file($file,0,0,true,['cacheability'=>'private']);
}
$form=null;
if ($action) {
    if (!$certificate) { throw new moodle_exception('academicinvalid','mod_piquetcert'); }
    $allowed=['setup','edit','nominate','bind','enable','original','reissue','decide','register','publish','cancel','hold','release','archive'];
    if (!in_array($action,$allowed,true)) { throw new moodle_exception('academicinvalid','mod_piquetcert'); }
    if (in_array($action,['setup','edit','nominate','bind'],true)) { registry::setup_authority($certificate); }
    if (in_array($action,['enable','decide','register','publish','cancel','hold','release'],true)) {
        registry::require_authority($p,['enable'=>'director','decide'=>'review','register'=>'register','publish'=>'issue','cancel'=>'cancel','hold'=>'director','release'=>'director'][$action]);
    }
    if ($action==='archive') { registry::require_authority($p,'audit'); }
    if ($requestid) { if (!$p) { throw new moodle_exception('academicinvalid','mod_piquetcert'); } $r=$DB->get_record('piquetcert_request',['id'=>$requestid,'programid'=>$p->id],'*',MUST_EXIST); }
    if (in_array($action,['original','reissue'],true)) { // Recipients cannot enumerate another student's protocol.
        if (!is_enrolled(mod_piquetcert\issuance::context($certificate),$USER->id,'',true) && !registry::document($certificate,(int)$USER->id)) { throw new moodle_exception('academicdenied','mod_piquetcert'); }
    }
    $users=[];$query=optional_param('q','',PARAM_TEXT);
    if ($action==='nominate' && $query!=='') {
        $like='%'.$DB->sql_like_escape($query).'%';
        foreach ($DB->get_records_select('user','deleted=0 AND suspended=0 AND ('.$DB->sql_like('firstname',':n1',false).' OR '.$DB->sql_like('lastname',':n2',false).' OR '.$DB->sql_like('email',':n3',false).')',['n1'=>$like,'n2'=>$like,'n3'=>$like],'lastname,firstname','id,firstname,lastname,email',0,100)as$u) { $users[$u->id]=fullname($u).' — '.$u->email; }
    }
    $transitions=isset($r)&&$r->status==='requested'?['reviewing'=>'Em análise','denied'=>'Indeferida']:['approved'=>'Aprovada','denied'=>'Indeferida'];
    $programs=[];
    if ($action==='bind') {
        $category=$DB->get_record('course_categories',['id'=>get_course($certificate->course)->category],'*',MUST_EXIST);
        foreach ($DB->get_records_list('piquetcert_program','categoryid',array_filter(explode('/',$category->path)),'name') as $candidate) {
            $programs[$candidate->id]=$candidate->name.' — '.registry::configuration($candidate)['institution'].' — '.registry::configuration($candidate)['cohort'];
        }
    }
    $form=new mod_piquetcert\form\academic_form(new moodle_url('/mod/piquetcert/academic.php',['id'=>$id,'action'=>$action,'request'=>$requestid,'issue'=>optional_param('issue',0,PARAM_INT),'target'=>optional_param('target',0,PARAM_INT),'holdid'=>optional_param('holdid',0,PARAM_INT),'q'=>$query]),['mode'=>$action==='edit'?'setup':$action,'users'=>$users,'programs'=>$programs,'transitions'=>$transitions,'policyhash'=>hash('sha256',$certificate->certpolicy??''),'revision'=>$p?(int)$p->revision:0]);
    if ($action==='edit' && $p) { $form->set_data(registry::configuration($p)+['kind'=>$p->kind,'categoryid'=>$p->categoryid]); }
    if ($form->is_cancelled()) { redirect($url); }
    if ($data=$form->get_data()) {
        if ($_SERVER['REQUEST_METHOD']!=='POST') { throw new invalid_parameter_exception('POST required'); }require_sesskey();
        registry::reason($data->reason);
        switch ($action) {
            case 'setup':registry::create_program($certificate,(array)$data);break;
            case 'edit':registry::edit_program($certificate,(array)$data);break;
            case 'bind':registry::bind($certificate,(int)$data->programid,$data->reason);break;
            case 'nominate':registry::nominate($certificate,(int)$data->userid,$data->authority,(bool)$data->grant,$data->reason);break;
            case 'enable':registry::enable($certificate,(bool)$data->enabled,$data->reason,$data->expectedpolicy,(int)$data->expectedrevision);break;
            case 'original':case 'reissue':registry::request($certificate,(int)$USER->id,$action,$data->reason);break;
            case 'decide':registry::decide($requestid,$data->status,$data->reason);break;
            case 'register':registry::register($requestid,(array)$data);break;
            case 'publish':registry::publish($requestid,(int)$data->certdraft,(int)$data->transcriptdraft);break;
            case 'cancel':registry::cancel($certificate,required_param('issue',PARAM_INT),$data->reason);break;
            case 'hold':mod_piquetcert\security::hold($certificate,optional_param('target',0,PARAM_INT),$data->reason);break;
            case 'release':mod_piquetcert\security::release($certificate,required_param('holdid',PARAM_INT),$data->reason);break;
            case 'archive':
                $doc=$DB->get_record('piquetcert_document',['issueid'=>required_param('issue',PARAM_INT),'programid'=>$p->id],'*',MUST_EXIST);
                $issue=$DB->get_record('piquetcert_issues',['id'=>$doc->issueid],'*',MUST_EXIST);
                $file=registry::archive_file($issue,$data->archivename,$data->reason);
                send_stored_file($file,0,0,true,['cacheability'=>'private']);break;
        }
        redirect($url,get_string('changessaved'));
    }
}
echo $OUTPUT->header();echo '<div class="pc-security">';
echo $OUTPUT->heading(get_string('academicportal','mod_piquetcert'));
echo '<p>Primeira emissão, registro institucional, consulta e nova via são operações distintas. Você pode baixar novamente o mesmo documento já liberado.</p>';
$staff=$p && (registry::can($p,'review')||registry::can($p,'register')||registry::can($p,'issue')||registry::can($p,'audit')||registry::can($p,'director')||registry::can($p,'cancel'));
$setup=$certificate&&has_capability('mod/piquetcert:configurepolicy',mod_piquetcert\issuance::context($certificate))&&
    has_capability('moodle/category:manage',context_coursecat::instance(get_course($certificate->course)->category));
if ($certificate) {
    echo '<section class="pc-security-panel"><h2>'.s($certificate->name).'</h2>';
    echo '<p>'.($p?s(registry::TYPES[$p->kind].' · '.$p->name.' · '.registry::configuration($p)['institution']):s(get_string('academicunconfigured','mod_piquetcert'))).'</p>';
    if ($p) { echo '<p>Programa #'.(int)$p->id.' · '.($p->enabled?'Autorizado':'Emissão suspensa / aguardando aprovação').'</p>'; }
    if ($p && ($staff || $setup)) {
        $config=registry::configuration($p);$policy=mod_piquetcert\certification_policy::decode($certificate);
        echo '<details class="border rounded p-3 mb-3" open><summary>Conferência da formação e dos critérios de liberação</summary><dl class="mt-3">';
        foreach (['Identificação da instituição'=>$config['institutionid'],'Turma'=>$config['cohort'],'Carga horária'=>$config['hours'].' h',
                'Período'=>userdate($config['start']).' a '.userdate($config['end']),
                'Credenciamento'=>$config['accreditation']?:'Não informado','Parcerias'=>$config['partners']?:'Sem parceria',
                'Avaliação'=>empty($config['gradesrequired'])?'Sem notas; exige conclusão ou frequência configurada':'Todas as notas exigidas iguais ou superiores ao mínimo aprovado'] as $label=>$value) {
            echo '<dt>'.s($label).'</dt><dd>'.s($value).'</dd>';
        }
        echo '</dl>';
        if ($policy) {
            echo '<p>Notas mínimas: '.s($policy['minimum']).' · TCC: '.($policy['tccrequired']?'mínimo '.s($policy['tccminimum']):'não exigido').
                ' · Frequência: '.($policy['attendancerequired']?s($policy['attendancepercent']).'%':'não exigida').
                ' · Conclusão: '.($policy['completion']?'obrigatória':'não exigida').
                ' · Documentos: '.($policy['documentsrequired']?s($policy['documentsmode']):'não exigidos').'</p><ul>';
            foreach ($policy['courses'] as $courseid) { echo '<li>'.s(get_course($courseid)->fullname).'</li>'; }echo '</ul>';
        } else { echo '<p>Política acadêmica ausente ou inválida: emissão bloqueada.</p>'; }
        echo html_writer::link(new moodle_url('/mod/piquetcert/policy.php',['id'=>$id]),'Conferir configuração detalhada dos critérios').'</details>';
    }
    foreach (['setup'=>'Cadastrar formação e parceria','edit'=>'Editar configuração em preparação','bind'=>'Vincular a programa existente','nominate'=>'Nomear autoridades acadêmicas','enable'=>'Autorizar / suspender formação','hold'=>'Bloquear emissão e entrega por investigação']as$a=>$label) {
        if ($a==='edit'&&(!$p||$p->enabled)) { continue; }
        if ($a==='hold'&&(!$p||!registry::can($p,'director'))) { continue; }
        if ((in_array($a,['enable','hold'],true)&&$p&&registry::can($p,'director'))||(!in_array($a,['enable','hold'],true)&&$setup&&($a==='setup'?!$p:(bool)$p||$a==='bind'))) {
            echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['id'=>$id,'action'=>$a]),$label,['class'=>'btn btn-outline-primary m-1']);
        }
    }
    if ($p && $p->enabled && is_enrolled(mod_piquetcert\issuance::context($certificate),$USER->id,'mod/piquetcert:receiveissue',true)) {
        $old=registry::document($certificate,(int)$USER->id);
        if ($old || !in_array($p->kind,registry::AUTO,true)) { echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['id'=>$id,'action'=>$old?'reissue':'original']),$old?'Solicitar 2ª via':'Solicitar documento de conclusão',['class'=>'btn btn-primary m-1']); }
    }
    if ($p && in_array($p->kind,['graduacao','stricto','tecnico','basica','outro'],true)) { echo '<p>Este perfil recebe e acompanha requerimentos. A liberação do documento regulado depende de integração e validação institucional próprias; PDF comum não será usado como diploma oficial.</p>'; }
    echo '</section>';
}
if ($action==='nominate') {
    echo '<form method="get"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="action" value="nominate"><label>Buscar usuário <input name="q" value="'.s($query).'" required maxlength="100"></label><button class="btn btn-secondary">Buscar</button></form><p>Até 100 resultados por busca; refine nome ou e-mail. A nomeação é explícita e auditada.</p>';
}
if ($form) { $form->display(); }
if (!$form) {
    $params=$staff?['programid'=>$p->id]:['userid'=>$USER->id];
    $page=max(0,optional_param('page',0,PARAM_INT));$size=25;
    $requests=$DB->get_records('piquetcert_request',$params,'id DESC','*',$page*$size,$size);
    echo '<section class="pc-security-panel"><h2>Solicitações e protocolos</h2>';
    foreach ($requests as$r) {
        $labels=['requested'=>'Solicitada','reviewing'=>'Em análise','approved'=>'Aprovada','denied'=>'Indeferida','registered'=>'Aguardando expedição — registro conferido','issued'=>'Emitida'];
        echo '<article class="border rounded p-3 mb-2"><h3>Protocolo #'.(int)$r->id.' · '.s($labels[$r->status]??$r->status).'</h3><p>'.($r->kind==='reissue'?'Nova via':'Primeira emissão').' · '.s(userdate($r->timecreated)).'</p>';
        if ($staff) { $u=$DB->get_record('user',['id'=>$r->userid],'id,firstname,lastname',MUST_EXIST);echo '<p>'.s(fullname($u)).' · '.s($r->reason).'</p>'; }
        if ($staff && $r->status==='registered') { $meta=json_decode($r->metadata,true);echo '<p>Registro: '.s($meta['number']??'').'</p>';
            if (!empty($meta['validationcode'])) { echo '<p>Endereço para o código/QR do documento, a incluir pela instituição antes da assinatura: '.s((new moodle_url('/mod/piquetcert/verify.php',['code'=>$meta['validationcode']]))->out(false)).'. A consulta só confirmará a emissão após a liberação.</p>'; }
        }
        foreach (['decide'=>'Analisar / decidir','register'=>'Registrar conferência institucional','publish'=>'Expedir e liberar documentos']as$a=>$label) {
            $auth=['decide'=>'review','register'=>'register','publish'=>'issue'][$a];
            $validstates=['decide'=>['requested','reviewing'],'register'=>['approved'],'publish'=>['registered']];
            if ($p&&registry::can($p,$auth)&&in_array($r->status,$validstates[$a],true)&&($a!=='publish'||!in_array($p->kind,['graduacao','stricto','tecnico','basica','outro'],true))) { echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['id'=>$id,'action'=>$a,'request'=>$r->id]),$label,['class'=>'btn btn-outline-primary m-1']); }
        }
        echo '</article>';
    }
    echo $OUTPUT->paging_bar($DB->count_records('piquetcert_request',$params),$page,$size,$url);echo '</section>';
    $docparams=$staff?['programid'=>$p->id]:['userid'=>$USER->id];$docpage=max(0,optional_param('dpage',0,PARAM_INT));
    $docs=$DB->get_records('piquetcert_document',$docparams,'id DESC','*',$docpage*25,25);
    echo '<section class="pc-security-panel"><h2>Documentos e vias</h2>';
    foreach ($docs as$d) {
        echo '<article class="border rounded p-3 mb-2"><h3>Documento #'.(int)$d->issueid.' · Via '.(int)$d->via.' · '.s(get_string('academicstatus_'.$d->status,'mod_piquetcert')).'</h3>';
        if ($d->status==='issued') {
            $canread=(int)$USER->id===(int)$d->userid || ($p&&(registry::can($p,'issue')||registry::can($p,'audit')));
            foreach ($canread?['certificate.pdf'=>'Baixar certificado','transcript.pdf'=>'Baixar histórico escolar']:[]as$name=>$label) {
                if ($name==='transcript.pdf'&&!$d->transcripthash) { continue; }
                echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['action'=>'download','issue'=>$d->issueid,'sesskey'=>sesskey(),'transcript'=>(int)($name==='transcript.pdf')]),$label,['class'=>'btn btn-primary m-1']);
            }
            if ($p&&registry::can($p,'cancel')) { echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['id'=>$id,'action'=>'cancel','issue'=>$d->issueid]),'Cancelar documento',['class'=>'btn btn-outline-danger m-1']); }
        }
        if (!$staff) { $ic=$DB->get_record('piquetcert_issues',['id'=>$d->issueid],'piquetcertid',MUST_EXIST);$cm=get_coursemodule_from_instance('piquetcert',$ic->piquetcertid);
            if ($cm) { echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['id'=>$cm->id,'action'=>'reissue']),'Solicitar 2ª via',['class'=>'btn btn-outline-primary m-1']); } }
        if ($p&&registry::can($p,'audit')) { echo html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['id'=>$id,'action'=>'archive','issue'=>$d->issueid]),'Consultar arquivo histórico para auditoria',['class'=>'btn btn-outline-secondary m-1']); }
        echo '</article>';
    }
    echo $OUTPUT->paging_bar($DB->count_records('piquetcert_document',$docparams),$docpage,25,$url,'dpage');echo '</section>';
    if ($p && registry::can($p,'director')) {
        $holds=$DB->get_records_sql('SELECT h.* FROM {piquetcert_holds} h JOIN {piquetcert} c ON c.id=h.piquetcertid WHERE c.academicprogram=? AND h.active=1 ORDER BY h.id',[$p->id]);
        echo '<section class="pc-security-panel"><h2>Bloqueios de segurança ativos</h2>';
        foreach ($holds as$h) { $holdcm=get_coursemodule_from_instance('piquetcert',$h->piquetcertid);
            echo '<p>'.($h->userid?'Aluno #'.(int)$h->userid:'Toda a formação').' · '.s($h->reason).' '.($holdcm?html_writer::link(new moodle_url('/mod/piquetcert/academic.php',['id'=>$holdcm->id,'action'=>'release','holdid'=>$h->id]),'Analisar e liberar bloqueio'):'Atividade indisponível').'</p>'; }echo '</section>';
    }
    if ($p && registry::can($p,'audit')) {
        $apage=max(0,optional_param('apage',0,PARAM_INT));$events=$DB->get_records('piquetcert_audit',['programid'=>$p->id],'id DESC','*',$apage*25,25);
        echo '<section class="pc-security-panel"><h2>Auditoria institucional</h2><p>'.(registry::verify_audit((int)$p->id)?'Cadeia de integridade conferida.':'ATENÇÃO: divergência na cadeia de integridade; investigar antes de liberar documentos.').'</p>';
        foreach ($events as$event) { echo '<details class="border rounded p-2 mb-2"><summary>#'.(int)$event->id.' · '.s($event->action).' · '.s(userdate($event->timecreated)).'</summary><p>Responsável #'.(int)$event->userid.' · Aluno #'.(int)$event->targetid.' · IP '.s($event->ip).'</p><pre class="text-wrap">'.s($event->metadata).'</pre></details>'; }
        echo $OUTPUT->paging_bar($DB->count_records('piquetcert_audit',['programid'=>$p->id]),$apage,25,$url,'apage').'</section>';
    }
}
echo '</div>';echo $OUTPUT->footer();
