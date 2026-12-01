# Operational agenda
Branch: `feat/operational-agenda`. Delivery: ask-on-risk; local work-unit commits only, no publishing. PHPUnit + Node tests + Vite build.
Objective: implement the authorized operational agenda using existing Laravel/Blade/Alpine scheduling rules and Barvel tokens.

## Specs

### S1 — Structure and architecture
Quiero rediseñar la pantalla de Agenda para convertirla en una herramienta de gestión operativa de citas, en lugar del listado administrativo que tenemos actualmente.

Antes de implementar, revisa la arquitectura existente del componente, los componentes reutilizables, los modelos, los permisos, la lógica de reservaciones y el sistema de diseño de Barvel. Crea una rama para la implementación.

1. Nueva estructura de la agenda

Organiza la pantalla en cuatro secciones:

Encabezado con título, descripción breve y botón principal «Crear cita».

Resumen compacto de citas del día, citas completadas y porcentaje de ocupación.

Barra de navegación temporal, filtros y selector de vista.

Calendario interactivo.

Evita ocupar demasiado espacio vertical con el encabezado y las métricas. El calendario debe ser el protagonista de la pantalla.

### S2 — Views
2. Vistas de la agenda

Implementa tres vistas intercambiables:

Día (predeterminada)

Horarios organizados verticalmente.

Una columna por cada barbero activo, identificada mediante su nombre y avatar, si está disponible.

Citas representadas como bloques cuya posición y altura correspondan a su hora de inicio y duración real.

Diferenciación visual entre horarios disponibles, ocupados, descansos y horarios no laborales.

Indicador horizontal de la hora actual cuando se consulte el día de hoy.

Encabezados de barberos y columna de horarios visibles durante el desplazamiento cuando corresponda.

Ajustar el calendario a los horarios laborales configurados en la barbería.

Semana

Distribución de lunes a domingo.

Visualización de las citas de cada día.

Posibilidad de filtrar por barbero.

Navegación entre semanas.

Lista

Conservar la funcionalidad de la agenda actual, pero mejorar su presentación y jerarquía visual.

Mostrar horario, cliente, servicio, barbero, duración y estado.

Sustituir los botones repetitivos de cada fila por acciones contextuales.

Utilizar esta vista como opción predeterminada en dispositivos móviles.

### S3 — Navigation
3. Navegación y filtros

Sustituye el selector de fecha y el botón «Ver día» actuales por una barra de navegación integrada con:

Flechas para avanzar y retroceder.

Botón «Hoy».

Fecha o rango de fechas visible.

Calendario desplegable para seleccionar una fecha específica.

Selector segmentado: Día, Semana y Lista.

Filtros por barbero, servicio y estado.

Los cambios deben reflejarse inmediatamente sin recargas completas innecesarias.

Unifica los formatos de fecha utilizando la configuración regional correspondiente.

### S4 — Appointment blocks
4. Diseño de las citas

Cada bloque del calendario debe mostrar, según el espacio disponible:

Hora de inicio y finalización.

Nombre del cliente.

Servicio contratado.

Estado de la cita.

Utiliza fondos desaturados y un pequeño borde lateral de color para distinguir los estados.

Considera la siguiente semántica visual:

Pendiente: ámbar.

Confirmada: dorado.

En servicio: azul.

Completada: verde.

Cancelada: rojo desaturado.

No asistió: gris.

Adapta estos estados a los que realmente existen en el dominio. No introduzcas estados ficticios ni transiciones incompatibles con la lógica del negocio.

No dependas exclusivamente del color para comunicar el estado.

### S5 — Detail drawer
5. Panel lateral de detalles

Al seleccionar una cita, abre un drawer lateral sin abandonar la agenda.

Debe mostrar:

Nombre y datos relevantes del cliente.

Estado actual.

Servicio contratado.

Barbero asignado.

Fecha, horario y duración.

Precio, si está disponible.

Notas de la reservación, si existen.

Incluye las acciones correspondientes según el estado y los permisos del usuario:

Confirmar cita.

Iniciar servicio.

Completar servicio.

Reprogramar.

Cancelar.

Marcar como no asistió.

Reutiliza la lógica existente y solicita confirmación para acciones destructivas.

El panel debe seguir los patrones visuales y de interacción del resto de Barvel.

