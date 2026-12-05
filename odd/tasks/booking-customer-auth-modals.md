# Booking customer authentication modals
Implement the requested booking-only authentication UX using existing contextual authentication.
Preserve unrelated changes; general verification from the previous feature is paused by the latest request.

## Specs
S1. "Modifica los botones existentes, no agregues otros duplicados." "«Iniciar sesión»: botón secundario tipo ghost, sin subrayado." "«Únete a [barbería]»: botón primario sólido, utilizando el color principal personalizado de la barbería, con texto de contraste adecuado y bordes redondeados." "Mantén ambos botones alineados verticalmente, con espaciado consistente y estados hover, focus y active." "En dispositivos móviles, adapta los textos y tamaños para evitar desbordamientos. Puedes utilizar «Únete» y un icono de inicio de sesión con su correspondiente etiqueta accesible." "No utilices el verde de Los Muchachos como color fijo. Los estilos deben responder al branding de cada tenant."
S2. "Ambos botones deben abrir modales sobre la propia página de booking, en lugar de redirigir a una página independiente." "Los modales deben contemplar:" "Inicio de sesión." "Registro e incorporación." "Verificación de correo mediante código." "Recuperación de contraseña." "Confirmación de incorporación para usuarios ya autenticados." "Permite alternar entre los distintos estados sin abandonar innecesariamente la página de booking."
S3. "Utiliza el lenguaje visual del booking actual:" "Logo y nombre de la barbería." "Colores personalizados del tenant." "Tipografía existente." "Diseño minimalista." "Overlay oscuro sutil." "Animaciones de apertura y cierre discretas." "Compatibilidad responsive." "Gestión accesible del foco y navegación por teclado." "Marca Barvel únicamente como firma tecnológica discreta." "No reutilices la imagen de fondo, el isotipo principal, los mensajes comerciales ni el layout del login administrativo."
S4. "Reutiliza la lógica de autenticación e incorporación ya implementada. No reconstruyas el backend innecesariamente." "Conserva las rutas contextualizadas para accesos directos, invitaciones y recuperación de contraseña." "Mantén las selecciones y el progreso de la reserva durante el proceso de autenticación, incluso cuando se produzca una rotación de sesión." "Respeta los estados de pertenencia, la incorporación explícita y la posibilidad de reservar como invitado." "No modifiques el login administrativo ni rediseñes el resto del booking."
S5. "Implementa directamente estos ajustes y ejecuta únicamente las pruebas relevantes. Evita auditorías generales, delegaciones innecesarias e informes extensos."

S6. Latest presentation-only refinement (verbatim):

Mejora la UI/UX de todos los modales de autenticación del booking público. Actualmente tienen demasiado espacio vertical, alturas desproporcionadas y una distribución poco cuidada.

Realiza los siguientes ajustes:

- Utiliza altura dinámica según el contenido, eliminando espacios vacíos innecesarios.
- Reduce la separación entre campos y unifica los paddings.
- Centra el logo, nombre de la barbería, título y descripción.
- Sustituye el texto «Cerrar» por un icono X en la esquina superior derecha.
- Unifica el diseño, tamaño y estados de focus de los inputs, incluyendo el autocompletado del navegador.
- Agrega el icono para mostrar u ocultar contraseña también en el login.
- Compacta los requisitos de contraseña, evitando repetir información y utilizando indicadores visuales de cumplimiento.
- Corrige la caja vacía debajo de la confirmación de contraseña.
- Separa adecuadamente el botón principal, los enlaces secundarios y la firma «Tecnología de Barvel».
- Elimina textos redundantes, como el nombre de la barbería repetido en recuperación de contraseña.
- Evita el scroll interno cuando el contenido pueda caber naturalmente en pantalla. Consérvalo únicamente cuando sea necesario en pantallas pequeñas.
- Bloquea el desplazamiento del booking mientras el modal esté abierto.

Busca una estética moderna, minimalista, compacta y profesional. Utiliza un componente base compartido para mantener consistencia entre todos los modales y respeta el branding dinámico de cada barbería.

