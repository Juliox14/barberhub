# Booking personalization
Objective: implement approved branding, barber picker and any-barber booking changes. Branch: feat/booking-personalization.
Delivery: ask-on-risk; forecast ~1600 authored lines, separate local commits per unit, no push/PR. Runners: php artisan test --compact; node --test; npm run build. RDD: off, confirmed clone-local.

## Specs
S1. "Ok, quitaremos el color de acento." Approved plan: remove selector and required save validation, preserve historical stored data.
S2. "Seleccionar modo oscuro o modo claro (con validaciones de contraste de colores)." Contrast decision: "Rechazar el color y pedir otro". Approved plan: persisted owner choice; existing shops remain light; WCAG AA 4.5:1 normal text and 3:1 large text/essential graphics; automatic readable black/white ink; server and editor validation, matching preview.
S3. "Que el texto del titulo principal del banner se pueda personalizar (actualmente está fijo en \"Tu próxima cita, a tu manera\"." Approved plan: plain text, no HTML, current heading default, preview parity.
S4. "Sustituye el el selector desplegable por un selector horizontal de barberos con avatares circulares, manteniendo la estética minimalista y elegante que ya tiene la página de reservas de Barvel." Reference: references/barber-selector-reference.png. "La idea sería que el cliente pueda identificar visualmente a su barbero sin tener que abrir un desplegable."
S5. "- Con fotografía: imagen de perfil circular.\n- Sin fotografía: inicial de su nombre sobre un fondo suave del color de la barbería.\n- Seleccionado: borde circular verde, una pequeña marca de confirmación y nombre resaltado.\n- Sin preferencia: opción adicional de «Cualquiera», para encontrar el primer horario disponible." Constraint: "(En una workunit diferente veremos como los barberos suben una foto de perfil)." Approved plan: this delivery uses initials; photo upload and connection deferred. Keyboard access, mobile adaptation, selection distinguishable from unselected.
S6. "Si se selecciona sin preferencia o cualquiera el sistema dejará elegir cualquier servicio que ofrezca la barbería (y que al menos un barbero lo tenga en su lista de servicios) y mostrará los horarios disponibles según lo que haya encontrado el sistema." Approved plan: active services/active professionals, compatible professionals only; revalidate availability at confirmation, do not silently change shown professional or price on conflict.
S7. Price decision: "«Desde $X» y luego precio exacto (recomendado)". Approved plan: lowest eligible service price before slot, selected professional and exact final price before confirmation.
S8. Assignment decision: "Que esa decision quede como configuracion para el propietario/administrador (por defecto al de menor precio)". Approved policies: lowest price (default), fewest active appointments that day, stable professional order. Stable tie-breaks; protect tenant/owner boundaries.
S9. "Armemos el plan y luego implementamos." Plan approved through "Sí, implementar el plan". Preserve unrelated dirty landing files; no dependencies; no publishing. Functional tests, existing behavior checks and desktop/mobile visual checks.

## Tasks
T1 | S1,S3 | route: gentle-ai-worker (context backstop) | in_progress | Remove accent control and add editable heading; commit: pending.
T2 | S2 | route: gentle-ai-worker (context backstop) | pending | Light/dark and contrast validation; Risk: item 3 (shared public branding tokens); commit: pending.
T3 | S4,S5 | route: gentle-ai-worker (context backstop) | pending | Accessible horizontal picker with initials and Cualquiera; commit: pending.
T4 | S6,S7,S8 | route: gentle-ai-worker (context backstop) | pending | Any-barber service/slot flow and owner assignment configuration; Risk: item 4 (booking concurrency), item 3 (shared availability); commit: pending.
T5 | S1-S9 | route: gentle-ai-verify + parent seam checks | pending | Independent verification, functional/browser/build checks and bounded corrections; commit: pending.

## Log
L1. Original request verbatim:
Ok, quitaremos el color de acento. Pero quiero que agreguemos dos funcionalidades de personalización nuevas.

1. Seleccionar modo oscuro o modo claro (con validaciones de contraste de colores).
2. Que el texto del titulo principal del banner se pueda personalizar (actualmente está fijo en "Tu próxima cita, a tu manera".
3. Sustituye el el selector desplegable por un selector horizontal de barberos con avatares circulares, manteniendo la estética minimalista y elegante que ya tiene la página de reservas de Barvel.

La idea sería que el cliente pueda identificar visualmente a su barbero sin tener que abrir un desplegable.
- Con fotografía: imagen de perfil circular.
- Sin fotografía: inicial de su nombre sobre un fondo suave del color de la barbería.
- Seleccionado: borde circular verde, una pequeña marca de confirmación y nombre resaltado.
- Sin preferencia: opción adicional de «Cualquiera», para encontrar el primer horario disponible.

Te dejo una captura de una referencia visual del nuevo selector en references llamada barber-selector-reference.png.

4. Si se selecciona sin preferencia o cualquiera el sistema dejará elegir cualquier servicio que ofrezca la barbería (y que al menos un barbero lo tenga en su lista de servicios) y mostrará los horarios disponibles según lo que haya encontrado el sistema.

Preguntame cosas si no queda clara alguna funcionalidad o necesitamos tomar otra cosa en cuenta. Armemos el plan y luego implementamos. (En una workunit diferente veremos como los barberos suben una foto de perfil).

L2. User decisions: "Rechazar el color y pedir otro"; "«Desde $X» y luego precio exacto (recomendado)"; "Que esa decision quede como configuracion para el propietario/administrador (por defecto al de menor precio)". Final plan approved: "Sí, implementar el plan".
L3. Exploration: accent tokens unused by resources/css; theme fixed light; no barber photo field; availability supports null barber and deduplicates by first id; service prices barber-specific. Existing dirty landing/assets/storage preserved. RDD mode off confirmed. Base commit: 401b1cc086e299ba87c98c4eb4bcaf331c24a29e.
L4. T1 writer first blocked by denied external skill (no changes); resumed with local project skills. Candidate written but partial: 26 focused PHP tests, 7 pass, 19 fail (mostly endpoint 404); parent reproduced same. JS tests 17 pass; Pint/diff check pass. Diagnosis explorer launched before further writes. No commit yet; T1 remains in progress.
L5. Runtime cause identified by parent: APP_URL=localhost (missing scheme) misbuilds test URLs. Process-only APP_URL=http://localhost yields 26/26 passing PHP tests, 448 assertions. No .env/routes changes. Worker resumed for final self-review/differential check; use scheme-qualified APP_URL for subsequent PHP tests.
