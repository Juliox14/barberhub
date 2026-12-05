# Customer join integrity — phase 1
Scope: approved integrity foundation only; branch `feat/customer-join-integrity`; baseline `633d38c`; delivery strategy `ask-on-risk` (local commits only).
Checks: PHPUnit focused tests and isolated PostgreSQL concurrency/integrity tests; Pint; independent security/concurrency verification. No live migrations or public-flow wiring.

## Specs
S1. "Conservar todas las vinculaciones e historiales existentes." "No marcar artificialmente sus correos como verificados ni desvincular a los clientes." "Por ahora, no modificar su comportamiento de acceso."
S2. "Investiga su procedencia revisando el historial de Git, documentación, scripts SQL y demás recursos existentes en el proyecto." "Qué objetos existen fuera de las migraciones." "Cuál es su propósito." "Si son necesarios para el funcionamiento o la seguridad de Barvel." "Cuáles deben reproducirse en el entorno aislado de pruebas." "Qué necesitaríamos para reproducir correctamente el esquema en un futuro despliegue." "No elimines ni modifiques estos objetos en la base de datos actual."
S3. "Si ya existe una vinculación válida del usuario con la barbería, devolverla de forma idempotente sin incorporar otras fichas." "Si se trata de una nueva vinculación y existen varias fichas coincidentes por correo, detener la operación y registrar el conflicto de forma segura." "No fusionar historiales, seleccionar arbitrariamente una ficha, crear una ficha adicional ni reasignar fichas pertenecientes a otras cuentas." "Por ahora, la herramienta administrativa para resolver estos conflictos queda fuera del alcance."
S4. "Estas reglas deberán implementarse en las fases correspondientes, no necesariamente en esta fase." "No modificar ni eliminar esa membresía todavía." "La pertenencia como cliente deberá determinarse mediante Customer, no mediante Membership."
S5. "Implementar el servicio centralizado de incorporación respetando la arquitectura y convenciones existentes." "Identidad autenticada y correo verificado." "Intención explícita de incorporación, validada por el servidor." "Barbería activa y correctamente identificada." "Resolución de fichas limitada al tenant correspondiente." "Conservación del customer.id y de sus relaciones existentes." "Idempotencia." "Prevención de duplicados." "Rechazo de coincidencias ambiguas." "Prevención de reasignaciones entre cuentas." "Conservación de los datos históricos." "Manejo seguro de conflictos y errores." "No confiar en valores enviados por el frontend para determinar si una identidad está verificada o autorizada."
S6. "Centralizar la política de normalización y comparación de correos necesaria para la incorporación." "No realizar actualizaciones masivas de los datos existentes ni aplicar reglas específicas de proveedores, como eliminar puntos o sufijos." "Evalúa también cómo garantizar la unicidad de la identidad global ante registros concurrentes con distintas representaciones del mismo correo. Si esto requiere cambios adicionales fuera del alcance aprobado, documenta la propuesta antes de aplicarlos."
S7. "Preparar una migración aditiva que garantice la unicidad de:" "UNIQUE (barbershop_id, user_id)" "Debe conservar la posibilidad de tener múltiples fichas de invitados con user_id nulo." "No aplicar esta migración sobre la base de desarrollo actual ni sobre producción." "Validarla exclusivamente en un entorno PostgreSQL aislado."
S8. "Definir un orden de bloqueos compatible con los escritores existentes." "Incorporación contra incorporación." "Incorporación contra invitación." "Incorporación contra reserva." "Creación simultánea cuando todavía no existe una ficha." "Reintentos." "Rollback." "Colisiones de restricciones." "Conservación de citas, preferencias e historiales." "No asumir que las pruebas con SQLite demuestran el comportamiento concurrente de PostgreSQL."
S9. "Implementar y ejecutar las pruebas correspondientes al alcance de esta fase." "Utilizar una base PostgreSQL aislada, con datos sintéticos y las protecciones relevantes del esquema." "Si los caminos existentes de booking e invitaciones todavía no permiten garantizar completamente las invariantes de concurrencia sin conectarlos al nuevo servicio, documenta esa limitación. No amplíes silenciosamente el alcance de la fase ni presentes esas garantías como verificadas."
S10. "Todavía no quiero:" "Conectar CustomerJoinService a los flujos públicos." "Crear las nuevas pantallas de login, registro o incorporación." "Modificar globalmente la verificación de correo." "Cambiar las políticas de 2FA o sesiones." "Modificar el comportamiento público del booking." "Corregir datos existentes." "Fusionar fichas." "Implementar suspensión de clientes." "Ejecutar migraciones sobre la base de desarrollo actual." "Realizar cambios ajenos a esta funcionalidad."
S11. "Trabaja en una rama dedicada a esta funcionalidad, siguiendo las convenciones del proyecto y preservando los cambios existentes." "No realices merge ni push sin mi autorización."
S12. "Diferencia claramente lo implementado, lo comprobado mediante pruebas y lo que todavía queda pendiente de validar." "Tienes autorización para implementar exclusivamente la fase 1 con este alcance. Al terminar, detente y espera mi aprobación antes de continuar con la fase 2."

