# Customer profile upcoming appointments
Add upcoming appointment management without replacing the existing tenant profile redesign.
Branch: feat/customer-profile-upcoming-appointments; delivery: ask-on-risk; checks: PHPUnit, Node, Chromium; forecast: 350–550 authored diff lines.

## Specs
S1. «Agrega una sección de «Próximas citas» al perfil del cliente, ubicada antes del historial de visitas, manteniendo el rediseño que acabas de implementar.»
S2. «Muestra todas las citas activas del cliente dentro del tenant actual, ordenadas cronológicamente, con fecha, hora, servicios, barbero, estado y acciones para reagendar o cancelar.»
S3. «Reutiliza el flujo de booking para reagendar, conservando la cita original hasta confirmar exitosamente el cambio. Para cancelar, utiliza un modal de confirmación.»
S4. «Ambas acciones deben respetar las políticas existentes de la barbería, mostrar claramente las restricciones aplicables y validarse también desde el backend. Revisa la lógica existente antes de crear nuevas funcionalidades o duplicar código.»
S5. «Incluye estados vacíos, de carga y error. Conserva la identidad visual dinámica del tenant, el diseño mobile-first y la consistencia con los componentes actuales. No rediseñes nuevamente el resto del perfil.»

## Tasks
T1 | S1–S5 | route: gentle-ai-worker (runtime context backstop) | done | implemented scoped list and signed management reuse; RED then GREEN PHP41/322, Node12; commit a302f10.
T2 | S1–S5 | route: gentle-ai-verify, Risk: item 2 (signed management authority) and item 3 (shared management policy helper) | done | independent verifier PASS S1–S5; PHP41/322 and Node12; parent differential20/165 each and Chromium6 pass; commit a302f10.
T3 | S1–S5 | route: parent | done | final checks passed; user authorized all pending structured commits and local main merge, tracked in pending-work-main-integration.md.

## Log
L1. Original request:
Agrega una sección de «Próximas citas» al perfil del cliente, ubicada antes del historial de visitas, manteniendo el rediseño que acabas de implementar.

Muestra todas las citas activas del cliente dentro del tenant actual, ordenadas cronológicamente, con fecha, hora, servicios, barbero, estado y acciones para reagendar o cancelar.

Reutiliza el flujo de booking para reagendar, conservando la cita original hasta confirmar exitosamente el cambio. Para cancelar, utiliza un modal de confirmación.

Ambas acciones deben respetar las políticas existentes de la barbería, mostrar claramente las restricciones aplicables y validarse también desde el backend. Revisa la lógica existente antes de crear nuevas funcionalidades o duplicar código.

Incluye estados vacíos, de carga y error. Conserva la identidad visual dinámica del tenant, el diseño mobile-first y la consistencia con los componentes actuales. No rediseñes nuevamente el resto del perfil.

L2. Exploration: public signed management routes and CSRF already exist. PublicBookingManagementController guards scheduled status, tenant availability/module and 12h cutoff. Reschedule uses AppointmentScheduler transaction; no original cancellation before success. Reuse management GET for reschedule and signed cancel POST with dialog. Extract existing policy check, do not invent tenant configuration. Existing profile redesign remains untouched except upcoming integration. RDD clone-local off.
L3. Existing tree contains extensive unrelated dirty auth/backend/frontend changes. Parent must preserve all of them; no blanket staging, reset, or formatter sweep. Prior profile Feature12/91 and push6/20, dialog Unit3, build/Pint pass. Broad JS51:37 pass,14 fail from preexisting public-booking mock document.addEventListener missing. APP_URL=http://localhost required for tests. Prior Chromium rendered real HTTP HTML using sqlite memory and mocked asset transport: 6 passing cases for 351/390/1440px and two tenants, native dialogs/focus/overflow verified. Temporary verification files: /tmp/barberhub-profile-ZM01zo.
L4. First worker RED observed upcoming-section Feature failure and missing-submit-handler Node failure. GREEN PHP40/316 assertions and Node4 passed; build parent exit0. Parent readback requested fixing doubled date escapes and making cancellation errors actionable inline rather than leaving the profile for a generic native 404. T1 remained in progress pending correction.
L5. Worker correction complete: PHP41/322 assertions and Node12 pass, inline cancellation HTTP/network errors and explicit retry added, expected redirect required for success; native fallback retained. Differential old/new check not executed by worker due edit-surface restriction; parent owns scratch check. T1 done; T2 started.
L6. T2 completed: independent verifier PASS S1–S5, PHP41/322 and Node12. Parent Node12 and diff-check pass; final build exit0. Differential old/new management controller+support bootstrapped from HEAD,20 public endpoint cases/165 assertions both exit0, stderr empty, identical outcomes. Chromium actual Blade/built assets with local HTTP fixture transport:6 pass (351/390/1440px ×2 tenant accents), upcoming before history, no overflow, confirmation-only, pending, native Escape/focus, inline404 error then explicit retry and real302 success refresh. Backend mutations separately tested, not end-to-end browser DB mutations. Earlier intercepted mock failed because redirected GET bypassed interception; changed to local HTTP server, no source fix. Fixture omits service-worker script and logs MIME warning; expected synthetic404 logs too, no uncaught page errors. Parent visually inspected mobile profile/error and desktop confirm screenshots under /tmp/barberhub-profile-ZM01zo.
L7. T3: no source checks remain. Git source files include preexisting unrelated dirty auth changes and an untracked profile wrapper dependency; do not bundle them into automatic commit. Ask user whether to retain uncommitted verified feature or authorize separate broader commit preparation. No push/PR authorized.
L8. User decision verbatim: Commitea todo lo pendiente estructuradamente y mergea a main
Commit/integration continuation now tracked in odd/tasks/pending-work-main-integration.md; implementation/checks complete here.
