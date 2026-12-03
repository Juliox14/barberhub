# Role-specific operational dashboards
Objective: Implement secure business and personal dashboards using existing Barvel capabilities. Branch: feat/role-dashboards.
Delivery: ask-on-risk, local work-unit commits only; forecast 1,200–1,800 authored lines, backend/UI/verification slices. Checks: PHPUnit, Node, Pint, Blade compilation, Vite, browser. RDD verified off.

## Specs
### S1 — Context and architecture
«Recupera de Engram el contexto relevante del proyecto, decisiones arquitectónicas, convenciones, funcionalidades implementadas y restricciones existentes.»
«Respeta la arquitectura, el stack tecnológico, el design system y las convenciones establecidas.»
«Evita introducir dependencias innecesarias, duplicar lógica o realizar refactorizaciones ajenas al objetivo.»
### S2 — Business dashboard
«Owner/Admin: ¿Cómo está funcionando mi negocio y qué requiere mi atención?»
«Título: «Resumen del negocio».»
«Citas de hoy.» «Ingresos de hoy.» «Ocupación de la jornada.» «Barberos que trabajan hoy.»
«Diferencia los ingresos efectivamente registrados de los ingresos previstos. No presentes el valor de las citas programadas como dinero cobrado.»
«Calcula la ocupación utilizando la disponibilidad efectiva de los barberos, considerando las reglas de negocio existentes.»
«Ordena las citas cronológicamente y prioriza las que requieren atención inmediata.»
«No confundas el estado de una membresía con el estado operativo del barbero.»
«Los estados deben derivarse de información real y no de suposiciones sobre la actividad del usuario.»
«Si no existen incidencias, evita ocupar espacio innecesariamente.»
«No introduzcas datos mock, sistemas de contabilidad improvisados ni gráficas sin respaldo real.»
### S3 — Personal dashboard
«Barber: ¿Cómo será mi jornada y cuál es mi siguiente tarea?»
«El dashboard debe identificarse conceptualmente como «Mi jornada», no como «Resumen del negocio».»
«Todos los datos deben estar limitados al barbero autenticado y a la barbería activa.»
«Esta debe ser la sección visualmente más importante del dashboard.»
«Las acciones deben respetar el ciclo de vida actual de las citas y los permisos del usuario.»
«No mostrar citas de otros barberos sin una autorización explícita.»
«Evita duplicar información innecesariamente entre componentes.»
«Si Google Calendar ya está conectado, muestra su estado o un acceso para gestionar la conexión en lugar de volver a invitar al usuario a conectarlo.»
### S4 — Navigation and capability
«Si un usuario no tiene acceso a una funcionalidad administrativa, no debe renderizarse su componente ni solicitarse innecesariamente su información.»
«No quiero componentes administrativos deshabilitados o bloqueados visualmente para los barberos. Quiero una experiencia diseñada específicamente para ellos.»
«Esta organización es una referencia de UX, no una instrucción para crear rutas o módulos que todavía no existen.»
«Revisa también si existe una duplicación del wordmark de Barvel junto al nombre de la marca y corrígela respetando los assets existentes.»
«Este selector solo debe estar disponible cuando el usuario tenga ambas capacidades.»
«Cambiar de vista no debe modificar el rol, los permisos ni la sesión del usuario.»
### S5 — UI, states, accessibility
«Conserva la paleta de colores oscura y dorada existente.»
«Reutiliza los design tokens, tipografías, iconografía y componentes establecidos.»
«En móviles: Prioriza la próxima cita.»
«Garantiza contraste, navegación por teclado, estados de foco, semántica y legibilidad. No dependas exclusivamente del color para comunicar estados.»
«Diferencia un valor cero real de información no disponible, errores o datos pendientes de cargar.»
«No utilices datos ficticios para rellenar espacios.»
### S6 — Security and domain
«No limites la diferenciación de roles a ocultar componentes en el frontend.»
«Evita que un barbero pueda consultar información administrativa mediante peticiones directas.»
«No confíes en identificadores o roles enviados por el cliente sin validación del servidor.»
«Reutiliza el sistema de autorización existente en lugar de crear uno paralelo.»
«No amplíes silenciosamente los permisos actuales para implementar una funcionalidad visual.»
«Utiliza la zona horaria configurada para cada barbería al determinar la jornada actual.»
«Conserva las funcionalidades existentes que no formen parte del rediseño.»
### S7 — Verification and delivery
«Ejecuta las pruebas existentes, linting, type checking y build según las herramientas del proyecto.»
«Añade pruebas relevantes para la diferenciación de roles, el alcance de los datos, los permisos y los principales estados del dashboard.»
«Corrige los errores introducidos por los cambios antes de finalizar.»
«Evita registrar decisiones especulativas como funcionalidades implementadas.»

