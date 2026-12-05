# Contextual customer authentication and incorporation
Scope: complete approved system; branch `feat/customer-join-integrity`; baseline `633d38c`, continuation `a88501e`; delivery strategy `ask-on-risk` (local commits only).
Checks: focused PHPUnit and isolated PostgreSQL during implementation; full suite and one independent verification at completion. No live migrations, data corrections, push or merge.

## Specs
S1. "Conservar todas las vinculaciones e historiales existentes." "No marcar artificialmente sus correos como verificados ni desvincular a los clientes." "Transición de cuentas existentes sin verificar."
S2. "Investiga su procedencia revisando el historial de Git, documentación, scripts SQL y demás recursos existentes en el proyecto." "Qué objetos existen fuera de las migraciones." "Cuál es su propósito." "Si son necesarios para el funcionamiento o la seguridad de Barvel." "Cuáles deben reproducirse en el entorno aislado de pruebas." "Qué necesitaríamos para reproducir correctamente el esquema en un futuro despliegue." "No elimines ni modifiques estos objetos en la base de datos actual."
S3. "Si ya existe una vinculación válida del usuario con la barbería, devolverla de forma idempotente sin incorporar otras fichas." "Si se trata de una nueva vinculación y existen varias fichas coincidentes por correo, detener la operación y registrar el conflicto de forma segura." "No fusionar historiales, seleccionar arbitrariamente una ficha, crear una ficha adicional ni reasignar fichas pertenecientes a otras cuentas." "Por ahora, la herramienta administrativa para resolver estos conflictos queda fuera del alcance."
S4. "Implementa el sistema completo siguiendo la arquitectura, las reglas de negocio y las decisiones que hemos aprobado hasta ahora." "No modificar ni eliminar esa membresía todavía." "La pertenencia como cliente deberá determinarse mediante Customer, no mediante Membership."
S5. "Implementar el servicio centralizado de incorporación respetando la arquitectura y convenciones existentes." "Identidad autenticada y correo verificado." "Intención explícita de incorporación, validada por el servidor." "Barbería activa y correctamente identificada." "Resolución de fichas limitada al tenant correspondiente." "Conservación del customer.id y de sus relaciones existentes." "Idempotencia." "Prevención de duplicados." "Rechazo de coincidencias ambiguas." "Prevención de reasignaciones entre cuentas." "Conservación de los datos históricos." "Manejo seguro de conflictos y errores." "No confiar en valores enviados por el frontend para determinar si una identidad está verificada o autorizada."
S6. "Centralizar la política de normalización y comparación de correos necesaria para la incorporación." "No realizar actualizaciones masivas de los datos existentes ni aplicar reglas específicas de proveedores, como eliminar puntos o sufijos." "Unicidad global del correo normalizado."
S7. "Preparar una migración aditiva que garantice la unicidad de:" "UNIQUE (barbershop_id, user_id)" "Debe conservar la posibilidad de tener múltiples fichas de invitados con user_id nulo." "No aplicar esta migración sobre la base de desarrollo actual ni sobre producción." "Validarla exclusivamente en un entorno PostgreSQL aislado."
S8. "Definir un orden de bloqueos compatible con los escritores existentes." "Incorporación contra incorporación." "Incorporación contra invitación." "Incorporación contra reserva." "Creación simultánea cuando todavía no existe una ficha." "Reintentos." "Rollback." "Colisiones de restricciones." "Conservación de citas, preferencias e historiales." "No asumir que las pruebas con SQLite demuestran el comportamiento concurrente de PostgreSQL."
S9. "Implementar y ejecutar las pruebas correspondientes al alcance de esta fase." "Utilizar una base PostgreSQL aislada, con datos sintéticos y las protecciones relevantes del esquema." "Si los caminos existentes de booking e invitaciones todavía no permiten garantizar completamente las invariantes de concurrencia sin conectarlos al nuevo servicio, documenta esa limitación. No amplíes silenciosamente el alcance de la fase ni presentes esas garantías como verificadas."
S10. "No ejecutes migraciones destructivas, fusiones de fichas, correcciones masivas de datos ni operaciones sobre producción." "Prepara las migraciones necesarias y valídalas en un entorno aislado. Déjame las instrucciones para aplicarlas posteriormente en desarrollo." "Conserva las protecciones de autenticación existentes, incluyendo 2FA, rotación de sesión y límites de solicitudes." Customer suspension remains outside the approved initial product.
S11. "Trabaja en una rama dedicada a esta funcionalidad, siguiendo las convenciones del proyecto y preservando los cambios existentes." "No realices merge ni push sin mi autorización."
S12. "Diferencia claramente lo implementado, lo comprobado mediante pruebas y lo que todavía queda pendiente de validar." "Tienes autorización para comenzar y continuar hasta completar el alcance acordado." "Reserva la ejecución integral de pruebas y la auditoría independiente para cuando el sistema esté completo."
S13. Previous phase-1 closure disposition (historical): "Cerrar el informe con verificación pendiente". Current continuation: "Ya no quiero detener la implementación después de cada fase para solicitar aprobación, realizar auditorías independientes o generar informes extensos."
S14. "Verificación de identidad mediante códigos de correo." "Contexto de autenticación por barbería y operación." "Login, registro y recuperación de contraseña contextualizados." "Separación de los destinos de clientes y miembros del equipo." "Selector de barberías para clientes pertenecientes a múltiples establecimientos."
S15. "Iniciar sesión no implica incorporarse a una barbería." "Reservar una cita no implica incorporarse a una barbería." "La incorporación debe ser explícita y requerir una identidad verificada." "Mantener disponible el booking para invitados." "Eliminar el registro genérico de clientes." "No crear un marketplace ni un catálogo global de barberías."
S16. "Integración de las invitaciones existentes." "No fusionar fichas ni sobrescribir información histórica automáticamente." "Los historiales y fichas de cada barbería permanecen separados."
S17. "Implementa las interfaces utilizando los componentes, estilos, identidad visual y convenciones existentes de Barvel." "Visitante sin sesión: mostrar «Iniciar sesión» y «Únete a [barbería]»." "Usuario autenticado sin pertenencia: mostrar «Únete a [barbería]»." "Usuario autenticado que ya pertenece: mostrar «Mi perfil»." "Utiliza rutas contextualizadas bajo /barbershops/{slug}/ y conserva la identidad visual de cada establecimiento." "La experiencia debe ser responsive y compatible con la PWA."
S18. "Ejecuta pruebas enfocadas en los cambios realizados, especialmente las relacionadas con identidad, autorización, concurrencia y aislamiento multitenant." "Realiza commits organizados por bloques funcionales." "No necesito informes extensos por cada fase."
S19. Historical pause: "Pausa donde puedas, continuaremos cuando te avise, estamos apunto de alcanzar el limite de 5h de codex". Resumed by S20.
S20. "Puedes retomar ahora"

