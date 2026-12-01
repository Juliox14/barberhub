# Agenda temporal refinement
Branch: `feat/operational-agenda`; baseline: `25760b7a3eac7538360d27696c13482099eee483`. Preserve existing Barvel identity; local work-unit commits, no push.
Delivery: ask-on-risk (only if publishing is requested). Checks: Node, PHPUnit, Vite, Blade, browser if available. Forecast: 900–1500 authored diff lines; slice backend period metrics separately from frontend temporal presentation.

## Specs
### S1
Continúa trabajando sobre feat/operational-agenda. La identidad visual y la estructura general actuales son adecuadas. No quiero rediseñar nuevamente todo el módulo.

Referencias visuales

Antes de implementar cualquier cambio, inspecciona las siguientes imágenes que he dejado en la carpeta references/:

references/agenda-daily-collapsible-panel.png: referencia de la distribución de la vista diaria y el comportamiento esperado del panel lateral «Tu jornada».

references/agenda-weekly-calendar.png: referencia de la nueva distribución temporal de la vista semanal.

references/agenda-list-table.png: referencia de la estructura, jerarquía visual y distribución de columnas de la vista de lista.

Es obligatorio inspeccionar visualmente estas referencias, no solamente comprobar que existen los archivos.

Utilízalas como guía de composición, proporciones, jerarquía de información, densidad visual e interacción. No copies literalmente sus colores, dimensiones o datos ilustrativos. Adapta las referencias al sistema de diseño existente de Barvel.

### S2
1. Vista diaria

Referencia: agenda-daily-collapsible-panel.png.

Corrige el comportamiento del panel colapsable «Tu jornada». Actualmente oculta su contenido, pero conserva el espacio reservado. Al contraerlo, el calendario debe expandirse y aprovechar todo el ancho liberado.

Conserva un control compacto y accesible para volver a expandir el panel.

Elimina la redundancia de información de ocupación cuando se muestra la agenda de un único barbero.

Conserva los indicadores individuales de ocupación en los encabezados cuando se visualicen varios barberos.

Mejora ligeramente el contraste de los bloques de citas utilizando los tokens existentes.

Añade una etiqueta con la hora exacta al indicador de hora actual.

Diferencia sutilmente los horarios pasados de los futuros, sin confundirlos con horarios no laborales.

Conserva la posición y altura proporcional de las citas.

No reconstruyas la vista diaria. Limítate a corregir y refinar la implementación existente.

### S3
2. Vista semanal

Referencia: agenda-weekly-calendar.png.

La implementación actual parece un tablero Kanban con tarjetas agrupadas por día. Quiero convertirla en un calendario temporal real, similar conceptualmente a Google Calendar y a la referencia proporcionada.

Una columna por cada día, de lunes a domingo.

Eje vertical compartido de horarios.

Citas posicionadas según su hora de inicio y duración real.

Distribución lateral de citas simultáneas cuando correspondan a diferentes barberos.

Diferenciación visual de horarios laborales, no disponibles y días cerrados.

Resaltar el día actual mediante un indicador discreto.

Identificar al barbero asignado cuando se visualicen varios.

Permitir seleccionar horarios disponibles para crear citas.

Mantener los filtros, navegación y drawer de detalles existentes.

Reutilizar, cuando sea viable, los componentes y mecanismos de posicionamiento temporal de la vista diaria.

Eliminar los botones repetitivos «Ver disponibilidad», ya que la disponibilidad debe entenderse directamente desde el calendario.

Mantener una alternativa responsive adecuada para móviles.

Cuando se visualicen varios barberos, representa correctamente la disponibilidad individual. No marques un horario como completamente ocupado si todavía existen barberos disponibles, ni como disponible para todos si solamente algunos pueden atender una cita.

El objetivo es poder identificar visualmente las citas y la disponibilidad de toda la semana sin tener que navegar individualmente por cada día.

### S4
3. Vista de lista