## Tasks
- T1 | S1-S3,S5-S7 | backend worker + parent integration | done | dea19ff + 7b93e8d; followup32tests204assertions, parent wiring20tests67assertions; context RED9pass6errors→GREEN15/34assertions; final revalidation T3 pending
- T2 | S2-S5,S7 | frontend worker + parent integration | done | commit pending final T3; job9 build/Blade/Node38 + browser6 pass; job10 wholePHP840pass1skip7220assertions; job11 fullbrowser12pass
- T3 | S1-S7 | parent integration + independent verifier | done | dea19ff/7468ada/7b93e8d/f4e0f15/59d2f42; second visual refinement and final Escape correction 6ca12ff/7494212/29baaae, verification in dashboard-visual-refinement.md T4

## Log
### L1 — Original request
# Rediseño del dashboard de Barvel según el rol del usuario

Quiero que implementes un rediseño integral de la página de inicio de Barvel, diferenciando la experiencia de los usuarios con rol `owner/admin` de los usuarios con rol `barber`.

Actualmente, ambos roles comparten una interfaz demasiado similar, mostrando información administrativa que no es relevante para los barberos y desaprovechando el potencial del dashboard para la gestión diaria del negocio.

## 1. Análisis previo

Antes de implementar:

- Recupera de Engram el contexto relevante del proyecto, decisiones arquitectónicas, convenciones, funcionalidades implementadas y restricciones existentes.
- Inspecciona la implementación actual del dashboard, layouts, sidebar, componentes, servicios, modelos de datos y sistema de permisos.
- Identifica qué componentes pueden reutilizarse y cuáles necesitan refactorización.
- Revisa las funcionalidades que realmente están disponibles actualmente.
- Respeta la arquitectura, el stack tecnológico, el design system y las convenciones establecidas.
- Evita introducir dependencias innecesarias, duplicar lógica o realizar refactorizaciones ajenas al objetivo.

No te limites a generar un plan o una propuesta: ejecuta la implementación.

## 2. Objetivo de UX

Cada dashboard debe responder a las necesidades reales de su usuario:

- **Owner/Admin:** ¿Cómo está funcionando mi negocio y qué requiere mi atención?
- **Barber:** ¿Cómo será mi jornada y cuál es mi siguiente tarea?

La diferenciación debe existir tanto en la interfaz como en el alcance de los datos y las operaciones autorizadas.

## 3. Dashboard para Owner/Admin

Diseña un dashboard administrativo enfocado en la operación diaria de la barbería.

### Encabezado

- Título: «Resumen del negocio».
- Nombre de la barbería.
- Fecha actual en formato legible.
- Estado operativo de la barbería, cuando corresponda.
- Acción principal: «Nueva cita».

Evita mostrar información técnica, identificadores internos o zonas horarias en formato IANA innecesariamente.

### Indicadores principales

Sustituye las tarjetas actuales centradas en membresías por indicadores operativos:

- Citas de hoy.
- Ingresos de hoy.
- Ocupación de la jornada.
- Barberos que trabajan hoy.

Cada indicador debe tener una jerarquía visual clara: título, valor principal y contexto secundario relevante.

Diferencia los ingresos efectivamente registrados de los ingresos previstos. No presentes el valor de las citas programadas como dinero cobrado.

