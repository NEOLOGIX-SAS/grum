(function () {
  'use strict';

  const API_REGISTRO = '../../controlador/inicio/api/registro.php';
  const URL_PANEL_VECINO = '../vecino/incidencias/index.php';
  // RF-USR-01: cada regla de la contraseña, con lo que se pide si no la cumple
  const REGLAS_CLAVE = [
    [/.{8}/u, 'al menos 8 caracteres'],
    [/\p{Ll}/u, 'una minúscula'],
    [/\p{Lu}/u, 'una mayúscula'],
    [/[0-9]/, 'un número'],
  ];

  const formRegistro = document.getElementById('form_registro');
  const campos = formRegistro.elements;
  const btnCrear = formRegistro.querySelector('button[type="submit"]');
  const errorMsg = document.getElementById('errorMsg');

  // el mensaje debajo del formulario: en rojo si algo falló, en verde oscuro si salió bien
  function mostrarMsg(texto, exito = false) {
    errorMsg.textContent = texto;
    errorMsg.classList.toggle('form-ok', exito);
  }

  // CU-01: el globo del navegador señala el campo con el problema
  function marcarCampo(campo, mensaje) {
    campo.setCustomValidity(mensaje);
    campo.reportValidity();
  }

  // devuelve el campo con el primer dato inválido y el motivo, o null si todo está bien
  function validarDatos() {
    if (!/^[\p{L} ]+$/u.test(campos.usr_nombre.value.trim())) {
      return [campos.usr_nombre, 'El nombre solo puede tener letras y espacios.'];
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(campos.usr_email.value.trim())) {
      return [campos.usr_email, 'Ingresá un email válido, con "@" y dominio.'];
    }
    const faltantes = REGLAS_CLAVE.filter(([regla]) => !regla.test(campos.usr_pass.value)).map(([, texto]) => texto);
    if (faltantes.length > 0) {
      return [campos.usr_pass, `La contraseña necesita ${new Intl.ListFormat('es').format(faltantes)}.`];
    }
    if (campos.usr_pass.value !== campos.usr_pass_confirm.value) {
      return [campos.usr_pass_confirm, 'Las contraseñas no coinciden.'];
    }
    return null;
  }

  formRegistro.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    mostrarMsg('');

    const datoInvalido = validarDatos();
    if (datoInvalido) {
      marcarCampo(...datoInvalido);
      return;
    }

    // mientras espera la respuesta, un segundo clic no manda la cuenta otra vez
    btnCrear.disabled = true;
    try {
      const respuesta = await fetch(API_REGISTRO, { method: 'POST', body: new FormData(formRegistro) });
      const cuerpo = await respuesta.json();

      // CU-01: confirma el registro y lleva al panel del vecino, con la sesión ya abierta
      if (cuerpo.success) {
        mostrarMsg('Tu cuenta se creó con éxito. Te estamos redirigiendo a tu panel...', true);
        setTimeout(() => { window.location.href = URL_PANEL_VECINO; }, 1500);
        return;
      }
      // CU-01: el email ya registrado se advierte en la misma página, sobre su campo
      if (respuesta.status === 409) {
        marcarCampo(campos.usr_email, cuerpo.message);
      } else {
        mostrarMsg(cuerpo.message);
      }
    } catch {
      mostrarMsg('No se pudo conectar con el servidor.');
    }
    btnCrear.disabled = false;
  });

  // al corregir cualquier dato se borran los avisos, así el navegador no frena el envío por un problema ya resuelto
  formRegistro.addEventListener('input', () => {
    for (const campo of campos) {
      campo.setCustomValidity('');
    }
  });
})();