Referencia: agenda-list-table.png.

Sustituye la barra «Ordenar por» por encabezados de columnas interactivos con indicadores de ordenamiento en escritorio.

Organiza correctamente las columnas de horario, cliente/servicio, barbero, duración, estado y acciones.

Utiliza avatares o iniciales para identificar a los barberos cuando resulte útil.

Mejora la distribución horizontal de las columnas, evitando separaciones excesivas.

Conserva el menú contextual de acciones y el drawer de detalles.

Elimina la altura mínima heredada del calendario. El contenedor debe adaptarse a la cantidad de citas.

Conserva una presentación apropiada para móviles.

Mantén todos los estados y funcionalidades existentes.

### S5
4. Métricas y roles

Asegúrate de que las métricas superiores correspondan al periodo seleccionado: día o semana.

Ajusta sus etiquetas y cálculos según corresponda.

Calcula la ocupación semanal a partir del tiempo ocupado y los horarios laborales efectivos de todo el periodo, no mediante un promedio simple de porcentajes diarios.

Oculta filtros y elementos redundantes cuando el usuario únicamente tenga acceso a su propia agenda.

Diferencia contextualmente «Agenda» y «Mi agenda» según el rol y alcance de acceso.

Identifica visualmente las citas cuyo horario ya finalizó pero continúan programadas, facilitando registrar su resultado.

No introduzcas estados adicionales ni completes o canceles citas automáticamente.

### S6
5. Consistencia visual

Las tres vistas deben sentirse como parte de un mismo módulo.

Mantén la identidad minimalista y premium de Barvel.

Reutiliza los tokens de app.css, Tailwind y los componentes compartidos.

Mantén consistencia en tamaños tipográficos, bordes, superficies, espaciados e iconografía.

Respeta ambos modos de apariencia.

Conserva el dorado como color de acento principal.

Evita elementos decorativos innecesarios.

Prioriza la legibilidad y la facilidad de uso sobre la decoración.

Las referencias visuales tienen prioridad como guía de distribución y composición, mientras que el sistema de diseño de Barvel tiene prioridad respecto a colores, tipografía y estilos de componentes.

### S7
6. Restricciones técnicas

Mantén la implementación dentro de la rama actual.

Preserva el scheduler, las validaciones de disponibilidad, las reglas del negocio, los permisos y el aislamiento multi-tenant.

Reutiliza los componentes existentes siempre que sea posible.

No introduzcas dependencias innecesarias.

No modifiques módulos ajenos a la agenda.

Evita cambios en el backend salvo los estrictamente necesarios para soportar correctamente las métricas semanales y la disponibilidad.

No utilices datos simulados en la implementación final.

### S8
7. Validación final

Realiza pruebas de regresión y validación visual en navegador.

Comprueba especialmente:

Vista diaria con el panel lateral expandido y colapsado.

Agenda con uno, dos y varios barberos.

Vista semanal con citas simultáneas de diferentes barberos.

Diferentes duraciones de servicios.

Horarios laborales diferentes entre barberos.

Días cerrados y jornadas sin citas.

Métricas diarias y semanales.

Vista de lista con pocas y muchas citas.

Roles de propietario y barbero.

Escritorio, tablet y móvil.

Modo claro y oscuro.

Compara visualmente el resultado con las tres referencias proporcionadas y verifica que se haya alcanzado la distribución esperada sin perder la identidad de Barvel.

Si no puedes ejecutar alguna validación visual, documéntalo explícitamente y no la consideres aprobada.

Al finalizar, resume los cambios, las decisiones técnicas, las pruebas ejecutadas y cualquier limitación pendiente. No hagas push todavía.

