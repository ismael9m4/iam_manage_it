# Reglas del juego — Verdad o Reto

## Descripción general

El juego consiste en turnos donde un jugador (o el grupo en modo libre) recibe una tarjeta con una Verdad o un Reto de una categoría aleatoria. El jugador debe responder la verdad o cumplir el reto.

---

## Modos de juego

### Modo libre (sin jugadores)

- No hay turnos de jugadores.
- Las tarjetas se muestran una tras otra sin indicar "Turno de".
- Cualquier persona del grupo puede tomar la tarjeta.

### Modo con jugadores

- Aparece el texto **"Turno de: [Nombre]"** en la parte superior.
- Los jugadores rotan secuencialmente en el orden en que fueron agregados.
- Solo participan los jugadores con `isActive = true`.

---

## Algoritmo de turno

Cada turno sigue exactamente este orden:

```
1. Seleccionar jugador (si aplica)
2. Seleccionar categoría activa aleatoria
3. Decidir tipo: Verdad (50%) o Reto (50%)
4. Obtener pregunta aleatoria de la categoría y tipo
5. Mostrar tarjeta
6. Incrementar timesShown de la pregunta
```

### 1. Selección de jugador

- Solo aplica en **modo con jugadores**.
- Los jugadores se recorren en el orden de la lista (según `playerId`).
- Al llegar al último jugador activo, se vuelve al primero (circular).
- Los jugadores con `isActive = false` se saltan.
- Si no hay jugadores activos, se desactiva el modo jugadores automáticamente.

```
Ejemplo:
  Jugadores: [Ana, Bob, Carlos] (activos)
  Turno 1 → Ana
  Turno 2 → Bob
  Turno 3 → Carlos
  Turno 4 → Ana (vuelve al inicio)
```

### 2. Selección de categoría

- Se selecciona una categoría aleatoria entre las que tienen `isActive = true`.
- La selección es uniforme: todas las categorías activas tienen la misma probabilidad.
- Si una categoría activa no tiene preguntas disponibles del tipo seleccionado (todas agotadas o deshabilitadas), se vuelve a elegir otra categoría.
- Si ninguna categoría activa tiene preguntas disponibles, el ciclo se reinicia automáticamente después de notificar al usuario.

### 3. Decisión Verdad o Reto

- Probabilidad del 50% para Verdad, 50% para Reto.
- Se implementa como: `if (Random.nextBoolean()) "truth" else "dare"`.

### 4. Obtención de pregunta

- Se obtiene una pregunta aleatoria (`enabled = true`) de la categoría y tipo seleccionados.
- La pregunta no debe estar en la lista de **ya mostradas en la sesión actual**.
- Si todas las preguntas disponibles de esa categoría+tipo ya fueron mostradas, se pasa a otra categoría activa.
- Si se agotaron todas las combinaciones posibles, se reinicia el ciclo de preguntas.

### 5. Mostrar tarjeta

- Se muestra la tarjeta con el contenido de la pregunta.
- Se marca la pregunta como "mostrada en la sesión actual".

### 6. Registro de `timesShown`

- Inmediatamente después de mostrar la tarjeta, se incrementa `timesShown` en la base de datos.
- Esto es asíncrono y no bloquea la UI.

---

## Acciones del jugador

### Siguiente

- Descarta la pregunta actual.
- La pregunta se agrega a la lista de mostradas en la sesión.
- Se genera un nuevo turno.
- La tarjeta sale con animación hacia la izquierda.

### Omitir

- Descarta la pregunta actual **sin agregarla** a la lista de mostradas.
- La pregunta podrá volver a aparecer en el mismo ciclo.
- Se genera un nuevo turno.
- Útil cuando una pregunta no aplica o el jugador prefiere otra.

### Deslizar hacia abajo

- Equivalente a presionar **Siguiente**.
- La tarjeta sale con animación hacia abajo.

### Marcar favorito (solo Verdades)

