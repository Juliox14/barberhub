# Barvelio commercial rebrand
Branch: `chore/rebrand-barvelio`; base: `9e7012c4c417059fee2353c33417799f804dd019`; isolated worktree: `/home/juliox/proyectos/barvelio-rebrand`; canonical memory project: `barberhub`.
Delivery: local work-unit commits, `ask-on-risk` for future publishing (not authorized); forecast 350–650 product/test/doc changed lines plus this verbatim request log. RDD: off (clone-local); PHPUnit/Node/Vite; no dependency upgrades.

## Specs
S1. "Nombre comercial: Barvelio." "Nombre del futuro repositorio: barvelio." "Nombre de la futura carpeta raíz: barvelio." "BarberHub es el nombre anterior del mismo proyecto." "No se trata de una nueva aplicación ni de una nueva arquitectura."
S2. "No quiero un reemplazo global indiscriminado de cadenas de texto." "Centraliza el nombre comercial mediante los mecanismos de configuración existentes cuando sea razonable, evitando cadenas de texto duplicadas innecesariamente." "No inventes un nuevo dominio. La configuración del dominio debe mantenerse independiente del nombre comercial."
S3. "Apruebo conservar los identificadores heredados cuando su modificación pueda afectar la compatibilidad o continuidad operativa." "Esto incluye: - Cookies de sesión. - Prefijos de caché y Redis. - Claves de almacenamiento del navegador. - Identidad de la PWA. - Identificadores de Docker y PostgreSQL. - IDs y credenciales de servicios externos. - Identidad persistente de Engram." "No modifiques migraciones previamente ejecutadas."
S4. "Conserva intacta la rama feat/public-cinematic-landing y todos sus cambios pendientes, incluyendo archivos sin seguimiento." "No ejecutes stash, reset, clean ni commits indiscriminados sobre el trabajo pendiente." "No incorpores funcionalidades incompletas de la landing a main." "Define cómo se integrarán posteriormente los cambios de marca en la rama de la landing."
S5. "A diferencia de la propuesta inicial, quiero renombrar BARBERHUB_CONTEXT.md a BARVELIO_CONTEXT.md." "Realiza este cambio de manera atómica junto con la actualización de todas las referencias vigentes que dependan de ese archivo." "Conserva las referencias históricas cuando sean necesarias para la trazabilidad." "No reescribas registros ODD anteriores, mensajes de commits ni decisiones históricas."
S6. "Conserva la identidad persistente actual del proyecto en Engram." "El identificador interno barberhub puede mantenerse indefinidamente si esto garantiza la continuidad del conocimiento acumulado." "Registra Barvelio como el nuevo nombre comercial del mismo proyecto." "No crees una identidad de memoria independiente ni elimines observaciones anteriores."
S7. "No generes logos, favicons ni recursos gráficos provisionales por tu cuenta." "Prepara el inventario de activos que necesitaré proporcionar y sus requisitos técnicos." "La incorporación de los nuevos recursos gráficos será una unidad de trabajo independiente."
S8. "No modifiques pruebas únicamente para conseguir resultados exitosos." "Reproduce también npm run build en un entorno donde los enlaces de las dependencias se conserven correctamente." "No mezcles correcciones ajenas al rebranding sin mi autorización."
S9. "Yo realizaré personalmente: - El renombrado del repositorio de GitHub. - La actualización del remote. - El renombrado de la carpeta raíz. - Los cambios administrativos en servicios externos. - La configuración definitiva del dominio." "No ejecutes estas acciones." "El cambio de dominio y el despliegue en producción deben tratarse de manera independiente al rebranding del código."
S10. "Mantén las unidades de trabajo pequeñas, verificables y reversibles." "Documenta las referencias técnicas que permanezcan y su justificación." "No elimines contenedores, volúmenes ni bases de datos." "No ejecutes docker compose down -v."
S11. "Comprueba: - Pruebas automatizadas. - Compilación del frontend. - Configuración de Laravel. - Funcionamiento de rutas. - Autenticación. - Aislamiento multi-tenant. - Integraciones externas. - Manifest y service worker. - Referencias residuales al nombre anterior." "No consideres automáticamente un fallo cualquier referencia restante a BarberHub. Algunas pueden ser necesarias por compatibilidad o trazabilidad histórica."
S12. "Empieza la implementación planeada"

