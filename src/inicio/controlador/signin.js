<<<<<<< Updated upstream
// ===========================
//   NEOLOGIX — SIGNIN
//   signin.js
// ===========================

// Comprueba si la URL contiene un mensaje de error desde la API
// Ejemplo: signin.php?msg=Email o contraseña incorrectos
const searchParams = new URLSearchParams(window.location.search);
if (searchParams.has("msg")) {
        alert(searchParams.get("msg"));
      }

      // Validación del formulario antes de enviarlo a la API
const form = document.getElementById("form_login");
const usr_email = document.getElementById("usr_email");
const usr_pass = document.getElementById("usr_pass");

form.addEventListener("submit", function (event) {
  event.preventDefault(); // Evita el envío hasta que la validación pase

  // Validación: campos vacíos
  if (usr_email.value === "" || usr_pass.value === "") {
    alert("Completá todos los campos para continuar.");
    return;
  }

  // Validación: formato de email
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRegex.test(usr_email.value)) {
    alert("Ingresá un correo electrónico válido.");
    return;
  }

  // Validación: mínimo 6 caracteres en contraseña
  if (usr_pass.value.length < 6) {
    alert("La contraseña debe tener al menos 6 caracteres.");
    return;
  }

  // Si la validación pasa, envía el formulario por POST a la API
  form.submit();
});
=======
// ===========================
//   NEOLOGIX — SIGNIN
//   signin.js
// ===========================

// Comprueba si la URL contiene un mensaje de error desde la API
// Ejemplo: signin.php?msg=Email o contraseña incorrectos
const searchParams = new URLSearchParams(window.location.search);
if (searchParams.has("msg")) {
  alert(searchParams.get("msg"));
}

// Validación del formulario antes de enviarlo a la API
const form = document.getElementById("form_login");
const usr_email = document.getElementById("usr_email");
const usr_pass = document.getElementById("usr_pass");

form.addEventListener("submit", function (event) {
  event.preventDefault(); // Evita el envío hasta que la validación pase

  // Validación: campos vacíos
  if (usr_email.value === "" || usr_pass.value === "") {
    alert("Completá todos los campos para continuar.");
    return;
  }

  // Validación: formato de email
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRegex.test(usr_email.value)) {
    alert("Ingresá un correo electrónico válido.");
    return;
  }

  // Validación: mínimo 6 caracteres en contraseña
  if (usr_pass.value.length < 6) {
    alert("La contraseña debe tener al menos 6 caracteres.");
    return;
  }

  // Si la validación pasa, envía el formulario por POST a la API
  form.submit();
});
>>>>>>> Stashed changes
