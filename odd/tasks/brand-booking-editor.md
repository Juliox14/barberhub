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

## Tasks
- T1 | S1-S6 | gentle-ai-worker (context backstop) | done | Scoped location bindings opt-in, advanced errors visible; RED2fail/GREEN26tests445assert + browser6 | commit: df94b52
- T2 | S3-S6 | parent + gentle-ai-verify | done | S1-S6 PASS; shared consumers differential identical; final PHP859pass1skip, browser6, JS13, build/Pint pass; globalJS3 preexisting failures | commit: df94b52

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
