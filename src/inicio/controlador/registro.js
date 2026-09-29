<<<<<<< HEAD
const paramsURL = new URLSearchParams(window.location.search);

if (paramsURL.has("msg")) {
  alert(paramsURL.get("msg"));
}
=======
const formRegistro = document.getElementById('form_registro');
const errorMsg = document.getElementById('errorMsg');

const mostrarMsg = (texto, exito = false) => {
  errorMsg.textContent = texto;
  errorMsg.classList.toggle('form-ok', exito);
};

// devuelve el mensaje del primer dato inválido, o un texto vacío si todo está bien
const validarDatos = (nombreUsr, emailUsr, claveUsr, confirmarUsr) => {
  if (nombreUsr === '' || emailUsr === '' || claveUsr === '') {
    return 'Completá todos los campos para continuar.';
  }
  if (!/^[\p{L} ]+$/u.test(nombreUsr)) {
    return 'El nombre solo puede tener letras y espacios.';
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailUsr)) {
    return 'Ingresá un correo electrónico válido.';
  }
  if (claveUsr.length < 12 || !/\p{Ll}/u.test(claveUsr) || !/\p{Lu}/u.test(claveUsr)
    || !/[0-9]/.test(claveUsr) || !/[^\p{L}\p{N}]/u.test(claveUsr)) {
    return 'La contraseña debe tener al menos 12 caracteres, con una minúscula, una mayúscula, un número y un carácter especial.';
  }
  if (claveUsr !== confirmarUsr) {
    return 'Las contraseñas no coinciden.';
  }
  return '';
};

formRegistro.addEventListener('submit', async (event) => {
  event.preventDefault();
  mostrarMsg('');

  const errorValidacion = validarDatos(
    formRegistro.usr_nombre.value.trim(),
    formRegistro.usr_email.value.trim(),
    formRegistro.usr_pass.value,
    formRegistro.usr_pass_confirm.value
  );
  if (errorValidacion !== '') {
    mostrarMsg(errorValidacion);
    return;
  }

  try {
    const res = await fetch('../controlador/registro.php', { method: 'POST', body: new FormData(formRegistro) });
    const respuesta = await res.json();
    mostrarMsg(respuesta.message, respuesta.success);

    if (respuesta.success) {
      setTimeout(() => { window.location.href = 'signin.php'; }, 1500);
    }
  } catch (error) {
    mostrarMsg('No se pudo conectar con el servidor.');
  }
});
>>>>>>> bde6995860307fd406902170800f04228fbcfc9b