Calcula la ocupación utilizando la disponibilidad efectiva de los barberos, considerando las reglas de negocio existentes.

Si alguno de estos indicadores no puede calcularse correctamente con los datos actuales, no inventes datos ni implementes métricas engañosas. Prioriza los indicadores disponibles y documenta las limitaciones.

### Próximas citas

Implementa una sección con las próximas citas de la barbería que muestre:

- Hora.
- Cliente.
- Servicio.
- Barbero asignado.
- Estado de la cita.
- Acceso a los detalles.
- Acceso a la agenda completa.

Ordena las citas cronológicamente y prioriza las que requieren atención inmediata.

### Equipo de hoy

Reemplaza el listado administrativo de miembros por un resumen operativo del equipo.

Mostrar, según los datos disponibles:

- Nombre y avatar del barbero.
- Horario de trabajo del día.
- Estado operativo.
- Disponibilidad actual.

Contempla estados como:

- Disponible.
- Atendiendo.
- En descanso.
- Fuera de horario.
- Día libre.
- Horario sin configurar.

No confundas el estado de una membresía con el estado operativo del barbero.

Los estados deben derivarse de información real y no de suposiciones sobre la actividad del usuario.

Incluye un acceso a la gestión del equipo o disponibilidad, según los permisos correspondientes.

### Requiere atención

Implementa una sección contextual para situaciones que requieran intervención administrativa:

- Citas pendientes de confirmar.
- Horarios sin configurar.
- Cancelaciones relevantes.
- Solicitudes pendientes.
- Otras incidencias operativas que puedan determinarse con la lógica existente.

Cada elemento debe permitir navegar hacia la funcionalidad correspondiente.

Si no existen incidencias, evita ocupar espacio innecesariamente.

### Ingresos y rendimiento

Si la arquitectura y los datos actuales lo permiten, incorpora un resumen visual de ingresos de los últimos siete días.

Debe ser secundario respecto a la operación diaria.

No introduzcas datos mock, sistemas de contabilidad improvisados ni gráficas sin respaldo real.

## 4. Dashboard para Barber

Implementa una experiencia enfocada exclusivamente en el trabajo personal del barbero.

### Encabezado

- Saludo personalizado utilizando su nombre.
- Nombre de la barbería.
- Fecha actual.
- Estado operativo personal.
- Acción «Nueva cita», únicamente si tiene permisos.

El dashboard debe identificarse conceptualmente como «Mi jornada», no como «Resumen del negocio».

### Indicadores personales

Mostrar:

- Mis citas de hoy.
- Citas completadas respecto al total.
- Mi ocupación.
- Mi horario de trabajo.

Todos los datos deben estar limitados al barbero autenticado y a la barbería activa.

### Tarjeta protagonista: próxima cita

Esta debe ser la sección visualmente más importante del dashboard.

Mostrar, según corresponda:

- Nombre del cliente.
- Servicio contratado.
- Hora de inicio y finalización.
- Duración.
- Precio del servicio, si está autorizado.
- Tiempo restante hasta la cita.
- Estado.
- Acciones disponibles.

Las acciones deben respetar el ciclo de vida actual de las citas y los permisos del usuario.

Por ejemplo: ver detalles, iniciar servicio o completar servicio, únicamente cuando dichas operaciones estén soportadas por el sistema.

La tarjeta debe adaptarse dinámicamente al contexto:

- Antes de comenzar la jornada: primera cita del día.
- Durante un servicio: servicio en curso.
- Entre citas: próxima cita.
- Sin citas pendientes: disponibilidad restante.
- Día libre: próxima jornada laboral, si está disponible.
- Jornada finalizada: resumen del día.

### Mi agenda de hoy

Implementa un listado cronológico de las citas personales del barbero.

Mostrar:

- Hora.
- Cliente.
- Servicio.
- Estado.
- Identificación visual de la próxima cita.
- Acceso a los detalles.

Incluye acceso a la agenda personal completa.

