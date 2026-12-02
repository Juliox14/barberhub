# Weekly availability refinement
Objective: Refine the existing editor without another redesign; direct selected-day saves and row-scoped actions.
Branch: feat/weekly-barber-availability; local work-unit commits only. Checks: PHPUnit, JS, Vite, Pint, Playwright desktop/mobile, independent safety verification.

## Specs
S1: «Guardado y notificaciones

- Elimina el sistema de cambios pendientes y la barra inferior de «Guardar cambios».
- Los horarios deben persistirse directamente desde el FormSlideOver al confirmar el formulario.
- El botón principal debe indicar «Guardar horario» o «Guardar X días», según la selección.
- Cierra el FormSlideOver únicamente cuando el guardado sea exitoso y actualiza la matriz y sus métricas sin recargar toda la página.
- Reutiliza exactamente el componente y mecanismo de alerts temporales que ya utilizan los demás módulos del proyecto.
- Elimina el mensaje de éxito insertado entre los componentes. Las notificaciones no deben alterar la distribución de la pantalla.
- En caso de error, conserva los valores del formulario y muestra la información correspondiente.
- Permite guardar horarios individuales aunque todavía existan otros días pendientes de configurar. Los días pendientes no deben generar disponibilidad para reservas.»
S2: «FormSlideOver

- Corrige la inconsistencia visual de los checkboxes: actualmente los días seleccionados tienen un borde dorado, pero sus checkboxes aparecen vacíos.
- Preselecciona el día desde el que se abrió el formulario.
- Muestra el número de días seleccionados.
- Permite seleccionar y deseleccionar todos los días.
- Mantén la edición de múltiples días.
- Utiliza formato de 24 horas de manera consistente.
- Muestra los límites de apertura correspondientes a los días seleccionados.
- Agrega una acción para utilizar el horario de apertura de la barbería.
- Mantén los componentes, espaciados, botones y estilos del FormSlideOver estándar del proyecto.
- Valida los horarios antes de guardar y evita envíos duplicados.»
S3: «Matriz semanal

- Muestra los horarios en una sola línea en escritorio, por ejemplo, «09:00 – 18:00», siempre que el espacio lo permita.
- Mejora los estados hover y focus de las celdas para comunicar que son interactivas.
- Elimina los indicadores de cambios pendientes, puesto que el guardado será directo.
- Conserva la distinción entre disponible, día libre y sin configurar.
- Cambia «Horas del equipo» por «Horas semanales».
- Incorpora una fila compacta de cobertura al pie de la matriz, mostrando la cantidad de barberos disponibles y las horas programadas para cada día.
- Advierte cuando un día de apertura no tenga ningún barbero disponible.»
S4: «Acciones rápidas

Traslada las acciones específicas de cada barbero a un menú contextual en su fila:

- Editar semana.
- Usar horario de apertura.
- Copiar horario de otro barbero.
- Establecer días libres.

Evita acciones globales ambiguas que puedan sobrescribir accidentalmente los horarios de todo el equipo.»
S5: «Integración y validaciones

Verifica que los cambios se reflejen correctamente en la agenda operativa y las reservas públicas. Si existen citas afectadas por una modificación, advierte al usuario antes de persistirla y no canceles citas automáticamente.

Conserva el aislamiento multi-tenant, los permisos, el sistema de diseño y los componentes reutilizables existentes. Verifica también el funcionamiento responsive.

No agregues nuevos componentes si ya existe uno equivalente en el proyecto.»
S6: «Realiza una iteración de refinamiento UI/UX sobre la nueva pantalla de horarios del equipo. Conserva la estructura de la matriz semanal y el diseño visual actual; no realices otro rediseño integral.»

## Tasks
T1 | S1-S6 | parallel bounded backend + frontend writers + parent seam corrections | done | Backend106tests1805assertions; focusedJS10pass; integration114PHP1960assertions; fullPHP824pass1skip. Directsave/error/conflict/rowaction browser flows verified. Risk: item 2 (tenant authorization), item 4 (atomic writes/appointment confirmation). Backend commit:c956daf; frontend commit:0d907f3.
T2 | S1-S6 | parent browser/seam checks | done | Finaltargetedjob15 exit0,4tests24.4s desktop/mobile directsave/conflict/copy/opening/off and coverage. Error/duplicatevalidation tests bothpassedjob13. Initial/editor/saved screenshots inspected. Nooverflow/pageerrors. Commit:37c6282.
T3 | S1-S6 | independent gentle-ai-verify + parent | done | Independent isolatedPHP825tests824passed1skip7148assertions,JS10pass; no current sourceblockers. Parent finalbrowserproof confirmsS1-S6. FullJS157tests154pass3knownbasefailures; diffcheck/Pint/buildpass. Risk: item2, item4. Sourcecommits:c956daf,0d907f3,37c6282; closureevidence:thisdocument.