## Tasks
- T1 | S4,S5,S7,S8 | Backend period metrics and regression coverage | route: worker (backend) | done; behavioral RED expected3 got1; GREEN7/7,61assertions; parent rerun passed | commit: cb09bb9 (122 authored code/test diff lines; tracking document included separately)
- T2 | S1-S8 | Daily refinements, weekly temporal grid, sortable list and role presentation with tests | route: worker (frontend) | done; GREEN28/28, finalHTTP23/23+150assertions, fullPHP791pass/1skip; Vite+Blade pass | commit: cb79cdf (463 authored diff lines)
- T3 | S1-S8 | Integration regression, independent risk verification and browser/reference validation | route: parent + verifier | partial; blocked awaiting browser capability for visual checks; independent PHP setup exhausted; automated results in L9 | commit: evidence for cb09bb9 + cb79cdf

## Log
### L1 — Original request
Continúa trabajando sobre feat/operational-agenda. La identidad visual y la estructura general actuales son adecuadas. No quiero rediseñar nuevamente todo el módulo.

Referencias visuales

Antes de implementar cualquier cambio, inspecciona las siguientes imágenes que he dejado en la carpeta references/:

references/agenda-daily-collapsible-panel.png: referencia de la distribución de la vista diaria y el comportamiento esperado del panel lateral «Tu jornada».

references/agenda-weekly-calendar.png: referencia de la nueva distribución temporal de la vista semanal.

references/agenda-list-table.png: referencia de la estructura, jerarquía visual y distribución de columnas de la vista de lista.

Es obligatorio inspeccionar visualmente estas referencias, no solamente comprobar que existen los archivos.

Utilízalas como guía de composición, proporciones, jerarquía de información, densidad visual e interacción. No copies literalmente sus colores, dimensiones o datos ilustrativos. Adapta las referencias al sistema de diseño existente de Barvel.

1. Vista diaria

Referencia: agenda-daily-collapsible-panel.png.

Corrige el comportamiento del panel colapsable «Tu jornada». Actualmente oculta su contenido, pero conserva el espacio reservado. Al contraerlo, el calendario debe expandirse y aprovechar todo el ancho liberado.

Conserva un control compacto y accesible para volver a expandir el panel.

Elimina la redundancia de información de ocupación cuando se muestra la agenda de un único barbero.

Conserva los indicadores individuales de ocupación en los encabezados cuando se visualicen varios barberos.

Mejora ligeramente el contraste de los bloques de citas utilizando los tokens existentes.

Añade una etiqueta con la hora exacta al indicador de hora actual.

Diferencia sutilmente los horarios pasados de los futuros, sin confundirlos con horarios no laborales.

Conserva la posición y altura proporcional de las citas.

No reconstruyas la vista diaria. Limítate a corregir y refinar la implementación existente.

2. Vista semanal

Referencia: agenda-weekly-calendar.png.

La implementación actual parece un tablero Kanban con tarjetas agrupadas por día. Quiero convertirla en un calendario temporal real, similar conceptualmente a Google Calendar y a la referencia proporcionada.

Una columna por cada día, de lunes a domingo.

Eje vertical compartido de horarios.

Citas posicionadas según su hora de inicio y duración real.

Distribución lateral de citas simultáneas cuando correspondan a diferentes barberos.

Diferenciación visual de horarios laborales, no disponibles y días cerrados.

Resaltar el día actual mediante un indicador discreto.

Identificar al barbero asignado cuando se visualicen varios.

Permitir seleccionar horarios disponibles para crear citas.

Mantener los filtros, navegación y drawer de detalles existentes.

Reutilizar, cuando sea viable, los componentes y mecanismos de posicionamiento temporal de la vista diaria.

Eliminar los botones repetitivos «Ver disponibilidad», ya que la disponibilidad debe entenderse directamente desde el calendario.

Mantener una alternativa responsive adecuada para móviles.

Cuando se visualicen varios barberos, representa correctamente la disponibilidad individual. No marques un horario como completamente ocupado si todavía existen barberos disponibles, ni como disponible para todos si solamente algunos pueden atender una cita.

El objetivo es poder identificar visualmente las citas y la disponibilidad de toda la semana sin tener que navegar individualmente por cada día.