- Alterna el campo `isFavorite` de la pregunta.
- Si está marcado, la pregunta aparece en la categoría **Favorita**.
- Las preguntas favoritas se muestran normalmente en su categoría de origen además de en Favorita.
- Los Retos no tienen opción de favorito.

---

## Ciclo de preguntas

### Estado de la sesión

El `GameEngine` mantiene en memoria un conjunto de IDs de preguntas ya mostradas en la sesión actual:

```kotlin
data class GameSession(
    val shownQuestionIds: MutableSet<Long> = mutableSetOf(),
    val currentPlayerIndex: Int = 0,
    val currentCycle: Int = 1
)
```

### Sin repeticiones

- Una pregunta no se repite hasta que se hayan recorrido **todas las preguntas disponibles** (`enabled = true`) de las categorías activas.
- Esto incluye tanto verdades como retos.
- "Omitir" **no** agrega la pregunta a `shownQuestionIds`, por lo que puede volver a aparecer.

### Fin del ciclo

Cuando todas las preguntas disponibles han sido mostradas:

1. Se limpia `shownQuestionIds`.
2. Se incrementa `currentCycle`.
3. Se muestra un Snackbar: "¡Ciclo completado! Las preguntas se reiniciaron."
4. Comienza un nuevo ciclo con todas las preguntas disponibles nuevamente.

### Categoría sin preguntas

- Si una categoría activa no tiene preguntas (`enabled = true`) en absoluto, se omite silenciosamente durante la selección.
- Si **ninguna** categoría activa tiene preguntas, se muestra un mensaje al usuario: "No hay preguntas disponibles en las categorías activas. Activa más categorías o agrega preguntas."

---

## Favoritos

### Reglas

- Cualquier Verdad puede marcarse como favorita mediante el icono ♡.
- Marcar/desmarcar es instantáneo y persiste en Room.
- La categoría **Favorita** se construye dinámicamente consultando `isFavorite = true`.
- Si no hay preguntas favoritas, la categoría aparece vacía con un estado vacío.
- Las preguntas favoritas también aparecen en su categoría de origen.

### Comportamiento en el juego

- Cuando la categoría activa es **Favorita**, solo se muestran preguntas con `isFavorite = true`.
- Si no hay favoritos, se omite la categoría Favorita durante la selección.

---

## Configuración del juego

### Antes de jugar

El usuario puede configurar antes de iniciar:

1. **Jugadores**: agregar, editar, eliminar, activar/desactivar.
2. **Categorías**: seleccionar cuáles estarán activas.
3. **Sonidos**: activar/desactivar (guardado en DataStore).
4. **Vibración**: activar/desactivar (guardado en DataStore).

### Durante el juego

- El jugador actual no puede cambiarse en medio de una partida.
- Las categorías activas no pueden cambiarse en medio de una partida.
- El modo oscuro puede alternarse libremente.

---

## Estados de la UI del juego

| Estado | Descripción |
|---|---|
| `Loading` | Cargando datos iniciales |
| `Ready` | Mostrando tarjeta con pregunta |
| `Empty` | No hay preguntas disponibles (mostrar mensaje) |
| `Finished` | Todas las preguntas agotadas (mostrar opción reiniciar) |
| `Error` | Error inesperado |

---

## Reinicio de partida

- No hay un concepto de "partida" persistente. Cada vez que se entra a `GameScreen` comienza una nueva sesión.
- Al salir de `GameScreen` y volver a entrar, el ciclo de preguntas se reinicia.
- Los favoritos, jugadores y categorías activas persisten independientemente.

---

## Casos borde

| Situación | Comportamiento |
|---|---|
| 0 jugadores activos | Modo libre automático |
| 0 categorías activas | Mostrar error: "Activa al menos una categoría" |
| Categoría activa sin preguntas | Se omite al elegir categoría |
| Todas las preguntas agotadas | Reinicio automático del ciclo |
| Pregunta deshabilitada (`enabled = false`) | No se selecciona nunca |
| Importar categoría duplicada | Se omite, se notifica al usuario |
| Exportar sin categorías personalizadas | Archivo con `categories: []` vacío |