## Log
L1 — Original request (verbatim):
Realiza una iteración de refinamiento UI/UX sobre la nueva pantalla de horarios del equipo. Conserva la estructura de la matriz semanal y el diseño visual actual; no realices otro rediseño integral.

### Guardado y notificaciones

- Elimina el sistema de cambios pendientes y la barra inferior de «Guardar cambios».
- Los horarios deben persistirse directamente desde el FormSlideOver al confirmar el formulario.
- El botón principal debe indicar «Guardar horario» o «Guardar X días», según la selección.
- Cierra el FormSlideOver únicamente cuando el guardado sea exitoso y actualiza la matriz y sus métricas sin recargar toda la página.
- Reutiliza exactamente el componente y mecanismo de alerts temporales que ya utilizan los demás módulos del proyecto.
- Elimina el mensaje de éxito insertado entre los componentes. Las notificaciones no deben alterar la distribución de la pantalla.
- En caso de error, conserva los valores del formulario y muestra la información correspondiente.
- Permite guardar horarios individuales aunque todavía existan otros días pendientes de configurar. Los días pendientes no deben generar disponibilidad para reservas.

### FormSlideOver

- Corrige la inconsistencia visual de los checkboxes: actualmente los días seleccionados tienen un borde dorado, pero sus checkboxes aparecen vacíos.
- Preselecciona el día desde el que se abrió el formulario.
- Muestra el número de días seleccionados.
- Permite seleccionar y deseleccionar todos los días.
- Mantén la edición de múltiples días.
- Utiliza formato de 24 horas de manera consistente.
- Muestra los límites de apertura correspondientes a los días seleccionados.
- Agrega una acción para utilizar el horario de apertura de la barbería.
- Mantén los componentes, espaciados, botones y estilos del FormSlideOver estándar del proyecto.
- Valida los horarios antes de guardar y evita envíos duplicados.

### Matriz semanal

- Muestra los horarios en una sola línea en escritorio, por ejemplo, «09:00 – 18:00», siempre que el espacio lo permita.
- Mejora los estados hover y focus de las celdas para comunicar que son interactivas.
- Elimina los indicadores de cambios pendientes, puesto que el guardado será directo.
- Conserva la distinción entre disponible, día libre y sin configurar.
- Cambia «Horas del equipo» por «Horas semanales».
- Incorpora una fila compacta de cobertura al pie de la matriz, mostrando la cantidad de barberos disponibles y las horas programadas para cada día.
- Advierte cuando un día de apertura no tenga ningún barbero disponible.

### Acciones rápidas

Traslada las acciones específicas de cada barbero a un menú contextual en su fila:

- Editar semana.
- Usar horario de apertura.
- Copiar horario de otro barbero.
- Establecer días libres.

Evita acciones globales ambiguas que puedan sobrescribir accidentalmente los horarios de todo el equipo.

### Integración y validaciones

Verifica que los cambios se reflejen correctamente en la agenda operativa y las reservas públicas. Si existen citas afectadas por una modificación, advierte al usuario antes de persistirla y no canceles citas automáticamente.

Conserva el aislamiento multi-tenant, los permisos, el sistema de diseño y los componentes reutilizables existentes. Verifica también el funcionamiento responsive.

No agregues nuevos componentes si ya existe uno equivalente en el proyecto.

L7 — Full JS inventory check (job17, wrapperexit123 fromxargs whennodefails):157tests154passed3failed. Same pre-existing failures reproduced in previousbase log/tmp/barvel-base-js.log: public-booking-calendar disabledCSSexpectation and push-events/pwa-controls ERR_VM_DYNAMIC_IMPORT_CALLBACK_MISSING. No files responsible for them changed in thiscandidate. Parent narrowedrun43JS tests0fail and weekly10tests0fail. No additional changes/retries to unrelatedmodules. Finalbrowserlogs /tmp/gpWTCRZX/gentle-jobs-kWOJ5I/job-15.log; parentPHP /tmp/barvel-refinement-php.log; allJS /tmp/barvel-refinement-complete-js.log. No failed in-scope check remains; all implementation/tasks complete, no activeworkers/jobs or publishing.

L6 — Independent verifier mx5pzoub-8-s975 completed with no current source blockers. Isolatedscratch fullPHP825tests824pass1skip7148assertions,JS10pass,diffcheckpass; S1/S5 met; S2-S4/S6 required parentbrowserproof already supplied by job15 GREEN and final screenshotinspection. No extra verifier/browsersweep. Existing originalcompleteendpointunchanged; no sharedconsumersmodified, no migration ordependencychange; missingavailabilitystilldoesnotproducebookings. Userrequested direct/UIcases allverified. Localfrontend/browsercommitscreated; no publishing. Unrelated tenant-layout/untracked files preserved.

