const formLogin = document.getElementById('form_login');
const errorMsg = document.getElementById('errorMsg');

formLogin.addEventListener('submit', async (evento) => {
  evento.preventDefault();
  errorMsg.textContent = '';

  const emailUsr = formLogin.usr_email.value.trim();

  if (emailUsr === '' || formLogin.usr_pass.value === '') {
    errorMsg.textContent = 'Completá todos los campos para continuar.';
    return;
  }

  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailUsr)) {
    errorMsg.textContent = 'Ingresá un correo electrónico válido.';
    return;
  }

  try {
    const respuesta = await fetch('../../controlador/inicio/api/signin.php', { method: 'POST', body: new FormData(formLogin) });
    const cuerpo = await respuesta.json();

    if (cuerpo.success) {
      window.location.href = cuerpo.data.cambioClave ? '../vecino/primer-ingreso.php' : '../vecino/incidencias/index.php';
    } else {
      errorMsg.textContent = cuerpo.message;
    }
  } catch (error) {
    errorMsg.textContent = 'No se pudo conectar con el servidor.';
  }
});
