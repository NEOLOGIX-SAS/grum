<?php
require_once __DIR__ . '/../modelos/Incidencia.php';
require_once __DIR__ . '/../modelos/Contenedor.php';
require_once __DIR__ . '/../core/sesion.php';

// RF-INC-01: la foto se guarda rehecha como JPEG, así se descarta lo que no es una imagen y los datos que trae el archivo, como la ubicación GPS de la cámara
const LADO_MAX_FOTO = 1600;
const CALIDAD_FOTO = 85;
// una imagen liviana puede ocupar mucha memoria al abrirla, así que se rechaza la que tenga más píxeles que estos
const MAX_PIXELES_FOTO = 40_000_000;
// RF-INC-02: lo que el vecino ve de una incidencia suya; las rutas, los cambios y el estado del contenedor son datos de gestión del administrador
const DATOS_INCIDENCIA_VECINO = ['id', 'motivo', 'estado', 'descripcion', 'fecha', 'fechaResolucion', 'minutos', 'tieneFoto', 'idContenedor', 'tipoResiduo', 'latitud', 'longitud'];

// RF-INC-02, RF-INC-04: el vecino solo ve sus propias incidencias, con el resumen del sistema
function listarIncidenciasPropias(PDO $bd, int $idUsuario): array
{
    return [
        'incidencias' => Incidencia::deUsuario($bd, $idUsuario),
        'resumen' => Incidencia::resumen($bd)
    ];
}

// RF-INC-02, RF-INC-04: una incidencia que reportó el vecino; la ajena responde igual que la que no existe, así no revela cuáles hay.
// RF-CON-05: si su contenedor se eliminó, va sin la ubicación, porque ya no se muestra en el mapa
function obtenerIncidenciaPropia(PDO $bd, int $idUsuario, int $idIncidencia): array
{
    $incidencia = Incidencia::detalle($bd, $idIncidencia);
    if (!$incidencia || $incidencia['idVecino'] !== $idUsuario) {
        responderJson(['success' => false, 'message' => 'Incidencia no encontrada.'], 404);
    }
    $datos = array_intersect_key($incidencia, array_flip(DATOS_INCIDENCIA_VECINO));
    return $incidencia['estadoContenedor'] === 'Eliminado' ? [...$datos, 'latitud' => null, 'longitud' => null] : $datos;
}

// RF-INC-01: la foto que subió el vecino, derecha y con LADO_MAX_FOTO píxeles por lado como mucho, o null si no subió ninguna; responde 400 si no sirve
function prepararFotoIncidencia(?array $archivo): ?GdImage
{
    if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $archivo['size'] > Incidencia::MAX_BYTES_FOTO) {
        responderJson(['success' => false, 'message' => 'La foto puede pesar hasta ' . Incidencia::MAX_BYTES_FOTO / 1048576 . ' MB.'], 400);
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        responderJson(['success' => false, 'message' => 'No se pudo subir la foto, intentá de nuevo.'], 400);
    }

    // el tipo sale del contenido del archivo, no de su nombre
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    $medidas = in_array($tipo, ['image/jpeg', 'image/png'], true) ? @getimagesize($archivo['tmp_name']) : false;
    $imagen = $medidas && $medidas[0] * $medidas[1] <= MAX_PIXELES_FOTO ? @imagecreatefromstring(file_get_contents($archivo['tmp_name'])) : false;
    if (!$imagen) {
        responderJson(['success' => false, 'message' => 'La foto tiene que ser una imagen JPG o PNG de hasta ' . MAX_PIXELES_FOTO / 1_000_000 . ' megapíxeles.'], 400);
    }

    $escala = LADO_MAX_FOTO / max(imagesx($imagen), imagesy($imagen));
    if ($escala < 1) {
        $imagen = imagescale($imagen, (int) round(imagesx($imagen) * $escala), (int) round(imagesy($imagen) * $escala));
    }
    // la cámara guarda la foto sin girar y anota cómo mostrarla; esa nota se pierde al rehacerla, así que el giro se aplica acá
    $orientacion = $tipo === 'image/jpeg' ? (@exif_read_data($archivo['tmp_name']))['Orientation'] ?? 1 : 1;
    $giro = [3 => 180, 6 => -90, 8 => 90][$orientacion] ?? 0;
    return $giro ? imagerotate($imagen, $giro, 0) : $imagen;
}

// RF-INC-01: el vecino reporta una incidencia sobre un contenedor activo, con una foto opcional
function reportarIncidencia(PDO $bd, int $idUsuario, array $datos, ?array $archivoFoto): array
{
    $motivo = trim($datos['motivo'] ?? '');
    $idContenedor = filter_var($datos['idContenedor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $descripcion = trim($datos['descripcion'] ?? '');

    if (!in_array($motivo, Incidencia::MOTIVOS, true)) {
        responderJson(['success' => false, 'message' => 'Elegí un motivo de la lista.'], 400);
    }
    if ($idContenedor === false) {
        responderJson(['success' => false, 'message' => 'Indicá el ID del contenedor, que es un número.'], 400);
    }
    if ($descripcion === '' || mb_strlen($descripcion) > 2000) {
        responderJson(['success' => false, 'message' => 'Describí el problema en hasta 2000 caracteres.'], 400);
    }
    if (!Contenedor::existeActivo($bd, $idContenedor)) {
        responderJson(['success' => false, 'message' => 'No existe un contenedor con ese ID.'], 404);
    }
    $foto = prepararFotoIncidencia($archivoFoto);

    // el nombre no depende del ID, así la foto se guarda antes de crear la incidencia; uploads/ no está en el repositorio, así que se crea con la primera foto
    $nombreFoto = null;
    if ($foto) {
        $nombreFoto = bin2hex(random_bytes(16)) . '.jpg';
        $guardada = (is_dir(Incidencia::CARPETA_FOTOS) || @mkdir(Incidencia::CARPETA_FOTOS, 0775, true))
            && @imagejpeg($foto, Incidencia::CARPETA_FOTOS . $nombreFoto, CALIDAD_FOTO);
        if (!$guardada) {
            error_log('No se pudo guardar la foto en ' . Incidencia::CARPETA_FOTOS);
            responderJson(['success' => false, 'message' => 'No se pudo guardar la foto, intentá de nuevo.'], 500);
        }
    }

    try {
        return Incidencia::crear($bd, $idUsuario, $motivo, $idContenedor, $descripcion, $nombreFoto);
    } catch (PDOException $e) {
        // sin la incidencia, la foto no la usa nadie
        if ($nombreFoto) {
            unlink(Incidencia::CARPETA_FOTOS . $nombreFoto);
        }
        error_log($e->getMessage());
        responderJson(['success' => false, 'message' => 'No se pudo enviar el reporte, intentá de nuevo.'], 500);
    }
}
