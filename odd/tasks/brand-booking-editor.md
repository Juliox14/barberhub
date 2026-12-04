# Brand booking visual editor
Objective: deliver a faithful draft editor for the existing public booking page.
Branch: feat/brand-booking-editor. Delivery: ask-on-risk; local slices, no publishing. Checks: PHPUnit, Node tests, build, browser when available.

## Specs
S1. Rediseña la UI/UX de la sección Marca de Barvel para convertirla en un editor visual de la página pública de booking, en lugar de un formulario tradicional de configuración.

S2. Prioriza las siguientes mejoras:

S3. - Sustituye la vista previa actual por una representación real de la página pública de booking, reutilizando sus componentes y estilos existentes. Evita duplicar su implementación.
- Actualiza la vista previa en tiempo real con los cambios del borrador, sin necesidad de guardar y sin ejecutar reservaciones ni operaciones reales.
- Incorpora vistas reales de escritorio y móvil, con opción de ampliar la vista previa.
- Reorganiza la configuración en secciones compactas: identidad visual, imágenes, presentación y ubicación.
- Aprovecha mejor el espacio horizontal, dando mayor protagonismo a la vista previa.
- Mejora los selectores de colores, las áreas de carga de imágenes y la configuración de ubicación. Oculta los campos técnicos innecesarios bajo opciones avanzadas.
- Implementa una barra persistente de guardado cuando existan cambios pendientes y protege contra la pérdida accidental de modificaciones.
- Utiliza el MCP de Icons8 y los componentes del design system existente.

S4. Analiza el código actual y toma decisiones autónomas de arquitectura y diseño. Conserva las funcionalidades, validaciones, permisos y aislamiento multi-tenant existentes.

S5. No quiero una simulación visual genérica del booking, sino una vista previa fiel a lo que realmente verá el cliente.

S6. Implementa los cambios y valida visual y funcionalmente el resultado en escritorio y móvil.

S7. Corrige los siguientes problemas de la sección Marca de Barvel, conservando el diseño y la arquitectura recientemente implementados:

- **Previsualización de imágenes:** al seleccionar un nuevo logo o portada, muestra una miniatura en el control de carga y actualiza inmediatamente la página de booking de la vista previa, sin necesidad de guardar. Sustituye los inputs nativos de archivos por componentes de carga personalizados y en español.
- **Google Maps:** corrige la ausencia del mapa en la vista previa. Debe renderizarse utilizando la configuración real del borrador, incluyendo los cambios sin guardar, y respetar las validaciones de seguridad existentes.
- **Vista móvil:** corrige la previsualización responsive. Actualmente el contenido móvil aparece alineado a la izquierda dentro de un contenedor de escritorio con demasiado espacio blanco. Simula un viewport móvil real, centrado, con sus breakpoints, estilos, dimensiones y comportamiento responsive auténticos. Considera un iframe aislado si la arquitectura lo requiere.
- Garantiza que las vistas de escritorio, móvil y ampliada reproduzcan fielmente la página pública de booking, sin duplicar su implementación ni permitir reservaciones reales.

Investiga y corrige la causa raíz de cada problema, no únicamente sus síntomas visuales. Utiliza Icons8 MCP cuando sea necesario.

Valida mediante el navegador la selección y sustitución de imágenes, el mapa, los cambios sin guardar, el descarte de modificaciones y la fidelidad de la vista previa comparándola directamente con la página pública real en diferentes resoluciones.

No rediseñes nuevamente toda la sección. Realiza las correcciones necesarias y conserva el resto de la implementación.

## Tasks
- T1 | S1-S6 | gentle-ai-worker (context backstop) | done | Scoped location bindings opt-in, advanced errors visible; RED2fail/GREEN26tests445assert + browser6 | commit: df94b52
- T2 | S3-S6 | parent + gentle-ai-verify | done | S1-S6 PASS; shared consumers differential identical; final PHP859pass1skip, browser6, JS13, build/Pint pass; globalJS3 preexisting failures | commit: df94b52