## Tasks
T1 [S1-S3,S8,S10-S12] backend/config compatibility and notifications/Calendar brand; route: scoped worker (context backstop; independent backend unit); Risk: item 3 (shared configuration contracts); status: done (parent 42/42, integrated PHP 738 pass/1 skip, independent 74/74); commit: 5d0efd5.
T2 [S1-S4,S7-S8,S10-S12] main-based Blade/JS/PWA commercial identity; route: scoped worker (context backstop; disjoint frontend unit); Risk: item 3 (shared frontend/PWA contracts); status: done (parent and independent Node 27/27; final build passed; baseline-only full Node failures documented); commit: 663716a.
T3 [S1-S2,S4-S10,S12] atomic current-context rename and operator/asset/retained-reference documentation; route: parent inline (understood documentation); status: done (context rename and current references committed atomically; operator/asset/compatibility guide verified); commit: 5d0efd5.
T4 [S1-S12] integrated functional checks, one independent high-risk verifier and residual audit; route: parent + gentle-ai-verify; status: blocked (global suite not all green: two pre-existing VM harness failures explicitly outside this unit; PostgreSQL/device/live checks remain deferred manual gates); commits: 6a6625a (scope), 5d0efd5 (backend/context), 663716a (frontend/PWA); verification record: final documentation commit.

## Log
L1. Original request (verbatim):

Hola.

Necesitamos iniciar un proceso de rebranding integral del proyecto.

A partir de ahora, el nombre comercial oficial de BarberHub será **Barvelio**.

El objetivo es realizar esta transición de manera controlada, segura y consistente, sin introducir regresiones, romper funcionalidades existentes ni comprometer la arquitectura del sistema.

No quiero un reemplazo global indiscriminado de cadenas de texto.

## 1. Auditoría inicial

Antes de modificar cualquier archivo, realiza una auditoría exhaustiva del repositorio para identificar todas las referencias relacionadas con el nombre anterior, incluyendo sus posibles variantes:

- BarberHub
- Barberhub
- barberhub
- BARBERHUB
- barber-hub
- barber_hub
- Barber Hub

Identifica también referencias a antiguos dominios, nombres de paquetes, identificadores y rutas que dependan de la marca anterior.

Inspecciona, cuando corresponda:

- Código fuente del backend y frontend.
- Componentes, vistas y layouts.
- Landing page.
- Paneles administrativos.
- Pantallas de autenticación.
- Traducciones.
- Archivos de configuración.
- Variables de entorno y archivos de ejemplo.
- Composer y NPM.
- Manifest y service worker de la PWA.
- Metadatos SEO y Open Graph.
- Plantillas de correo electrónico.
- Notificaciones.
- Documentación técnica.
- README.
- Archivos de contexto para agentes.
- Skills específicas del proyecto.
- Memoria persistente y registros de decisiones arquitectónicas.
- Scripts de automatización.
- Configuraciones de CI/CD.
- Docker y configuraciones de despliegue, si existen.
- Pruebas automatizadas.
- Integraciones con servicios externos.

## 2. Clasificación de referencias

Clasifica cada referencia encontrada en una de las siguientes categorías:

**A. Identidad comercial**

Referencias visibles para usuarios que pueden actualizarse con bajo riesgo.

**B. Configuración técnica**

Referencias relacionadas con configuraciones internas que requieren analizar sus dependencias antes de modificarse.

**C. Identificadores persistentes**

Referencias relacionadas con bases de datos, sesiones, cookies, caché, almacenamiento, colas, namespaces, identificadores de aplicaciones y otros elementos cuyo cambio podría afectar la compatibilidad.

**D. Dependencias externas**

Referencias relacionadas con GitHub, OAuth, Google Calendar, proveedores de correo, Stripe, dominios, infraestructura y servicios de terceros, cuando existan.

**E. Referencias históricas**

Migraciones antiguas, changelogs, registros de decisiones y documentación histórica que deban conservarse para mantener la trazabilidad.

