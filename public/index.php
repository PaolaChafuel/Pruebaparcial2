<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('America/Guayaquil');
require __DIR__.'/../app/database.php';
require __DIR__.'/../app/Modelo.php';
require __DIR__.'/../app/Controlador.php';
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function linkmod(string $m): string { return '?modulo='.$m; }
function token(): string { return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$modulo = $_GET['modulo'] ?? 'inicio';
if (!is_string($modulo) || !in_array($modulo,['inicio','eventos','clientes','reservaciones'],true)) $modulo='inicio';
$titulos = ['inicio'=>'Resumen','eventos'=>'Eventos','clientes'=>'Clientes','reservaciones'=>'Reservaciones'];
$error = ''; $edit = null; $registros = []; $eventos = []; $clientes = []; $reservas = [];
try {
    $modelo = new Modelo(conectar());
    if ($_SERVER['REQUEST_METHOD']==='POST' && $modulo!=='inicio') {
        try {
            procesar($modelo,$modulo);
            $_SESSION['mensaje'] = entrada('accion')==='eliminar'?'Registro eliminado.':'Registro guardado correctamente.';
        } catch (InvalidArgumentException $ex) {
            $_SESSION['error']=$ex->getMessage();
        } catch (PDOException $ex) {
            $codigo=(int)($ex->errorInfo[1]??0);
            $_SESSION['error']=match($codigo) {
                1062=>'El correo ya existe o este cliente ya tiene una reservación para ese evento.',
                1451=>'No puedes eliminar este registro porque tiene reservaciones relacionadas.',
                1452=>'El evento o cliente seleccionado ya no existe.',
                default=>'No se pudo completar la operación. Revisa la conexión y los datos.'
            };
            error_log($ex->getMessage());
        }
        $returnId = filter_var(entrada('id'),FILTER_VALIDATE_INT);
        $suffix = isset($_SESSION['error']) && $returnId>0 && entrada('accion')==='guardar' ? '&editar='.$returnId : '';
        header('Location: '.linkmod($modulo).$suffix, true,303); exit;
    }
    $eventos=$modelo->listar('eventos');
    $clientes=$modelo->listar('clientes');
    $reservas=$modelo->listar('reservaciones');
    if ($modulo!=='inicio') {
        $registros=match($modulo) {'eventos'=>$eventos,'clientes'=>$clientes,default=>$reservas};
        $eid=filter_var($_GET['editar']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($eid) $edit=$modelo->buscar($modulo,$eid);
    }
} catch (Throwable $ex) {
    http_response_code(503);
    $error='No se pudo conectar o inicializar la base de datos. Enciende MySQL en XAMPP y revisa app/config.php.';
    error_log($ex->getMessage());
    $modelo=null;
}
$flash=$_SESSION['mensaje']??''; $error=$error?:($_SESSION['error']??'');
unset($_SESSION['mensaje'],$_SESSION['error']);
function valor(string $key, $default=''): string { global $edit; return h($edit[$key]??$default); }
function seleccionado(string $key,$v): string { global $edit; return (string)($edit[$key]??'')===(string)$v?'selected':''; }
$pk=match($modulo){'eventos'=>'evento_id','clientes'=>'cliente_id','reservaciones'=>'reservacion_id',default=>''};
?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($titulos[$modulo])?> | Agenda Eventos</title><link rel="stylesheet" href="assets/estilos.css"><script src="assets/app.js" defer></script></head>
<body><div class="shell"><aside><a class="brand" href="?modulo=inicio"><span class="logo">AE</span><span>Agenda Eventos<small>Gestión de reservaciones</small></span></a><nav><?php foreach($titulos as $m=>$titulo):?><a href="<?=linkmod($m)?>" class="<?=$modulo===$m?'active':''?>" <?=$modulo===$m?'aria-current="page"':''?>><span class="navicon"><?=match($m){'inicio'=>'⌂','eventos'=>'▦','clientes'=>'◇',default=>'✓'}?></span><?=h($titulo)?></a><?php endforeach;?></nav><p class="aside-footer">Proyecto académico<br>PHP · MySQL · MVC</p></aside>
<main><header><div><p class="crumb">Agenda Eventos / <?=h($titulos[$modulo])?></p><h1><?=h($titulos[$modulo])?></h1></div></header>
<?php if($error):?><div class="alert error" role="alert"><?=h($error)?></div><?php endif;?>
<?php if($flash):?><div class="alert success" role="status"><?=h($flash)?></div><?php endif;?>
<?php if($modelo && $modulo==='inicio'):?>
<div class="stats"><?php foreach([['Eventos',count($eventos),'eventos'],['Clientes',count($clientes),'clientes'],['Confirmadas',count(array_filter($reservas,fn($r)=>$r['estado']==='Confirmada')),'reservaciones']] as [$et,$n,$m]):?><a class="stat" href="<?=linkmod($m)?>"><span><?=h($et)?></span><strong><?=$n?></strong><small>Ver módulo →</small></a><?php endforeach;?></div>
<section class="card"><div class="section-head"><div><h2>Próximos eventos</h2><p>Consulta las actividades agendadas.</p></div><a class="button" href="?modulo=eventos">+ Nuevo evento</a></div>
<?php $proximos=array_filter($eventos,fn($e)=>strtotime($e['fecha'])>=time()); usort($proximos,fn($a,$b)=>strcmp($a['fecha'],$b['fecha'])); ?>
<div class="tablewrap"><table><thead><tr><th>Evento</th><th>Fecha y hora</th><th>Ubicación</th></tr></thead><tbody><?php foreach(array_slice($proximos,0,8) as $e):?><tr><td><?=h($e['nombre'])?></td><td><?=h(date('d/m/Y H:i',strtotime($e['fecha'])))?></td><td><?=h($e['ubicacion'])?></td></tr><?php endforeach;?><?php if(!$proximos):?><tr><td colspan="3" class="empty">No hay próximos eventos. Registra uno para comenzar.</td></tr><?php endif;?></tbody></table></div></section>
<section class="card"><div class="section-head"><div><h2>Reservaciones recientes</h2><p>Últimas solicitudes registradas.</p></div><a class="button secondary" href="?modulo=reservaciones">Gestionar reservaciones</a></div><div class="tablewrap"><table><thead><tr><th>Evento</th><th>Cliente</th><th>Estado</th></tr></thead><tbody><?php foreach(array_slice($reservas,0,5) as $r):?><tr><td><?=h($r['evento'])?></td><td><?=h($r['cliente'])?></td><td><span class="badge <?= strtolower($r['estado'])?>"><?=h($r['estado'])?></span></td></tr><?php endforeach;?><?php if(!$reservas):?><tr><td colspan="3" class="empty">No hay reservaciones registradas.</td></tr><?php endif;?></tbody></table></div></section>
<?php elseif($modelo):?>
<section class="card"><div class="section-head"><div><h2><?=$edit?'Editar registro':'Nuevo registro'?></h2><p>Completa los datos solicitados.</p></div><?php if($edit):?><a class="button secondary" href="<?=linkmod($modulo)?>">Cancelar edición</a><?php endif;?></div>
<form method="post" action="<?=linkmod($modulo)?>" class="form-grid"><?=token()?><input type="hidden" name="id" value="<?=h($edit[$pk]??0)?>"><input type="hidden" name="accion" value="guardar">
<?php if($modulo==='eventos'):?>
<label>Nombre del evento<input name="nombre" required maxlength="150" value="<?=valor('nombre')?>"></label><label>Fecha y hora<input type="datetime-local" name="fecha" required value="<?=h(isset($edit['fecha'])?str_replace(' ','T',substr($edit['fecha'],0,16)):'')?>"></label><label class="wide">Descripción<textarea name="descripcion" required maxlength="4000" rows="3"><?=valor('descripcion')?></textarea></label><label class="wide">Ubicación<input name="ubicacion" required maxlength="200" value="<?=valor('ubicacion')?>"></label>
<?php elseif($modulo==='clientes'):?>
<label>Nombre<input name="nombre" required maxlength="100" value="<?=valor('nombre')?>"></label><label>Apellido<input name="apellido" required maxlength="100" value="<?=valor('apellido')?>"></label><label>Correo electrónico<input type="email" name="email" required maxlength="180" value="<?=valor('email')?>"></label><label>Teléfono<input type="tel" name="telefono" required maxlength="30" value="<?=valor('telefono')?>"></label>
<?php else:?>
<?php if(!$eventos || !$clientes):?><p class="wide hint">Primero registra al menos un evento y un cliente.</p><?php endif;?>
<label>Evento<select name="evento_id" required><option value="">Seleccionar evento</option><?php foreach($eventos as $e):?><option value="<?=h($e['evento_id'])?>" <?=seleccionado('evento_id',$e['evento_id'])?>><?=h($e['nombre'].' — '.$e['fecha'])?></option><?php endforeach;?></select></label>
<label>Cliente<select name="cliente_id" required><option value="">Seleccionar cliente</option><?php foreach($clientes as $c):?><option value="<?=h($c['cliente_id'])?>" <?=seleccionado('cliente_id',$c['cliente_id'])?>><?=h($c['nombre'].' '.$c['apellido'].' — '.$c['email'])?></option><?php endforeach;?></select></label>
<label>Estado<select name="estado"><option <?=seleccionado('estado','Confirmada')?>>Confirmada</option><option <?=seleccionado('estado','Cancelada')?>>Cancelada</option></select></label>
<?php endif;?>
<div class="form-actions wide"><button <?=$modulo==='reservaciones'&&(!$eventos||!$clientes)?'disabled':''?> type="submit"><?=$edit?'Guardar cambios':'Guardar registro'?></button><a class="button secondary" href="<?=linkmod($modulo)?>">Limpiar</a></div></form></section>
<section class="card"><div class="section-head"><div><h2>Listado de <?=h(strtolower($titulos[$modulo]))?></h2><p><?=count($registros)?> registro(s)</p></div><input id="filtro" type="search" aria-label="Buscar en el listado" placeholder="Buscar…"></div>
<div class="tablewrap"><table id="listado"><thead><tr><?php foreach(match($modulo){'eventos'=>['ID','Nombre','Descripción','Fecha','Ubicación'],'clientes'=>['ID','Nombre','Apellido','Correo','Teléfono'],default=>['ID','Evento','Cliente','Fecha de reserva','Estado']} as $col):?><th><?=h($col)?></th><?php endforeach;?><th>Acciones</th></tr></thead><tbody>
<?php foreach($registros as $r):?><tr data-registro><?php foreach(match($modulo){'eventos'=>['evento_id','nombre','descripcion','fecha','ubicacion'],'clientes'=>['cliente_id','nombre','apellido','email','telefono'],default=>['reservacion_id','evento','cliente','fecha_reserva','estado']} as $key):?><td><?php if($key==='estado'):?><span class="badge <?=strtolower($r[$key])?>"><?=h($r[$key])?></span><?php else:?><?=h($r[$key])?><?php endif;?></td><?php endforeach;?>
<td><div class="actions"><a class="button secondary small" href="<?=linkmod($modulo)?>&editar=<?=h($r[$pk])?>">Editar</a><form method="post" action="<?=linkmod($modulo)?>" data-confirm><?=token()?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?=h($r[$pk])?>"><button class="danger small">Eliminar</button></form></div></td></tr><?php endforeach;?>
<?php if(!$registros):?><tr><td colspan="6" class="empty">Todavía no hay registros.</td></tr><?php endif;?></tbody></table></div></section>
<?php endif;?>
<footer>Sistema de reservación de eventos · Uso académico local</footer></main></div></body></html>