### S6 — Interactions and safety
6. Interacciones del calendario

Implementa las siguientes interacciones:

Crear una cita haciendo clic en un horario disponible, preseleccionando la fecha, hora y barbero correspondientes.

Reprogramar mediante drag and drop entre horarios o barberos, siempre que sea compatible con las reglas del negocio.

Mostrar información contextual al pasar el cursor sobre una cita cuando sea necesario.

Mantener la fecha, filtros, vista seleccionada y posición de desplazamiento después de gestionar una cita, cuando corresponda.

Reflejar las nuevas reservaciones y modificaciones sin necesidad de recargar toda la página.

Toda modificación debe validar la disponibilidad real desde el backend, evitar solapamientos y respetar los horarios laborales, duración del servicio, permisos y aislamiento multi-tenant.

Si una reprogramación falla, restaura la posición original de la cita y muestra un mensaje claro.

### S7 — Visual design
7. Diseño visual

Mantén estrictamente la identidad visual actual de Barvel.

Reutiliza los tokens de colores definidos en app.css y Tailwind.

Conserva la estética oscura, minimalista y premium.

Respeta el modo claro si ya está implementado.

Reserva el dorado para acciones principales y elementos seleccionados.

Utiliza bordes sutiles y superficies con una jerarquía visual clara.

Evita sombras excesivas, gradientes innecesarios, tarjetas sobredimensionadas y elementos decorativos sin utilidad.

Utiliza la librería de iconos existente en el proyecto.

Mantén consistencia con los botones, inputs, modales, dropdowns y demás componentes existentes.

Aprovecha el espacio horizontal y vertical disponible.

Como referencia conceptual, utiliza la distribución de agendas profesionales como Fresha y la limpieza visual de interfaces como Linear. No copies su identidad visual.

### S8 — Responsive and accessibility
8. Experiencia responsive y accesibilidad

La interfaz debe adaptarse correctamente a computadoras, tablets y móviles.

En escritorio, prioriza el calendario por barberos.

En tablets, permite desplazamiento horizontal cuando existan múltiples barberos.

En móviles, prioriza una lista cronológica de citas y un panel de detalles adaptado al tamaño de pantalla.

Garantiza navegación mediante teclado, estados de foco, contraste adecuado y alternativas accesibles al drag and drop.

Respeta las preferencias de movimiento reducido.

### S9 — UI states
9. Estados de la interfaz

Diseña correctamente los estados de:

Cargando, mediante skeletons.

Día sin citas.

Sin resultados para los filtros seleccionados.

Barbero no disponible.

Error de conexión.

Conflicto de disponibilidad.

Operación completada correctamente.

Un día sin citas debe seguir mostrando la disponibilidad del calendario, no convertirse en una pantalla vacía.

### S10 — Technical and delivery
10. Consideraciones técnicas

No reconstruyas funcionalidades que ya existen.

Mantén la arquitectura, convenciones y stack tecnológico del proyecto.

Reutiliza los componentes y servicios existentes siempre que sea posible.

Evalúa si conviene utilizar una librería de calendario o implementar una solución propia. Si eliges una dependencia, verifica su licencia y compatibilidad.

Evita introducir dependencias de pago.

No utilices datos simulados en la implementación final.

Calcula las métricas de ocupación con datos reales y horarios laborales efectivos.

Respeta los roles, permisos y aislamiento de cada tenant.

Evita consultas innecesarias y problemas N+1.

No modifiques secciones ajenas a la agenda salvo que sea estrictamente necesario.

Resultado esperado

Una agenda moderna, funcional y visualmente integrada con Barvel, que permita a los administradores, recepcionistas y barberos conocer de un vistazo la disponibilidad, gestionar las citas y organizar su jornada laboral.

No quiero únicamente un cambio estético de la tabla actual, sino una mejora integral de la experiencia de gestión de citas.

Implementa los cambios, verifica su funcionamiento y ejecuta las pruebas correspondientes. Al finalizar, resume los cambios realizados, las decisiones técnicas y cualquier limitación pendiente.

