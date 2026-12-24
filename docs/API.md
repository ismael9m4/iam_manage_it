# API

## Versión

`/api/v1/`

## Principios

- autenticación;
- autorización;
- validación;
- paginación;
- respuestas consistentes;
- errores consistentes;
- no exponer campos internos innecesarios.

## Recursos previstos

```text
/auth
/clients
/affiliations
/plans
/equipment
/equipment-types
/specialists
/services
/cases
/laboratory
/budgets
/spare-parts
/guarantees
/reports
/notifications
```

No todos deben implementarse en la primera fase.

## Documentación

Usar OpenAPI cuando el conjunto de endpoints tenga suficiente estabilidad.

## Idempotencia

Operaciones que puedan repetirse accidentalmente, especialmente financieras, deben tener protección contra duplicación.

## Fase 10 — webhook de Google Chat

`POST /api/v1/chat/google-chat` es el único endpoint nuevo de la API y **no usa Sanctum**:

- **autenticación oficial de Google Chat (D088):** `Authorization: Bearer <token firmado por Google>`.
  Con `CHAT_GOOGLE_AUDIENCE` = número de proyecto se valida el JWT de
  `chat@system.gserviceaccount.com`; con `CHAT_GOOGLE_AUDIENCE` = URL del endpoint, el ID token
  OIDC (`iss = accounts.google.com`, `email = chat@system.gserviceaccount.com`, `email_verified`).
  Firma RS256 contra los certificados públicos de Google (cacheados). Modo alternativo
  `CHAT_GOOGLE_AUTH_MODE=bearer` sólo para un relay propio (`CHAT_GOOGLE_BOT_TOKEN`);
- la autenticación corre **antes** de validar el payload: credencial inválida → `401`;
- `throttle:30,1` por IP y middleware `module.active:chat` (módulo inactivo → `403`);
- validación con `ChatMessageRequest` (`type`, `message.name` obligatorio en `MESSAGE`,
  `message.text`/`argumentText` ≤ 4096);
- deduplicación por `message.name` (`google_message_id` UNIQUE): un reintento devuelve la respuesta
  original sin ejecutar de nuevo el comando;
- respuesta `200 {"text": "..."}` (texto simple, D090); `ADDED_TO_SPACE` devuelve la ayuda y otros
  eventos `{}`; errores `422` (validación) y `500` genérico sin detalles internos (D104).

Comandos (D089), insensibles a mayúsculas: `ayuda`, `mis tickets`, `ticket estado TKT-000001`,
`ticket nuevo <asunto> | <descripción>`, `ticket cerrar TKT-000001`,
`inventario cobertura [YYYY-MM]`. El emisor debe existir en `chat_identities` y estar activo; para
crear tickets su identidad debe tener `client_id`. "Mis tickets"/estado/cierre operan sólo sobre
tickets propios (creados, asignados o del cliente vinculado). Cualquier otro texto (finanzas,
saldos, credenciales, QR, planes, borrados) recibe una respuesta fija y se audita
`chat.query.denied`.

Configuración en Google Cloud: app de Chat con *HTTP endpoint URL*
`https://<host>/api/v1/chat/google-chat`; *Authentication Audience* = `Project Number` o
`HTTP endpoint URL`, con el mismo valor en `CHAT_GOOGLE_AUDIENCE`.

Los recursos web de Fase 10 (tickets, solicitudes, cambios, sedes, inventario, casos, identidades
de chat) no se agregan a la API REST por ahora: se acceden por las rutas Blade documentadas en
`MODULES.md`. Los recursos nuevos usan ULID en la ruta; un ULID inexistente responde 404 (o el
envelope JSON equivalente bajo `/api/*`).
