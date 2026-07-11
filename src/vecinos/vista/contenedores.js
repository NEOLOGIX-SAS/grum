// ===========================
//   NEOLOGIX — CONTENEDORES
//   contenedores.js
// ===========================

const form = document.getElementById('form_contenedor');
const tbody = document.getElementById('tbody_contenedores');
const totalBadge = document.getElementById('total_contenedores');

// Array que simula los registros en memoria hasta conectar con la BD
let contenedores = [];

// Actualiza el contador de registros
function actualizarTotal() {
  totalBadge.textContent = contenedores.length + ' registros';
}

// Devuelve el HTML del badge de estado
function estadoBadge(estado) {
  return `<span class="estado-badge estado-${estado}">${estado.charAt(0).toUpperCase() + estado.slice(1)}</span>`;
}

// Renderiza la tabla completa
function renderTabla() {
  if (contenedores.length === 0) {
    tbody.innerHTML = '<tr class="empty-row"><td colspan="6">No hay contenedores registrados</td></tr>';
    actualizarTotal();
    return;
  }

  tbody.innerHTML = contenedores.map((c, index) => `
    <tr>
      <td>${c.id}</td>
      <td>${c.ubicacion}</td>
      <td>${c.capacidad} L</td>
      <td>${estadoBadge(c.estado)}</td>
      <td>${c.alta ? '<span class="estado-badge estado-activo">Alta</span>' : '<span class="estado-badge estado-inactivo">Baja</span>'}</td>
      <td class="td-acciones">
        ${c.alta
          ? `<button class="btn btn-baja" onclick="darBaja(${index})"><i class="ti ti-ban"></i> Baja</button>`
          : `<button class="btn btn-alta" onclick="darAlta(${index})"><i class="ti ti-check"></i> Alta</button>`
        }
        <button class="btn btn-baja" onclick="eliminar(${index})"><i class="ti ti-trash"></i></button>
      </td>
    </tr>
  `).join('');

  actualizarTotal();
}

// Da de baja un contenedor
function darBaja(index) {
  if (confirm('¿Dar de baja este contenedor?')) {
    contenedores[index].alta = false;
    renderTabla();
  }
}

// Da de alta un contenedor
function darAlta(index) {
  contenedores[index].alta = true;
  renderTabla();
}

// Elimina un contenedor
function eliminar(index) {
  if (confirm('¿Eliminar este contenedor definitivamente?')) {
    contenedores.splice(index, 1);
    renderTabla();
  }
}

// Envío del formulario
form.addEventListener('submit', function (e) {
  e.preventDefault();

  const nuevo = {
    id:         document.getElementById('cont_id').value.trim(),
    ubicacion:  document.getElementById('cont_ubicacion').value.trim(),
    capacidad:  document.getElementById('cont_capacidad').value.trim(),
    estado:     document.getElementById('cont_estado').value,
    alta:       true
  };

  // Verificar ID duplicado
  const duplicado = contenedores.find(c => c.id === nuevo.id);
  if (duplicado) {
    alert('Ya existe un contenedor con ese ID.');
    return;
  }

  contenedores.push(nuevo);
  renderTabla();
  form.reset();

  // TODO: Reemplazar con llamada POST a la API cuando esté lista
  // fetch('../api/contenedores.php', {
  //   method: 'POST',
  //   headers: { 'Content-Type': 'application/json' },
  //   body: JSON.stringify(nuevo)
  // });
});

// Inicializar tabla
renderTabla();
