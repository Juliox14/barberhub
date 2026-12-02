# Weekly barber availability
Objective: Implement the requested weekly availability editor while preserving Barvel's existing design and booking contracts.
Branch: feat/weekly-barber-availability. Delivery: ask-on-risk; local coherent commits, no publishing. Checks: PHPUnit, Pint, Vite build, browser interaction/responsive checks when available.

## Specs
S1: «La disponibilidad debe dejar de gestionarse mediante la creación manual de registros individuales.» «Obtener los días y horarios de apertura desde la configuración de la barbería.» «Mostrar automáticamente todos los barberos activos.» «Cada barbero activo debe tener una configuración para cada día en que la barbería esté abierta.»
S2: «Cada día debe admitir tres estados: disponible con horario de entrada y salida, día libre y pendiente de configurar.» «No confundir la ausencia de un registro con un día libre.» «Los días cerrados de la barbería no deben ser configurables.» «Los horarios de los barberos deben respetar los horarios de apertura.» «No permitir guardar una configuración completa mientras existan días pendientes.»
S3: «Sustituye las tablas actuales por una matriz semanal:» «Filas: barberos activos, con avatar, nombre y resumen de horas semanales.» «Columnas: días de apertura, ordenados cronológicamente.» «Celdas interactivas con horario, día libre o pendiente de configurar.» «Encabezados y columna de barberos fijos durante el desplazamiento.» «Edición mediante popover, modal o drawer, según el espacio disponible.»
S4: «Acciones para copiar horarios, aplicar el horario de apertura de la barbería y editar varios días simultáneamente.» «Indicadores visuales de cambios sin guardar y configuraciones pendientes.» «Botón general para guardar los cambios.» «Elimina el botón de agregar disponibilidad, las tablas repetidas, los botones individuales de edición, los segundos en las horas y los textos técnicos innecesarios.» «En dispositivos móviles utiliza tarjetas individuales por barbero con sus respectivos días y horarios.»
S5: «Inspecciona previamente los modelos, servicios, permisos, reglas de disponibilidad y generación de citas existentes. Adapta el backend cuando sea necesario, preservando los datos actuales, el aislamiento multi-tenant y la compatibilidad con la agenda operativa y las reservas públicas.» «Si una modificación de horario afecta citas existentes, informa al propietario antes de confirmar el cambio. No canceles citas automáticamente.»
S6: «Consulta la imagen `references/barber-weekly-availability.png` antes de implementar el rediseño.» «No la repliques literalmente. Adapta el diseño a los componentes, tipografía, espaciados y tokens de color existentes de Barvel, buscando un resultado más refinado y consistente con la agenda operativa.» «Ninguno de estos elementos debe estar hardcodeado.» «No introduzcas datos simulados ni componentes visuales ajenos al sistema de diseño. Valida el comportamiento funcional y responsive antes de dar por terminada la implementación.»