L5 — Finalfunctionalrecheck job15 exit0:4/4 desktop/mobile directsave/rowactions tests pass24.4s. Includesselectedcheckboxes,bulkselection,partialsavewithpending,reloadpersist,metrics25h,Tuesdayzerowarning,conflictsreview/back/confirmationinSAMEeditor,openingvariedSaturday,copypendingskipping,destinationonly,offscoping,nooverflow/pageerrors. Botherror/duplicatevalidation tests passedjob13 so all6browserchecks haveobservedGREEN onfinalfunctionalbehavior. Finalsaveddesktop/mobile screenshots inspected. FullJSexpandedrunner124tests121pass3knownbasefailures;43tests/JavaScript-onlypass. No sourcechanges toexisting publiccalendar/PWA modules. Independentverdictpending.

L4 — Frontend writer completed10focusedJS tests after RED4missing behaviors. Direct subset saves, row menus,coverage,warnings,24htextinputs and existingx-ui.alert included. Parent spotcheck10JS tests passes. Build+114backend/presentation tests1960assertions passed (job11); first full desktop/mobile round4/6pass2fail: stickyheader/footer interceptdesktop rowmenu; mobileexactcopylabel locator unresolved despite accessiblecomboboxname. Corrected existingdropdown fixedanchoring,widthw-56,focusrowzindex,scroll/resize/Escapeclose and separatecopylabel. Parent additionally RED/GREENcopydraft initialization, openinghelper/perdaypreview, notificationreset and same-editor appointmentreview (no drawerclose untilsuccess). FullPHPsuite job12:825tests824passed1existingPGskip7148assertions. Finalsecondbrowserround launched job13 (build+focusedPHP+6browserchecks). Independent verifier mx5pzoub-8-s975 launched over finalcandidate, no additionalbrowserround authorized. FullJSsuite job14 launched to disclose knownbasefailures; no shared JSconsumer code changed. Implementation not markedcomplete until current checksconfirm. Job13 exit1:114PHP1960assertions pass;browser3/6pass includingdesktoprowactionfullflow andbotherrorflows. Directflownewcoverageassertion incorrectlychosefirstMondaywarninghiddenbydesign;fixexplicitTuesdayzero-warningtarget. Mobilemenuclosedonfocus-inducedscroll;replacehideonscrollwithrepositionwhileopen (keepEscape/resizeclose). No further visualpolish; necessaryfunctional targetedrecheck of failedflows only. Visualcheckboxglyph nowconfirmedvisible inbothscreenshots. Fulltests/JavaScript/*.test.js43pass;UnitJSsuitealsoexists,prior3baselinefailuresdisclosedseparately. Copied schedules intentionally stage editor and require direct submit (test aligned to actual intendedconfirmation).

L3 — Backend writer completed: new partial route RED13 missing-route errors; GREEN106tests1805assertions across partial/full/management/containment. Pint and diff check pass. Partial saves preserve untouched/pending rows, confirmations/appointments/tenant permissions. Parent spot-check13tests81assertions passes; backend local work-unit commit created before frontend integration. Frontend writer initial setup stopped without edits because package UI skill inaccessible to child; resumed with accessible project skills and parent-supplied UX constraints. Browser checkbox baseline probe (job9 exit0,1desktop test): clicked Monday is internally checked already; visual empty glyph needs rendering inspection, not claim of failed model binding. Full browser acceptance still pending. Parent browser RED job10 exit1 confirms Guardar horario absent in baseUI; screenshot confirms checked property's gold-bordered day renders emptycheckbox glyph and native time displays AM/PM. Updated browser suite now targets direct subset save/reload/pending preservation, bound appointment confirmation/back, row actions/copy skip pending, validationfailure/inputretention/duplicateblocking. Presentation test updated to new buttoncopy, awaiting frontend.

L2 — Implementation decisions: Prior redesign is completed in odd/tasks/weekly-barber-availability.md (base40b9cf1). This request supersedes UI full-week/draft behavior, but preserve existing complete-save endpoint for compatibility. Add PUT /barbershops/{barbershop:slug}/barber-availability/week/partial named tenant.barber-availability.partial; same {version,rows,confirmation?} request and {weekly,message}|{conflicts,confirmation,message}|{stale,message}409 response shapes as week endpoint; only selected rows modified. Reuse existing private conflict/version helpers and row locks; validate all submitted rows atomically, reject duplicates/closed/foreign/inactive. Frontend and backend can work independently against this fixed contract. Keep missing records unavailable. Reuse x-ui.alert and bh-notifications wrapper with component's existing5s lifecycle (no new alert component/event bus/shared component changes). Reuse FormSlideOver, dropdown and inputs. Row opening/off actions preconfigure editor for that barber, require user submit; copying skips source pending days and never invents availability. No team-wide overwrite action. Existing CSS/Tailwind are authoritative because design/system.md is stale; this is production refinement, no new artboards or design sync. RDD verified off. Preserve unrelated tenant-layout dirty/untracked assets. Visual validation budget2rounds for this iteration; not a reset of previous request's exhausted/pending authority (previous request closed).