3. Vista de lista

Referencia: agenda-list-table.png.

Sustituye la barra «Ordenar por» por encabezados de columnas interactivos con indicadores de ordenamiento en escritorio.

Organiza correctamente las columnas de horario, cliente/servicio, barbero, duración, estado y acciones.

Utiliza avatares o iniciales para identificar a los barberos cuando resulte útil.

Mejora la distribución horizontal de las columnas, evitando separaciones excesivas.

Conserva el menú contextual de acciones y el drawer de detalles.

Elimina la altura mínima heredada del calendario. El contenedor debe adaptarse a la cantidad de citas.

Conserva una presentación apropiada para móviles.

Mantén todos los estados y funcionalidades existentes.

4. Métricas y roles

Asegúrate de que las métricas superiores correspondan al periodo seleccionado: día o semana.

Ajusta sus etiquetas y cálculos según corresponda.

Calcula la ocupación semanal a partir del tiempo ocupado y los horarios laborales efectivos de todo el periodo, no mediante un promedio simple de porcentajes diarios.

Oculta filtros y elementos redundantes cuando el usuario únicamente tenga acceso a su propia agenda.

Diferencia contextualmente «Agenda» y «Mi agenda» según el rol y alcance de acceso.

Identifica visualmente las citas cuyo horario ya finalizó pero continúan programadas, facilitando registrar su resultado.

No introduzcas estados adicionales ni completes o canceles citas automáticamente.

5. Consistencia visual

Las tres vistas deben sentirse como parte de un mismo módulo.

Mantén la identidad minimalista y premium de Barvel.

Reutiliza los tokens de app.css, Tailwind y los componentes compartidos.

Mantén consistencia en tamaños tipográficos, bordes, superficies, espaciados e iconografía.

Respeta ambos modos de apariencia.

Conserva el dorado como color de acento principal.

Evita elementos decorativos innecesarios.

Prioriza la legibilidad y la facilidad de uso sobre la decoración.

Las referencias visuales tienen prioridad como guía de distribución y composición, mientras que el sistema de diseño de Barvel tiene prioridad respecto a colores, tipografía y estilos de componentes.

6. Restricciones técnicas

Mantén la implementación dentro de la rama actual.

Preserva el scheduler, las validaciones de disponibilidad, las reglas del negocio, los permisos y el aislamiento multi-tenant.

Reutiliza los componentes existentes siempre que sea posible.

No introduzcas dependencias innecesarias.

No modifiques módulos ajenos a la agenda.

Evita cambios en el backend salvo los estrictamente necesarios para soportar correctamente las métricas semanales y la disponibilidad.

No utilices datos simulados en la implementación final.

7. Validación final

Realiza pruebas de regresión y validación visual en navegador.

Comprueba especialmente:

Vista diaria con el panel lateral expandido y colapsado.

Agenda con uno, dos y varios barberos.

Vista semanal con citas simultáneas de diferentes barberos.

Diferentes duraciones de servicios.

Horarios laborales diferentes entre barberos.

Días cerrados y jornadas sin citas.

Métricas diarias y semanales.

Vista de lista con pocas y muchas citas.

Roles de propietario y barbero.

Escritorio, tablet y móvil.

Modo claro y oscuro.

Compara visualmente el resultado con las tres referencias proporcionadas y verifica que se haya alcanzado la distribución esperada sin perder la identidad de Barvel.

Si no puedes ejecutar alguna validación visual, documéntalo explícitamente y no la consideres aprobada.

Al finalizar, resume los cambios, las decisiones técnicas, las pruebas ejecutadas y cualquier limitación pendiente. No hagas push todavía.

