// ===========================
//   NEOLOGIX — REGISTRO
//   registro.js
// ===========================

const form = document.getElementById('form_registro');
const usr_pass = document.getElementById('usr_pass');
const usr_pass_confirm = document.getElementById('usr_pass_confirm');

form.addEventListener('submit', function (event) {
  event.preventDefault();

  // Validación: contraseñas coinciden
  if (usr_pass.value !== usr_pass_confirm.value) {
    alert('Las contraseñas no coinciden.');
    usr_pass_confirm.focus();
    return;
  }

  // Validación: mínimo 6 caracteres
  if (usr_pass.value.length < 6) {
    alert('La contraseña debe tener al menos 6 caracteres.');
    usr_pass.focus();
    return;
  }

  // Si pasa la validación, envía el formulario por POST a la API
  form.submit();
});
