# Versioning — Verdad o Reto

## Esquema de versiones

Se utiliza **Semantic Versioning** (`major.minor.patch`):

| Componente | Significado |
|---|---|
| **Major** | Cambios incompatibles en la arquitectura o funcionalidad principal |
| **Minor** | Nuevas funcionalidades compatibles hacia atrás |
| **Patch** | Corrección de errores, optimizaciones, cambios internos |

Durante el desarrollo previo al lanzamiento se usa el sufijo `-alpha` y `-beta`.

---

## Roadmap de versiones

### v0.1-alpha — Estructura base

- Creación del proyecto Android con Compose y Material 3.
- Sistema de navegación con Navigation Compose.
- Tema claro/oscuro con persistencia en DataStore.
- Pantallas: Home, Ajustes, Acerca de.
- Archivos de documentación completos.

### v0.2-alpha — Persistencia y personalización

- Base de datos Room con 3 entidades: `PlayerEntity`, `CategoryEntity`, `QuestionEntity`.
- CRUD completo de jugadores con estado `isActive`.
- CRUD de categorías personalizadas con icono y color.
- Gestión de preguntas (verdades y retos).
- Sistema de favoritos mediante campo `isFavorite`.
- Pantallas: Jugadores, Categorías, Detalle de categoría.

### v0.3-alpha — Motor del juego

- `GameEngine` independiente de la base de datos.
- Algoritmo de turnos: selección de jugador, categoría, tipo y pregunta.
- Sistema de evitar repeticiones hasta agotar el ciclo.
- Pantalla de juego con tarjetas y gestos de deslizamiento.
- Registro de `timesShown` en cada pregunta.

### v0.4-beta — Pulido y datos

- Importación y exportación de categorías en JSON.
- Validación de formato JSON en importación.
- Compatibilidad con color dinámico Material You (Android 12+).
- Pruebas exhaustivas de flujo completo.
- Optimización de rendimiento y memoria.

### v1.0 — Lanzamiento Google Play

- Icono adaptativo y assets finales.
- Firma de release con keystore.
- ProGuard / R8 para ofuscación.
- Capturas de pantalla para la tienda.
- Política de privacidad.
- Bundle `.aab` firmado.
- Publicación en Google Play Console.

### v1.1 (futuro) — Mejoras post-lanzamiento

- Posibilidad: estadísticas de partidas.
- Posibilidad: historial de preguntas mostradas.
- Posibilidad: más categorías predefinidas.
- Posibilidad: personalización avanzada de temas.

---

## Reglas de versioning

| Situación | Acción |
|---|---|
| Bug fix en producción | Incrementar `patch` (ej: 1.0.0 → 1.0.1) |
| Nueva funcionalidad | Incrementar `minor` (ej: 1.0.0 → 1.1.0) |
| Cambio incompatible | Incrementar `major` (ej: 1.0.0 → 2.0.0) |
| Versión en desarrollo | Postfijo `-alpha` o `-beta` (ej: 0.3.0-alpha) |
| Release candidate | Postfijo `-rc.1`, `-rc.2` |

---

## Compatibilidad hacia atrás

- Las migraciones de Room deben ser compatibles con versiones anteriores de la BD.
- El formato JSON de importación/exportación usa un campo `version` para evolucionar sin romper archivos existentes.
- Los cambios en DataStore deben agregar nuevas claves sin eliminar las existentes.
