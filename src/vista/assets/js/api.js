'use strict';

// la ruta se resuelve desde este archivo, así sirve igual para cualquier página que lo cargue, esté en la carpeta que esté
const URL_LOGIN = new URL('../../inicio/signin.php', document.currentScript.src).href;

// pide a una API del sistema y devuelve su data; si la sesión venció lleva al login, y si la API rechaza el pedido lanza su mensaje
async function llamarApi(url, opciones) {
  const respuesta = await fetch(url, opciones);
  const cuerpo = await respuesta.json().catch(() => ({}));
  if (respuesta.status === 401) {
    window.location.href = URL_LOGIN;
  }
  if (!respuesta.ok || cuerpo.success === false) {
    throw new Error(cuerpo.message || 'Error de red');
  }
  return cuerpo.data;
}

const enviarJson = (url, metodo, datos) =>
  llamarApi(url, {
    method: metodo,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(datos),
  });