## Tasks
T1 | S2,S6,S8,S9 | route: parent + read-only explorer (evidence budget) | done | Investigate schema provenance and isolated test prerequisites; document required protections and canonical global-email proposal. Commit: pending.
T2 | S1,S3-S11 | route: gentle-ai-worker (context backstop) | in_progress | Implement disconnected join foundation, intent/email policy, additive migration and focused/PostgreSQL tests with evidence. Risk: item 2 (verified identity/history access), item 4 (concurrency). Commit: pending.
T3 | S1-S12 | route: parent + independent gentle-ai-verify (named security/concurrency risk) | pending | Run isolated regression/seam checks, verify scope and preserve dirty state; commit coherent work units and deliver phase1 report, stop before phase2. Commit: pending.

## Log
L1. Original approved implementation request (verbatim):

He revisado los resultados de la auditoría de fase 0 y apruebo avanzar con la fase 1, limitada a los fundamentos de integridad de la incorporación de clientes.

Estoy de acuerdo con no activar todavía los nuevos recorridos públicos ni modificar globalmente las exigencias de verificación.

## Decisiones pendientes

### 1. Cuentas existentes sin verificar

Conservar todas las vinculaciones e historiales existentes.

No marcar artificialmente sus correos como verificados ni desvincular a los clientes.

En la fase 2 quiero que contemplemos un recorrido de transición en el que estos clientes puedan verificar su correo antes de continuar accediendo a su espacio privado.

Por ahora, no modificar su comportamiento de acceso.

### 2. Objetos adicionales de PostgreSQL

Me preocupa que existan tablas, triggers y restricciones que no estén representados en las migraciones del repositorio, especialmente considerando el futuro despliegue de Barvel a producción.

Investiga su procedencia revisando el historial de Git, documentación, scripts SQL y demás recursos existentes en el proyecto.

Documenta:

- Qué objetos existen fuera de las migraciones.
- Cuál es su propósito.
- Si son necesarios para el funcionamiento o la seguridad de Barvel.
- Cuáles deben reproducirse en el entorno aislado de pruebas.
- Qué necesitaríamos para reproducir correctamente el esquema en un futuro despliegue.

No elimines ni modifiques estos objetos en la base de datos actual.

### 3. Duplicados y ambigüedades

Apruebo la política conservadora propuesta.

Si ya existe una vinculación válida del usuario con la barbería, devolverla de forma idempotente sin incorporar otras fichas.

Si se trata de una nueva vinculación y existen varias fichas coincidentes por correo, detener la operación y registrar el conflicto de forma segura.

No fusionar historiales, seleccionar arbitrariamente una ficha, crear una ficha adicional ni reasignar fichas pertenecientes a otras cuentas.

Por ahora, la herramienta administrativa para resolver estos conflictos queda fuera del alcance.

### 4. Barberías inactivas

Apruebo conceptualmente el acceso al historial propio en modo lectura.

También apruebo permitir la desactivación de comunicaciones y recordatorios como excepción de privacidad, incluso cuando la barbería esté inactiva.

Estas reglas deberán implementarse en las fases correspondientes, no necesariamente en esta fase.

### 5. Membresía heredada con rol customer

No modificar ni eliminar esa membresía todavía.

Cuando trabajemos en los destinos y permisos de autenticación, debemos garantizar que únicamente los roles reconocidos del equipo puedan acceder a sus respectivos paneles.

La pertenencia como cliente deberá determinarse mediante Customer, no mediante Membership.

## Implementación autorizada para la fase 1

