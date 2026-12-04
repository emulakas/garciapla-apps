<?php
namespace GarciaPlaAmigoInvisible;
use \RuntimeException;
use \Throwable;
if (!defined('ABSPATH')) exit;
// Amigo Invisible — PHP 7.4+ / WordPress database.
ini_set('display_errors','0');
header('Cache-Control: no-store, private'); header('Referrer-Policy: no-referrer'); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('X-Robots-Tag: noindex, nofollow, noarchive');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
session_name('GARCIAPLA_AMIGO'); session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','samesite'=>'Lax']); session_start();
if(empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(24));
function e($x){return htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function token(){return bin2hex(random_bytes(24));}
function value($key,$max=200){$v=$_POST[$key]??'';return is_string($v)?trim(substr($v,0,$max)):'';}
function arg($key){$v=$_GET[$key]??'';return is_string($v)&&preg_match('/^[a-f0-9]{48}$/D',$v)?$v:'';}
function eq($a,$b){return is_string($a)&&is_string($b)&&$b!==''&&hash_equals($a,$b);}
function url($g='',$key='',$t=''){return $g?'?g='.$g.($key?'&'.$key.'='.$t:''):'./';}
function absolute($q){return 'https://garciapla.com/amigo-invisible/'.($q==='./'?'':$q);}
function go($u){header('Location: '.$u, true,303);exit;}
function fail($s){throw new RuntimeException($s);}
function csrf(){echo '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';}
function form($action){echo '<form method="post">';csrf();echo '<input type="hidden" name="action" value="'.e($action).'">';}
function field($label,$name,$type='text',$v='',$extra=''){echo '<label>'.e($label).'<input type="'.e($type).'" name="'.e($name).'" value="'.e($v).'" '.$extra.'></label>';}
function share($u,$label){$link=absolute($u);echo '<div class="share"><input readonly aria-label="Enlace privado" value="'.e($link).'"><button type="button" class="secondary copy" data-copy="'.e($link).'">Copiar</button><a class="secondary button" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text='.rawurlencode($label.' '.$link).'">WhatsApp</a></div>';}
// Database-backed private group records. No filesystem write permissions needed.
// Direct, conditional SQL writes prevent concurrent requests from overwriting one another.
function transaction($id,$fn){
    global $wpdb;
    if(!preg_match('/^[a-f0-9]{48}$/D',$id))fail('Grupo no válido.');
    $key='garciapla_ai_group_'.$id;
    $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",$key));
    if($wpdb->last_error)fail('No se puede acceder a la base de datos.');
    $data=null;
    if($raw!==null){
        $data=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($data))fail('Los datos del grupo no son válidos.');
    }else{
        // Read and migrate any group that was successfully saved by version 1.0.0.
        $dir=getenv('AMIGO_DATA_DIR')?:WP_CONTENT_DIR.'/.garciapla-amigo-datos';
        $legacy=$dir.'/'.$id.'.php';
        if(is_file($legacy)){
            $old=@file_get_contents($legacy);
            if($old===false||strpos($old,"\n")===false)fail('No se puede recuperar el grupo anterior.');
            $data=json_decode(substr($old,strpos($old,"\n")+1),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($data))fail('Los datos del grupo anterior no son válidos.');
        }
    }
    $before=$data;
    $result=$fn($data);
    if($data!==null&&($raw===null||$data!==$before)){
        $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
        if($raw===null){
            $changed=$wpdb->query($wpdb->prepare("INSERT INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no') ON DUPLICATE KEY UPDATE option_name=option_name",$key,$json));
        }else{
            $changed=$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND BINARY option_value=BINARY %s",$json,$key,$raw));
        }
        if($changed===false)fail('No se pudo guardar en la base de datos.');
        if($changed!==1)fail('Otra persona ha actualizado el grupo. Recarga la página y vuelve a intentarlo.');
    }
    return $result;
}
function person($name){return ['name'=>$name,'token'=>token(),'wishes'=>[],'notes'=>''];}
function draw($d){$ids=array_keys($d['people']);if(count($ids)<2)fail('Añade al menos dos participantes.');$order=$ids;shuffle($order);$edges=[];foreach($ids as $a){$edges[$a]=array_values(array_filter($ids,function($b)use($a,$d){return $a!==$b&&!in_array($a.':'.$b,$d['exclusions'],true);}));shuffle($edges[$a]);}$matching=[];$visit=function($a,&$seen)use(&$visit,&$matching,$edges){foreach($edges[$a] as $b){if(isset($seen[$b]))continue;$seen[$b]=1;if(!isset($matching[$b])||$visit($matching[$b],$seen)){$matching[$b]=$a;return true;}}return false;};foreach($order as $a){$seen=[];if(!$visit($a,$seen))fail('No hay un sorteo válido con estas exclusiones. Elimina alguna.');}return array_flip($matching);}
function safe_link($v){if($v==='' )return '';if(!filter_var($v,FILTER_VALIDATE_URL)||!in_array(strtolower(parse_url($v,PHP_URL_SCHEME)??''),['http','https'],true))fail('Introduce un enlace web válido (https://…).');return $v;}
function add_person(&$d,$name){if($name==='')fail('Escribe un nombre.');if(count($d['people'])>=40)fail('Máximo de 40 participantes.');foreach($d['people'] as $p)if(strcasecmp($p['name'],$name)===0)fail('Ya existe ese nombre. Añade un apellido o apodo.');$id=token();$d['people'][$id]=person($name);return $id;}
$g=arg('g');$a=arg('a');$p=arg('p');$j=arg('j');$role='home';$me='';$d=null;$err='';$notice='';$current=url($g,$a?'a':($p?'p':($j?'j':'')),$a?:($p?:$j));
try{
if($_SERVER['REQUEST_METHOD']==='POST'&&!eq($_SESSION['csrf'],value('csrf')))fail('La sesión ha caducado. Recarga la página.');
if(!$g&&$_SERVER['REQUEST_METHOD']==='POST'&&value('action')==='create'){
 $name=value('name',100);$organizer=value('organizer',80);$date=value('date',10);$budget=value('budget',30);if(!$name||!$organizer)fail('Completa el nombre del grupo y el tuyo.');if($date&&!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date))fail('Fecha no válida.');$g=token();$admin=token();transaction($g,function(&$d)use($name,$organizer,$date,$budget,$admin){$d=['name'=>$name,'admin'=>$admin,'join'=>token(),'date'=>$date,'budget'=>$budget,'people'=>[],'exclusions'=>[],'assignment'=>[],'questions'=>[]];add_person($d,$organizer);});go(url($g,'a',$admin));
}
if($g){$d=transaction($g,function(&$data)use($a,$p,$j,$g,&$role,&$me,$current){if(!$data)fail('Este grupo no existe.');if(eq($data['admin'],$a))$role='admin';elseif(eq($data['join'],$j))$role='join';else foreach($data['people'] as $id=>$person)if(eq($person['token'],$p)){$role='member';$me=$id;break;}if(!in_array($role,['admin','join','member'],true))fail('El enlace no es válido.');
if($_SERVER['REQUEST_METHOD']!=='POST')return $data;
$action=value('action');$locked=!empty($data['assignment']);
if($role==='admin'){
 if($action==='add'&&!$locked)add_person($data,value('name',80));
 elseif($action==='remove'&&!$locked){$id=value('id');unset($data['people'][$id]);$data['exclusions']=array_values(array_filter($data['exclusions'],function($x)use($id){return strpos($x,$id)===false;}));}
 elseif($action==='exclude'&&!$locked){$x=value('from');$y=value('to');if($x===$y||!isset($data['people'][$x],$data['people'][$y]))fail('Selecciona dos personas diferentes.');$data['exclusions']=array_values(array_unique(array_merge($data['exclusions'],[$x.':'.$y],value('both')?[$y.':'.$x]:[])));}
 elseif($action==='unexclude'&&!$locked)$data['exclusions']=array_values(array_diff($data['exclusions'],[value('pair')]));
 elseif($action==='draw'&&!$locked)$data['assignment']=draw($data);
 elseif($action==='delete'){ $data['deleted']=true;$data['people']=[];$data['assignment']=[];$data['questions']=[];$data['exclusions']=[];$data['name']='Grupo eliminado';$data['admin']=token();$data['join']=token();}
 else fail('Esta acción no está disponible.');
}elseif($role==='join'&&$action==='join'&&!$locked){$id=add_person($data,value('name',80));$_SESSION['joined']=url($g,'p',$data['people'][$id]['token']);}
elseif($role==='member'){
 $person=&$data['people'][$me];
 if($action==='wish'){if(count($person['wishes'])>=30)fail('Máximo de 30 regalos.');$name=value('name',120);if(!$name)fail('Escribe el nombre del regalo.');$person['wishes'][token()]=['name'=>$name,'price'=>value('price',40),'link'=>safe_link(value('link',1500)),'description'=>value('description',600)];}
 elseif($action==='remove_wish')unset($person['wishes'][value('id')]);
 elseif($action==='notes')$person['notes']=value('notes',1000);
 elseif($action==='question'&&$locked){$q=value('question',500);if(!$q)fail('Escribe una pregunta.');if(count($data['questions'])>=200)fail('Límite de preguntas alcanzado.');$data['questions'][token()]=['from'=>$me,'to'=>$data['assignment'][$me],'question'=>$q,'answer'=>''];}
 elseif($action==='answer'&&$locked){$id=value('id');if(!isset($data['questions'][$id])||$data['questions'][$id]['to']!==$me)fail('Pregunta no válida.');$data['questions'][$id]['answer']=value('answer',500);}
 else fail('Esta acción no está disponible.');
}else fail('El grupo ya está sorteado o la acción no es válida.');return $data;});
if($_SERVER['REQUEST_METHOD']==='POST'){if(isset($_SESSION['joined'])){$u=$_SESSION['joined'];unset($_SESSION['joined']);go($u);}if(value('action')==='delete')go('./');$_SESSION['notice']='Cambios guardados.';go($current);}}
}catch(Throwable $ex){$err=$ex instanceof RuntimeException?$ex->getMessage():'No se pudo completar la operación. Comprueba el almacenamiento.';if($g&&in_array($role,['admin','join','member'],true)){try{$d=transaction($g,function(&$data){return $data;});}catch(Throwable $ignored){$d=null;}}}
if(isset($_SESSION['notice'])){$notice=$_SESSION['notice'];unset($_SESSION['notice']);}
function wishes($person,$own=false){if(!$person['wishes'])echo '<p class="muted">Aún no hay regalos añadidos.</p>';foreach($person['wishes'] as $id=>$w){echo '<article class="wish"><div class="wish-icon">✦</div><div class="grow"><strong>'.e($w['name']).'</strong><p>'.e($w['description']).'</p>';if($w['price'])echo '<span class="price">'.e($w['price']).'</span>';if($w['link'])echo ' <a href="'.e($w['link']).'" target="_blank" rel="noopener noreferrer">Ver regalo ↗</a>';echo '</div>';if($own){form('remove_wish');echo '<input type="hidden" name="id" value="'.e($id).'"><button class="quiet" aria-label="Eliminar regalo">×</button></form>';}echo '</article>';}if($person['notes']&&!$own)echo '<div class="note"><strong>Preferencias</strong><p>'.nl2br(e($person['notes'])).'</p></div>';}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Amigo invisible · García Pla</title><link rel="stylesheet" href="<?=e(plugins_url('style.css', __FILE__))?>"><script src="<?=e(plugins_url('app.js', __FILE__))?>" defer></script></head><body><main><header><a class="brand" href="./"><span class="mark">✳</span> amigo<span class="light">invisible</span></a><span class="tag">GARCÍA PLA</span></header>
<?php if($err):?><div class="alert" role="alert"><?=e($err)?></div><?php endif;if($notice):?><div class="notice" role="status"><?=e($notice)?></div><?php endif;?>
<?php if(!$g||$role==='home'||!$d):?>
<section class="hero"><span class="eyebrow">EL REGALO ES LA SORPRESA</span><h1>Regala ilusión.<br><em>Sin desvelar el secreto.</em></h1><p>Organiza vuestro amigo invisible, compartid ideas de regalos y descubrid a quién os toca en privado.</p><div class="ornament" aria-hidden="true">✷</div></section>
<section class="panel"><h2>Crea tu grupo</h2><p class="muted">Sin cuentas, aplicaciones ni contraseñas.</p><?php form('create');field('Nombre del grupo','name','text','','required maxlength="100" placeholder="Navidad en familia"');field('Tu nombre','organizer','text','','required maxlength="80" placeholder="Tu nombre"');?><div class="two"><?php field('Presupuesto','budget','text','','placeholder="30 €"');field('Fecha de entrega','date','date');?></div><button>Crear grupo <span>→</span></button></form><p class="small muted">Guarda tu enlace de organizador: es la llave de acceso al grupo.</p></section>
<?php else:$locked=!empty($d['assignment']);?><section class="group-head"><span class="eyebrow"><?=$locked?'SORTEO REALIZADO':'AMIGO INVISIBLE'?></span><h1><?=e($d['name'])?></h1><div class="meta"><span>♧ <?=count($d['people'])?> personas</span><?php if($d['budget']):?><span>€ <?=e($d['budget'])?></span><?php endif;if($d['date']):?><span>◷ <?=e(date('d/m/Y',strtotime($d['date'])))?></span><?php endif;?></div></section>
<?php if($role==='admin'):?>
<section class="panel"><div class="section-top"><h2>Tu grupo</h2><span class="pill">Organizador</span></div><p class="muted">Guarda este enlace privado para volver a administrar el grupo.</p><?php share(url($g,'a',$a),'Mi enlace privado de organizador:');?></section>
<?php if(!$locked):?><section class="panel"><h2>Invitar participantes</h2><p class="muted">Comparte este enlace para que cada persona se una y prepare sus regalos.</p><?php share(url($g,'j',$d['join']),'¡Únete a nuestro amigo invisible!');form('add');?><div class="inline"><?php field('O añade tú a alguien','name','text','','required placeholder="Nombre"');?><button>Añadir</button></div></form></section><?php endif;?>
<section class="panel"><div class="section-top"><h2>Participantes</h2><span class="pill"><?=count($d['people'])?></span></div><?php foreach($d['people'] as $id=>$person):?><details><summary><span class="avatar"><?=e(mb_safe_initial($person['name']))?></span><strong><?=e($person['name'])?></strong><span class="muted small"><?=count($person['wishes'])?> deseos</span></summary><p class="small muted">Entrega este enlace únicamente a <?=e($person['name'])?>.</p><?php share(url($g,'p',$person['token']),'Tu enlace privado del amigo invisible:');if(!$locked){form('remove');?><input type="hidden" name="id" value="<?=e($id)?>"><button class="quiet danger" data-confirm="¿Eliminar a esta persona?">Eliminar participante</button></form><?php }?></details><?php endforeach;?></section>
<?php if(!$locked):?><section class="panel"><h2>Exclusiones</h2><p class="muted">Evita que determinadas personas se regalen.</p><?php form('exclude');?><div class="two"><?php foreach(['from'=>'Persona','to'=>'No regala a'] as $key=>$label):?><label><?=$label?><select name="<?=$key?>" required><option value="">Seleccionar</option><?php foreach($d['people'] as $id=>$person):?><option value="<?=e($id)?>"><?=e($person['name'])?></option><?php endforeach;?></select></label><?php endforeach;?></div><label class="check"><input type="checkbox" name="both" value="1" checked> En ambos sentidos</label><button class="secondary">Añadir exclusión</button></form><?php foreach($d['exclusions'] as $pair):[$x,$y]=explode(':',$pair);form('unexclude');?><div class="exclusion"><span><?=e($d['people'][$x]['name'])?> → <?=e($d['people'][$y]['name'])?></span><input type="hidden" name="pair" value="<?=e($pair)?>"><button class="quiet">×</button></div></form><?php endforeach;?></section><section class="panel accent"><h2>¿Todo preparado?</h2><p>El sorteo es privado y no se puede repetir desde esta pantalla. Comprueba que están todos antes de hacerlo.</p><?php form('draw');?><button data-confirm="¿Realizar el sorteo definitivo?">Realizar sorteo ✦</button></form></section><?php else:?><section class="panel accent"><h2>¡Sorteo realizado!</h2><p>Cada participante puede consultar su resultado desde su enlace privado. Comparte los enlaces si todavía no lo has hecho.</p></section><?php endif;?><section class="panel"><h2>Eliminar grupo</h2><p class="muted">Borra los participantes, sus deseos y los resultados de esta aplicación.</p><?php form('delete');?><button class="quiet danger" data-confirm="¿Eliminar todo el grupo definitivamente?">Eliminar grupo</button></form></section>
<?php elseif($role==='join'):?><section class="panel"><h2>¡Estás invitado!</h2><?php if($locked):?><p>El sorteo ya se ha realizado. Pide tu enlace privado al organizador.</p><?php else:form('join');field('Tu nombre','name','text','','required maxlength="80" placeholder="Escribe tu nombre"');?><button>Unirme al grupo →</button></form><?php endif;?></section>
<?php elseif($role==='member'):$person=$d['people'][$me];?><section class="panel secret"><span class="eyebrow">HOLA, <?=e($person['name'])?></span><?php if($locked):$target=$d['people'][$d['assignment'][$me]];?><p>Te ha tocado regalar a...</p><h2><?=e($target['name'])?> <span>✦</span></h2><p class="small">Este resultado solo aparece en tu enlace privado.</p><?php else:?><h2>¡Ya estás dentro!</h2><p>El sorteo está pendiente. Aprovecha para preparar tu lista de deseos.</p><?php endif;?></section>
<?php if($locked):?><section class="panel"><h2>Su lista de deseos</h2><?php wishes($target);?></section><section class="panel"><h2>Preguntas anónimas</h2><p class="muted">Pregunta a quien te ha tocado sin revelar tu nombre.</p><?php form('question');?><label>Tu pregunta<textarea name="question" required maxlength="500" placeholder="¿Qué color prefieres?"></textarea></label><button class="secondary">Enviar pregunta</button></form><?php foreach($d['questions'] as $id=>$q):if($q['from']===$me):?><div class="note"><strong><?=e($q['question'])?></strong><p><?=e($q['answer']?:'Pendiente de respuesta')?></p></div><?php elseif($q['to']===$me):?><div class="note"><strong>Tu amigo invisible pregunta:</strong><p><?=e($q['question'])?></p><?php form('answer');?><input type="hidden" name="id" value="<?=e($id)?>"><label>Respuesta<textarea name="answer" required maxlength="500"><?=e($q['answer'])?></textarea></label><button class="secondary">Responder</button></form></div><?php endif;endforeach;?></section><?php endif;?>
<section class="panel"><div class="section-top"><h2>Mi lista de deseos</h2><span class="pill"><?=count($person['wishes'])?></span></div><p class="muted">Solo quien te regale verá tus deseos desde su enlace.</p><?php wishes($person,true);?><details><summary class="add-summary">+ Añadir regalo</summary><?php form('wish');field('Regalo','name','text','','required maxlength="120" placeholder="¿Qué te gustaría recibir?"');field('Precio aproximado','price','text','','placeholder="25 €"');field('Enlace a la tienda','link','url','','placeholder="https://…"');?><label>Detalles<textarea name="description" maxlength="600" placeholder="Talla, color, modelo…"></textarea></label><button>Guardar regalo</button></form></details><?php form('notes');?><label>Preferencias generales<textarea name="notes" maxlength="1000" placeholder="Tallas, colores, qué prefieres evitar…"><?=e($person['notes'])?></textarea></label><button class="secondary">Guardar preferencias</button></form></section><section class="panel"><h2>Tu acceso privado</h2><p class="muted">Guárdalo para volver cuando quieras. No lo compartas con otros participantes.</p><?php share(url($g,'p',$p),'Mi enlace privado del amigo invisible:');?></section>
<?php endif;endif;?><footer>Hecho para compartir buenos momentos. <span>✳</span></footer></main></body></html><?php function mb_safe_initial($s){return preg_match('/^./us',$s,$m)?$m[0]:'?';}?>
