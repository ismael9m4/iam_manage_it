# Especificación funcional — Verdad o Reto

## Menú principal

| Elemento | Acción |
|---|---|
| **VERDAD O RETO** (título) | — |
| **▶ JUGAR** | Navega a la pantalla de juego |
| **⚙ AJUSTES** | Navega a ajustes |
| **ℹ ACERCA DE** | Navega a información de la app |
| **🌙 Modo Oscuro ON/OFF** | Alterna entre tema claro/oscuro |

- El cambio de modo oscuro se guarda automáticamente en DataStore.
- El estado persiste entre reinicios de la aplicación.

---

## Ajustes

La pantalla de ajustes contiene las siguientes opciones:

| Opción | Descripción |
|---|---|
| **👥 Jugadores** | Gestionar lista de jugadores |
| **📂 Categorías** | Seleccionar y gestionar categorías |
| **🔊 Sonidos** | Activar/desactivar efectos de sonido (OFF por defecto) |
| **📳 Vibración** | Activar/desactivar vibración (OFF por defecto) |
| **💾 Importar categorías** | Importar categorías desde archivo JSON |
| **📤 Exportar categorías** | Exportar categorías a archivo JSON |
| **🔄 Restaurar configuración** | Restablecer valores predeterminados |

- Sonidos y vibración se guardan automáticamente en DataStore.

---

## Jugadores

### Estados

| Estado | Descripción |
|---|---|
| **Ninguno** | Modo libre: no hay jugadores, solo preguntas aleatorias |
| **Con jugadores** | Aparece "Turno de: [Nombre]" durante el juego |

### Operaciones

- **Agregar jugador**: campo de texto + botón confirmar.
- **Editar jugador**: pulsar sobre un jugador existente para modificar su nombre.
- **Eliminar jugador**: deslizar o mantener pulsado para eliminar.
- **Desactivar/Activar jugador**: toggle para excluir temporalmente a un jugador de los turnos sin perder sus datos.

### Reglas

- No permitir nombres vacíos.
- Permitir nombres repetidos mostrando advertencia ("Ya existe un jugador con ese nombre").
- No existe límite práctico de jugadores.
- Los nombres quedan guardados automáticamente en Room.
- Los jugadores desactivados no participan en los turnos del juego.

---

## Categorías

### Categorías predefinidas

| Categoría | Descripción |
|---|---|
| **Divertido** | Preguntas y retos humorísticos |
| **Cristianas** | Preguntas y retos con enfoque cristiano |
| **Intelectual** | Preguntas y retos que invitan a pensar |
| **Profunda** | Preguntas y retos introspectivos |
| **Favorita** | Contiene únicamente preguntas marcadas como favoritas |
| **Personalizada** | Categorías creadas por el usuario |

### Reglas

- Puede seleccionarse una o varias categorías activas.
- Por defecto solamente **Divertido** está activo.
- Cada categoría contiene dos listas: **Verdades** y **Retos**.
- **Favorita** no es una categoría editable; se llena automáticamente al marcar preguntas como favoritas mediante el campo `isFavorite`.
- **Personalizada** permite al usuario crear categorías nuevas con sus propias verdades y retos.
- Sin límite práctico de categorías personalizadas ni de preguntas por categoría.
- Cada categoría tiene identidad visual:
  - **icon**: nombre del icono Material asociado.
  - **color**: color distintivo en formato ARGB.

---

## Pantalla del juego

### Tarjeta de Verdad

```
┌─────────────────────────────┐
│       VERDAD                 │
│       Categoría: Divertido   │
│       ♡ (favorito)          │
│                             │
│  "¿Cuál es tu mayor miedo?" │
│                             │
│   [Siguiente]   [Omitir]    │
└─────────────────────────────┘
```

### Tarjeta de Reto

```
┌─────────────────────────────┐
│         RETO                 │
│       Categoría: Divertido   │
│                             │
│   "Haz 10 lagartijas"       │
│                             │
│   [Siguiente]   [Omitir]    │
└─────────────────────────────┘
```

### Interacción

- **Tap en Siguiente**: pasa a la siguiente pregunta.
- **Tap en Omitir**: omite la pregunta actual sin mostrarla de nuevo hasta agotar el ciclo.
- **Deslizar tarjeta hacia abajo**: mismo efecto que Siguiente.
- **Tap en ♡**: marca/desmarca `isFavorite` en la pregunta.
- Los retos no tienen icono de favorito.
- Las preguntas marcadas como favoritas se muestran en la categoría "Favorita".
- No se requiere una tabla separada: `isFavorite` es un campo booleano en `QuestionEntity`.

### Modo con jugadores

Cuando hay jugadores configurados, aparece en la parte superior:

```
Turno de: Ismael
```

---

## Algoritmo del juego

Cada turno sigue esta secuencia:

1. **Elegir jugador** (si hay jugadores configurados): se selecciona secuencialmente de la lista en orden.
2. **Elegir categoría activa aleatoria**: entre las categorías que el usuario tiene activadas.
3. **Elegir Verdad o Reto**: probabilidad del 50% para cada uno.
4. **Elegir pregunta aleatoria**: de la categoría y tipo seleccionados.
5. **Mostrar tarjeta** con la pregunta.

### Evitar repeticiones

- El sistema lleva un registro de las preguntas mostradas en la sesión actual.
- No se repite una pregunta hasta que se hayan recorrido todas las disponibles en las categorías activas.
- Al agotar todas las preguntas, se reinicia el ciclo.

---

## Configuración persistente

Se guarda automáticamente:

| Dato | Almacenamiento |
|---|---|
| Tema oscuro (ON/OFF) | DataStore |
| Sonidos (ON/OFF) | DataStore |
| Vibración (ON/OFF) | DataStore |
| Jugadores | Room |
| Categorías activas | DataStore |
| Categorías personalizadas | Room |
| Verdades personalizadas | Room |
| Retos personalizados | Room |
| Favoritos (isFavorite) | Room (campo en QuestionEntity) |
| Jugadores activos/inactivos | Room (isActive en PlayerEntity) |
| Última configuración utilizada | DataStore |

---

## Acerca de

Pantalla informativa con:

- Nombre de la aplicación
- Versión
- Descripción breve
- Créditos / Desarrollador
- Enlace a política de privacidad (local)

---

## Formato de importación/exportación (JSON)

Las categorías personalizadas pueden importarse y exportarse en formato JSON.

### Estructura

```json
{
  "version": 1,
  "categories": [
    {
      "name": "Películas",
      "icon": "movie",
      "color": "#C62828",
      "questions": [
        { "type": "truth", "text": "¿Cuál es tu película favorita?" },
        { "type": "dare", "text": "Actúa una escena de película" }
      ]
    }
  ]
}
```

### Comportamiento

- **Importar**: lee el archivo JSON, valida la estructura, omite categorías con nombre duplicado, inserta las nuevas como personalizadas.
- **Exportar**: guarda las categorías personalizadas y las preguntas marcadas como `isCustom = true` en un archivo JSON.
- El archivo se guarda en `Documents/VerdadOReto/` con nombre `categorias_export_YYYYMMDD_HHmmss.json`.
- Se utiliza **SAF (Storage Access Framework)** para seleccionar la ubicación de guardado.
- La importación es transaccional: si ocurre un error, no se persiste ningún cambio.