## Tasks
T1 | S2,S6,S8,S9 | route: parent + read-only explorer (evidence budget) | done | Investigate schema provenance and isolated test prerequisites; document required protections and canonical global-email proposal. Commit: b98b4f3. Git history searches found no origin; live eight-function catalog inspected; 38 tracked baseline migrations. Documentation-only: no meaningful RED; structural readback and git diff --check passed.
T2 | S1,S3-S11 | route: gentle-ai-worker (context backstop) | done | Implement disconnected join foundation, intent/email policy, additive migration and focused/PostgreSQL tests with evidence. Risk: item 2 (verified identity/history access), item 4 (concurrency). Commits: e91e009 (497 lines, service and focused tests), 2aad894 (466 lines, migration and PostgreSQL tests). Self-checks green; independent verification remains T4.
T3 | S1-S13 | route: parent | done | Parent PostgreSQL replay 1/59 passed; whole SQLite suite 893 passed/2 skipped/1 pre-existing landing failure (896 total). Baseline-only landing comparison confirmed cause without onboarding files. Exact result and setup failures recorded in report; user chose partial closure. Source/test commits e91e009 and 2aad894; final documentation records the closure. Phase2 not started.
T4 | S9,S12 | route: independent gentle-ai-verify (named security/concurrency risk) | dropped | Superseded by the newly authorized complete-system final verification T8, not a replay of the old bounded attempt. Historical blocker: Verifier setup correction exhausted: ReflectionException CustomerJoinService missing in its scratch copy before probes. Zero valid independent probes. Requires a new explicit human-authorized bounded verification after prerequisite repair; no automatic relaunch. User chose to close report with verification pending, so no further attempt is authorized now. Commit: not applicable.