### L2 — Exploration evidence
Parent visually inspected all three supplied PNGs before any source edit. Daily: calendar plus true removable right panel. Weekly: Monday–Sunday columns on shared time axis. List: compact aligned sortable table. Adapt colors/type to existing tokens rather than copying reference colors.
Branch confirmed; preserve pre-existing dirty `resources/views/components/tenant-layout.blade.php` and untracked `app/Http/Controllers/Http/`, `storage/`, Zone.Identifier files. RDD off (clone_local), no native review to start. Scope requires durable tracking to preserve exact visual/functional acceptance across independent backend/frontend work and validation.

### L3 — Implementation contract
T1 and T2 are independent writers with disjoint surfaces. Backend keeps metrics JSON shape, changes values to whole selected view period (day/list selected date, week Monday–Sunday). Metrics ignore service/status presentation filters as before and respect selected barber/access scope. Scheduled+completed busy minutes clipped and unioned per barber/day, divided by summed effective working windows. Frontend consumes authoritative metrics; does not derive weekly occupancy from filtered appointments or scheduled-only busy. Existing days/windows/busy payload suffices for individual availability. No scheduler/controller/security edits planned. UI uses current helpers without changing exact appointmentsFor matching. Risk: item 3 for shared agenda geometry/availability helpers used by existing drag/create interactions; independent verifier required. Forecast advisory only, not a line ceiling.

### L4 — Browser validation boundary
Current capability probe: no chromium/chromium-browser/google-chrome/firefox/playwright executable; npm ls for playwright/@playwright/test/playwright-core/puppeteer/puppeteer-core empty (exit 1); no known browser cache/executable paths; CDP 127.0.0.1:9222 refused (curl exit 7). MCP discovery exposes browser_logs only, no screenshot/navigation tool. No dependencies installed, credentials created or app database seeded. Therefore all actual browser visual checks (daily expanded/collapsed, 1/2/many barbers, weekly overlaps/durations/distinct hours/closed-empty days, list sparse/dense, owner/barber, desktop/tablet/mobile, light/dark) remain NOT VERIFIED. Reference PNGs visually inspected; code/tests cannot substitute for real rendered comparison.

### L5 — Test routing diagnosis and verified override
Initial backend RED attempt did not reach assertions: all7 HTTP tests returned404, so it was not behavior-level RED. Explorer inspected routes/middleware: no host-domain constraints; hypothesis URL path contamination from environment, .env not read. Parent explicit APP_URL=http://localhost APP_ENV=testing php artisan test --compact tests/Feature/TenantAgendaTest.php passed7 tests/54 assertions in502ms without changing application configuration/security/tests. Backend continuation confirms behavior RED in isolated baseline and removes unused metric variables. Baseline JS check initially used unsupported directory argument under Node24 (MODULE_NOT_FOUND); corrected explicit glob node --test tests/js/*.test.js against baseline25760b7 passed18/18. No failing assertions hidden.

### L6 — Frontend integration readback
Initial frontend worker GREEN24/24, scoped diff-check clean. Parent detected necessary corrections before independent verification: globally packed weekly appointment widths obscured fixed barber availability tracks (sole booked barber could cover free barber); fixed per-barber lane positions required. Daily expiredScheduled marker missing; short blocks must expose follow-up without changing geometry/status. Static now-based follow-up should track live zoned clock and historical dates should count past. Desktop header roles lacked semantic table parent/cells and mobile hid all sorting, so preserve mobile sorting via accessible control and use semantic table. Continued same worker/surfaces with exact evidence and required skills. Not accepted as complete yet. No browser render claimed.