Para cada referencia, determina si debe actualizarse, conservarse temporalmente o migrarse mediante un procedimiento específico.

## 3. Convenciones de nomenclatura

Utiliza las siguientes convenciones cuando corresponda:

- Nombre comercial: `Barvelio`
- Identificadores en minúsculas: `barvelio`
- Constantes: `BARVELIO`
- Directorio del proyecto: `barvelio`
- Repositorio de GitHub: `barvelio`

No asumas que todos los identificadores técnicos deben cambiar inmediatamente.

Centraliza el nombre comercial mediante los mecanismos de configuración existentes cuando sea razonable, evitando cadenas de texto duplicadas innecesariamente.

No inventes un nuevo dominio. La configuración del dominio debe mantenerse independiente del nombre comercial.

## 4. Protección de funcionalidades existentes

Presta especial atención a no comprometer:

- Aislamiento de datos entre tenants.
- Autenticación y autorización.
- Sesiones existentes.
- Gestión de citas.
- Integración con Google Calendar.
- Credenciales y callbacks OAuth.
- Procesamiento de colas y tareas programadas.
- Notificaciones y correos electrónicos.
- Instalación y actualización de la PWA.
- Caché y almacenamiento local.
- Bases de datos y datos existentes.
- Integraciones de pagos, si existen.
- Compatibilidad con entornos de desarrollo y producción.

No modifiques migraciones previamente ejecutadas.

No renombres tablas, bases de datos, claves persistentes o identificadores externos únicamente por motivos estéticos.

Si algún cambio requiere una migración de datos, una transición de compatibilidad o una intervención manual, documéntalo y solicita aprobación antes de realizarlo.

## 5. Cambios que realizaré manualmente

Yo me encargaré personalmente de:

- Renombrar la carpeta raíz del proyecto.
- Renombrar el repositorio de GitHub.
- Actualizar el remote de Git cuando corresponda.
- Realizar cambios en plataformas externas que requieran acceso administrativo.

No ejecutes estos cambios por tu cuenta.

Identifica las dependencias que podrían verse afectadas por estas acciones y proporciona los pasos que deberé seguir, incluyendo el orden recomendado.

## 6. Estrategia de implementación

Utiliza el workflow de desarrollo y las skills disponibles en Gentle AI que sean pertinentes para esta tarea.

Antes de implementar:

1. Comprueba el estado actual de Git.
2. Identifica cambios pendientes y evita sobrescribir trabajo existente.
3. Analiza la arquitectura y las convenciones actuales.
4. Establece una línea base de pruebas.
5. Genera un plan de implementación dividido en unidades de trabajo pequeñas y verificables.
6. Define los riesgos, dependencias y procedimientos de rollback.

Propón una rama específica para el rebranding.

No mezcles este trabajo con nuevas funcionalidades, refactorizaciones innecesarias o correcciones no relacionadas.

## 7. Validación posterior

Una vez autorizada la implementación, cada unidad de trabajo deberá incluir las verificaciones correspondientes.

Comprueba:

- Pruebas automatizadas.
- Compilación del frontend.
- Configuración de Laravel.
- Funcionamiento de rutas.
- Autenticación.
- Aislamiento multi-tenant.
- Integraciones externas.
- Manifest y service worker.
- Referencias residuales al nombre anterior.

No consideres automáticamente un fallo cualquier referencia restante a BarberHub. Algunas pueden ser necesarias por compatibilidad o trazabilidad histórica.

Documenta y justifica las referencias que deban conservarse.

## 8. Actualización del conocimiento del proyecto

Actualiza los documentos de contexto y, cuando corresponda, la memoria persistente de los agentes para establecer que:

- Barvelio es el nombre comercial oficial.
- BarberHub es el nombre anterior del mismo proyecto.
- No se trata de un proyecto nuevo.
- Se conservan la arquitectura, funcionalidades, historial y decisiones técnicas existentes.

Mantén la trazabilidad histórica y evita duplicar el conocimiento del proyecto bajo dos identidades independientes.

## 9. Entregable inicial

Por ahora, realiza únicamente la fase de descubrimiento y planificación.

Entrégame:

