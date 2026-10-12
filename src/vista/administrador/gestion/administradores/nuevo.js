(function () {
  'use strict';

  const API_USUARIOS = `${URL_APIS}usuarios.php`;
  const MENSAJE_VACIO = 'No se encontraron usuarios activos sin rol de gestión.';
  // estado de la tabla: sus filas cargadas sirven para elegir al usuario
  let tabla;
  // usuario elegido en la tabla, el que recibe el rol
  let elegido = null;

  // una función por columna, en el orden de los títulos de nuevo.php
  const CELDAS = [
    (u) => u.id_usuario,
    (u) => escaparHtml(u.nombre),
    (u) => escaparHtml(u.email),
    generarBotonSeleccionar,
  ];

  // el botón del usuario elegido queda verde y dice "Seleccionado"; como se dibuja con la fila, se mantiene al buscar o cargar más
  function generarBotonSeleccionar(u) {
    const esElegido = elegido?.id_usuario === u.id_usuario;
    return `<div class="acciones-tabla"><button type="button" class="btn ${esElegido ? 'btn-accent' : 'btn-ghost'}" data-id="${u.id_usuario}" aria-pressed="${esElegido}">${esElegido ? 'Seleccionado' : 'Seleccionar'}</button></div>`;
  }

  // vuelve a dibujar las filas ya cargadas para que el botón del elegido cambie
  const mostrarElegido = () => llenarTabla('tablaCandidatos', tabla.filas, CELDAS, MENSAJE_VACIO);

  // al elegir un usuario se completa el formulario; si ya fue empleado, con la CI y el carné que tiene guardados
  async function seleccionar(u) {
    elegido = u;
    mostrarElegido();
    document.getElementById('nuevoAdminUsuario').textContent = `Seleccionó: ${u.nombre} (ID ${u.id_usuario}) - ${u.email}`;
    const inputCi = document.getElementById('nuevoAdminCi');
    const inputCarne = document.getElementById('nuevoAdminCarne');
    inputCi.value = '';
    inputCarne.value = '';
    document.getElementById('formNuevoAdmin').hidden = false;
    inputCi.focus();
    try {
      const datos = await llamarApi(`${API_USUARIOS}?accion=usuario&id=${u.id_usuario}`);
      // si mientras tanto se eligió a otro, estos datos ya no corresponden
      if (elegido !== u) return;
      inputCi.value = datos.ci ?? '';
      inputCarne.value = datos.vencimientoIso ?? '';
    } catch (error) {
      alert('No se pudieron traer los datos del usuario: ' + error.message);
    }
  }

  function cancelar() {
    elegido = null;
    document.getElementById('formNuevoAdmin').hidden = true;
    mostrarElegido();
  }

  // al asignar el rol se vuelve a la tabla de administradores, donde ya aparece el nuevo
  async function asignar(evento) {
    evento.preventDefault();
    try {
      await enviarJson(`${API_USUARIOS}?accion=asignar-administrador`, 'POST', {
        idUsuario: elegido.id_usuario,
        ci: document.getElementById('nuevoAdminCi').value.replace(/\D/g, ''),
        vencimientoCarne: document.getElementById('nuevoAdminCarne').value,
      });
      window.location.href = '../administradores.php';
    } catch (error) {
      alert('No se pudo asignar el rol: ' + error.message);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    tabla = iniciarBusqueda('tablaCandidatos', `${API_USUARIOS}?accion=listar&rol=vecino&estado=Activo`, CELDAS, MENSAJE_VACIO);

    document.getElementById('tablaCandidatos').addEventListener('click', (evento) => {
      const btn = evento.target.closest('[data-id]');
      if (!btn) return;
      seleccionar(tabla.filas.find((u) => String(u.id_usuario) === btn.dataset.id));
    });
    document.getElementById('btnCancelarAdmin').addEventListener('click', cancelar);
    document.getElementById('formNuevoAdmin').addEventListener('submit', asignar);
  });
})();