## Tasks
- T1 | S1-S3,S6,S10 | backend worker + parent integration corrections | done | writer 10/10,52 assertions; parent focused31/31,196 assertions; Pint pass; commit 9cd7aae
- T2 | S1-S9 | parent inline recovery; frontend worker stopped before edits because external skill read denied | done | commit 93b305c; Node RED missing module exit 1 → GREEN; overlap lane and expired-session regression RED observed; focused JS 8 tests; view:cache exit 0; initial asset build exit 0
- T3 | S1-S10 | parent integration, full-suite and independent verification | blocked (external browser QA and independently executed verification unavailable; no automatic repeat) | functional checks passed; evidence recorded; not fully verified

## Log
### L1 — Original request
Quiero rediseñar la pantalla de Agenda para convertirla en una herramienta de gestión operativa de citas, en lugar del listado administrativo que tenemos actualmente.

Antes de implementar, revisa la arquitectura existente del componente, los componentes reutilizables, los modelos, los permisos, la lógica de reservaciones y el sistema de diseño de Barvel. Crea una rama para la implementación.

1. Nueva estructura de la agenda

Organiza la pantalla en cuatro secciones:

Encabezado con título, descripción breve y botón principal «Crear cita».

Resumen compacto de citas del día, citas completadas y porcentaje de ocupación.

Barra de navegación temporal, filtros y selector de vista.

Calendario interactivo.

Evita ocupar demasiado espacio vertical con el encabezado y las métricas. El calendario debe ser el protagonista de la pantalla.

2. Vistas de la agenda

Implementa tres vistas intercambiables:

Día (predeterminada)

Horarios organizados verticalmente.

Una columna por cada barbero activo, identificada mediante su nombre y avatar, si está disponible.

Citas representadas como bloques cuya posición y altura correspondan a su hora de inicio y duración real.

Diferenciación visual entre horarios disponibles, ocupados, descansos y horarios no laborales.

Indicador horizontal de la hora actual cuando se consulte el día de hoy.

Encabezados de barberos y columna de horarios visibles durante el desplazamiento cuando corresponda.

Ajustar el calendario a los horarios laborales configurados en la barbería.

Semana

Distribución de lunes a domingo.

Visualización de las citas de cada día.

Posibilidad de filtrar por barbero.

Navegación entre semanas.

Lista

Conservar la funcionalidad de la agenda actual, pero mejorar su presentación y jerarquía visual.

Mostrar horario, cliente, servicio, barbero, duración y estado.

Sustituir los botones repetitivos de cada fila por acciones contextuales.

Utilizar esta vista como opción predeterminada en dispositivos móviles.

3. Navegación y filtros

Sustituye el selector de fecha y el botón «Ver día» actuales por una barra de navegación integrada con:

Flechas para avanzar y retroceder.

Botón «Hoy».

Fecha o rango de fechas visible.

Calendario desplegable para seleccionar una fecha específica.

Selector segmentado: Día, Semana y Lista.

Filtros por barbero, servicio y estado.

Los cambios deben reflejarse inmediatamente sin recargas completas innecesarias.

Unifica los formatos de fecha utilizando la configuración regional correspondiente.

4. Diseño de las citas

Cada bloque del calendario debe mostrar, según el espacio disponible:

Hora de inicio y finalización.

Nombre del cliente.

Servicio contratado.

Estado de la cita.

Utiliza fondos desaturados y un pequeño borde lateral de color para distinguir los estados.

Considera la siguiente semántica visual:

Pendiente: ámbar.

Confirmada: dorado.

En servicio: azul.

Completada: verde.

Cancelada: rojo desaturado.

No asistió: gris.

Adapta estos estados a los que realmente existen en el dominio. No introduzcas estados ficticios ni transiciones incompatibles con la lógica del negocio.

No dependas exclusivamente del color para comunicar el estado.

5. Panel lateral de detalles

Al seleccionar una cita, abre un drawer lateral sin abandonar la agenda.

Debe mostrar:

Nombre y datos relevantes del cliente.

Estado actual.

Servicio contratado.

Barbero asignado.

Fecha, horario y duración.

Precio, si está disponible.

Notas de la reservación, si existen.

Incluye las acciones correspondientes según el estado y los permisos del usuario:

Confirmar cita.

Iniciar servicio.

Completar servicio.

Reprogramar.

Cancelar.

Marcar como no asistió.

Reutiliza la lógica existente y solicita confirmación para acciones destructivas.