Limítate a corregir la presentación y experiencia de usuario. No modifiques la lógica de autenticación ni las reglas de seguridad. Implementa directamente los cambios sin realizar auditorías generales.

## Tasks
T1 | S1-S5 | route: parent inline; one bounded explorer map only after evidence-budget trigger | paused after scope change | Tenant modal shell, reusable contextual presentation and minimal safe session/draft bridge; focused test-first. Risk: none (presentation-only auth branches; no guard, session, proof or permission changes; existing summary endpoint revalidates new drafts). Commit: pending.
T2 | S1-S5 | route: parent focused HTTP/browser checks; no security-policy bridge or general audit | paused after scope change | Relevant HTTP/JS/browser checks, build/format, concise delivery with actual limitations. Commit: pending.

T3 | S6 | route: parent inline; one read-only map on evidence-budget trigger | done | Compact shared customer presentation, content-based iframe sizing, background scroll lock/restoration, working customer password toggles, compact criteria/confirmation and tenant autofill. Risk: none (customer presentation only; no shared password-helper/backend/security changes). Commit: not created for this bounded follow-up; previous uncommitted work remains preserved.

## Log
L1. User request (verbatim):

Necesito corregir la UI/UX de autenticación de clientes en el booking público.

Actualmente ya existen las opciones «Iniciar sesión» y «Únete a [barbería]» en el encabezado, pero ambas tienen apariencia de enlaces de texto subrayados y redirigen a interfaces que reutilizan el diseño administrativo de Barvel.

### Jerarquía visual

Modifica los botones existentes, no agregues otros duplicados.

- «Iniciar sesión»: botón secundario tipo ghost, sin subrayado.
- «Únete a [barbería]»: botón primario sólido, utilizando el color principal personalizado de la barbería, con texto de contraste adecuado y bordes redondeados.
- Mantén ambos botones alineados verticalmente, con espaciado consistente y estados hover, focus y active.
- En dispositivos móviles, adapta los textos y tamaños para evitar desbordamientos. Puedes utilizar «Únete» y un icono de inicio de sesión con su correspondiente etiqueta accesible.

No utilices el verde de Los Muchachos como color fijo. Los estilos deben responder al branding de cada tenant.

### Comportamiento

Ambos botones deben abrir modales sobre la propia página de booking, en lugar de redirigir a una página independiente.

Los modales deben contemplar:

- Inicio de sesión.
- Registro e incorporación.
- Verificación de correo mediante código.
- Recuperación de contraseña.
- Confirmación de incorporación para usuarios ya autenticados.

Permite alternar entre los distintos estados sin abandonar innecesariamente la página de booking.

### Diseño de los modales

Utiliza el lenguaje visual del booking actual:

- Logo y nombre de la barbería.
- Colores personalizados del tenant.
- Tipografía existente.
- Diseño minimalista.
- Overlay oscuro sutil.
- Animaciones de apertura y cierre discretas.
- Compatibilidad responsive.
- Gestión accesible del foco y navegación por teclado.
- Marca Barvel únicamente como firma tecnológica discreta.

No reutilices la imagen de fondo, el isotipo principal, los mensajes comerciales ni el layout del login administrativo.

### Consideraciones técnicas

Reutiliza la lógica de autenticación e incorporación ya implementada. No reconstruyas el backend innecesariamente.

Conserva las rutas contextualizadas para accesos directos, invitaciones y recuperación de contraseña.

Mantén las selecciones y el progreso de la reserva durante el proceso de autenticación, incluso cuando se produzca una rotación de sesión.

Respeta los estados de pertenencia, la incorporación explícita y la posibilidad de reservar como invitado.

No modifiques el login administrativo ni rediseñes el resto del booking.

Implementa directamente estos ajustes y ejecuta únicamente las pruebas relevantes. Evita auditorías generales, delegaciones innecesarias e informes extensos.

L2. Previous general audit/full-suite/differential work stopped at safe checkpoints; no running checks remain from those workers. Unverified earlier edits are preserved, not rolled back. One bounded read-only explorer maps the existing session/draft seam after the exploration budget fired; implementation remains inline. No artboards: direct production implementation, as requested.