- Inventario de referencias encontradas.
- Clasificación de referencias.
- Análisis de impacto.
- Riesgos identificados.
- Plan de implementación por fases.
- Archivos y componentes afectados.
- Cambios que requieren mi intervención manual.
- Estrategia de validación.
- Estrategia de rollback.

No modifiques todavía el código fuente ni ejecutes cambios destructivos.

Espera mi aprobación explícita antes de comenzar la implementación.

L2. User clarification and Phase 0 authorization (verbatim):

Apruebo el plan general de rebranding de BarberHub a Barvelio, con las siguientes precisiones y ajustes.
- Nombre comercial: Barvelio.
- Nombre del futuro repositorio: barvelio.
- Nombre de la futura carpeta raíz: barvelio.
- BarberHub es el nombre anterior del mismo proyecto.
- No se trata de una nueva aplicación ni de una nueva arquitectura.
La landing page cinematográfica todavía está lejos de estar terminada. No quiero esperar a finalizarla para iniciar el rebranding.

Quiero suspender temporalmente su desarrollo, completar la transición a Barvelio y posteriormente retomar la landing utilizando la nueva identidad comercial.

Para ello:
- Conserva intacta la rama feat/public-cinematic-landing y todos sus cambios pendientes, incluyendo archivos sin seguimiento.
- Utiliza preferentemente un git worktree independiente para aislar el rebranding.
- Determina cuál es la base más adecuada para crear la rama chore/rebrand-barvelio.
- No ejecutes stash, reset, clean ni commits indiscriminados sobre el trabajo pendiente.
- No incorpores funcionalidades incompletas de la landing a main.
- Identifica anticipadamente posibles conflictos entre los archivos modificados por la landing y los que modificará el rebranding.
- Define cómo se integrarán posteriormente los cambios de marca en la rama de la landing.
- Considera las implicaciones de utilizar múltiples worktrees sobre Docker Compose, PostgreSQL, variables de entorno, MCP y Engram.
- Evita crear una identidad de memoria independiente para el worktree.
Una vez completado y validado el rebranding, retomaremos el desarrollo de la landing page con la identidad de Barvelio.

Presenta la estrategia concreta durante la Fase 0 antes de crear el worktree o modificar las ramas.

El resto de las instrucciones y restricciones del plan de rebranding permanece vigente.
Antes de cualquier renombrado de la carpeta:
- Identifica el nombre efectivo del proyecto Docker Compose.
- Identifica el contenedor PostgreSQL existente.
- Identifica el nombre físico del volumen y sus puntos de montaje.
- Determina cómo preservar la vinculación con el volumen después de renombrar el directorio.
- Prepara un procedimiento de respaldo y restauración verificable.
- Propón una configuración estable que no dependa del nombre de la carpeta.
No elimines contenedores, volúmenes ni bases de datos.

No ejecutes docker compose down -v.
Conserva la identidad persistente actual del proyecto en Engram.

El identificador interno barberhub puede mantenerse indefinidamente si esto garantiza la continuidad del conocimiento acumulado.

Registra Barvelio como el nuevo nombre comercial del mismo proyecto.

No crees una identidad de memoria independiente ni elimines observaciones anteriores.

Identifica las configuraciones de MCP, Gentle Shell, Pi y demás herramientas que dependan de la ruta absoluta actual.

Prepara un procedimiento para verificar su funcionamiento después del renombrado manual.
A diferencia de la propuesta inicial, quiero renombrar BARBERHUB_CONTEXT.md a BARVELIO_CONTEXT.md.

Realiza este cambio de manera atómica junto con la actualización de todas las referencias vigentes que dependan de ese archivo.

Conserva las referencias históricas cuando sean necesarias para la trazabilidad.

No reescribas registros ODD anteriores, mensajes de commits ni decisiones históricas.
Apruebo conservar los identificadores heredados cuando su modificación pueda afectar la compatibilidad o continuidad operativa.

Esto incluye:
- Cookies de sesión.
- Prefijos de caché y Redis.
- Claves de almacenamiento del navegador.
- Identidad de la PWA.
- Identificadores de Docker y PostgreSQL.
- IDs y credenciales de servicios externos.
- Identidad persistente de Engram.
No buscamos eliminar absolutamente todas las referencias a BarberHub, sino completar una transición comercial segura.