- T3 | S3-S7 | parent + worker | done | Source/build/browser12/12 pass; expanded strict4D geometry, onscreen hit-test and fresh painted screenshots pass | commits: ca1a73b,806cf05
- T4 | S4-S7 | parent + gentle-ai-verify | blocked | All local/backend/differential/expanded checks pass; live Google drawing blocked by ERR_NETWORK_CHANGED, no retry; unrelated LandingPageTest fails in current tree | commits: ca1a73b,806cf05

## Log
L1. Original request (verbatim):
Rediseña la UI/UX de la sección Marca de Barvel para convertirla en un editor visual de la página pública de booking, en lugar de un formulario tradicional de configuración.

Prioriza las siguientes mejoras:

- Sustituye la vista previa actual por una representación real de la página pública de booking, reutilizando sus componentes y estilos existentes. Evita duplicar su implementación.
- Actualiza la vista previa en tiempo real con los cambios del borrador, sin necesidad de guardar y sin ejecutar reservaciones ni operaciones reales.
- Incorpora vistas reales de escritorio y móvil, con opción de ampliar la vista previa.
- Reorganiza la configuración en secciones compactas: identidad visual, imágenes, presentación y ubicación.
- Aprovecha mejor el espacio horizontal, dando mayor protagonismo a la vista previa.
- Mejora los selectores de colores, las áreas de carga de imágenes y la configuración de ubicación. Oculta los campos técnicos innecesarios bajo opciones avanzadas.
- Implementa una barra persistente de guardado cuando existan cambios pendientes y protege contra la pérdida accidental de modificaciones.
- Utiliza el MCP de Icons8 y los componentes del design system existente.

Analiza el código actual y toma decisiones autónomas de arquitectura y diseño. Conserva las funcionalidades, validaciones, permisos y aislamiento multi-tenant existentes.

No quiero una simulación visual genérica del booking, sino una vista previa fiel a lo que realmente verá el cliente.

Implementa los cambios y valida visual y funcionalmente el resultado en escritorio y móvil.

L2. Baseline 8e7f327a09e91ffc871b64337989a8861bbdbc5e; RDD is off. Preserve unrelated untracked app/Http/Controllers/Http/, storage/ and Zone.Identifier files. No .ai/rules directory exists. Forecast 800–1200 authored lines; implementation and verification slices; publishing not authorized. design/system.md is stale; use current application components/tokens, not stale design tokens. Production implementation requested, no generic mockup artboards.

L3. Worker evidence: focused PHP 48/48 (549 assertions), Node 13/13, browser 6/6, Vite build, Pint and diff checks pass. Mobile RED reproduced sticky savebar overlapping reset controls; GREEN after moving dirty bar before settings and pinning below app header. Icons8 MCP ios7 assets 366, 38033, 11409, 39210, 41445 integrated locally with attribution. No RED evidence claimed for original implementation; later fidelity and mobile corrections have observed RED/GREEN.

L4. Parent repeated JS tests 13/13 and diff check exit0. Read actual mobile 390×844 and expanded desktop 1440×1000 screenshots: no horizontal clipping, readable controls, real booking styles. Full PHP suite APP_URL=http://localhost php artisan test --compact exit0: 858 tests, 857 passed, 1 skipped, 7422 assertions, 34048 ms. Skip identity pending. Original 404 failures reproduced on base with non-localhost host; same localhost environment base/current both pass. Independent verifier running, including required shared-template differential probe. Risk: item 2 (preview operation isolation), item 3 (shared public booking/location layout).