El panel debe seguir los patrones visuales y de interacción del resto de Barvel.

6. Interacciones del calendario

Implementa las siguientes interacciones:

Crear una cita haciendo clic en un horario disponible, preseleccionando la fecha, hora y barbero correspondientes.

Reprogramar mediante drag and drop entre horarios o barberos, siempre que sea compatible con las reglas del negocio.

Mostrar información contextual al pasar el cursor sobre una cita cuando sea necesario.

Mantener la fecha, filtros, vista seleccionada y posición de desplazamiento después de gestionar una cita, cuando corresponda.

Reflejar las nuevas reservaciones y modificaciones sin necesidad de recargar toda la página.

Toda modificación debe validar la disponibilidad real desde el backend, evitar solapamientos y respetar los horarios laborales, duración del servicio, permisos y aislamiento multi-tenant.

Si una reprogramación falla, restaura la posición original de la cita y muestra un mensaje claro.

7. Diseño visual

Mantén estrictamente la identidad visual actual de Barvel.

Reutiliza los tokens de colores definidos en app.css y Tailwind.

Conserva la estética oscura, minimalista y premium.

Respeta el modo claro si ya está implementado.

Reserva el dorado para acciones principales y elementos seleccionados.

Utiliza bordes sutiles y superficies con una jerarquía visual clara.

Evita sombras excesivas, gradientes innecesarios, tarjetas sobredimensionadas y elementos decorativos sin utilidad.

Utiliza la librería de iconos existente en el proyecto.

Mantén consistencia con los botones, inputs, modales, dropdowns y demás componentes existentes.

Aprovecha el espacio horizontal y vertical disponible.

Como referencia conceptual, utiliza la distribución de agendas profesionales como Fresha y la limpieza visual de interfaces como Linear. No copies su identidad visual.

8. Experiencia responsive y accesibilidad

La interfaz debe adaptarse correctamente a computadoras, tablets y móviles.

En escritorio, prioriza el calendario por barberos.

En tablets, permite desplazamiento horizontal cuando existan múltiples barberos.

En móviles, prioriza una lista cronológica de citas y un panel de detalles adaptado al tamaño de pantalla.

Garantiza navegación mediante teclado, estados de foco, contraste adecuado y alternativas accesibles al drag and drop.

Respeta las preferencias de movimiento reducido.

9. Estados de la interfaz

Diseña correctamente los estados de:

Cargando, mediante skeletons.

Día sin citas.

Sin resultados para los filtros seleccionados.

Barbero no disponible.

Error de conexión.

Conflicto de disponibilidad.

Operación completada correctamente.

Un día sin citas debe seguir mostrando la disponibilidad del calendario, no convertirse en una pantalla vacía.

10. Consideraciones técnicas

No reconstruyas funcionalidades que ya existen.

Mantén la arquitectura, convenciones y stack tecnológico del proyecto.

Reutiliza los componentes y servicios existentes siempre que sea posible.

Evalúa si conviene utilizar una librería de calendario o implementar una solución propia. Si eliges una dependencia, verifica su licencia y compatibilidad.

Evita introducir dependencias de pago.

No utilices datos simulados en la implementación final.

Calcula las métricas de ocupación con datos reales y horarios laborales efectivos.

Respeta los roles, permisos y aislamiento de cada tenant.

Evita consultas innecesarias y problemas N+1.

No modifiques secciones ajenas a la agenda salvo que sea estrictamente necesario.

Resultado esperado

Una agenda moderna, funcional y visualmente integrada con Barvel, que permita a los administradores, recepcionistas y barberos conocer de un vistazo la disponibilidad, gestionar las citas y organizar su jornada laboral.

No quiero únicamente un cambio estético de la tabla actual, sino una mejora integral de la experiencia de gestión de citas.

Implementa los cambios, verifica su funcionamiento y ejecuta las pruebas correspondientes. Al finalizar, resume los cambios realizados, las decisiones técnicas y cualquier limitación pendiente.