Documenta las referencias técnicas que permanezcan y su justificación.
Investiga de manera aislada los dos fallos JavaScript identificados durante la auditoría.

Determina si corresponden a problemas del entorno de pruebas o defectos reales.

No modifiques pruebas únicamente para conseguir resultados exitosos.

Reproduce también npm run build en un entorno donde los enlaces de las dependencias se conserven correctamente.

No mezcles correcciones ajenas al rebranding sin mi autorización.
Todavía estoy trabajando en la identidad gráfica definitiva de Barvelio.

No generes logos, favicons ni recursos gráficos provisionales por tu cuenta.

Prepara el inventario de activos que necesitaré proporcionar y sus requisitos técnicos.

La incorporación de los nuevos recursos gráficos será una unidad de trabajo independiente.
Yo realizaré personalmente:
- El renombrado del repositorio de GitHub.
- La actualización del remote.
- El renombrado de la carpeta raíz.
- Los cambios administrativos en servicios externos.
- La configuración definitiva del dominio.
No ejecutes estas acciones.

El cambio de dominio y el despliegue en producción deben tratarse de manera independiente al rebranding del código.
Autorizo comenzar la Fase 0 de preparación y compatibilidad.

Utiliza los workflows, agentes especializados y skills pertinentes de Gentle AI, respetando las reglas de ODD y los mecanismos de revisión disponibles.

Mantén las unidades de trabajo pequeñas, verificables y reversibles.

No avances todavía a las fases de implementación comercial hasta completar la Fase 0 y presentarme:
- Estado de los cambios pendientes.
- Identidad efectiva de Docker Compose.
- Volumen PostgreSQL que debe preservarse.
- Contratos técnicos que deben permanecer estables.
- Estrategia de continuidad de Engram.
- Resultado de la investigación de los fallos JavaScript.
- Plan actualizado de implementación.
- Checklist exacto de mis intervenciones manuales.
Solicita mi aprobación antes de ejecutar cambios de riesgo o iniciar la siguiente fase.

L3. Docker readiness (verbatim): "Ya funciona". Subsequent UI authorization: create ONLY `/home/juliox/proyectos/barvelio-rebrand`, branch `chore/rebrand-barvelio`, from verified main; created and registered successfully. No commercial implementation was authorized by that UI selection.

L4. Implementation authorization (verbatim): "Empieza la implementación planeada". This supersedes the implementation pause, not the explicit exclusions above.

L5. Phase 0 evidence: main/origin-main `9e7012c`, landing `6084fa4`; preserve dirty guest/lang/deleted guide and untracked original files. Docker project `barberhub`, container `barberhub-postgres`, physical volume `barberhub_barberhub-postgres-data`, mount `/var/lib/postgresql/data`, Compose origin `/mnt/c/Proyectos/BarberHub/docker-compose.yml`. No Docker/config/data lifecycle changes in this implementation. Backup and restore remain procedures, not executed evidence.

L6. Baseline: PHP 734 passed/1 PostgreSQL-only concurrency skipped (735 total, 6361 assertions) in isolated landing-based copy. Main baseline must be observed independently. Node 38 total/36 passed/2 failed: push-events and pwa-controls harnesses lack VM dynamic-import callback for pwa.js:1. Do not fix them here. npm build passed with symlinks preserved. Historical child incident generated original `public/build`; no prior snapshot, no rollback; do not repeat.

L7. Runtime and routing: RDD verified off via native mode status. Engram package read authorized narrowly; `engram hook resolve-hook-project` (no writes) and `mem_current_project(cwd=worktree)` both resolve project `barberhub` and original project path. Two disjoint writer units T1/T2 are context-backstop/parallelism routed; parent owns docs/T3 and final verification/T4. No feature code before this document and its Engram mirror exist. Protected environment files remain inaccessible: do not retry or bypass; document manual APP_NAME/MAIL_FROM_NAME and effective-prefix preflight.

L8. Main-only baseline observed before source writes: php artisan test --compact exit0, 733 total/732 passed/1 skipped/6349 assertions; npm run build exit0; Node38 total/36 passed/2 known VM harness failures exit1. Logs /tmp/barvelio-main-baseline-wWN2XB. Runtime dependencies copied independently with symlinks preserved; no environment copied and no network installs.