L5. Broader frontend suite node --test tests/JavaScript/*.test.js tests/Unit/*.test.js tests/Unit/*.test.mjs exit1: current 126 tests / 123 passed / 3 failed. Isolated baseline archive 8e7f327 with same node_modules and command also exit1: 124 tests / 121 passed / same 3 failures. Pre-existing failures: disabled-date CSS test expects literal #e5e7eb instead of existing token; push-events and pwa-controls VM tests emit ERR_VM_DYNAMIC_IMPORT_CALLBACK_MISSING. No unrelated fixes or test weakening.

L6. Final correction: brandingEditor opt-in prop removes draft event bindings/disclosure from platform create/edit; advanced error details reopen. Worker RED2fail then GREEN26tests445assert and browser6. Parent final full PHP 860 tests / 859 passed / 1 skipped / 7636 assertions exit0; build and diff-check exit0. Skip confirmed as GuestBookingConcurrencyTest requiring pgsql; phpunit.xml uses sqlite. Initial independent verify S1-S6 PASS, real public booking GET baseline/current both200 and normalized HTML identical (2413 bytes); correction-only platform compatibility recheck running.

L7. Source/test work-unit commit df94b52 (feat(branding): edit booking appearance with a live isolated preview), 1426 authored lines. One coherent editor/preview integration with its tests; splitting the coupled template/data/JS changes would leave nonfunctional intermediate states. This exceeds the ~400 advisory slice, not a hard limit. Local slice boundary baseline8e7f327..df94b52; ask-on-risk delivery decision deferred until publishing, which is not authorized. No native review: user-owned RDD remains off.

L8. Correction-only independent verifier PASS: isolated BrandingBookingPreviewTest5/5 (234 assertions). Temporary current/base full platform GET differential with fixed admin/shop fixture: create200 both, CSRF-normalized HTML identical54984 bytes; edit200 both, identical52704 bytes; stdout/stderr probe passes both (1test2assert each). No findings requiring correction. S1-S6 verified. All implementation and required checks complete; unrelated baseline JS failures and PostgreSQL-only skip explicitly retained. No push, PR or deploy. Unrelated user files preserved. Baseline log /tmp/barvel-js-baseline-BlH31y/js-baseline.log; current /tmp/gpfiXwpk/gentle-jobs-4olGkU/job-2.log.

L9. Follow-up correction request (verbatim):
Corrige los siguientes problemas de la sección Marca de Barvel, conservando el diseño y la arquitectura recientemente implementados:

- **Previsualización de imágenes:** al seleccionar un nuevo logo o portada, muestra una miniatura en el control de carga y actualiza inmediatamente la página de booking de la vista previa, sin necesidad de guardar. Sustituye los inputs nativos de archivos por componentes de carga personalizados y en español.
- **Google Maps:** corrige la ausencia del mapa en la vista previa. Debe renderizarse utilizando la configuración real del borrador, incluyendo los cambios sin guardar, y respetar las validaciones de seguridad existentes.
- **Vista móvil:** corrige la previsualización responsive. Actualmente el contenido móvil aparece alineado a la izquierda dentro de un contenedor de escritorio con demasiado espacio blanco. Simula un viewport móvil real, centrado, con sus breakpoints, estilos, dimensiones y comportamiento responsive auténticos. Considera un iframe aislado si la arquitectura lo requiere.
- Garantiza que las vistas de escritorio, móvil y ampliada reproduzcan fielmente la página pública de booking, sin duplicar su implementación ni permitir reservaciones reales.

Investiga y corrige la causa raíz de cada problema, no únicamente sus síntomas visuales. Utiliza Icons8 MCP cuando sea necesario.

Valida mediante el navegador la selección y sustitución de imágenes, el mapa, los cambios sin guardar, el descarte de modificaciones y la fidelidad de la vista previa comparándola directamente con la página pública real en diferentes resoluciones.

No rediseñes nuevamente toda la sección. Realiza las correcciones necesarias y conserva el resto de la implementación.

L10. Corrections baseline0c3973d, RDDoff; prior acceptance proof is not evidence the reported symptoms already work. Reproduce real decoded image pixels, actual map draft handling, and centered viewport, not just src/width attributes. Preserve design/architecture. Risk item2 (map embed safety) and item3 (shared location/public booking consumers). Forecast400–700 authored lines plus tests; slices by coherent correction when possible, no publishing.

L11. Worker could not read two required external skills due to confirmed tool policy denial; zero source work by worker. Parent uses already-loaded instructions inline (no path-policy bypass). Browser RED3/3: missing upload thumbnail, missing map iframe, mobile center offset104.98px. PHP RED2/2 missing location-preview route404. Initial GREEN focused browser3/3 and PHP map boundary tests. Direct public guest comparison exposed header9px and noscript54px offsets; both root causes fixed in preview only, preserving production. Node16/16 and focusedPHP60/60(909assertions), Pint/diff-check pass. Real Google Maps smoke: initial setup failed wrong webServer cwd then fixed; sole real network probe Google coordinate URL301, redirected embed failed net::ERR_NETWORK_CHANGED,15s render timeout. Remote drawing unverified, no retries or fake-map pass claimed. Deterministic map tests intercept only external document for geometry/race checks; direct real public-page markup/style comparisons still use the actual application. Full browser and PHP suites running.


L12. Resume request: "continua donde lo dejaste". Last parent full PHP exit0:862tests,861passed,1pgsql-onlyskip,7661assertions. Browser14/14 passed before the last scroll/fallback assertions. Follow-up worker mx9jt3m6-1-1xqa partial: build exit0, Node16/16; strict desktop overlay check now scrolls to map first and reproduces482.801px vertical offset (actual1216.281 vs expected733.480). Focused browser11passed1failed; an unnecessary wider browser invocation timed out at300s with52passed1failed19notrun; this is failure, not full-suite proof. Worker changed test only, no source fix yet. Mobile screenshots confirm centered390 viewport, one Continue, intercepted map in-slot inline/expanded. Continuing same worker with narrowed child-document scroll/listener lifecycle hypothesis and real source correction; restrict checks to branding-editor, no remote retries. T3 remains in_progress, T4 pending.

L13. Queued-layout worker source correction was initially tested against stale compiled assets. Parent rebuild then targeted2/2 passed, but removing reactive Alpine method instrumentation exposed a remaining race: full branding suite11passed1failed (mobile geometry poll false). New hypothesis: iframe srcdoc may load before Alpine attaches load handler; init must also observe already-loaded documents. Worker continued with this distinct cause and normal ignored public/build regeneration authorized. Independent backend/shared-consumer verifier runs concurrently on stable PHP/Blade scope only; final JS runtime remains separate. RDD confirmed off(clone-local/global); Pint, Node16/16 and diff-check pass. No source/validation completion claimed.

L14. Independent verifier: backend safety PASS, focused PHP25/25(463assertions)exit0. Differential completed in separate base0c3973d/current OS-temp scratch copies with fixed shop/user/membership/date, sqlite memory, no repo changes. Public booking guest/owner and standalone shared location, each coordinate and canonical-embed modes: all6statuses200/200, normalized HTML identical (3249,3244,787,3196,3191,734bytes); CSRF-only normalization. Probe each1test1assert exit0, stderr empty; elapsed duration alone differs(413/411ms). Evidence /tmp/barvel-diff.dBgFWA/{base,current}.json and stdout/stderr/exit files. No public shared-consumer regression found; final JS/browser iframe listener correction still pending.

L15. Worker final source fix: eagerly observe srcdoc frames in init plus bind future load events; remove duplicate Alpine load handlers; disconnect document listeners/observers on rebind/dispose. Build exit0, targeted public fidelity2/2 and full branding12/12 exit0, with strict x/y/width/height polling and scroll-back/rescroll, no internal monkeypatch. Parent spotted unrelated newly modified resources/js/landing-config.js and resources/views/welcome.blade.php: preserve, exclude from owned commit. Initial differential fixture had no barbers and bypassed changed reservation branches; parent caught gap. Verifier populated active barber/service/membership and asserted aside/form/submit/noscript/verified branch; base/current6responses identical(13252,12143,787,13199,12090,734bytes), each1test25assert exit0, stderr empty, CSRF-only HTML normalization. Evidence /tmp/barvel-diff.dBgFWA. T3 implemented; final independent JS/browser check closes previously excluded moving surface, remote network proof remains unavailable.

L16. Parent reran Node16/16 and focusedPHP25/25(463assertions), diff-check exit0. Final screenshot spotcheck /tmp/barvel-corrected-expanded-1280-desktop.png shows blank map slot despite test body-text assertion, while inline has intercepted green map. Reopened T3 pending explicit expanded desktop painted geometry/clipping verification; do not substitute document existence for visible rendering. Independent verifier notified while its final runtime task is active.

L17. Independent final runtime probe6/6 passed, but verifier confirms S7 expanded desktop paint/alignment gap from blank screenshot; existing test lacked expanded4dimension check. Initiated one bounded correction batch for that blocker only: strict expanded geometry plus painted/hit-test visibility, diagnose/fix root cause, then build/targeted/full-branding checks. No remote Google request, no loosening assertions. After corrected return, one blocker-only independent recheck remains.

L18. Expanded blocker correction batch added strict4D geometry, center hit-test, scrollback/rescroll for both modes. After rebuild original blank capture did not reproduce; no unsupported source fix made and original missing-paint cause not invented. Targeted2/2 and full branding12/12 pass. Parent read fresh expanded1280 desktop capture and confirmed green intercepted map painted correctly. One blocker-only independent recheck running; parent final fullPHP+Node seam check running. RemoteGoogle drawing remains unverified.

L19. Final parent fullPHP seam run exit1:862tests,860passed,1failed,1pgsqlskip,7655assertions. Sole failure LandingPageTest::test_guests_can_view_landing_content_and_authentication_links line20 expects literal "Lleva tu barbería al" in concurrently changed welcome.blade.php. Landing files are not owned by this task; preserve all concurrent landing CSS/JS/views/animations/images and exclude from commit. Earlier fullPHP861passed1skip remains historical, not current-suite pass. Node/diff commands behind && did not run on that invocation; parent then ran Node16/16 and diff-check separately exit0. Broad browser suite previously timed out with19notrun; only final branding12/12 is complete browser-suite proof.

L20. Independent blocker-only recheck RESOLVED for deterministic map: saved-preview2/2 projects exit0, expanded x/y/width/height each<2px, center hit-test and inline/expanded scrollback/rescroll pass; verifier read fresh desktop/mobile screenshots with map painted. No cause inferred for original blank capture and no further source changes made. Local S4-S7 evidence complete except live external Google rendering. T4 remains blocked only for that explicit unavailable external proof; no retry or review-mode changes authorized. Full current suite failure and pgsql skip remain disclosed, no Landing changes included.

L21. Local work-unit boundaries: baseline0c3973d..ca1a73b = canonical non-persistent draft-map backend/shared-template safety(73add12del); ca1a73b..806cf05 = coupled decoded-upload/iframe-layout/map-overlay lifecycle with Node/browser regressions(562add17del). Second unit exceeds advisory400; one honest split retains behavior/tests together, no test removal or code compression. Branch-wide total is not the review candidate. Delivery strategy stays ask-on-risk for future publishing; no push/PR/deploy. Risk:item2(map isolation/authorization),item3(shared public templates). Final checks: branding browser12/12; independent final saved-preview2/2; Node16/16; focusedPHP25/25(463assertions), broader focusedPHP60/60(909assertions); build/Pint/diff-check pass. Latest fullPHP860pass1fail(LandingPageTest unrelated current changes)1pgsqlskip. Full unrelated browser sweep previously timed out19notrun; not claimed complete. RealGoogle coordinate request301 then redirected embedERR_NETWORK_CHANGED/15s timeout, drawing unverified. Preserve unrelated landing CSS/JS/views/animations/images, original untracked controller/storage/Zone.Identifier files.