## Tasks
T1 | S1-S2,S5 | inline | done | Complete atomic weekly save and appointment-impact confirmation. RED: missing route/weekly props; GREEN: 29 tests, 138 assertions including existing management tests (APP_URL=http://localhost). Commit: a756dff.
T2 | S3-S4,S6 | inline | done | Desktop Chrome and Pixel 7 emulation pass full edit/save/copy/conflict/reload flows; initial/saved screenshots visually inspected in two bounded rounds. No horizontal overflow or page errors. Commit: 5554ce5.
T3 | S1-S6 | independent gentle-ai-verify + parent | done | Independent verifier found no violations/regressions:115 PHP tests/1915 assertions and7 JS tests passed. All S1-S6 now supported by functional, browser and visual evidence. Risk: item 2 (tenant authorization), item 3 (availability contracts). Commits: a756dff,5554ce5,dd45c2d.
T4 | S6 | inline | done | Project Playwright and Chromium operational; isolated real-login fixtures cleaned after run; npm run test:browser exits0,2 projects passed in15.5s. Risk: item 5 (dev dependency). Commit: dd45c2d.

## Log
L1 — Original request (verbatim):
Rediseña integralmente la interfaz de disponibilidad semanal de los barberos de Barvel, conservando el sistema de diseño, la paleta de colores y los componentes visuales actuales del proyecto.

### Comportamiento funcional

La disponibilidad debe dejar de gestionarse mediante la creación manual de registros individuales.

- Obtener los días y horarios de apertura desde la configuración de la barbería.
- Mostrar automáticamente todos los barberos activos.
- Cada barbero activo debe tener una configuración para cada día en que la barbería esté abierta.
- Cada día debe admitir tres estados: disponible con horario de entrada y salida, día libre y pendiente de configurar.
- No confundir la ausencia de un registro con un día libre.
- Los días cerrados de la barbería no deben ser configurables.
- Los horarios de los barberos deben respetar los horarios de apertura.
- No permitir guardar una configuración completa mientras existan días pendientes.

### UI/UX

Sustituye las tablas actuales por una matriz semanal:

- Filas: barberos activos, con avatar, nombre y resumen de horas semanales.
- Columnas: días de apertura, ordenados cronológicamente.
- Celdas interactivas con horario, día libre o pendiente de configurar.
- Encabezados y columna de barberos fijos durante el desplazamiento.
- Edición mediante popover, modal o drawer, según el espacio disponible.
- Acciones para copiar horarios, aplicar el horario de apertura de la barbería y editar varios días simultáneamente.
- Indicadores visuales de cambios sin guardar y configuraciones pendientes.
- Botón general para guardar los cambios.

Elimina el botón de agregar disponibilidad, las tablas repetidas, los botones individuales de edición, los segundos en las horas y los textos técnicos innecesarios.

En dispositivos móviles utiliza tarjetas individuales por barbero con sus respectivos días y horarios.

### Integración

Inspecciona previamente los modelos, servicios, permisos, reglas de disponibilidad y generación de citas existentes. Adapta el backend cuando sea necesario, preservando los datos actuales, el aislamiento multi-tenant y la compatibilidad con la agenda operativa y las reservas públicas.

Si una modificación de horario afecta citas existentes, informa al propietario antes de confirmar el cambio. No canceles citas automáticamente.

### Referencia visual

Consulta la imagen `references/barber-weekly-availability.png` antes de implementar el rediseño.

Utilízala como referencia principal para la distribución, jerarquía visual, matriz semanal, tarjetas de resumen y representación de los horarios.

No la repliques literalmente. Adapta el diseño a los componentes, tipografía, espaciados y tokens de color existentes de Barvel, buscando un resultado más refinado y consistente con la agenda operativa.

Los días deben generarse automáticamente a partir de los horarios de apertura de la barbería y las filas a partir de los barberos activos. Ninguno de estos elementos debe estar hardcodeado.

Cada celda debe ser interactiva y permitir establecer un horario de trabajo o un día libre. Los días pendientes de configurar deben distinguirse visualmente de los días libres.

Prioriza una interfaz compacta, intuitiva, responsive y que permita configurar toda la semana con la menor cantidad de clics posible.

No introduzcas datos simulados ni componentes visuales ajenos al sistema de diseño. Valida el comportamiento funcional y responsive antes de dar por terminada la implementación.

L11 — Final browser confirmation (job-8, exit0): npm run test:browser passed both Desktop Chrome1440x1000 and Pixel7 mobile-emulation projects in15.5s. Real public-interface flows verify explicit off/pending distinction, batch editing, opening-hour application, appointment-impact preview and confirmation, back/review, persisted save after reload and copying weeks; asserts no page errors and no document horizontal overflow. Final desktop saved and mobile initial/saved screenshots visually inspected; no layout correction required. Test-only fixture state cleaned. New7 JS tests pass again. Browser setup correction commit:0787e66. All feature tasks complete; unchanged pre-existing3 JS suite failures,4 npm audit alerts and1 PostgreSQL-only concurrency skip remain explicitly disclosed. No push/PR or production data mutation.

L10 — First actual browser round (job-7, exit1): desktop passed complete edit/save/conflict/copy/reload flow. Mobile reached save but pointer events were intercepted by existing PWA installation/push notices. Desktop saved and mobile initial/failure screenshots inspected together: matrix/cards fit widths with existing palette. Test setup now dismisses both notices through real accessible close buttons and asserts them hidden; no forced clicks, hidden DOM or app changes. Confirmation run job-8 launched for both projects; this is second visual round, no extra polish cycle.

L9 — User continuation (verbatim): «listo, puedes continuar». Reconciled canonical document and Engram mirror; npm run test:browser launched as job-7 after user confirmed Linux dependency setup. No new product scope or publishing authorization.

L8 — Independent verification completed (mx5nsqod-3-jyk0): no spec violations or regressions observed. Focused115 PHP tests/1915 assertions exit0;7 JS tests exit0. S1-S5 supported; S6 browser/responsive proof remains unavailable pending interactive system dependency installation. Static browser fixture isolation checks passed. No correction requested. Parent spot check30 PHP tests/151 assertions and7 JS tests exit0. No child remains active.

L7 — Current evidence: final full PHP run811 tests/810 passed/1 skipped/7044 assertions. Skip is existing GuestBookingConcurrencyTest requiring PostgreSQL scratch schemas. New public-interface integration proves weekly save controls public slots and operational appointments, preserving missing/off behavior. Browser isolated seed and both project discovery checks pass (`npm run test:browser -- --list`); actual browser probes remain unrun. Commits: a756dff backend (+445 lines),5554ce5 responsive editor (+433/-166 lines, coherent behavior intentionally kept together),dd45c2d isolated browser tooling (+257/-10 lines). No push or PR. Independent verifier mx5nsqod-3-jyk0 running.

L5 — Additional user authorization: «Instalar dependencias de Linux». `npx playwright install-deps chromium` failed: sudo requires an interactive terminal. Human asked to run command; browser execution is pending that prerequisite. Chromium launch ran zero probes due to libasound.so.2 missing. Initial browser fixture service assignment fixed to reuse observer-created links. No production database touched.

L6 — Broader checks: 809 PHP tests: 805 passed, 3 outdated UI/route-inventory expectations failed, 1 skipped. Updated those expectations for intentional removal of individual forms and added the batch endpoint to containment matrix; focused 70 tests /1705 assertions passed. JS whole suite:154 tests,151 pass,3 fail; base with identical node_modules reproduces the same3 failures (disabled-date CSS literal, two VM dynamic-import harness failures). npm audit matches base exactly (4 vulnerabilities). No unrelated fixes.

L3 — User authorization (verbatim): «Instalalo en este directorio, porque al final siempre lo necesitamos para hacer pruebas de navegador». Playwright 1.65.2 and Chromium installed as project dev tooling. npm reports 4 audit vulnerabilities; audit triage pending, no automatic unrelated upgrades.

L4 — T2 progress: responsive matrix/cards and existing drawer components implemented. 44 focused PHP tests pass (197 assertions); existing management fixture now explicitly supplies Monday opening hours, since days must come from shop configuration. 7 JS editor tests pass. Vite build passed. Browser tooling and visual/interactions checks remain pending.

L2 — Preparation: reference inspected; RDD explicitly off (clone_local), no native review. Existing dirty tenant-layout and unrelated untracked files preserved. .ai/rules absent. design/system.md stale; current source is visual authority, optional sync offered. Risk: item 2 (tenant write authorization), item 3 (existing availability/booking contracts), item 4 (atomic updates and conflict confirmation). Independent verification required. Forecast: ~1000-1400 authored diff lines; backend and UI kept in coherent local work units; publishing not authorized.