No mostrar citas de otros barberos sin una autorización explícita.

### Progreso de la jornada

Mostrar:

- Citas completadas.
- Citas restantes.
- Barra de progreso.
- Próximo espacio disponible, cuando pueda calcularse correctamente.

Evita duplicar información innecesariamente entre componentes.

### Acciones rápidas personales

Incluye únicamente accesos relevantes y existentes:

- Mi agenda.
- Mis clientes.
- Mis servicios.
- Mi horario.
- Google Calendar.
- Mi perfil.

Estas acciones deben ajustarse a las funcionalidades y permisos realmente implementados.

Si Google Calendar ya está conectado, muestra su estado o un acceso para gestionar la conexión en lugar de volver a invitar al usuario a conectarlo.

## 5. Información que el barbero no debe visualizar

Elimina del dashboard del barbero cualquier información administrativa innecesaria o no autorizada:

- Total de miembros de la barbería.
- Miembros activos e inactivos.
- Total de barberos registrados.
- Listado administrativo del equipo.
- Correos electrónicos y roles de otros miembros.
- Estado administrativo de la barbería.
- Ingresos generales del negocio.
- Métricas globales de rendimiento.
- Configuración operativa general.
- Gestión de membresías.
- Gestión de suscripciones.
- Acciones administrativas no autorizadas.
- Mensajes como «Tu rol no puede administrar la configuración operativa».

Si un usuario no tiene acceso a una funcionalidad administrativa, no debe renderizarse su componente ni solicitarse innecesariamente su información.

No quiero componentes administrativos deshabilitados o bloqueados visualmente para los barberos. Quiero una experiencia diseñada específicamente para ellos.

## 6. Navegación y sidebar

Revisa la navegación actual y adapta su contenido según el rol y los permisos efectivos.

### Owner/Admin

Organización conceptual:

**Operación**
- Inicio.
- Agenda.
- Clientes.
- Equipo.
- Disponibilidad.

**Negocio**
- Servicios.
- Horarios.
- Reportes.
- Marca.
- Configuración.

### Barber

Organización conceptual:

**Mi trabajo**
- Inicio.
- Mi agenda.
- Mis clientes.
- Mis servicios.
- Mi horario.

**Personal**
- Mi rendimiento.
- Mi perfil.

Incluye Google Calendar en una ubicación contextual apropiada.

Esta organización es una referencia de UX, no una instrucción para crear rutas o módulos que todavía no existen.

Utiliza las rutas existentes y conserva la coherencia con la arquitectura actual.

Revisa también si existe una duplicación del wordmark de Barvel junto al nombre de la marca y corrígela respetando los assets existentes.

## 7. Usuarios con doble función

Si el modelo actual permite que un owner/admin también trabaje como barbero, considera incorporar un selector de vista:

- Mi negocio.
- Mi jornada.

Este selector solo debe estar disponible cuando el usuario tenga ambas capacidades.

Cambiar de vista no debe modificar el rol, los permisos ni la sesión del usuario.

Si el modelo actual no soporta esta situación, no fuerces cambios estructurales para incorporarla. Documenta la funcionalidad como una mejora posterior.

## 8. Diseño visual y experiencia de usuario

Mantén la identidad visual premium de Barvel.

- Conserva la paleta de colores oscura y dorada existente.
- Reutiliza los design tokens, tipografías, iconografía y componentes establecidos.
- Utiliza el dorado estratégicamente para acciones principales y elementos prioritarios.
- Mejora la jerarquía tipográfica.
- Reduce los espacios vacíos excesivos.
- Aprovecha mejor el ancho disponible del área principal.
- Evita tarjetas innecesariamente grandes.
- Mantén consistencia en bordes, radios, espaciados y tamaños.
- Elimina textos redundantes, técnicos o excesivamente descriptivos.
- Utiliza estados visuales consistentes y accesibles.
- Evita animaciones excesivas, efectos decorativos innecesarios y una saturación de tarjetas.