L3. Native dialog with same-origin contextual forms keeps booking DOM alive. Tenant-only presentation includes contextual security/conflict and invitation confirmation; administrative views are not edited by this request. CSRF is refreshed from current server HTML. Summaries are reissued through the existing validated endpoint, not transferred/re-keyed; proofs/session ownership checks are unchanged. HTTP RED4 -> GREEN127tests/1189assertions. Pint/syntax/build pass. Browser setup twice hung on the initial HTTP readiness GET; a bounded standalone server probe returned200. Conditional TCP readiness for these isolated fixtures addresses the stalled probe without weakening test assertions. One actual desktop failure identified incorrect selector-priority focus; fixed choosing autofocus explicitly and preserving opener nodes. Focused desktop/mobile confirmation is running.


L4. Previous browser result before this refinement: 4/8 passed (job16). Failed fixtures/selectors include desktop null wizard-step expectation, covered slot radio and mobile repeated account-code capture; guest-summary/login end-to-end still unproven. Those checks were not repaired/relabelled as passing by this presentation-only request. External managed isolated test server superseded the unsuccessful TCP readiness experiment in L3.

L5. User refinement (verbatim):

Mejora la UI/UX de todos los modales de autenticación del booking público. Actualmente tienen demasiado espacio vertical, alturas desproporcionadas y una distribución poco cuidada.

Realiza los siguientes ajustes:

- Utiliza altura dinámica según el contenido, eliminando espacios vacíos innecesarios.
- Reduce la separación entre campos y unifica los paddings.
- Centra el logo, nombre de la barbería, título y descripción.
- Sustituye el texto «Cerrar» por un icono X en la esquina superior derecha.
- Unifica el diseño, tamaño y estados de focus de los inputs, incluyendo el autocompletado del navegador.
- Agrega el icono para mostrar u ocultar contraseña también en el login.
- Compacta los requisitos de contraseña, evitando repetir información y utilizando indicadores visuales de cumplimiento.
- Corrige la caja vacía debajo de la confirmación de contraseña.
- Separa adecuadamente el botón principal, los enlaces secundarios y la firma «Tecnología de Barvel».
- Elimina textos redundantes, como el nombre de la barbería repetido en recuperación de contraseña.
- Evita el scroll interno cuando el contenido pueda caber naturalmente en pantalla. Consérvalo únicamente cuando sea necesario en pantallas pequeñas.
- Bloquea el desplazamiento del booking mientras el modal esté abierto.

Busca una estética moderna, minimalista, compacta y profesional. Utiliza un componente base compartido para mantener consistencia entre todos los modales y respeta el branding dinámico de cada barbería.

Limítate a corregir la presentación y experiencia de usuario. No modifiques la lógica de autenticación ni las reglas de seguridad. Implementa directamente los cambios sin realizar auditorías generales.

L6. Presentation evidence: RED17 retained legacy Cerrar text. GREEN18 passed4 compact layout/interaction cases; GREEN19 passed6 desktop/mobile presentation and existing modal-navigation cases. Reviewed desktop+mobile screenshots together, one bounded correction/confirmation round; no general audit. Input specificity caused a native autofill focus failure: helper binding failed once (job20), fixed by DOM.requestNode; RED21/22 exposed boxShadow:none, corrected base exclusions with :where plus autofill:focus. GREEN23 passed2 desktop/mobile native Chromium pseudo-state checks (email/password theme surface/text +2px outline). This emulates autofill state, not an actual password-manager flow. Final PHP67/503, JS password feedback4/4, build, Pint, syntax and scoped whitespace pass. Earlier PHP66/67 failure was the intentionally changed registration heading expectation; updated copy assertion retains tenant-name assertion and now passes. Whole-tree diff-check reported an unrelated pre-existing EOF blank in odd/tasks/customer-join-integrity.md; scoped checks pass and unrelated file not altered. No controllers, routes, auth/security rules or dependencies changed in this refinement; no push, migrations or commits.