### L7 — Integration checks and remaining corrections
Parent agenda JS27/27 pass; npm run build exit0 (Vite8.3.3,1.67sec). Full PHP command APP_URL=http://localhost APP_ENV=testing php artisan test --compact completed (not timeout), exit1:792tests,789passed,2failed,1skipped,6926assertions,29.654sec. Failures BarberTableSortingTest line44 and TenantGridSortingTest line60 expect selected date in sort links; restoring proper date/filter preserving links needed. Verifier informed, no correction started until single integrated findings batch. Existing skip GuestBookingConcurrencyTest requires PostgreSQL scratch schema (sqlite runner).
Broad JS candidate exit1:144tests,141passed,3failed (public-booking-calendar disabled gray expectation#e5e7eb; push-events and pwa-controls ERR_VM_DYNAMIC_IMPORT_CALLBACK_MISSING). Baseline archive initially lacked @vue/reactivity/landing dependencies causing2extra setup failures; attached existing unchanged node_modules, reran and confirmed same3failures (base135tests/132passed). No fixes to unrelated public booking/PWA modules. Exact logs /tmp/gpGGFy8V/gentle-jobs-KhasV8/job-{5,6,8}.log. Initial node directory argument and missing scratch dependencies were diagnosed setup failures, not passing evidence. Browser remains unavailable.

### L8 — Independent verification outcome
Verifier completed one pass: independent Node27/27 pass in isolated candidate. PHP scratch setup failed missing bootstrap/cache; one permitted setup fix then valid compiled-view cache path still missing, so ZERO valid independent PHP verdict. Setup allowance exhausted; no automatic verifier relaunch/re-repair. Independent pass confirms parent reported2date-preserving-sort-link blockers; bounded frontend correction now running, followed by parent public HTTP checks against SQLite memory. No other severe functional finding reported. No source modifications by verifier. All browser visual scenarios remain NOT VERIFIED. Overall verification remains partial, never a fullS1–S8PASS.

### L9 — Final functional verification and accepted limits
Sort-link correction implemented real SSR anchors + reactive date/view/filter URLs + modifier-click native behavior; no dummy HTML/test weakening. Worker RED27/28 missing sortUrl; GREEN28/28. Parent independently reran agenda Node28/28 and HTTP13/13,94assertions. Final whole PHPUnit suite exit0:792tests,791passed,1skipped,6933assertions,29.359sec (job9.log). Skip is existing GuestBookingConcurrencyTest needing PostgreSQL scratch schemas; not run onSQLite. Final extended focused public HTTP regression after accessible metric-period label refinement:23/23,150assertions covering agenda, dashboard, rescheduling, owner/barber sorting. Pint --dirty --format agent exit0; Blade cache compilation exit0; scoped/all diff-check clean. Vite final build exit0,1.24sec (job10.log).
Final broad JavaScript exit1:145tests,142passed,3failed; baseline135tests,132passed,same3failed. Pre-existing failures: public-booking-calendar.test.js disabled-date#e5e7eb expectation; push-events.test.mjs and pwa-controls.test.mjs missing VM dynamic-import callback. No unrelated source/test changes. Source exports/helpers unchanged outside agenda. Independent checker established Node27/27 before bounded link correction; no valid independentPHP verdict because scratch preparation exhausted its one fix. Parent HTTP/fullsuite passes do not retroactively become independentPHP proof.
All requested browser scenarios and rendered comparison against the3references remain NOT VERIFIED: daily expanded/collapsed;1/2/manybarbers; weekly simultaneous appointments/different durations/individual hours/closed+emptydays; daily+weeklymetrics; sparse+dense list; owner/barber; desktop/tablet/mobile; light/dark. Reference PNGs inspected visually before edits, not just existence checks. No browser packages/binaries/CDP/navigation tools available, no dependency installation or secret/DB setup attempted. Code uses existing appearance tokens but actual light/dark rendering not approved. Overall delivery is implemented+functionallychecked with partial visual/independent proof, not fullS1–S8approval.
Risk: item3 — agenda shared geometry/availability/presentation helpers also support existing create/drag/reschedule behavior; existing exact appointment matching retained and tested. No scheduler/permissions/tenant isolation/business rules changed. No dependencies, simulated final data, push, PR or merge. Existing user's dirty layout/untracked files preserved. Frontend coherent slice is463authored source/test diff lines; advisory400 target exceeded slightly to keep common weekly/day/list implementation and regression tests together rather than artificial splitting.