El resultado debe sentirse como un producto SaaS profesional, premium, moderno y funcional, no como un dashboard administrativo genérico.

### Distribución sugerida para Owner/Admin

1. Encabezado y acción principal.
2. Fila de indicadores operativos.
3. Próximas citas y equipo de hoy.
4. Ingresos y elementos que requieren atención.

### Distribución sugerida para Barber

1. Encabezado personalizado.
2. Indicadores personales compactos.
3. Tarjeta protagonista de próxima cita.
4. Agenda personal y progreso de la jornada.
5. Acciones rápidas.

Adapta esta distribución a los breakpoints y patrones responsivos del proyecto.

## 9. Responsive design y accesibilidad

Garantiza una experiencia adecuada en:

- Desktop.
- Laptop.
- Tablet.
- Dispositivos móviles.

Presta especial atención a la experiencia móvil del barbero, ya que probablemente utilizará el sistema durante su jornada laboral.

En móviles:

- Prioriza la próxima cita.
- Mantén las acciones principales fácilmente accesibles.
- Evita desplazamientos horizontales.
- Utiliza áreas táctiles adecuadas.
- No sobrecargues la pantalla con indicadores.
- Adapta los listados sin perder información esencial.

Garantiza contraste, navegación por teclado, estados de foco, semántica y legibilidad. No dependas exclusivamente del color para comunicar estados.

## 10. Estados de interfaz

Implementa correctamente:

- Loading states.
- Skeletons coherentes con el contenido final.
- Empty states.
- Error states.
- Barberías recién creadas.
- Barberías sin barberos.
- Jornadas sin citas.
- Barberos sin horario configurado.
- Días libres.
- Jornadas finalizadas.
- Integraciones no conectadas.
- Datos parcialmente disponibles.

Los estados vacíos deben ser compactos, claros y accionables cuando corresponda.

Diferencia un valor cero real de información no disponible, errores o datos pendientes de cargar.

No utilices datos ficticios para rellenar espacios.

## 11. Seguridad, permisos y multi-tenancy

Este apartado es crítico.

No limites la diferenciación de roles a ocultar componentes en el frontend.

- Revisa las políticas de autorización existentes.
- Respeta el aislamiento entre barberías.
- Valida el alcance de las consultas en el backend.
- Evita que un barbero pueda consultar información administrativa mediante peticiones directas.
- Restringe los datos personales a las entidades que el usuario esté autorizado a consultar.
- Verifica los permisos de cada operación.
- Diferencia los permisos de owner y admin cuando corresponda.
- Evita descargar datos sensibles que posteriormente se oculten en el frontend.
- No confíes en identificadores o roles enviados por el cliente sin validación del servidor.
- Reutiliza el sistema de autorización existente en lugar de crear uno paralelo.

Verifica especialmente que un usuario no pueda acceder a datos de otra barbería ni a citas ajenas sin autorización.

No amplíes silenciosamente los permisos actuales para implementar una funcionalidad visual.

## 12. Calidad de implementación

- Mantén una separación clara de responsabilidades.
- Extrae componentes reutilizables cuando tenga sentido.
- Comparte componentes visuales entre dashboards sin compartir datos que no correspondan.
- Evita construir un único componente gigante con múltiples condicionales por rol.
- Separa la composición de los dashboards administrativos y personales.
- Reutiliza la lógica de negocio existente.
- Evita consultas redundantes, problemas N+1 y overfetching.
- Respeta las reglas de manejo de fechas y zonas horarias del proyecto.
- Utiliza la zona horaria configurada para cada barbería al determinar la jornada actual.
- Conserva las funcionalidades existentes que no formen parte del rediseño.
- No dejes código muerto, imports sin utilizar, mocks, placeholders o TODOs innecesarios.

## 13. Validación y criterios de aceptación

Considera completada la implementación cuando:

