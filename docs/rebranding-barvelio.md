# Barvel: transición comercial y compatibilidad

**Barvel es el nombre comercial actual del proyecto, antes Barvelio y originalmente BarberHub: es la misma aplicación, con la misma arquitectura, datos, funcionalidades, historial y decisiones técnicas.** Renombrar el repositorio o la carpeta no forma parte de este ajuste comercial; cualquier cambio administrativo requiere una decisión separada del propietario. No se define un dominio nuevo.

El contexto vigente es [BARVEL_CONTEXT.md](../BARVEL_CONTEXT.md). Los registros anteriores que mencionan `BARBERHUB_CONTEXT.md` documentan el nombre que tenía ese archivo; no deben reescribirse.

## Alcance de esta entrega

- Nombre comercial centralizado en `config('app.name')`, con `Barvel` como default.
- Textos de vistas, notificaciones, Calendar y PWA; no rediseño ni funcionalidades nuevas.
- Contratos persistentes heredados conservados; ningún cambio de datos o migraciones ejecutadas.
- Contexto renombrado y referencias vigentes actualizadas en la misma unidad de trabajo.
- Gráficos definitivos, dominio, producción y administración externa son unidades separadas.

## Antes de actualizar un entorno existente

**No desplegar basándose únicamente en los defaults del código.** Esta implementación no modifica archivos de entorno, credenciales ni secret stores; los valores reales deben revisarse de forma sanitizada por entorno.

1. Registrar el valor efectivo anterior de `SESSION_COOKIE`, `CACHE_PREFIX` y `REDIS_PREFIX`, incluidos los derivados si no había override. No publicar secretos ni datos de sesiones.
2. Fijar explícitamente esos mismos valores si difieren de los defaults heredados de la tabla siguiente. No renombrarlos por estética.
3. Actualizar manualmente `APP_NAME=Barvel` y, si existe un override, `MAIL_FROM_NAME=Barvel`. Un `APP_NAME=BarberHub` o `APP_NAME=Barvelio` existente continúa prevaleciendo sobre el default nuevo.
4. Conservar `APP_KEY`, dirección del remitente, `APP_URL`, dominio/path de cookies, stores, conexiones y credenciales. No regenerar claves OAuth/VAPID/2FA.
5. Reconstruir assets y caché de configuración en el entorno autorizado; reiniciar workers mediante el procedimiento habitual de despliegue para cargar la nueva configuración. No purgar trabajos ni sesiones.
6. Verificar una sesión iniciada antes del cambio, acceso tenant, reservas, notificaciones y la actualización de una PWA instalada.

La configuración de Laravel lee las variables de entorno desde los archivos `config/`; las vistas y servicios utilizan `config()`. Los defaults técnicos de sesión/caché/Redis dejan de depender del nombre comercial. Los overrides explícitos siguen siendo la autoridad de cada entorno.

Las clases y tokens `barvelio-*` y los prefijos `bh-*` son identificadores internos: se conservan sin cambios en este ajuste comercial.

## Referencias que se conservan y por qué