T5 | S1,S6,S7,S10,S18,S19 | route: gentle-ai-worker (parallel independent identity unit) | pending | Resumed by user; implementation preserved, focused tests passed but adjacent auth regressions await complete routes. Canonical global identity policy, additive unique normalized email migration, login/profile compatibility and isolated PostgreSQL tests. Risk: item 2 (identity), item 3 (shared identity helpers), item 4 (concurrency). Commit: b0f021a (442 authored lines). Parent replay SQLite7/14 and isolatedPG1/12 passed; HTTP regressions wait for completed T6, no live migration.
T6 | S1,S4,S5,S10,S14,S15,S17,S18,S19 | route: gentle-ai-worker (parallel independent contextual-auth unit) | in_progress | Resumed by user; reconcile and complete partial uncommitted files, then focused checks before integration. Operation-scoped contextual login/register/reset/email codes, client destinations/selector, existing protections; reuse current UI. Risk: item 2 (authentication), item 3 (shared auth), item 4 (operations). Commit: pending.
T7 | S1,S3-S5,S8,S10,S15-S20 | route: gentle-ai-worker (context backstop, disjoint integration unit) | in_progress | Existing T6 operation/route contract inspected; integrate against stable APIs in disjoint files while T6 finishes focused checks. Wire explicit joining, booking, invitations and client private verification/read-only privacy behavior; integration and concurrency regression tests. Risk: item 2 (tenant authorization), item 3 (booking contracts), item 4 (concurrency). Commit: pending.
T8 | S1-S19 | route: parent + one final independent verifier | pending | User resumed; complete-system validation only after integration. Final full suite/isolated PostgreSQL and differential checks, deployment/manual-test instructions, coherent commits and concise final report. Risk: item 2 and item 4. Commit: pending.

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

L3. First T2 writer return was partial: RED missing intent class; SQLite GREEN 7 tests/32 assertions; PostgreSQL first invocation failed because phpunit supplied DB_DATABASE=:memory:, corrected explicit DB_DATABASE=barberhub passed 1 test/48 assertions in owned scratch schema. Pint and syntax checks passed on allowed files. Parent identified proof gaps (service-level rollback/collision, tenant/account binding, confirmed-status fixture parity, child cleanup). Same writer addressed these: SQLite 9 tests/45 assertions; PostgreSQL owned-schema migration/protections 1 test/59 assertions; scoped Pint and syntax passed. Service collision handling now fails closed; real service rollback and unrelated query failures exercised. Legacy guest booking after join can create another unlinked row (observed limit explicitly allowed by S9); no public changes made. Independent verification and parent seam checks now pending. Full legacy interleaving safety must not be claimed.

L4. Parent whole-worktree SQLite suite exited 1: 896 tests, 893 passed, 2 skipped, 7878 assertions; one LandingPageTest failure expects old landing copy in pre-existing human changes. Parent PostgreSQL replay passed 1 test/59 assertions (exit 0). Scratch causality setup first caught Composer symlink classmap escaping isolation (zero valid probes); normalized realpaths/classmap override fixed reflection checks. Next setup caught missing ignored bootstrap/cache directories; created only temporary Laravel writable directories and running corrected comparison. Verifier first symlink-based passes were invalid for scratch isolation; its corrected setup/probes are in progress. No project source changes for these setup fixes.

L5. Final causality probe: clean baseline LandingPageTest passed 2/12; overlaying ONLY pre-existing landing views failed 1 of 2 tests (6 assertions), same expected-copy failure. Candidate full scratch run still failed 1 landing test due retained compiled overlay view despite source hash restored to baseline; not a clean full-suite pass, no further auxiliary repairs attempted. Independent corrected setup stopped with missing CustomerJoinService reflection (exit255), zero valid independent probes; setup allowance exhausted.

L6. Human disposition via choice UI (verbatim): "Cerrar el informe con verificación pendiente". No new verifier run. Phase1 closes PARTIAL, implementation/selfchecks preserved; phase2 remains unauthorized.

L7. Local review units: b98b4f3 (267-line scope/provenance), e91e009 (497-line disconnected service + tests), 2aad894 (466-line migration + PostgreSQL integration tests). Coherent units slightly exceed 400 heuristic; no code-golf or splitting tests away from behavior. Publishing shape remains ask-on-risk, no push/merge/PR. RDD is off throughout. Public postcheck:38migrations,15users,14customers/5linked,14appointments,31events,5invitations; new public constraint absent;0customer_join_test_% schemas. Existing dirty landing and untracked controller/assets untouched. See odd/reports/customer-join-postgresql.md for actual check exits and limitations.

