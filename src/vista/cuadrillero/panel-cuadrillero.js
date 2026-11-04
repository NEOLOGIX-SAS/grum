'use strict';

const API_INCIDENCIAS_CUADRILLERO = new URL('../../controlador/cuadrillero/api/incidencias.php', document.currentScript.src).href;

// RF-INC-02: el cuadrillero pasa a "Resuelta" la incidencia de su ruta en curso, después de confirmarlo; devuelve si quedó resuelta
async function resolverIncidencia(idIncidencia) {
  const confirmado = await confirmar(
    { titulo: 'Marcar como resuelta', boton: 'Marcar como resuelta', cancelar: 'Volver' },
    `La incidencia #${idIncidencia} pasa a "Resuelta" con la fecha y hora de ahora. Después no se puede volver atrás.`
  );
  if (!confirmado) return false;
  try {
    await enviarJson(`${API_INCIDENCIAS_CUADRILLERO}?accion=resolver`, 'POST', { idIncidencia });
  } catch (error) {
    alert(`No se pudo marcar como resuelta: ${error.message}`);
    return false;
  }
  mostrarAvisoExito(`Incidencia #${idIncidencia} resuelta.`);
  return true;
}
