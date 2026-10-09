<?php
// módulo de rutas (RF-RUT): la lógica de negocio, sin tocar la petición HTTP
require_once __DIR__ . '/../scripts/modelos/Ruta.php';
require_once __DIR__ . '/../scripts/modelos/Camion.php';
require_once __DIR__ . '/../scripts/modelos/Contenedor.php';
require_once __DIR__ . '/../scripts/modelos/Instalacion.php';
require_once __DIR__ . '/../scripts/sesion.php';

// RF-RUT-01: el administrador crea la ruta de recolección; los contenedores llegan en el orden de visita calculado
function rutas_crear(PDO $bd, int $idAdmin, array $datos): array
{
    exigirRol($bd, $idAdmin, 'administrador');

    $tipoResiduo = $datos['tipoResiduo'] ?? '';
    $idInstalacion = filter_var($datos['idInstalacion'] ?? null, FILTER_VALIDATE_INT);
    $matricula = strtoupper(trim($datos['matricula'] ?? ''));
    $fecha = DateTime::createFromFormat('Y-m-d\TH:i', $datos['fechaInicio'] ?? '');
    $contenedores = array_map('intval', (array) ($datos['contenedores'] ?? []));
    $dias = array_values(array_unique((array) ($datos['dias'] ?? [])));

    if (!in_array($tipoResiduo, Contenedor::TIPOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un tipo de residuo válido.'], 400);
    }

    $instalacion = $idInstalacion ? Instalacion::buscar($bd, ['id' => $idInstalacion])[0] ?? null : null;
    if (!$instalacion) {
        responderJson(['success' => false, 'message' => 'Elegí una instalación de destino.'], 400);
    }
    if ($instalacion['estado'] !== 'Activa') {
        responderJson(['success' => false, 'message' => 'La instalación de destino no está activa.'], 400);
    }
    if (!in_array($tipoResiduo, explode(', ', $instalacion['tiposResiduo'] ?? ''), true)) {
        responderJson(['success' => false, 'message' => 'La instalación de destino no recibe ese tipo de residuo.'], 400);
    }

    $estadoCamion = Camion::estado($bd, $matricula);
    if ($estadoCamion === null || $estadoCamion === 'Dado de baja') {
        responderJson(['success' => false, 'message' => 'Elegí un camión registrado.'], 400);
    }
    if (!$fecha || $fecha->format('Y-m-d\TH:i') !== $datos['fechaInicio']) {
        responderJson(['success' => false, 'message' => 'Indicá una fecha y hora de inicio válida.'], 400);
    }
    if (array_diff($dias, Ruta::DIAS)) {
        responderJson(['success' => false, 'message' => 'Hay un día de la semana que no es válido.'], 400);
    }

    $cantidad = count($contenedores);
    if (count(array_unique($contenedores)) !== $cantidad) {
        responderJson(['success' => false, 'message' => 'Hay contenedores repetidos en la ruta.'], 400);
    }
    if ($cantidad < Ruta::MIN_CONTENEDORES || $cantidad > Ruta::MAX_CONTENEDORES) {
        $mensaje = sprintf('La ruta debe tener entre %d y %d contenedores.', Ruta::MIN_CONTENEDORES, Ruta::MAX_CONTENEDORES);
        responderJson(['success' => false, 'message' => $mensaje], 400);
    }
    if (count(Ruta::contenedoresValidos($bd, $contenedores, $tipoResiduo)) !== $cantidad) {
        responderJson(['success' => false, 'message' => 'Todos los contenedores deben existir y ser del tipo de residuo de la ruta.'], 400);
    }

    try {
        $id = Ruta::crear($bd, [
            'tipoResiduo' => $tipoResiduo, 'idInstalacion' => $idInstalacion, 'matricula' => $matricula,
            'fechaInicio' => $fecha->format('Y-m-d H:i:00'), 'contenedores' => $contenedores, 'dias' => $dias,
        ], $idAdmin);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo crear la ruta.'], 500);
    }
    return ['id' => $id, 'codigo' => Ruta::codigo($id)];
}

// RF-RUT-02: el administrador consulta todas las rutas
function rutas_listar(PDO $bd, int $idAdmin): array
{
    exigirRol($bd, $idAdmin, 'administrador');
    return Ruta::listar($bd);
}