L9. T1 RED observed by writer:42 tests/34pass8fail198assertions exit1. WriterGREEN41pass1skip207assertions plus dedicatedoverride1pass6assertions. Parent removed conditional skip from NEW override test and made its env fixture deterministic in a separate PHPUnit process; final focused42/42,213assertions exit0. Existing Calendar success/failure/tenant checks retained. First worker launches blocked on original-root skill paths without edits; corrected to tracked worktree-local skill paths, no denied path retried.

L10. T2 RED: missing data-app-name PHP assertion and two Node messages still BarberHub. GREEN workerPHP21tests110assertions, Node26/26, formatter and diffcheck exit0. Parent SW change is comment-only content revision so installed clients detect updated offline copy; cache names, identity, URLs and all algorithms unchanged. Parent existingSWtests3/3 exit0. No meaningful runtime RED for a comment-only revision.

L11. Integrated parent PHP739total738pass1skip6379assertions exit0; build/configcache/app.nameBarvelio/routes115 passed. Initial integratedNode exposed new missingdocumentroot regression (39total29pass10fail); new regression test RED4total3pass1fail, nullsafe source fix, GREENfocused27/27. FinalNode42total40pass2baselineVMfail exit1; only ERR_VM_DYNAMIC_IMPORT_CALLBACK_MISSING remains. Finalbuildexit0. Logs /tmp/barvelio-final-checks-HFOs9s and /tmp/barvelio-js-final-wKBghJ. Single differential script vs archivebase9e7012c compared stdout/stderr/exit for route:list and config:show session.cookie/cache.prefix/database.redis.options.prefix/mail.from.name with explicit overrides:5/5equal, both exit0. Logs /tmp/gperq8hg/barvelio-differential-results-hlj1avu7. Independent verifier using one scratch copy, refreshed only3JS/test files once after parent fix; no source changes pending.

L12. Independent verification mwzw9x0q-d-hjmi found no candidate-caused blocker. Scratch /tmp/barvelio-verifier.ysTHkI: final focusedPHP74/74,343assert exit0; Node27/27 exit0; buildexit0. First scratchPHP failed solely missingVitemanifest, scratchbuild fixedpreparation and one rerun passed. Serviceworker bytes identical tobase after firstcomment. Protected .env.example diff refused once bypolicy; verifier did not retry. S6 memory live not independently queried; parent final mem_current_project(cwd=worktree) confirms projectbarberhub/project_pathoriginal. SHA256 match of all50changed source/testfiles vs verifier scratch proved finalsourceidentical. RDD finalstatusoff (globaloff/cloneoff), no native review requested/started. Original snapshot guard head/branch/pendingpaths/trackedbytes/memoryidentity/buildmanifestunchanged from post-incident baseline. Parent already confirmed finalbuildexit0, no additionalgraphics or environmentactions.

L13. Local review boundaries (no publishing): 6a6625a records scope (353 authored diff lines); 5d0efd5 contains backend plus the atomic context rename/current references (352 lines); 663716a contains frontend/PWA with its regression coverage (308 lines). The two high-risk source units each have their own commit. Any future publishing shape remains a user decision; do not treat the accumulated feature as one review unit.

Final structural audit passed six current local Markdown links, active context references, unchanged historical ODD/protected technical paths, and the original checkout post-incident guard. An initial overstrict ad-hoc assertion rejected the intentional historical filename sentence in BARVELIO_CONTEXT.md:14; the checker was corrected to permit exactly that sentence, with no application, documentation or committed test changed to hide a failure.

Implementation/source verification is delivered locally, but T4 is not marked fully complete: the global Node suite remains red for the two acknowledged VM harness failures, and PostgreSQL/device/live/environment gates remain explicitly deferred. Those checks need separately authorized work or the operator environment; no runnable in-scope implementation remains. No push, PR, merge, live database operation, Docker lifecycle or graphic replacement was performed. Final task evidence is in this documentation commit; resolve it with git log -1 -- odd/tasks/rebrand-barvelio.md.
