const formLogin = document.getElementById('form_login');
const errorMsg = document.getElementById('errorMsg');

formLogin.addEventListener('submit', async (event) => {
  event.preventDefault();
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
    const res = await fetch('../../controlador/inicio/api/signin.php', { method: 'POST', body: new FormData(formLogin) });
    const respuesta = await res.json();

    if (respuesta.success) {
      window.location.href = '../vecino/perfil.php';
    } else {
      errorMsg.textContent = respuesta.message;
    }
  } catch (error) {
    errorMsg.textContent = 'No se pudo conectar con el servidor.';
  }
});