### L2 — Exploration and implementation decisions
Branch created from main; RDD explicitly off. Preserve dirty resources/views/components/tenant-layout.blade.php and all pre-existing untracked files. No .ai/rules directory exists. Existing four statuses only: scheduled/completed/cancelled/no_show. No confirmation/in-service/break domain; do not invent them. Existing inline SVG icon convention and dark-only tokens are authority. Keep Laravel 13, Blade, Alpine 3, Tailwind 3; no new dependencies. Calendar is a bounded custom operational grid, not a new scheduling engine. Preserve history/restoration access. Timezone storage is unusual: inspect scheduler and raw datetime semantics; never assume UTC conversion.
Risk: items 2, 3, 4 — tenant/role enforcement, shared scheduler contract, concurrent scheduling. Independent verification required, native review skipped because RDD off.
Forecast: approximately 1400-2200 authored diff lines including tests; backend and UI work-unit slices; publishing strategy ask-on-risk only if publication is later requested.

### L2a — Frontend and integration evidence
Frontend worker stopped before edits because its external skill read was denied; parent continued inline using already loaded guidance. No bypass or worker retry. New frontend tests: initial module-missing RED exit 1; lane-layout RED missing export exit 1; expired-session mutation RED true !== false exit 1; focused GREEN now 8/8. Blade cache exit 0; production Vite build exit 0. No installed browser or browser automation tooling, so visual browser verification unavailable and must not be claimed. No dependencies installed.
HTTP runner initially failed before routing because existing APP_URL was bare localhost. Command-scoped APP_URL=http://localhost corrects the verification environment without editing .env. Existing focused suite first corrected run: 74/78 passed, four legacy server-HTML assertions failed. Parent migrated those tests to actual public JSON/view payload date/history/action contracts; restore-preview endpoint assertions retained. Parent integration spotted nested agenda response and early attendance flags; backend writer notified before delivery.

### L2b — Regression evidence
Four migrated appointment suites now pass: APP_URL=http://localhost php artisan test --compact [TenantAppointmentAttendanceTimeTest, TenantAppointmentManagementTest, TenantAppointmentRestorationTest, AppointmentHistoryPresentationTest] => 27/27, 243 assertions, exit 0. Global JS run => 125 tests, 122 passed, 3 failed, node exit 1 / xargs exit 123. Three failures reproduced unchanged on original base 5f0a531 in /tmp/barvel-agenda-js-base.gEIJBS: public-booking-calendar disabled-date CSS hardcoded gray expectation; push-events and pwa-controls VM dynamic import callback missing. These areas are untouched and remain out-of-scope pre-existing failures, not silently skipped.

### L2c — Final integration before independent verification
Backend writer completed without commit; own 10/10,52 assertions,Pint pass. Parent full integrated PHP+JS+build+Blade command passed before final duration correction (log /tmp/gpovJCO7/gentle-jobs-u2Qhk7/job-8.log). Existing GuestBookingConcurrencyTest separately passed on PostgreSQL with a test-owned scratch schema: 1/1,24 assertions; initial probe failed due missing vendor autoload, corrected bootstrap then passed. No application data schema touched.
Parent strengthened real-duration regression by changing catalog service duration after booking: RED reproduced end12:30 instead12:00. Tenant reschedule now opts into stored duration; default scheduler callers preserved. Added post-lock stale assignment/start/end rejection and barber-only reschedule history. GREEN31/31 relevant tests,196 assertions,Pint pass. Parent final full suite and independent verifier remain pending. Risk items2/3/4 remain; no native review because RDD off.

### L2d — Independent verification limitation
Independent verifier mx4b96xo-4-3t7v returned structural readback only, no concrete blockers, and explicitly did not run the authorized isolated HTTP/JS commands. Its verdicts S1-S5/S9 appear satisfied; S6 not fully verified; S7/S8/S10 partial. This is incomplete independent proof, not PASS. No automatic second verification sweep or relaunch. Parent functional checks continue; browser/assistive/responsive verification remains unavailable. T3 cannot be marked fully done on this evidence.

