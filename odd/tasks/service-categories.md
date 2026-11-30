# Service categories
Objective: implement the approved service-category proposal. Branch: `feat/service-categories`; delivery: `ask-on-risk` (no publishing authorized).
Checks: PHPUnit (`php artisan test --compact`), Node (`npm test` if available), Vite build, Pint. Baseline: `dcf74e3c27c4812ee6306b197856ea8920e11cbb`. RDD: off (clone-local).

## Specs
S1. Original request: "Hola, quiero que planeemos como podríamos crear categorías para los servicios que ofrecen las barberías. Por ejemplo, cortes, barba, tratamientos, paquetes, etc. Y que en la pagina publica de /book se vea reflejada la categorización". Approved choices: "Personalizables por barbería (recomendado)" and "Una categoría por servicio (recomendado)".
S2. Approved proposal: "cada barbería administra sus categorías y cada servicio pertenece a una sola categoría", "una relación opcional desde el servicio: `service_category_id`". Category data: "Barbería a la que pertenece.", "Nombre.", "Orden de aparición." Enforce tenant-scoped assignment and management permissions consistent with services.
S3. Approved panel: "Una opción **Administrar categorías** para crear, renombrar y ordenar.", "Un selector de categoría al crear o editar un servicio.", "Mostrar la categoría en el listado de servicios.", "orden manual mediante botones para subir y bajar".
S4. Approved compatibility: "Seguirían disponibles y aparecerían como **«Otros servicios»** hasta que la barbería los clasifique.", "conservar sus servicios y dejarlos sin categoría", "Nunca borrar servicios ni afectar turnos por eliminar un agrupador." No automatic categorization or default category creation.
S5. Approved public UX: "secciones agrupadas", "sin agregar un paso obligatorio para elegir categoría". "Mostrar únicamente los servicios activos que ofrece el profesional elegido.", "Mostrar únicamente las categorías que tengan servicios disponibles para ese profesional.", "Respetar el orden configurado por la barbería.", "Dejar «Otros servicios» al final.", "Recalcular los grupos al cambiar de profesional, conservando las reglas actuales de selección." Update initial Blade and refreshed JS consistently, preserve mobile wizard.
S6. Approved scope: "Sin subcategorías, selección múltiple de servicios ni lógica especial de paquetes." Packages remain ordinary services with their own price and duration. Reuse existing UI styles and dependencies; no redesign, icons, or mockups.

## Tasks
T1 | S1-S4,S6 | writer: gentle-ai-worker (context backstop) | in_progress | Manage tenant categories, optional assignment, migrations, panel and regression tests; commit pending. Risk: item 2 (tenant authorization and cross-tenant assignment).
T2 | S4-S6 | writer: gentle-ai-worker (context backstop) | pending | Group public booking services in initial and refreshed rendering, regression tests; commit pending. Risk: item 3 (existing service selection/rendering contracts).
T3 | S1-S6 | verifier: gentle-ai-verify, parent seam checks | pending | Independent verification, integration suite/build and final evidence; commit pending.

## Log
L1. User request verbatim: Hola, quiero que planeemos como podríamos crear categorías para los servicios que ofrecen las barberías. Por ejemplo, cortes, barba, tratamientos, paquetes, etc. Y que en la pagina publica de /book se vea reflejada la categorización
L2. Human choices: Personalizables por barbería (recomendado); Una categoría por servicio (recomendado).
L3. User approval verbatim: Perfecto, apruebo la propuesta. Follow-up explicit tool selection: Implementar ahora.
L5. T1 first writer return partial: category/service/sorting focused suite 18 tests, 1 passed, 17 failed with HTTP 404. Parent reproduced new category creation 404; route:list confirms category and service routes registered, no route/config cache. Worker resumed with new diagnostic hypothesis (implicit binding/module middleware and exception trace); no passing claim. Pint passed. Full suite not yet run.
L4. Confirmed no .ai/rules directory. Preserve existing untracked app/Http/Controllers/Http/, image Zone.Identifier files and storage/. RDD off; no native review to start. Forecast ~800-1100 authored diff lines including tests; local slices: tenant management T1, public booking T2. Publishing strategy remains ask-on-risk only if publishing requested. Generated migration must be additive and nullable for existing services. No production migration execution authorized: use isolated test DB only.