- Owner/Admin visualiza un dashboard orientado a la gestión del negocio.
- Barber visualiza un dashboard orientado a su jornada personal.
- Barber no recibe ni visualiza información administrativa no autorizada.
- Los indicadores utilizan datos reales.
- La próxima cita se determina correctamente.
- Las acciones respetan los permisos y estados existentes.
- La navegación está adaptada al usuario.
- Los estados vacíos, de carga y error funcionan correctamente.
- La interfaz es responsive y accesible.
- Se conserva la identidad visual de Barvel.
- No se introducen regresiones en las funcionalidades existentes.
- Las validaciones de seguridad y aislamiento entre barberías funcionan correctamente.

Ejecuta las pruebas existentes, linting, type checking y build según las herramientas del proyecto.

Añade pruebas relevantes para la diferenciación de roles, el alcance de los datos, los permisos y los principales estados del dashboard.

Corrige los errores introducidos por los cambios antes de finalizar.

## 14. Persistencia del contexto en Engram

Al finalizar, registra en Engram:

- Decisiones arquitectónicas relevantes.
- Cambios en la composición de los dashboards.
- Componentes nuevos o refactorizados.
- Decisiones sobre permisos y alcance de datos.
- Patrones de UI/UX establecidos.
- Definiciones de las métricas implementadas.
- Limitaciones detectadas.
- Funcionalidades pospuestas.
- Resultados de las validaciones realizadas.

Evita registrar decisiones especulativas como funcionalidades implementadas.

## 15. Entrega final

Implementa los cambios directamente en el proyecto.

Al terminar, proporciona un resumen de:

1. Cambios realizados.
2. Diferencias entre ambos dashboards.
3. Archivos y componentes principales modificados.
4. Cambios de seguridad y autorización.
5. Pruebas y validaciones ejecutadas.
6. Limitaciones reales encontradas.
7. Mejoras pendientes que requieran funcionalidades todavía no implementadas.

Toma decisiones autónomas de implementación basándote en el contexto de Engram y el código existente.

Prioriza una implementación funcional, segura, mantenible y visualmente pulida sobre una implementación superficial que únicamente simule las funcionalidades.

No quiero únicamente un cambio estético. Quiero que la experiencia de inicio de Barvel evolucione de un dashboard administrativo genérico a una experiencia especializada según las responsabilidades de cada usuario.