### L2e — Final checks and local slices
Full suite after final duration/stale-lock source correction:790 tests,789 passed,6901 assertions,1 skipped under SQLite,exit0. Additional conflict-side-effect regression then passed: AgendaReschedulingTest5/5,23 assertions,Pint pass (no application source changed for this additional test). Agenda JS8/8,exit0. PostgreSQL guest-concurrency test1/1,24 assertions,exit0 in test-owned scratch schema. Browser interaction/visual proof still unavailable.
Required shared-caller differential completed in isolated base tree with new barber_id input passed to sibling restoration: before/after public HTTP status302, exact redirect/body stdout identical, stderr empty, process exits0/0; stored-data/history assertions17/17 each. Initial scratch setup failed on cross-filesystem hardlinks and missing artisan, then missing bootstrap/cache; corrected with portable vendor copy/complete bootstrap; final log /tmp/gpovJCO7/gentle-jobs-u2Qhk7/job-12.log. No scratch test committed.
Local backend slice9cd7aae:811 authored diff lines, one coherent tenant data/scheduling API unit with its tests. Larger than the400-line heuristic because payload, authoritative locking and regression tests must remain coherent; not a publishing authorization. Delivery strategy remains ask-on-risk if publication is later requested. Native review skipped (user-owned RDD off), not claimed approved.

### L2f — Local delivery state (partial QA closure)
Frontend slice93b305c:870 authored diff lines, one operational surface and tests; combined application slices1681 authored lines. Larger coherent slices recorded; ask-on-risk publishing policy unchanged. No push/PR/merge. Final drawer adds an always-visible closing control to bound keyboard focus using existing slide-over. Final build/Blade and related16tests95assertions passed (log /tmp/gpovJCO7/gentle-jobs-u2Qhk7/job-13.log). All final application edits committed; user-owned tenant-layout diff and untracked artifacts preserved/excluded.
T1/T2 implementation and parent functional validation complete. T3 remains incomplete/blocked on real-browser visual/responsive/keyboard proof and independently executed verification. Independent agent performed structural readback only, established no concrete blocker, but ran no authorized probes; not represented as approval. No automatic repeat. Parent has exhausted no product-correction budget; it is proof/tooling availability, not a known functional blocker. Domain limitations: no separate break entity, confirmation/in-service statuses or receptionist role introduced; existing owner/admin/barber permissions retained; dark-only existing theme preserved. APP_URL missing scheme remains an existing environment issue, no .env change. Three pre-existing global JS failures remain documented.

### L3 — Agreed integration contract
Backend index retains existing view variables/forms/history, adds `$agenda` array and returns it directly for `Accept: application/json`. GET same index URL parameters `date` (Y-m-d), `view` (day/week/list, default day), `barber_id`, `service_id`, `status` (four domain values, optional). Payload:
- date, view, timezone, locale (BCP47), today (Y-m-d), now (local ISO), range: {start,end,label}, filters: {barber_id,service_id,status}; permissions: {manage,create}; metrics: {total,completed,occupancy,available_minutes,occupied_minutes} for selected day scoped to permitted/selected barber, unaffected by service/status filtering.
- barbers: [{id,name,avatar?}], services: [{id,name,barber_ids,duration_minutes}], customers: [{id,name}]. IDs numeric.
- days: [{date,label,closed,opens_at,closes_at,windows:[{barber_id,start,end}]}], with opens_at/closes_at and window start/end as integer minutes after midnight; missing hours null. Exactly seven days Mon-Sun for week, otherwise selected day. All windows are effective business∩barber availability.
- appointments: [{id,barber_id,service_id,status,status_label,customer_name,customer_phone?,customer_email?,service_name,barber_name,date,start,end,starts_at,ends_at,duration_minutes,price,notes?,can_reschedule,can_complete,can_no_show,can_cancel,urls:{reschedule,complete,no_show,cancel}}]. start/end integer local minutes, starts_at/ends_at local YYYY-MM-DDTHH:mm. All domain statuses visible; relationships eager loaded. Permission flags determined server-side.
- Existing mutation endpoints keep redirect responses for regular forms; return JSON {message} for Accept application/json. Reschedule accepts optional barber_id only for managers, validates active tenant barber offering original service, retains real original appointment duration, lock old/new barber rows in deterministic ID order, appointment rechecked after locking. Existing schedule/reschedule callers unchanged when optional barber omitted. Preserve history/push effects.
Frontend updates same GET URL with fetch JSON, history.replaceState, no full reload. Mutations use existing CSRF protected routes; refresh data after success, never optimistic move before server success; errors preserve original blocks and form input. Reuse appointment-create-form with slot-prefill event and existing form-slide-over; async form create only within agenda. Drawer details/actions from payload, preserve restoration links/history through existing view data where possible. No edits to tenant-layout.