| Categoría | Referencia | Justificación / decisión |
|---|---|---|
| C: sesión | `barberhub-session` | Default heredado fijo; no desconectar navegadores por un cambio de marca. Conservar el valor efectivo explícito si era otro. |
| C: caché | `barberhub-cache-` | Default heredado fijo; mantener el espacio lógico y sus controles. |
| C: Redis | `barberhub-database-` | Default heredado fijo; mantener acceso a las claves existentes. |
| C: navegador | `barberhub:pwa:*`, `barberhub-session-*` | Conservar supresión de avisos, coordinación entre pestañas y mensajes de sesión. |
| C: service worker | `barberhub-shell-v1` y `barberhub-shell-` | No cambiar el protocolo de caché/limpieza por estética. |
| C: identidad PWA | `id: /`, `scope: /`, `start_url: /dashboard` | Conservar la identidad y navegación de la aplicación instalada en su origen actual. |
| B/C: assets | `/icons/barberhub-{180,192,512}.png` y gráficos existentes | URLs compatibles; los gráficos definitivos requieren entrega y aprobación independientes. |
| C: datos | Tablas, migraciones, DB/usuario y `barberhub-postgres` | No hay migración ni renombrado de datos. |
| C: volumen | `barberhub_barberhub-postgres-data` | Volumen físico observado: debe preservarse exactamente. |
| D: Google | IDs de calendario/evento, conexiones, tokens, callbacks, scopes | No recrear recursos ni renombrar calendarios existentes. La marca afecta nombres de calendarios nuevos y descripciones de eventos que la aplicación gestione normalmente. No se fuerza un backfill extraordinario. |
| D: GitHub | `Juliox14/barberhub`, remote actual | Lo modifica el propietario, no esta implementación. |
| B: paquetes | `laravel/laravel`, nombre heredado del lock NPM | No son una publicación comercial de Barvel. No regenerar locks ni actualizar dependencias solo por la marca. |
| B: PHP | Namespace `App\` | Se conserva la arquitectura; no hay un namespace comercial que migrar. |
| E: fixtures | `barberhub.test`, nombres de stores y contraseñas de prueba | Identificadores ficticios estables, no dominio comercial ni textos de producción. |
| E: historia | `odd/tasks/*` anteriores, commits, decisiones, demos y diseños previos | Preservar pedidos originales, evidencia y trazabilidad; no convertir diseños previos en activos aprobados. |
| C/E: memoria | Proyecto Engram `barberhub` e identidad Git persistente | Barvel es un alias comercial del mismo proyecto; no duplicar ni borrar conocimiento. |

Los archivos estáticos `manifest.webmanifest` y `offline.html` conservan su arquitectura estática y declaran Barvel explícitamente. No se agrega una ruta dinámica ni otra infraestructura para generarlos. Una revisión de contenido (comentario) del archivo del service worker provoca que el navegador detecte bytes nuevos y vuelva a instalar el shell, precargando la página offline actualizada sin cambiar el nombre de caché ni sus algoritmos. La visibilidad del nombre actualizado en instalaciones existentes depende del navegador y de la plataforma; no se exige una reinstalación universal.

## Docker: identidad observada y propuesta estable

Inspección de Fase 0 (solo lectura):

| Elemento | Valor observado |
|---|---|
| Proyecto Compose | `barberhub` |
| Servicio / contenedor | `postgres` / `barberhub-postgres` |
| Imagen | `postgres:16-alpine` |
| Volumen físico | `barberhub_barberhub-postgres-data` |
| Montaje en contenedor | `/var/lib/postgresql/data`, lectura/escritura |
| Mountpoint del daemon | `/var/lib/docker/volumes/barberhub_barberhub-postgres-data/_data` |
| Puerto host | `5432` |
| Origen registrado de Compose | `/mnt/c/Proyectos/BarberHub/docker-compose.yml` |

El origen registrado no es el checkout Linux `/home/juliox/proyectos/BarberHub`. No se inspeccionó la otra copia ni se asumió que estuviera sincronizada. Antes de administrar el stack desde otra ubicación, acordar qué archivo Compose será autoritativo.

**Propuesta pendiente de aprobación, no aplicada en este commit:** fijar `name: barberhub` y vincular el volumen lógico `barberhub-postgres-data` al volumen físico observado mediante `name: barberhub_barberhub-postgres-data`, evaluando `external: true` para fallar si falta en vez de crear otro vacío. Comprobar también `COMPOSE_PROJECT_NAME` y los argumentos `-p`, que pueden prevalecer sobre el nombre declarado.

No ejecutar Compose desde los dos worktrees. No iniciar una segunda base, reiniciar contenedores, eliminar volúmenes ni ejecutar `docker compose down -v`. No copiar en caliente el directorio interno del volumen como sustituto de un respaldo consistente.

## Respaldo y restauración verificables (procedimiento, no evidencia ejecutada)

Requiere autorización y una ubicación privada aprobada fuera del repositorio:

1. Confirmar contenedor, base, versión, rol, extensiones y volumen efectivos sin imprimir credenciales.
2. Generar un dump lógico custom con `pg_dump` de PostgreSQL 16 usando la configuración interna del contenedor; proteger el archivo porque contiene datos personales.
3. Registrar fecha, tamaño, versión y checksum. Inventariar por separado roles/permisos y su restauración segura; no publicar verificadores de contraseñas.
4. Comprobar `pg_restore --list`. Esto por sí solo **no demuestra restaurabilidad**.
5. Restaurar con parada ante errores en PostgreSQL 16 aislado, con otra base, puerto y volumen; jamás sobrescribir el recurso existente.
6. Comparar estructura, migraciones, constraints, recuentos e invariantes tenant/citas; ejecutar pruebas funcionales contra esa copia sin exponer datos.
7. Registrar resultado y política de conservación. Ningún respaldo, restauración o limpieza de recursos fue ejecutado como parte del rebranding del código.

## Carpeta, repositorio y herramientas: checklist del propietario

- [ ] Verificar el respaldo y su restauración antes de renombrar la carpeta.
- [ ] Acordar la fuente Compose autoritativa y aprobar la configuración estable del volumen existente.
- [ ] Solo si se aprueba un renombre técnico separado, renombrar GitHub y actualizar el remote; comprobar los accesos.
- [ ] Solo si se aprueba un renombre técnico separado, detener procesos vinculados al directorio viejo y renombrar manualmente la carpeta conservando `.git`.
- [ ] Verificar `git worktree list` y los punteros `.git` de worktrees enlazados. El cambio del directorio común puede requerir `git worktree repair`, previa autorización.
- [ ] Revisar `.mcp.json`, `.pi/mcp.json` y `opencode.json`: apuntan a `/mnt/c/Proyectos/BarberHub/artisan` mediante `wsl.exe`. No trasladar esa ruta ciegamente a otro sistema.
- [ ] Reabrir Pi/Gentle y verificar instrucciones, skills y Boost. Las aprobaciones globales MCP son específicas de ruta; revalidarlas mediante su interfaz normal, sin editar confianza para eludir controles.
- [ ] Verificar que `mem_current_project` devuelva `barberhub` y leer una observación histórica. Conservar `.git/engram-project-identity.json`; no inicializar un proyecto de memoria nuevo.
- [ ] Verificar Compose, el contenedor y el montaje del mismo volumen. No crear un stack por worktree.
- [ ] Hacer cambios administrativos externos por separado. No cambiar dominio ni desplegar producción como parte de este checklist de código.

## Landing suspendida: integración posterior

La rama `feat/public-cinematic-landing` conserva su commit WIP y cambios locales. Esta rama de rebranding nace de `main` y no incorpora GSAP ni assets/implementación cinematográficos.

Al retomar la landing, preservar primero sus cambios pendientes mediante una estrategia selectiva autorizada. No hacer merge sobre su checkout sucio ni usar stash/reset/clean automáticamente. Una vez integrado el rebranding de manera autorizada en `main`, integrar `main` hacia la rama de la landing y adaptar solamente su marca.

Solapamientos previstos: `resources/views/welcome.blade.php`, cambios locales de `resources/views/layouts/guest.blade.php` y `lang/es.json`; los locks pueden conflictuar si se normalizan innecesariamente. Mantener entradas Vite, animación y assets propios de la landing en esa rama. Nunca integrar la landing incompleta hacia `main` para resolver el rebranding.

## Activos definitivos pendientes (unidad independiente)

No se generan logos, favicons, paletas ni placeholders:

| Entrega | Requisito técnico |
|---|---|
| Icono Apple | PNG 180 × 180. |
| Icono PWA | PNG 192 × 192. |
| Icono PWA grande | PNG 512 × 512, compatible con zona segura maskable. |
| Logo principal | Original vectorial y exportación transparente para los usos existentes; el PNG actual mide 1254 × 1254. |
| Recurso de errores | Composición definitiva que respete el uso actual; recurso existente 1069 × 597. |
| Favicon | Entrega definitiva aprobada; el ICO heredado de `main` está vacío, no se inventa uno. |
| Logo cinematográfico | Entrega separada para la landing, manteniendo proporción/transparencia según su implementación al retomarla. |

El fondo de login actual mide 1672 × 941; no necesita reemplazo automático por cambiar el nombre. Las dimensiones actuales describen compatibilidad, no autorizan un rediseño. Los diseños históricos bajo `design/` no son un kit Barvel aprobado.

## Validación y límites

Línea base de `main`: PHP 733 pruebas, 732 aprobadas y una omitida por requerir PostgreSQL (6349 aserciones). Node 38 pruebas, 36 aprobadas y dos fallos preexistentes del harness VM por `ERR_VM_DYNAMIC_IMPORT_CALLBACK_MISSING`; no se corrigen ni se ocultan aquí. `npm run build` pasa con los enlaces de dependencias conservados.

Resultado integrado de esta rama: PHP 739 pruebas, 738 aprobadas y una omitida (6379 aserciones); Node 42 pruebas, 40 aprobadas y los mismos dos fallos VM preexistentes. Las pruebas enfocadas de marca/service worker/coordinación de sesiones pasan 27/27. Build, caché de configuración y listado de 115 rutas pasan. Una comprobación diferencial contra la base compara stdout, stderr y exit code de rutas y cuatro consultas de configuración con overrides explícitos: cinco comparaciones idénticas. No se modificaron los harnesses VM anteriores para obtener estos resultados.

Las pruebas de Calendar usan HTTP simulado. SQLite no verifica concurrencia PostgreSQL. La instalación/actualización PWA en dispositivos reales, las credenciales/callbacks reales, los valores protegidos del entorno y producción necesitan comprobaciones separadas; no se presentan como verificados por esta entrega.

## Rollback

Revertir únicamente las unidades locales del rebranding con sus tests y documentación; no resetear ni limpiar el checkout de la landing. Mantener los valores técnicos efectivos, claves, IDs y volumen permite revertir código/configuración sin migrar datos. Usar assets y caché de configuración compatibles con la versión restaurada.

Una corrección PWA requiere publicar una actualización compatible y comprobar el ciclo del service worker, no asumir que todos reinstalarán. No renombrar ni vaciar sus claves para forzar el cambio. Los renombrados externos/carpeta/remote los revierte el propietario si fuera necesario.