L8. Expanded implementation authorization (verbatim):

Apruebo provisionalmente la fase 1 y autorizo continuar con la implementación integral del sistema de incorporación y autenticación contextualizada de clientes de Barvel.

Vamos a cambiar nuestra estrategia de desarrollo. Ya no quiero detener la implementación después de cada fase para solicitar aprobación, realizar auditorías independientes o generar informes extensos.

Quiero que implementes el sistema completo siguiendo la arquitectura, las reglas de negocio y las decisiones que hemos aprobado hasta ahora. Posteriormente probaremos los flujos funcionales desde el navegador y corregiremos los problemas que encontremos.

## Alcance autorizado

Implementa las fases restantes de manera continua:

- Verificación de identidad mediante códigos de correo.
- Unicidad global del correo normalizado.
- Transición de cuentas existentes sin verificar.
- Contexto de autenticación por barbería y operación.
- Login, registro y recuperación de contraseña contextualizados.
- Incorporación explícita a una barbería.
- Adaptación del booking público.
- Integración de las invitaciones existentes.
- Separación de los destinos de clientes y miembros del equipo.
- Selector de barberías para clientes pertenecientes a múltiples establecimientos.
- Adaptación de las interfaces y navegación correspondientes.

## Reglas de negocio fundamentales

- User representa la identidad global.
- Customer representa la pertenencia como cliente a una barbería.
- Membership representa la pertenencia al equipo.
- Una persona utiliza las mismas credenciales en distintas barberías.
- Los historiales y fichas de cada barbería permanecen separados.
- Iniciar sesión no implica incorporarse a una barbería.
- Reservar una cita no implica incorporarse a una barbería.
- La incorporación debe ser explícita y requerir una identidad verificada.
- Si existe una ficha previa compatible, vincularla conservando su historial.
- Si no existe una ficha compatible, crearla.
- Si existen coincidencias ambiguas, detener la incorporación.
- No fusionar fichas ni sobrescribir información histórica automáticamente.
- Mantener disponible el booking para invitados.
- Eliminar el registro genérico de clientes.
- No crear un marketplace ni un catálogo global de barberías.

## Interfaz y experiencia de usuario

Implementa las interfaces utilizando los componentes, estilos, identidad visual y convenciones existentes de Barvel.

En el booking público:

- Visitante sin sesión: mostrar «Iniciar sesión» y «Únete a [barbería]».
- Usuario autenticado sin pertenencia: mostrar «Únete a [barbería]».
- Usuario autenticado que ya pertenece: mostrar «Mi perfil».

Utiliza rutas contextualizadas bajo /barbershops/{slug}/ y conserva la identidad visual de cada establecimiento.

La experiencia debe ser responsive y compatible con la PWA.

## Estrategia de ejecución

- Continúa utilizando la rama feat/customer-join-integrity.
- Implementa las fases en el orden técnico que consideres adecuado.
- No solicites aprobación entre fases.
- Toma decisiones técnicas menores de manera autónoma.
- Reutiliza los componentes y servicios existentes.
- Evita refactorizaciones ajenas a esta funcionalidad.
- Evita exploraciones repetitivas y delegaciones innecesarias a subagentes.
- No repitas auditorías completas.
- Ejecuta pruebas enfocadas en los cambios realizados, especialmente las relacionadas con identidad, autorización, concurrencia y aislamiento multitenant.
- Reserva la ejecución integral de pruebas y la auditoría independiente para cuando el sistema esté completo.
- Realiza commits organizados por bloques funcionales.

## Restricciones

No sacrifiques la seguridad ni la integridad de los datos para acelerar la implementación.

No ejecutes migraciones destructivas, fusiones de fichas, correcciones masivas de datos ni operaciones sobre producción.

Prepara las migraciones necesarias y valídalas en un entorno aislado. Déjame las instrucciones para aplicarlas posteriormente en desarrollo.

Conserva las protecciones de autenticación existentes, incluyendo 2FA, rotación de sesión y límites de solicitudes.

Solo detén la implementación para consultarme si encuentras un bloqueo real, una decisión importante de negocio, una contradicción en los requisitos o una operación potencialmente destructiva.

No hagas push ni merge sin autorización.

## Entrega final

Cuando el sistema completo esté implementado, presenta un informe conciso que incluya:

