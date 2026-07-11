// ===========================
//   NEOLOGIX — CAMIONES
//   camiones.js
// ===========================

const form = document.getElementById('form_camion');
const tbody = document.getElementById('tbody_camiones');
const totalBadge = document.getElementById('total_camiones');

// Array que simula los registros en memoria hasta conectar con la BD
let camiones = [];

// Actualiza el contador de registros
function actualizarTotal() {
  totalBadge.textContent = camiones.length + ' registros';
}

// Devuelve el HTML del badge de estado
function estadoBadge(estado) {
  const labels = {
    disponible:    'Disponible',
    en_ruta:       'En ruta',
    mantenimiento: 'En mantenimiento',
    inactivo:      'Inactivo'
  };
  return `<span class="estado-badge estado-${estado}">${labels[estado] || estado}</span>`;
}

// Renderiza la tabla completa
function renderTabla() {
  if (camiones.length === 0) {
    tbody.innerHTML = '<tr class="empty-row"><td colspan="8">No hay camiones registrados</td></tr>';
    actualizarTotal();
    return;
  }

  tbody.innerHTML = camiones.map((c, index) => `
    <tr>
      <td>${c.id}</td>
      <td>${c.matricula}</td>
      <td>${c.modelo}</td>
      <td>${c.conductor}</td>
      <td>${c.capacidad} kg</td>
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

// Da de baja un camión
function darBaja(index) {
  if (confirm('¿Dar de baja este camión?')) {
    camiones[index].alta = false;
    renderTabla();
  }
}

// Da de alta un camión
function darAlta(index) {
  camiones[index].alta = true;
  renderTabla();
}

// Eliminar un camión
function eliminar(index) {
  if (confirm('¿Eliminar este camión definitivamente?')) {
    camiones.splice(index, 1);
    renderTabla();
  }
}

// Envío del formulario
form.addEventListener('submit', function (e) {
  e.preventDefault();

  const nuevo = {
    id:        document.getElementById('cam_id').value.trim(),
    matricula: document.getElementById('cam_matricula').value.trim(),
    modelo:    document.getElementById('cam_modelo').value.trim(),
    conductor: document.getElementById('cam_conductor').value.trim(),
    capacidad: document.getElementById('cam_capacidad').value.trim(),
    estado:    document.getElementById('cam_estado').value,
    alta:      true
  };

  // Verificar ID duplicado
  const duplicado = camiones.find(c => c.id === nuevo.id);
  if (duplicado) {
    alert('Ya existe un camión con ese ID.');
    return;
  }

  camiones.push(nuevo);
  renderTabla();
  form.reset();

  // TODO: Reemplazar con llamada POST a la API cuando esté lista
  // fetch('../api/camiones.php', {
  //   method: 'POST',
  //   headers: { 'Content-Type': 'application/json' },
  //   body: JSON.stringify(nuevo)
  // });
});

// Inicializar tabla
renderTabla();