### L2 — Verified preparation and implementation decisions
- FINAL closure after authorized second visual refinement: all847PHP tests passed with7,359assertions,1pre-existing PostgreSQL-only skip;38Node and36Playwright passed, Vite/Blade/Pint/diffchecks passed. Independent corrected-candidate verifier55focusedtests/427assertions, no severe blocker. Mobile/tablet Escape defect fixed with dialog-visible priority and opener focus restoration in29baaae. Actual desktop/mobile scenarios and768/1280 layouts inspected against userreferences; one visual correction/confirmation. No pending runnable feature work. Original user's Calendarh12 edit remains uncommitted/unchanged; unrelated untracked files untouched. NativeRDD stayed off. Full final evidence, failed attempts/diagnoses, local commits and limitations in odd/tasks/dashboard-visual-refinement.md.
- New human second visual-refinement request supersedes final presentation closure; canonical followup odd/tasks/dashboard-visual-refinement.md contains full exact new request/specs. Source stable base in59d2f42, preserved user h12 icon diff. WholePHP840pass1skip7220assertions/Node38/build/Blade pass and browser16pass preceded stronger Escape check; latestjob13 12pass4fail reveals missing Escapehandler. Original T3 final closure carried forward into refinementT4, not marked complete or silently skipped.
- Final corrected job9 EXIT0: Vite build/Blade cache/Node38/38/dashboardbrowser6/6; job10 EXIT0:841total840pass1skip7220assertions; job11 EXIT0:wholebrowser12/12 (dashboard+existingweekly both desktop/mobile). Deep-link lifecycle fix committedf4e0f15 (13authored diff lines).
- Parent added explicit tablet768/laptop1280 acceptance for both roles, menu access/collapsed sidebar/nooverflow and saved screenshots. Verification-only cases after implementation have no meaningfulRED; no behavior change or historicalRED invented. Job12 wholebrowser16 cases running; final UI commit preserves preexistingh12 dirtydiff via index-only snapshot exclusion.
- Restored existing canViewCustomers-authorized barber link as Mis clientes; connectedCalendar only when connected_at exists, reconnect/revoked token keeps connect prompt. Actual focused broad67tests474assertionspass, no privileges widened. Owner price assertion scoped hero.
- Browser detail failure rootcause proven: appointment query/authorizedrow present but synchronous Alpine init dispatched drawer event before child .window listener. Parent adds nextTick deferral; regression updates actual timing mock, RED33pass1fail→GREEN34/34 +syntax/diffpass. No check weakened; worker stopped before unauthorized edit and parent owned correction.
- Jobs9(build/Blade/Node/browser) and10(fullPHP) launched after changed fixes; final outcomes pending.
- Job7 EXIT1: build/Blade/Node38 passed, browser2passed4failed; real refresh loading/failure/retry now passes bothviewports. Remaining owner price locator ambiguous hero/list, barber detail heading not found (diagnose actual drawer, not remove check). Job8 EXIT1:841tests835passed5failed1skip; missing existing authorized barber customer nav (2fail), changed connected/reconnect Calendar presentation (3fail). Frontend continuation mx5tnot5 to restore canViewCustomers link and preserve needsReconnect state, update only intentional copy assertions and diagnose drawer. No blind retries.
- Independent UI source pass17PHP149assertions+4Node with no detected defect was bounded, did not catch broad-suite customer regression; full-suite outcome remains authoritative.
- Sidebar/refresh correction delivered: actual groups and Mi agenda/Mi perfil existing route; connected Calendar modal state; preserved h12 userdiff. Root cause of hidden loading: closure mutated rawstate bypassing Alpine proxy; methods now use this. Proxy regression intendedRED→GREEN4Node; PHP17tests149assertionspass. Scoped browser ambiguous selectors without weakening assertions.
- Final integrated jobs7(build/Blade/Node/browser),8(fullPHP) launched on fixed source; independent UI shared-scope verifier mx5tm8fp running. Await observed outcomes before closure.
- Independent changed-scope verification mx5tj4dx PASS:29tests126assertionsEXIT0; no new defect. Checked null-vs0, effective occupancy, real personal day states and manager-own links. Prior43tests280assertions unchanged boundary evidence remains. Browser/sidebar/refresh still pending final proof; no broad visual claim.
- Parent inspected desktop owner failure screenshot and mobile barber failure screenshot: role compositions and mobile hero priority visible; original sidebar grouping insufficient and frontend continuation addresses it. Failure artifacts are not a browser pass.
- Context followup delivered actual next_empty_title/next_context for configured before/current/free/off/afterday/unconfigured states and manager-own agenda filtering. Genuine RED9pass6missing-field errors→GREEN15tests34assertions; focused32/204. Parent wired empty hero title and interval label, removed redundant headerstate; parent20tests67assertionsEXIT0.
- Context backend work unit7b93e8d (246authored diff lines). Source total slices1065 before UI; no publishing authorized; full final revalidation pending.
- Parent inspected actual failed mobile screenshot (hero precedes KPIs, no horizontal content loss visible); found redundant Horario sin configurar repeated in header, removed duplicate. No broad visual pass claimed while browser fails.
- Reopened T1 for original required empty-hero contexts (off/nextworkingday, remaining availability, completed day) and manager personal agenda filter; bounded backend followup mx5t8534. Frontend sidebar/refresh followup active. Both disjoint; final verification rerun required.
- Parent fullPHP job5 EXIT0: 833total832passed1skipped7179assertions. Skip GuestBookingConcurrencyTest requires PostgreSQL scratch schemas (current SQLite), unchanged limitation. Independent verifier43passed280assertionsEXIT0 no severe finding, bounded review not every metric/UI branch and no visual proof.
- Deep-link work unit committed7468ada (84authored lines), review slice afterdea19ff; no push. Parent browser job6 EXIT1 six failures: owner/team and personal/customer selectors ambiguous due duplicate headings; refresh loading remained hidden both viewports. Frontend follow-up worker mx5t5qqq authorized precise sidebar completion plus locator fixes and actual refresh diagnosis, no skipped/weakened assertion. Final browser rerun pending changed fix, not blind retry.
- UI worker delivered business/personal compositions, permission navigation, real guarded manual refresh/skeleton/error/retry, browser fixtures. Focused presentation18tests78assertions passed; Node refresh4/4 intended missing-moduleRED observed; historical PHP presentation RED env-contaminated, disclosed.
- Parent integrated build job4: npm run build + php artisan view:cache + all Node38/38 + diffcheck EXIT0. FullPHP job5, rolebrowser job6 desktop/mobile and independent verifier mx5t3q40-6-qqqr running. Browser/build not yet claimed beyond observed passes.
- Backend unit committed dea19ff (763 authored diff lines); cohesive scoped data service/tests exceeds advisory400; preserve as risk-item2 unit. Slice boundary dea19ff; ask-on-risk only when publishing, no push authorized. Parent detail URL assertion intended RED1fail then GREEN8PHP/20assertions + Node34/34; Pint/diff pass. Worker reports valid pre-implementation backend RED unavailable (original environment404 discovered after implementation), no fabricated historical TDD proof.
- Agenda detail subunit delivered: intended RED33pass1fail then GREEN34/34 Node + syntax. appointment positive id resolves only within already-authorized loaded rows, missing/foreign inert, no fetch or reopening after refresh. Backend/front notified to integrate row URLs and labels; final browser validation pending.
- T3 bounded integration worker adds existing agenda drawer selection via appointment query, only selecting a row present in already-authorized data. No API/permission expansion; malformed/foreign ids inert. Dashboard URLs/labels integrated after workers return. Required by original access-to-details specification, not new product scope.
- Corrected-env existing-suite run overlapped worker writes: 815 tests811passed3failed1skipped6976assertions. Only failures: TenantDashboardAgendaTest legacy owner output and TenantDashboardFlowTest legacy role copy/business title for barber. Frontend authorized to update these presentation expectations while preserving tenant/creation coverage; final suite rerun required.
- PHP baseline incident: 825 tests,102 passed,713 failures,9 errors,1 skip,5 risky. Proven local app.url=localhost (no scheme) creates GET http://localhost/localhost/barbershops/...; temporary subclass without exception handling isolated cause. Same existing empty-agenda test with APP_URL=http://localhost passes1/5assertions. Use explicit APP_URL=http://localhost for tests, never edit environment files or weaken tests. JS baseline30/30 passed.
- Engram context/search recovered prior agenda, tenancy and weekly availability decisions; current explorer mapped implementation. .ai/rules absent. RDD reads off (clone-local and global), no native review lifecycle.
- Existing local tenant-layout change enlarges Google icon h-12 w-12. Preserve it. Preserve unrelated untracked files, never stage them.
- Money consists solely of appointment price snapshots; no payment ledger. Omit collected-revenue metric/chart, explicitly disclose absence. Do not label completed appointments as paid.
- Existing appointment states scheduled/completed/cancelled/no_show only. Scheduled time overlap can indicate “Cita en horario” rather than claiming actual service started. No confirmation/start routes.
- Reuse availability intersection semantics and tenant-local wall-clock appointment storage, but avoid TenantAgenda::build overfetch of all customers/services/events just for dashboard metrics.
- No production design artboards: user requests direct implementation, gentle-design skill explicitly excludes production code; use current dark/gold production tokens rather than public-booking design/system.md extraction.
- Dual capability must be checked from active linked Barber and manager membership; server selects scope, never trust incoming barber_id/role. Preserve existing operations and module gates.
- Independent writer units: backend/controller/new support + PHP tests; frontend dashboard compositions/layout and browser tests. Advisory ~400 authored lines per local work unit, never cut required verification to fit. Independent verifier required: Risk item 2 (authorization), item 3 (shared navigation).