- Funcionalidades implementadas.
- Migraciones y comandos necesarios para probarlo.
- Pruebas ejecutadas y resultados.
- Problemas conocidos y limitaciones.
- Flujos que debemos probar manualmente desde el navegador.
- Estado de Git.

No necesito informes extensos por cada fase. Prioriza la implementación funcional del sistema completo y el uso eficiente de tokens.

Tienes autorización para comenzar y continuar hasta completar el alcance acordado.

L9. Execution: two disjoint substantial units (global identity constraints and contextual-auth foundation) may proceed concurrently; no repeated audit. Production UI reuses current components; gentle-design skill explicitly excludes production implementation, so no artboard detour. Known dirty landing failure remains excluded from source edits. Final complete-system verification is a new authorized scope, not an unauthorized retry of prior setup. No live migrations.

L10. Parent resolved worker preparation boundaries without asking the human: T5 surface now includes AccountLoginGuard.php to keep canonical lookup and per-account lockout aligned (not owned by T6). T6 runtime denied the external package UI skill; access denial respected, no alternate read/copy attempted; its required skills replaced with already-readable project-local Laravel/testing/Tailwind/impeccable guidance. Both workers resumed unchanged feature scope; no source mutation or tests had occurred before these corrections.

L11. User pause request (verbatim): "Pausa donde puedas, continuaremos cuando te avise, estamos apunto de alcanzar el limite de 5h de codex". Parent cancelled active T6 task mxa73iip-e-ecec; task list confirms cancelled, T5 task mxa73rlt-f-3saw completed; no background jobs running. No further tests or implementation after pause. Branch feat/customer-join-integrity; HEAD a88501e (expanded work uncommitted).

L12. Resume checkpoint: T5 implements AccountEmail, User normalization, canonical SingleDeviceSession/AccountLoginGuard/LoginRequest/ProfileUpdateRequest and migration 2026_11_01_000000_add_normalized_email_uniqueness_to_users.php. Reported focused SQLite7/14 and isolatedPG1/12 passed, scoped Pint/php-l passed. Adjacent auth/profile/lockout/2FA/single-device tests failed while T6 routes incomplete; rerun with APP_URL=http://localhost after integration. Differential was predicate-only, not full application comparison. Global Unicode case-fold parity remains a stated limitation requiring final review.

L13. T6 partial files include CustomerAuthContext, CustomerAccountVerification, CustomerDestination, CustomerAuthController, CustomerEmailVerificationController, CustomerAccessController, EnsureCustomerEmailVerified, notification, routes/customer-auth.php and customer-auth views; modifications to shared Auth controllers/2FA/DashboardController/TenantDashboard/member middleware/bootstrap/routes. Worker cancelled before final API/test results. Reconcile actual files before resuming; do not assume complete or secure. Generic register named GET compatibility redirect was requested to preserve dirty landing references; generic POST must reject. Existing human landing/controller/assets changes remain untouched. T7 booking/invitation/profile integration not started. No live migration, data correction, push or merge. Do not restart work until human explicitly resumes.

L14. Resume authorization (verbatim): "Puedes retomar ahora". Reconciled memory mirror and file; branch/HEAD/dirty surface match pause checkpoint; RDD remains off. Resume T6 from partial files, then T5 HTTP regressions and T7 integration; no re-audit or per-phase human approval. No live migration/push/merge. Full focused+final checks remain required.

L15. Parent integration decisions after actual-file seam checks: preserve the framework's global `verified` alias and staff policy; expose client-only `customer.verified` for existing-client transition. Contextual login/register GETs must retain a supplied same-shop/expected-operation validated context so invitation intent survives. Registration and verification alone never join: after verified authentication route to explicit join confirmation or invitation confirmation; only the respective POST joins/accepts. This resolves ambiguity without changing user identity or histories. T6 and T7 notified; focused tests must cover these seams.

L16. Resumed work-unit commits: b0f021a canonical global identity (442 authored lines), parent replay SQLite7/14 and isolatedPG1/12 passed. 3a948d1 booking separation (164 authored lines), parent replay31/439 booking/emailproof plus isolatedPG2/88 passed (job-5). T7 source self-checks80/809 plus PG2/88 passed; invitation/profile commits and whole-system checks pending T6 completion. Shared-helper differential assigned read-only to original T7 writer; this is functional self-verification, not an extra independent audit. Source slice boundaries are the individual commits; no publishing shape chosen or push authorized.
