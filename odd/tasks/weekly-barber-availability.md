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
T1 | S1-S2,S5 | inline | in_progress | Add complete atomic weekly save and appointment-impact confirmation; regression tests. Commit: pending.
T2 | S3-S4,S6 | inline | pending | Build dynamic responsive weekly matrix/cards using current design; interaction tests and build. Commit: pending.
T3 | S1-S6 | independent gentle-ai-verify + parent | pending | Verify tenant/security boundaries, preserved booking behavior, interactions and responsive layout; close evidence. Commit: pending.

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

L2 — Preparation: reference inspected; RDD explicitly off (clone_local), no native review. Existing dirty tenant-layout and unrelated untracked files preserved. .ai/rules absent. design/system.md stale; current source is visual authority, optional sync offered. Risk: item 2 (tenant write authorization), item 3 (existing availability/booking contracts), item 4 (atomic updates and conflict confirmation). Independent verification required. Forecast: ~1000-1400 authored diff lines; backend and UI kept in coherent local work units; publishing not authorized.
