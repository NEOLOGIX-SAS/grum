# Requerimientos funcionales

- [Módulo de Usuarios y Acceso](#_75rqlpzck9l7)
- [Módulo de Administradores](#_4ji8edqwp4ga)
- [Módulo de Cuadrilleros](#_7k033pdhvo96)
- [Módulo de Operarios](#_yz9putv8m2yv)
- [Módulo de Mapas](#_rb094jfekeg3)
- [Módulo de Contenedores](#_n2s0pk7j7356)
- [Módulo de Camiones](#_34gqdaxcptkn)
- [Módulo de Instalaciones](#_wp717czbbnqn)
- [Módulo de Incidencias](#_6vomv1ai22u0)
- [Módulo de Rutas](#_b69cwqv1o6k0)
- [Módulo de Reportes y Análisis](#_a41m34y1w64n)

## <a id="_75rqlpzck9l7"></a>Módulo de Usuarios y Acceso

### RF-USR-01. Registro de Usuarios

- El sistema debe permitir el registro autónomo de nuevos usuarios.
- Cuando un usuario se registra en el sistema, se le asignará el rol Vecino por defecto.
- Datos necesarios: Nombre, email y contraseña.
- Datos generados por el sistema: ID y estado del usuario (Activo, Suspendido, Eliminado), fecha de creación y fecha de baja.
- El sistema debe validar que el nombre contenga únicamente letras y espacios.
- El email debe tener formato válido con “@” y dominio.
- El sistema debe verificar que el email sea único en el sistema.
    - En caso de que exista en el sistema, el mismo no lo registra y deberá advertir al usuario en la misma página de registro para cambiar sus datos.
- La contraseña del usuario debe tener como mínimo 8 caracteres, e incluir al menos una letra minúscula, una letra mayúscula y un número.

### RF-USR-02. Alta de Empleados

- El sistema debe permitir que el administrador registre un nuevo empleado, ya sea creando un usuario nuevo con el rol del empleado o asignando el mismo rol a un usuario ya existente en el sistema.
- El administrador debe poder filtrar la información de los usuarios por su ID, nombre y email.
- Si la persona no tiene una cuenta existente:
    - El sistema debe permitir al administrador crear un nuevo usuario con los datos del empleado.
    - El sistema deberá aplicar los mismos requisitos y misma complejidad del registro de usuarios para crear el del empleado.
    - Datos necesarios: Nombre, email, CI (cédula de identidad), vencimiento del carné de salud.
    - El administrador debe seleccionar el rol del empleado: Operario o Cuadrillero.
    - El sistema debe brindar una contraseña generada automáticamente al momento del registro.
    - La contraseña generada debe ser mostrada al administrador.
- Si la persona ya tiene una cuenta existente:
    - El sistema debe permitir al administrador asignar el rol de empleado (Operario o Cuadrillero) a la cuenta existente.
    - El sistema debe solicitar al administrador los datos faltantes necesarios para el rol de empleado: CI y vencimiento del carné de salud.
    - El administrador debe poder editar los datos del usuario existente al momento de asignarle el rol de empleado.
- El sistema debe validar que la CI tenga el formato correcto (8 dígitos, incluyendo el dígito verificador).
- El sistema debe validar que la CI sea única.
- Si el carné de salud vence en un plazo de 30 días, el sistema deberá advertir al empleado en cuestión.

### RF-USR-03. Inicio de Sesión de Usuarios

- El usuario podrá acceder a su usuario en el sistema con su email y contraseña.
- El sistema contará con un timeout de una hora para la inactividad entre la sesión.
- En caso de que el usuario haya sido creado por el administrador, debe cambiar su contraseña en el primer inicio de sesión.
- La nueva contraseña debe cumplir las mismas reglas de complejidad definidas para el registro.
- Sea cual sea el rol de gestión que tenga asignado el usuario, el sistema debe mostrar la interfaz de Vecino como pantalla principal tras el inicio de sesión

### RF-USR-04. Gestión de Perfiles

- El sistema debe mostrar los datos personales del usuario (nombre, email) en el perfil Vecino.
- Si el usuario tiene asignado un rol de empleado, el sistema debe mostrar sus datos de empleado (CI, vencimiento del carné de salud) dentro del mismo perfil.
- El usuario con solo rol vecino (sin rol de empleado asignado) debe poder actualizar de forma libre su nombre y email.
- El usuario con rol de empleado puede modificar libremente su email, pero no su nombre, CI ni el vencimiento del carné de salud; estos datos solo pueden ser modificados por un administrador.
- Las modificaciones que haga el usuario deben cumplir las mismas validaciones de formato y de unicidad definidas en el registro de usuarios.
- El sistema debe permitir el cambio de contraseña.
- El sistema debe preguntar la contraseña actual del usuario antes de cambiar la contraseña.
- La nueva contraseña debe cumplir las mismas reglas de complejidad definidas para el registro.
- Si el carné de salud del empleado está vencido, el mismo no podrá acceder a su perfil en el sistema; queda en estado de “Suspendido” hasta que un administrador lo actualice.

### RF-USR-05. Gestión de Roles

- El sistema debe permitir que el administrador modifique la asignación de roles de gestión (Cuadrillero y Operario) de los usuarios registrados en el sistema.
- Un usuario podrá tener dos roles como máximo: vecino como rol base y algún rol de gestión.
- El administrador no puede modificar el rol Vecino; este es el rol base de cualquier usuario registrado en el sistema.
- Al revocar un rol de gestión a un usuario empleado, el mismo debe poder iniciar sesión en el sistema solo con el rol Vecino.
- El sistema no debe permitir revocar el rol de gestión de un usuario empleado con una incidencia o ruta de recolección activa asignada.

### RF-USR-06. Control de Acceso por Rol

- El sistema debe mostrar, dentro del perfil Vecino, una opción de acceso al perfil de gestión asignado (si corresponde); al seleccionarla, debe redirigir al usuario al dashboard correspondiente a ese rol.

### RF-USR-07. Baja de Usuarios

- El sistema debe permitir que el administrador suspenda o dé de baja a un usuario.
- El sistema debe permitir que un usuario solicite la baja de su propia cuenta.
- Antes de confirmar la baja solicitada por el usuario, el sistema debe solicitar la contraseña del mismo como prevención.
- El sistema no debe permitir dar de baja a un usuario con rol de empleado si este tiene asignada una incidencia o ruta de recolección activa.
- Al dar de baja a un usuario, su estado pasa a "Eliminado" y sus datos permanecen en el sistema, sin posibilidad de reactivación.
- Un usuario con estado "Suspendido" o "Eliminado" no debe poder iniciar sesión.
- El administrador debe poder reactivar a un usuario "Suspendido".

## <a id="_4ji8edqwp4ga"></a>Módulo de Administradores

### RF-ADM-01. Administrador Raíz

- El sistema debe contar con un único usuario administrador raíz ya creado en el sistema.
- El administrador raíz debe identificarse mediante un atributo propio del sistema, no mediante su ID.
- El administrador raíz no puede ser suspendido, dado de baja, ni tener su rol revocado por ningún usuario, incluido él mismo.

### RF-ADM-02. Alta de Administradores

- El sistema debe permitir el alta de administradores.
- El administrador raíz debe ser el único quien pueda dar de alta el rol administrador a un usuario.
- Datos necesarios: ID o nombre del usuario.
- Datos generados por el sistema: fecha y hora de alta de administrador, fecha y hora de baja de administrador.

### RF-ADM-03. Consulta y Baja de Administradores

- El sistema debe permitir al administrador consultar los usuarios que tengan el rol de administrador.
- El administrador raíz debe poder revocar el rol administrador de cualquier usuario quien lo tenga asignado.
- El sistema no debe permitir revocar el rol del Administrador Raíz.
- El usuario con el rol revocado podrá usar el sistema normalmente con el perfil Vecino.

## <a id="_7k033pdhvo96"></a>Módulo de Cuadrilleros

### RF-CUA-01. Alta de Cuadrilleros

- El sistema debe permitir el alta de cuadrilleros.
- El único quien puede dar de alta el rol de cuadrillero es el administrador.
- Datos necesarios: ID o nombre del usuario.
- Datos generados por el sistema: está trabajando, fecha y hora de alta de cuadrillero, fecha y hora de baja de cuadrillero.

### RF-CUA-02. Consulta y Baja de Cuadrilleros

- El sistema debe permitir al administrador consultar los usuarios que tengan el rol de cuadrillero.
- El sistema debe permitir al administrador consultar los usuarios con rol cuadrillero, filtrando por ID de usuario, nombre, CI de empleado o si está trabajando o no.
- La revocación del rol de Cuadrillero se rige por las reglas generales de RF-USR-05.

## <a id="_yz9putv8m2yv"></a>Módulo de Operarios

### RF-OPE-01. Alta de Operarios

- El sistema debe permitir el alta de operarios.
- El único que puede dar de alta el rol de operario es el administrador.
- Datos necesarios: ID o nombre del usuario, ID de la instalación a la que pertenece.
- Datos generados por el sistema: fecha y hora de alta de operario, fecha y hora de baja de operario.

### RF-OPE-02. Consulta, Modificación y Baja de Operarios

- El sistema debe permitir al administrador consultar los usuarios que tengan el rol de operario.
- El sistema debe permitir al administrador consultar los usuarios con rol operario, filtrando por ID de usuario, nombre o CI de empleado, y la instalación a la que pertenece.
- El administrador puede modificar la instalación a la que pertenece el operario.
- La revocación del rol de Operario se rige por las reglas generales de RF-USR-05.

## <a id="_rb094jfekeg3"></a>Módulo de Mapas

### RF-MAP-01. Visualización de Contenedores

- El sistema debe mostrar en un mapa la ubicación de los contenedores al administrador.
- El sistema debe identificar cada contenedor con su ID.
- El sistema debe identificar cada contenedor por color según su tipo de residuo.
- El sistema debe mostrar información detallada al hacer clic sobre un contenedor.
- El sistema debe mostrar un mapa interactivo para que el usuario vecino pueda seleccionar un contenedor al reportar una incidencia.

### RF-MAP-02. Visualización de Incidencias

- El sistema debe mostrar marcadores de todas las incidencias abiertas en el mapa al administrador.
- El sistema debe asignar un color según el tipo de incidencia.
- El sistema debe mostrar detalles de la incidencia al pulsar sobre una.

### RF-MAP-03. Visualización de Instalaciones

- El sistema debe mostrar la instalaciones registradas en el sistema para el administrador.
- El sistema debe asignar un color a cada instalación por su tipo de residuo.
- El sistema debe mostrar información detallada al hacer clic sobre una instalación

### RF-MAP-04. Visualización de Rutas

- El sistema debe visualizar la ruta con sus contenedores en orden de visita para el cuadrillero.
- El sistema debe mostrar la distancia total.
- El sistema debe mostrar la ubicación de la instalación de destino.

## <a id="_n2s0pk7j7356"></a>Módulo de Contenedores

### RF-CON-01. Alta de Contenedores

- El sistema debe permitir el alta de contenedores.
- Los contenedores deben ser creados solo por el administrador.
- Datos necesarios: tipo de residuo, ubicación (latitud y longitud), estado operativo, capacidad total del contenedor, si es un contenedor de repuesto.
- Datos generados por el sistema: ID, fecha de alta, fecha de baja, fecha de última recogida.
- Los tipos de residuos son: Orgánico, Reciclable, Mezclado.
- Los estados operativos son: Funcional, Mantenimiento, Deshabilitado, Eliminado.
- El sistema debe permitir la búsqueda de contenedores por ID, tipo de residuo y estado operativo.
- La fecha de recogida debe ser actualizada por el Cuadrillero.
- El sistema identificará al contenedor con un ID incremental.
- Todos los campos numéricos de este requerimiento deben ser valores positivos.

### RF-CON-02. Modificación y Consulta de Contenedores

- El sistema debe permitir la modificación y consulta de contenedores.
- El administrador puede modificar el tipo de residuo, su ubicación geográfica, su estado operativo e indicar si se trata de un contenedor de repuesto o no.
- El sistema debe exigir la actualización de la ubicación al momento de desmarcar el indicador de repuesto.
- El administrador debe visualizar toda la información registrada del contenedor.
- El sistema debe permitir distinguir entre contenedores de repuesto y contenedores desplegados al administrador.
- El cuadrillero debe poder modificar la fecha de recogida del contenedor.
- El cuadrillero debe visualizar el ID del contenedor y su ubicación geográfica.

### RF-CON-03. Asignación a Rutas

- El sistema debe permitir filtrar y mostrar los contenedores que no estén asignados a ninguna ruta de recolección.
- El sistema debe permitir consultar, desde un contenedor, a qué ruta de recolección está asociado (si corresponde).
- La asignación de contenedores a una ruta se gestiona desde la creación (RF-RUT-01) y modificación (RF-RUT-02) de la ruta, respetando el mínimo y máximo de contenedores por ruta definidos.
- Un contenedor puede estar asignado a diferentes rutas de recolección.

### RF-CON-04. Advertencia de Contenedores

- El sistema debe generar advertencias de los contenedores en funcionamiento que no fueron recogidos en un plazo de 72 horas.
- El sistema debe informar al administrador sobre dichos contenedores.
- La verificación de las advertencias se realiza en el momento de la consulta.
- El sistema usará el dato de la última fecha de recogida y la fecha actual para calcular el plazo.

### RF-CON-05. Baja de Contenedores

- El sistema debe permitir la baja de contenedores.
- El administrador es el único quien puede realizar la baja.
- El sistema no debe permitir la baja de un contenedor si tiene incidencias abiertas o si está asociado a una ruta de recolección; el administrador debe resolver la incidencia o desasociar el contenedor de la ruta antes.
- El sistema debe cambiar el estado operativo del contenedor a “Eliminado” al dar la baja.
- Con el contenedor eliminado, no debe visualizarse en el sistema.

## <a id="_34gqdaxcptkn"></a>Módulo de Camiones

### RF-CAM-01. Alta de Camiones

- El sistema debe permitir el alta de camiones de basura.
- Datos necesarios: Matrícula, capacidad de carga, capacidad de tripulación, tipo de carga.
- Datos opcionales: capacidad de combustible, marca, modelo, año.
- Datos generados por el sistema: estado del vehículo, fecha y hora de alta, ID de la ruta que se usó por última vez.
- Los estados del vehículo son: Disponible, En circulación, No disponible, Mantenimiento, Dado de baja.
- La matrícula se validará teniendo en cuenta los tres carácteres y los 4 números y su orden, respetando el estandarizado nacional de matrículas del 2001.
- Los tipos de carga disponibles son: Lateral, Trasera, Frontal.
- Si la matrícula ingresada corresponde a un camión con el estado "Dado de baja", el sistema debe reactivar el camión en lugar de registrar uno nuevo.
- Todos los campos numéricos de este requerimiento deben ser valores positivos.

### RF-CAM-02. Modificación y Consulta de Camiones

- El sistema debe permitir la modificación y consulta de camiones.
- El administrador debe ser el único quien puede modificar los camiones.
- El administrador debe poder modificar los datos opcionales (marca, modelo, año), y el estado del vehículo.
- El sistema debe permitir que el perfil de administrador y del operario puedan consultar datos de los camiones.
- El administrador debe poder visualizar todos los datos de los camiones.
- El sistema debe permitir filtrar los camiones por sus datos necesarios, datos opcionales y sus estados.
- El operario tiene que poder consultar la información de los camiones por su matrícula.

### RF-CAM-03. Baja de Camiones

- El sistema debe permitir la baja de camiones.
- El administrador es el único quien puede hacer la baja de camiones.
- El sistema no debe permitir que el administrador realice la baja de un camión cuando el mismo esté en estado “En circulación”.
- Cuando el administrador da la baja de un camión, este debe establecer su estado en “Dado de baja”.

## <a id="_wp717czbbnqn"></a>Módulo de Instalaciones

### RF-INS-01. Alta de Instalaciones

- El sistema debe permitir el alta de los vertederos y centros de acopio.
- Los administradores deben ser los únicos quienes pueden registrar instalaciones.
- Datos necesarios: tipo de instalación, nombre, ubicación (latitud y longitud), volumen de capacidad total, capacidad ocupada, tolerancia de capacidad aceptada, tipos de residuos.
- Datos opcionales: razón social, RUT.
- Datos generados por el sistema: ID, estado operativo, fecha y hora de ingreso al sistema, fecha y hora de baja.
- Los tipos de instalación posibles son: Vertedero y Centro de acopio.
- Los tipos de residuos aceptados deben ser los mismos que los tipos de residuos para los contenedores.
- Los estados operativos son: Activa, Cerrado por capacidad, Fuera de servicio.
- El RUT debe validarse según la nomenclatura de las direcciones RUT establecidas por la DGI.
- Todos los campos numéricos de este requerimiento deben ser valores positivos.

### RF-INS-02. Modificación y Consulta de Instalaciones

- El sistema debe permitir la modificación y consulta de las instalaciones.
- El administrador y el operario son los únicos que pueden modificar datos de las instalaciones registradas.
- El administrador puede modificar el nombre, volumen de capacidad total, capacidad ocupada, tolerancia de capacidad aceptada, los datos opcionales (excepto la razón social y el RUT si están declarados), el estado operativo y su inventario de maquinaria (ver RF-INS-05).
- El operario puede modificar la capacidad ocupada de su instalación asignada.
- Los perfiles que pueden consultar las instalaciones son el administrador, el cuadrillero y el operario.
- El administrador y el operario pueden consultar toda la información de la instalación.
- El sistema debe permitir al administrador filtrar los datos de la instalación por su ID, estado operativo, tipo de instalación, nombre, capacidad total y ocupada, tipo de residuo y la cantidad total de maquinaria que tiene la instalación.
- El cuadrillero puede consultar la ubicación, el tipo de residuo, la capacidad total y ocupada y la tolerancia de capacidad aceptada.

### RF-INS-03. Control de Capacidad

- El sistema debe permitir registrar la entrada de residuos a la instalación.
- El sistema debe registrar la capacidad utilizada respecto a la capacidad de residuos recogidos por el camión.
- El sistema debe generar advertencias cuando la capacidad ocupada de la instalación alcance el 80%.
- El sistema debe establecer el estado operativo a “Cerrado por capacidad” de la instalación como punto de destino para las rutas cuando la capacidad ocupada alcance el 100%.
- Si hay otras rutas programadas con el mismo destino, dichas rutas no deben iniciarse.
    - El sistema debe advertir al administrador sobre las rutas programadas donde la instalación de destino está “Cerrado por capacidad”.
    - En este caso, el administrador debería modificar la ruta y seleccionar otra instalación de destino que esté “Activa”.
    - El sistema debe advertir al cuadrillero que la ruta que tiene asignada no puede iniciarse.

### RF-INS-04. Recepción de Camiones

- Cuando el camión llegue a la instalación de destino indicada en la ruta (ver módulo de ruta), el sistema debe permitir al operario identificar la ruta del camión recibido (puede filtrarse por la matrícula del camión).
- El operario es el único quien puede finalizar la ruta de recolección.
- El sistema debe registrar la hora de finalización de la ruta.
- El sistema debe registrar el ID del operario quien finalizó la ruta.
- El operario debe registrar la nueva capacidad actualizada de su instalación.

### RF-INS-05. Gestión de Maquinaria

- El sistema debe manejar un catálogo fijo de tipos de maquinaria: compactador, pala, excavadora, prensa enfardadora, cinta transportadora, tolvas, clasificadores, autoelevador, grúa, equipos de lavado, balanza para camiones, equipos de monitoreo de gases, equipo de mantenimiento.
- Toda instalación debe contar, desde su alta, con una cantidad de 0 para cada tipo de maquinaria del catálogo.
- Todos los campos numéricos de este requerimiento deben ser valores positivos.

### RF-INS-06. Modificación y Consulta de Maquinaria

- El sistema debe permitir la modificación y consulta de la maquinaria registrada.
- Los administradores y los operarios son los únicos quienes pueden modificar la cantidad de unidades de cada maquinaria de la instalación.
- Los perfiles que pueden consultar la maquinaria de una instalación son los administradores y los operarios.
- El administrador puede consultar todos los datos relacionados a las maquinarias.
- El operario puede consultar qué máquinas hay en su instalación y que cantidad.

## <a id="_6vomv1ai22u0"></a>Módulo de Incidencias

### RF-INC-01. Registro de Incidencias

- El sistema debe permitir crear una incidencia asociada a un contenedor.
- El Vecino es el único quien puede reportar las incidencias.
- Datos necesarios: motivo, descripción e ID del contenedor denunciado.
- Datos opcionales: foto de la incidencia.
- Datos generados por el sistema: ID, fecha y hora de creación, estado de la incidencia, ID del usuario quien lo reporta, fecha y hora de resolución.
- Los motivos de la incidencia son: Rotura, Desborde, Basura fuera de lugar, Vandalizado, Otro.
- El sistema permitirá al usuario ubicar la incidencia por nombre de calle y esquina, en un mapa interactivo o indicando el ID del contenedor a denunciar.
- Los posibles estados de la incidencia son: Abierta, En curso, Resuelta, Cancelada.
- El sistema identificará las incidencias por un número incremental.
- La incidencia tendrá el estado “Abierta” al crearse.

### RF-INC-02. Modificación y Consulta de Incidencias

- El sistema debe permitir la modificación y consulta de la incidencia.
- El sistema debe permitir al administrador cambiar el estado de una incidencia de “Abierta” o “En curso” a “Cancelada”.
- Al cancelar una incidencia que tiene una ruta de resolución:
    - Si la ruta no está iniciada, el sistema la cancela.
    - Si la ruta está en curso, el sistema la finaliza: los cuadrilleros pasan a no estar trabajando, el camión pasa a “No disponible” y se registra la fecha y hora de finalización.
- El sistema debe permitir al cuadrillero modificar el estado de la incidencia asignada a él únicamente a "Resuelta".
- Cuando el cuadrillero cambie el estado de la incidencia, el sistema debe guardar la fecha y hora de resolución.
- Los perfiles que pueden consultar la incidencia son el perfil de Vecino, el cuadrillero y el administrador.
- El sistema debe mostrar el estado actual de cualquier incidencia al administrador.
- El sistema debe mostrar al cuadrillero el estado actual de la incidencia que tenga asignada.
    - El cuadrillero no puede ver otras incidencias que no tenga asignado.
- El perfil Vecino puede consultar información sobre las incidencias que el mismo usuario vecino reportó.
- El perfil Vecino no debe consultar la información contenida sobre otras incidencias que no fueron reportadas por él, pero sí puede consultar la cantidad de incidencias registradas totales en el sistema.
- El sistema debe permitir ordenar las incidencias por ID, motivo, estado, fecha y hora de creación y de resolución.

### RF-INC-03. Asignación de Incidencias a Cuadrilleros

- El sistema debe permitir que el administrador, desde la vista de una incidencia, inicie la planificación de su resolución.
- Esta acción crea una ruta de tipo "resolución de incidencia" (ver RF-RUT-01 y RF-RUT-03), la cual queda asociada a la incidencia.

### RF-INC-04. Seguimiento de Incidencias

- El sistema debe mostrar el estado actual de la incidencia para el cuadrillero y el administrador.
- El sistema debe mostrar los datos y el historial de incidencias por contenedor para el administrador.
- El sistema debe mostrar la cantidad de incidencias reportadas y la cantidad de incidencias resueltas en los últimos 7 días en el perfil Vecino.
- El sistema debe calcular el tiempo transcurrido desde la apertura de la incidencia.

## <a id="_b69cwqv1o6k0"></a>Módulo de Rutas

### RF-RUT-01. Creación de Rutas

- El sistema debe permitir que el administrador cree las rutas de recolección de residuos.
- Datos necesarios: cuadrilleros, un camión, si es una ruta de recolección de contenedores o una ruta de solución de una incidencia, el tipo de residuo que se recoge en la ruta, los contenedores o una incidencia, un vertedero o centro de acopio de destino, una hora de inicio y, si la ruta no tiene frecuencia, una fecha de inicio.
- Datos opcionales: frecuencia de recolección (solo en las rutas de recolección).
- Datos generados por el sistema: ID, fecha y hora de creación, si la ruta fue iniciada, última fecha y hora de finalización, ID del operario quien finalizó la ruta (vacío si la finalizó el sistema al cancelarse su incidencia), fecha y hora de cancelación.
- El sistema debe asignar entre 2 cuadrilleros como mínimo y 4 cuadrilleros como máximo por ruta.
- El sistema debe permitir asignar y revocar 60 contenedores como mínimo y 120 contenedores como máximo por ruta.
- El sistema debe permitir que una ruta se cree con uno de dos propósitos: recolección de contenedores, o resolución de una incidencia específica.
    - Si la ruta es de recolección, debe asociarse a un conjunto de contenedores (entre su mínimo y máximo permitido).
    - Si la ruta es de resolución de incidencia, debe asociarse a una única incidencia.
- Los tipos de residuos son los mismos que los tipos de residuos de los contenedores (Orgánico, Reciclable, Mezclado).
    - Si la ruta se trata de una ruta de recolección de contenedores, se debe especificar el tipo de residuo de la ruta y filtrar los contenedores por ese tipo de residuo.
    - En cambio, si es una ruta de solución de una incidencia, el tipo de residuo será el tipo de residuo del contenedor denunciado.
- El sistema debe permitir definir una frecuencia de recolección, definida por elección de días de la semana.
- Con frecuencia, la ruta de recolección sale el próximo día elegido a su hora de inicio, y el sistema registra esa fecha como fecha de inicio.
- La ruta de resolución de incidencia no debe tener frecuencia.
- El sistema identificará las rutas por un número incremental.
- Un cuadrillero o un camión no puede asignarse a dos rutas programadas o en curso cuyos horarios se superpongan. La ruta de recolección los ocupa el día entero, cada día que sale. La de resolución ocupa 2 horas a la cuadrilla y 3 horas al camión desde su inicio.

### RF-RUT-02. Modificación y Consulta de Rutas

- El sistema debe permitir la modificación y consultas de rutas de recolección.
- El administrador puede modificar una ruta que no esté cancelada, bajo dos condiciones:
    - La ruta no fue iniciada (El sistema no debe modificar las rutas que estén iniciadas).
    - La ruta tiene programada una frecuencia de recolección (El sistema no debe modificar las rutas que ya fueron finalizadas, a excepción de las rutas con frecuencia).
- Si la ruta es de resolución de incidencias, el administrador puede cambiar la incidencia a resolver mientras que no haya empezado su fecha y hora de inicio.
- Si es una ruta de recolección de contenedores, el administrador puede cambiar el orden o la cantidad de contenedores asignados a la ruta.
- Al modificar una ruta, el sistema vuelve a controlar que la cuadrilla y el camión no tengan otra ruta en el nuevo horario.
- El sistema debe permitir al operario modificar la última fecha y hora de finalización de la ruta y si la ruta está iniciada.
- Los perfiles que pueden consultar las rutas de recolección son el administrador, el cuadrillero y el operario.
- El administrador puede consultar y visualizar todos los datos de la ruta.
- El cuadrillero podrá consultar los datos necesarios y datos opcionales.
- El operario puede consultar los datos necesarios y si la ruta está iniciada.
- El administrador puede cancelar una ruta programada: sin iniciar, o finalizada pero con frecuencia. La ruta conserva sus datos y deja de ocupar a su cuadrilla, su camión, sus contenedores y su incidencia.

### RF-RUT-03. Asignación de Cuadrillero a Rutas

- El sistema debe permitir asignar la ruta a los cuadrilleros.
- El sistema debe poder delegar sólo a uno de los cuadrilleros como el coordinador de la cuadrilla.
- El coordinador de la cuadrilla será especificado por el administrador.
- Cuando el administrador cree la ruta, los cuadrilleros deben poder visualizar dicha ruta en su perfil (abarca todas las rutas que esté asignado, incluyendo si es una ruta con frecuencias).
- El sistema debe mostrar la incidencia asignada al cuadrillero en su perfil, mostrando la ruta asociada.
- El cuadrillero coordinador debe iniciar la ruta desde su perfil.
    - El sistema no puede permitir que la ruta empiece si el camión no está “Disponible” o si algún cuadrillero de la cuadrilla está trabajando en otra ruta.
    - La cuadrilla tiene 10 minutos antes de la hora de inicio para prepararse y empezar el circuito. Al iniciar, el sistema debe establecer que cada cuadrillero está trabajando, el camión está en circulación y la instalación tiene una recepción pendiente.
    - El sistema no puede permitir que la ruta empiece antes de los 10 minutos de preparación.
    - Si se vence la fecha de inicio y la cuadrilla no empezó el circuito, el administrador debería visualizar las rutas que no fueron iniciadas después de su hora de partida.
    - La ruta debe poder iniciarse incluso después de su hora de inicio.

### RF-RUT-04. Gestión de la Instalación en las Rutas

- El sistema debe relacionar el destino de una ruta a una instalación: centro de acopio o vertedero.
- El sistema debe mostrar los datos de la ruta al operario en su perfil.
- Cuando finaliza, los cuadrilleros pasan a no estar trabajando, el camión pasa a estar en “No disponible”, y el sistema registra la última fecha y hora de finalización de la ruta y cambiar que la ruta no está iniciada.
    - Cuando los cuadrilleros dejen de usar el camión, el cuadrillero coordinador debe cambiar el estado del vehículo pasará a “Disponible”.
- Si el administrador cancela la incidencia de una ruta de resolución “En curso”, el sistema finaliza la ruta sin que pase por la instalación. No se registra la entrada de residuos ni el operario que la finalizó.

## <a id="_a41m34y1w64n"></a>Módulo de Reportes y Análisis

### RF-REP-01. Reportes Básicos

- El sistema debe mostrar un resumen del estado actual en el dashboard del administrador.
- El sistema debe destacar las advertencias relacionadas con incidencias, rutas e instalaciones.

### RF-REP-02. Reportes Estadísticos

- El sistema debe generar estadísticas de Incidencias por tipo (cantidad, porcentaje).
- El sistema debe generar estadísticas de Incidencias por zona.
- El sistema debe calcular el tiempo promedio de resolución.
- El sistema debe generar estadísticas de contenedores por estado.
- El sistema debe generar estadísticas de utilización de camiones.
- El sistema debe representar estos datos mediante gráficos de línea, barra y pie.

### RF-REP-03. Panel de Control

- El sistema debe mostrar el total de incidencias por estado.
- El sistema debe mostrar la cantidad de contenedores desbordados.
- El sistema debe mostrar la cantidad de camiones en mantenimiento.
- El sistema debe mostrar la cantidad de cuadrillas activas.

# Requerimientos no funcionales

- [Rendimiento](#_f172jig068pr)
- [Seguridad](#_ykp21s8cd63f)
- [Disponibilidad](#_f41f3kesf63)
- [Escalabilidad](#_fehce1pyd0m8)
- [Mantenibilidad](#_xcy06mtguhng)
- [Usabilidad](#_2un2hr7gymac)
- [Compatibilidad](#_10giuszf0x79)
- [Bases de Datos](#_c50wht4e1a01)
- [Cumplimiento Normativo](#_st43my8izvmh)
- [Interoperabilidad](#_rca9moduc1qi)

## <a id="_f172jig068pr"></a>Rendimiento

El sistema debe responder a las peticiones del usuario en menos de dos segundos, considerando esta condición aplicable a todas las operaciones del sistema. Esta exigencia se mide a través del tiempo de respuesta promedio sin incluir la velocidad de conexión del dispositivo que interactúa con el sistema.

- **Identificador**: RNF-01
- **Requisito**: Respuesta a peticiones en menos de 2 segundos.
- **Medida**: Tiempo de respuesta promedio, medido en el servidor desde la recepción de la petición hasta el envío de la respuesta (no incluye tiempo de renderizado en el cliente ni latencia de red).
- **Aplicación**: Todas las operaciones.

## <a id="_ykp21s8cd63f"></a>Seguridad

El sistema debe garantizar la autenticación y autorización adecuada de sus usuarios. Para ello, las contraseñas se almacenan *hasheadas* mediante el algoritmo hash SHA. Asimismo, el sistema valida los roles de usuario en el backend y previene vulnerabilidades comunes como la inyección SQL y los ataques de tipo XSS.

- **Identificador**: RNF-02
- **Requisito**: Autenticación y autorización de usuarios.
- **Medidas**:
    - Contraseñas con *salt* aleatorio de 12 caracteres y *hasheadas* mediante SHA-256.
    - Validación de roles en backend.
    - Prevención de inyecciones SQL.
    - Protección XSS.

## <a id="_f41f3kesf63"></a>Disponibilidad

El sistema debe estar disponible las veinticuatro horas del día durante su período de operación, aplicable a las APIs y servicios críticos del sistema.

- **Identificador**: RNF-03
- **Requisito**: Sistema disponible las 24 horas de los 7 días de la semana durante su operación.
- **Medida**: Las 24 horas del día.
- **Aplicación**: APIs y servicios críticos.

## <a id="_fehce1pyd0m8"></a>Escalabilidad

El sistema debe estar preparado para crecer sin necesidad de rediseñar, gracias a una arquitectura modular basada en microservicios y a una base de datos normalizada. Se estima una carga límite de más de veinte mil contenedores y cien mil usuarios, sin que esto represente un impacto significativo en el desempeño del sistema.

- **Identificador**: RNF-04
- **Requisito**: Que el sistema esté preparado para crecer.
- **Medidas**:
    - Arquitectura modular de microservicios.
    - Base de datos normalizada.
    - Capacidad para agregar usuarios/datos sin rediseño.
    - Carga máxima: 20.000 contenedores, 100.000 usuarios.

## <a id="_xcy06mtguhng"></a>Mantenibilidad

El sistema debe implementarse con código limpio y correctamente documentado, siguiendo una estructura MVC y convenciones de nomenclatura consistentes. Además, el sistema debe contar con documentación de las APIs que faciliten su mantenimiento a lo largo del tiempo.

- **Identificador**: RNF-05
- **Requisito**: Código limpio y documentado.
- **Medidas**:
    - Código comentado.
    - Documentación para API.
    - Estructura MVC.
    - Nomenclatura clara.

## <a id="_2un2hr7gymac"></a>Usabilidad

El sistema debe ofrecer una interfaz intuitiva y fácil de usar, con un menú claro y consistente, botones y acciones cuyo propósito resulte evidente, y mensajes de error descriptivos que orienten sobre cómo resolver un problema. También se contempla la validación de datos en el frontend, la disponibilidad de ayuda contextual (tooltips) donde sea necesario.

- **Identificador**: RNF-06
- **Requisito**: Interfaz intuitiva y fácil de usar
- **Medidas**:
    - Menú claro y consistente.
    - Botones y acciones obvias.
    - Mensajes de error descriptivos.
    - Validación en frontend.
    - Help/tooltips donde sea necesario.

## <a id="_10giuszf0x79"></a>Compatibilidad

El sistema debe funcionar correctamente en los navegadores web más utilizados. Asimismo, debe adaptarse tanto a resoluciones de escritorio (1024x768 píxeles o superiores) como a dispositivos móviles (a partir de 320 píxeles de ancho).

- **Identificador**: RNF-07
- **Requisito**: Funcionar en los navegadores más usados.
- **Resoluciones**: De escritorio (1024x768 a más) y móviles (320px a más).

## <a id="_c50wht4e1a01"></a>Bases de Datos

El sistema debe utilizar como motor de base de datos MySQL, con un modelo relacional normalizado hasta la tercera forma normal (3FN). El sistema debe realizar copias de seguridad diarias, almacenadas durante un período de 30 días.

- **Identificador**: RNF-08
- **Motor de la base de datos**: MySQL 8.0.
- **Modelo**: Relacional normalizado (3FN).
- **Backup**: Diarios, almacenados por 30 días.

## <a id="_st43my8izvmh"></a>Cumplimiento Normativo

El sistema debe cumplir con la normativa de protección de datos personales que resulte aplicable. Además, debe garantizar la trazabilidad de los datos y de los cambios realizados sobre ellos, a efectos de auditoría.

- **Identificador**: RNF-09
- **Ley N° 18.331**: Cumplimiento de protección de datos.
- **Auditoría**: Trazabilidad de datos y cambios.

## <a id="_rca9moduc1qi"></a>Interoperabilidad

El sistema debe exponer sus funcionalidades a través de APIs de tipo RESTful, en formato JSON y debidamente documentadas.

- **Identificador**: RNF-10
- **APIs**: RESTful, JSON, documentadas.