### CustomerJoinService

Implementar el servicio centralizado de incorporación respetando la arquitectura y convenciones existentes.

Debe garantizar:

- Identidad autenticada y correo verificado.
- Intención explícita de incorporación, validada por el servidor.
- Barbería activa y correctamente identificada.
- Resolución de fichas limitada al tenant correspondiente.
- Conservación del customer.id y de sus relaciones existentes.
- Idempotencia.
- Prevención de duplicados.
- Rechazo de coincidencias ambiguas.
- Prevención de reasignaciones entre cuentas.
- Conservación de los datos históricos.
- Manejo seguro de conflictos y errores.

No confiar en valores enviados por el frontend para determinar si una identidad está verificada o autorizada.

### Normalización de correos

Centralizar la política de normalización y comparación de correos necesaria para la incorporación.

No realizar actualizaciones masivas de los datos existentes ni aplicar reglas específicas de proveedores, como eliminar puntos o sufijos.

Evalúa también cómo garantizar la unicidad de la identidad global ante registros concurrentes con distintas representaciones del mismo correo. Si esto requiere cambios adicionales fuera del alcance aprobado, documenta la propuesta antes de aplicarlos.

### Restricción de base de datos

Preparar una migración aditiva que garantice la unicidad de:

UNIQUE (barbershop_id, user_id)

Debe conservar la posibilidad de tener múltiples fichas de invitados con user_id nulo.

No aplicar esta migración sobre la base de desarrollo actual ni sobre producción.

Validarla exclusivamente en un entorno PostgreSQL aislado.

### Concurrencia

Definir un orden de bloqueos compatible con los escritores existentes.

Contemplar:

- Incorporación contra incorporación.
- Incorporación contra invitación.
- Incorporación contra reserva.
- Creación simultánea cuando todavía no existe una ficha.
- Reintentos.
- Rollback.
- Colisiones de restricciones.
- Conservación de citas, preferencias e historiales.

No asumir que las pruebas con SQLite demuestran el comportamiento concurrente de PostgreSQL.

### Pruebas

Implementar y ejecutar las pruebas correspondientes al alcance de esta fase.

Utilizar una base PostgreSQL aislada, con datos sintéticos y las protecciones relevantes del esquema.

Si los caminos existentes de booking e invitaciones todavía no permiten garantizar completamente las invariantes de concurrencia sin conectarlos al nuevo servicio, documenta esa limitación. No amplíes silenciosamente el alcance de la fase ni presentes esas garantías como verificadas.

## Límites de esta fase

Todavía no quiero:

- Conectar CustomerJoinService a los flujos públicos.
- Crear las nuevas pantallas de login, registro o incorporación.
- Modificar globalmente la verificación de correo.
- Cambiar las políticas de 2FA o sesiones.
- Modificar el comportamiento público del booking.
- Corregir datos existentes.
- Fusionar fichas.
- Implementar suspensión de clientes.
- Ejecutar migraciones sobre la base de desarrollo actual.
- Realizar cambios ajenos a esta funcionalidad.

Trabaja en una rama dedicada a esta funcionalidad, siguiendo las convenciones del proyecto y preservando los cambios existentes.

No realices merge ni push sin mi autorización.

## Entregables

Al finalizar, presenta:

1. Resumen de la implementación.
2. Archivos creados y modificados.
3. Decisiones técnicas adoptadas.
4. Estrategia de transacciones y bloqueos.
5. Migración preparada.
6. Pruebas ejecutadas y resultados reales.
7. Resultados de la investigación sobre los objetos adicionales de PostgreSQL.
8. Riesgos, limitaciones y tareas pendientes.
9. Estado de Git.
10. Propuesta concreta para la fase 2.

Diferencia claramente lo implementado, lo comprobado mediante pruebas y lo que todavía queda pendiente de validar.

Tienes autorización para implementar exclusivamente la fase 1 con este alcance. Al terminar, detente y espera mi aprobación antes de continuar con la fase 2.

L2. Baseline: main at 633d38c; created feat/customer-join-integrity. Existing landing edits/untracked files preserved and excluded. RDD verified off (clone_local); do not enable. Forecast 700-1100 authored lines including tests and investigation; coherent service/test and schema-investigation slices, no publishing authorized. PostgreSQL16.15 development must remain unchanged; use synthetic isolated schema/database only.
