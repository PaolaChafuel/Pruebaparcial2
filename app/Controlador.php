<?php
declare(strict_types=1);

function entrada(string $campo): string
{
    return is_string($_POST[$campo] ?? null) ? trim($_POST[$campo]) : '';
}

function requerido(string $campo, string $etiqueta, int $max): string
{
    $valor = entrada($campo);
    if ($valor === '' || mb_strlen($valor) > $max) {
        throw new InvalidArgumentException("$etiqueta es obligatorio y admite hasta $max caracteres.");
    }
    return $valor;
}

// Controlador: valida los formularios antes de invocar al modelo.
function procesar(Modelo $modelo, string $modulo): void
{
    if (!hash_equals($_SESSION['csrf'], entrada('csrf'))) {
        throw new InvalidArgumentException('Formulario vencido. Intenta nuevamente.');
    }
    $id = filter_var(entrada('id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0]]);
    if ($id === false) throw new InvalidArgumentException('Identificador inválido.');
    if ($id > 0 && !$modelo->buscar($modulo,$id)) {
        throw new InvalidArgumentException('El registro ya no existe.');
    }
    $accion = entrada('accion');
    if ($accion === 'eliminar' && $id > 0) {
        $modelo->eliminar($modulo,$id);
        return;
    }
    if ($accion !== 'guardar') throw new InvalidArgumentException('Acción no válida.');
    if ($modulo === 'eventos') {
        $fecha = entrada('fecha');
        $d = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $fecha);
        if (!$d || $d->format('Y-m-d\\TH:i') !== $fecha || (int)$d->format('Y') < 1000 || (int)$d->format('Y') > 9999) {
            throw new InvalidArgumentException('Ingresa una fecha y hora válidas.');
        }
        $datos = [
            'nombre'=>requerido('nombre','Nombre',150),
            'descripcion'=>requerido('descripcion','Descripción',4000),
            'fecha'=>$d->format('Y-m-d H:i:s'),
            'ubicacion'=>requerido('ubicacion','Ubicación',200)
        ];
    } elseif ($modulo === 'clientes') {
        $email = requerido('email','Correo',180);
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Correo electrónico inválido.');
        $telefono = requerido('telefono','Teléfono',30);
        if (!preg_match('/^[0-9+() .-]+$/',$telefono)) throw new InvalidArgumentException('Teléfono inválido.');
        $datos = ['nombre'=>requerido('nombre','Nombre',100),'apellido'=>requerido('apellido','Apellido',100),'email'=>$email,'telefono'=>$telefono];
    } else {
        $eid = filter_var(entrada('evento_id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $cid = filter_var(entrada('cliente_id'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $estado = entrada('estado');
        if (!$eid || !$cid || !$modelo->buscar('eventos',$eid) || !$modelo->buscar('clientes',$cid)) {
            throw new InvalidArgumentException('Selecciona un evento y un cliente existentes.');
        }
        if (!in_array($estado,['Confirmada','Cancelada'],true)) throw new InvalidArgumentException('Estado inválido.');
        $datos = ['evento_id'=>$eid,'cliente_id'=>$cid,'estado'=>$estado];
    }
    $modelo->guardar($modulo,$datos,$id);
}
