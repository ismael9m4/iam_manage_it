# Guía de UI — Verdad o Reto

## Filosofía de diseño

La interfaz sigue **Material Design 3 (Material You)** con un enfoque en:

- Claridad y legibilidad.
- Gestos naturales (deslizar tarjetas).
- Consistencia visual en todos los estados (claro/oscuro).
- Adaptabilidad a distintos tamaños de pantalla.

---

## Sistema de color

### Estrategia

Se prioriza el **color dinámico (Material You)** cuando el dispositivo lo soporta (Android 12+). Cuando no está disponible, se utiliza un esquema fijo de color violeta como fallback.

```
if (Build.VERSION.SDK_INT >= 31) {
    dynamicColorScheme = dynamicLightColorScheme(context)
    dynamicDarkColorScheme = dynamicDarkColorScheme(context)
} else {
    fallbackColorScheme
}
```

### Esquema dinámico (Android 12+)

- `dynamicLightColorScheme(context)` extrae los colores del wallpaper del usuario.
- `dynamicDarkColorScheme(context)` hace lo mismo en modo oscuro.
- No requiere paleta fija: los colores se generan automáticamente.

### Esquema de fallback (Android < 12)

#### Modo claro

| Role | Color | Hex |
|---|---|---|
| **Primary** | Violeta | `#FF6750A4` |
| **On Primary** | Blanco | `#FFFFFFFF` |
| **Primary Container** | Violeta claro | `#FFEADDFF` |
| **On Primary Container** | Violeta oscuro | `#FF21005D` |
| **Secondary** | Azul grisáceo | `#FF625B71` |
| **On Secondary** | Blanco | `#FFFFFFFF` |
| **Secondary Container** | Azul grisáceo claro | `#FFE8DEF8` |
| **On Secondary Container** | Azul grisáceo oscuro | `#FF1D192B` |
| **Tertiary** | Rosa | `#FF7D5260` |
| **On Tertiary** | Blanco | `#FFFFFFFF` |
| **Background** | Blanco | `#FFFFFBFE` |
| **On Background** | Negro | `#FF1C1B1F` |
| **Surface** | Blanco | `#FFFFFBFE` |
| **On Surface** | Negro | `#FF1C1B1F` |
| **Surface Variant** | Gris claro | `#FFE7E0EC` |
| **Error** | Rojo | `#FFB3261E` |
| **On Error** | Blanco | `#FFFFFFFF` |
| **Outline** | Gris medio | `#FF79747E` |

#### Modo oscuro

| Role | Color | Hex |
|---|---|---|
| **Primary** | Violeta claro | `#FFD0BCFF` |
| **On Primary** | Violeta oscuro | `#FF381E72` |
| **Primary Container** | Violeta medio | `#FF4F378B` |
| **On Primary Container** | Violeta claro | `#FFEADDFF` |
| **Secondary** | Azul grisáceo claro | `#FFCCC2DC` |
| **On Secondary** | Azul grisáceo oscuro | `#FF332D41` |
| **Background** | Negro | `#FF1C1B1F` |
| **On Background** | Blanco | `#FFE6E1E5` |
| **Surface** | Negro | `#FF1C1B1F` |
| **On Surface** | Blanco | `#FFE6E1E5` |
| **Error** | Rojo claro | `#FFF2B8B5` |
| **On Error** | Rojo oscuro | `#FF601410` |

---

## Tipografía

Se utiliza la familia **Inter** como predeterminada de Material Design 3, con fallback a la predeterminada del sistema.

### Estilos tipográficos

| Estilo | Size | Weight | Line Height | Uso |
|---|---|---|---|---|
| **displayLarge** | 57sp | Regular (400) | 64sp | Título principal |
| **displayMedium** | 45sp | Regular (400) | 52sp | Pantalla de juego |
| **headlineLarge** | 32sp | Bold (700) | 40sp | Títulos de sección |
| **headlineMedium** | 28sp | Bold (700) | 36sp | Título de tarjeta |
| **titleLarge** | 22sp | Medium (500) | 28sp | Título de pantalla |
| **titleMedium** | 16sp | Medium (500) | 24sp | Subtítulos |
| **bodyLarge** | 16sp | Regular (400) | 24sp | Cuerpo de texto |
| **bodyMedium** | 14sp | Regular (400) | 20sp | Texto secundario |
| **labelLarge** | 14sp | Medium (500) | 20sp | Botones |
| **labelMedium** | 12sp | Medium (500) | 16sp | Etiquetas |
| **labelSmall** | 11sp | Medium (500) | 16sp | Contadores |

---

## Espaciados

Se utiliza la escala estándar de Material Design 3 basada en `dp`:

| Token | Valor | Uso |
|---|---|---|
| `spacing_none` | 0dp | Sin espacio |
| `spacing_extra_small` | 4dp | Espaciado mínimo |
| `spacing_small` | 8dp | Entre elementos relacionados |
| `spacing_medium` | 16dp | Entre secciones |
| `spacing_large` | 24dp | Márgenes de pantalla |
| `spacing_extra_large` | 32dp | Separación grande |
| `spacing_huge` | 48dp | Separación máxima |

### Márgenes de pantalla

- **Teléfono**: `horizontal = 16dp`, `vertical = 24dp`.
- **Tablet**: `horizontal = 32dp`, `vertical = 24dp`.

---

## Iconografía

Se utiliza la librería **Material Icons** incluida en Compose (`material-icons-extended`).

| Elemento | Icono |
|---|---|
| Jugar | `PlayArrow` |
| Ajustes | `Settings` |
| Acerca de | `Info` |
| Modo oscuro | `DarkMode` / `LightMode` |
| Jugadores | `People` |
| Categorías | `Category` |
| Sonidos | `VolumeUp` / `VolumeOff` |
| Vibración | `Vibration` |
| Importar | `FileUpload` |
| Exportar | `FileDownload` |
| Restaurar | `Restore` |
| Agregar | `Add` |
| Editar | `Edit` |
| Eliminar | `Delete` |
| Volver | `ArrowBack` |
| Favorito | `Favorite` / `FavoriteBorder` |
| Verdad | `RecordVoiceOver` |
| Reto | `DirectionsRun` |
| Siguiente | `ArrowForward` |
| Omitir | `SkipNext` |

---

## Animaciones

### Transiciones entre pantallas

- **Duración**: `300ms` (estándar Material Motion).
- **Easing**: `FastOutSlowInEasing`.
- **Tipo**: `fade + slide` (deslizamiento horizontal).
- La pantalla de juego usa `fade` solamente para mantener el foco.

### Animación de tarjeta

- **Entrada**: escala de `0.9f` → `1.0f` con opacidad de `0f` → `1f` en `300ms`.
- **Salida (deslizar abajo)**: traslación vertical hacia abajo en `250ms` con opacidad decreciente.
- **Salida (Siguiente)**: traslación horizontal hacia la izquierda en `250ms`.

### Toggle modo oscuro

- Transición suave de colores (`animateColorAsState`) con duración de `400ms`.

---

## Transiciones

### NavHost

```kotlin
NavHost(
    enterTransition = { fadeIn(animationSpec = tween(300)) + slideInHorizontally { it } },
    exitTransition = { fadeOut(animationSpec = tween(300)) + slideOutHorizontally { -it } },
    popEnterTransition = { fadeIn(animationSpec = tween(300)) + slideInHorizontally { -it } },
    popExitTransition = { fadeOut(animationSpec = tween(300)) + slideOutHorizontally { it } }
)
```

---

## Botones

### Botón primario (JUGAR)

- `FilledButton` con color primary.
- `shape = RoundedCornerShape(24.dp)` para botones grandes.
- Altura mínima: `48dp`.
- Texto: `labelLarge`.
- Ripple: estándar Material.

### Botón secundario (Ajustes, Acerca de)

- `OutlinedButton` con borde primary.
- `shape = RoundedCornerShape(24.dp)`.

### Botón de icono

- `IconButton` para acciones como volver, favorito, editar.
- Tamaño: `48dp` de área táctil, icono `24dp`.

---

## Cards

### Tarjeta de pregunta (Game)

- `ElevatedCard` con `shape = RoundedCornerShape(16.dp)`.
- El color de la card usa `MaterialTheme.colorScheme.surfaceContainerHigh`.
- Sombra elevada (elevation `6.dp`).
- Padding interno: `24dp`.
- Mínimo de altura: `280dp`.
- Contenido centrado verticalmente.
- Gesture `swipeToDismiss` hacia abajo.
- El borde de la card usa el color de la categoría activa como acento visual.

### Tarjeta de jugador

- `ListItem` de Material 3.
- Avatar circular con inicial del nombre.
- Opciones de editar/eliminar al final.
- Divider entre elementos.

---

## Switch

Se usa `Switch` de Material 3 para:

- Modo oscuro.
- Sonidos ON/OFF.
- Vibración ON/OFF.
- Categoría activa/inactiva.

---

## Bottom Sheets

Se usa `ModalBottomSheet` para:

- Agregar/editar jugador.
- Agregar/editar pregunta personalizada.
- Confirmar eliminación.

```kotlin
@OptIn(ExperimentalMaterial3Api::class)
ModalBottomSheet(
    onDismissRequest = { /* cerrar */ },
    sheetState = sheetState
) {
    // contenido
}
```

---

## Dialogs

Se usa `AlertDialog` de Material 3 para:

- Confirmar acciones destructivas (eliminar jugador, restaurar configuración).
- Advertencia de nombre repetido.
- Información de importación/exportación.

---

## Snackbars

Se usa `SnackbarHost` integrado en `Scaffold` para:

- Notificaciones breves: "Jugador agregado", "Eliminado", "Configuración restaurada".
- Acción opcional: "Deshacer" al eliminar.

---

## Indicadores

### Loading

- `CircularProgressIndicator` mientras se cargan datos de la BD.
- Centrado en la pantalla.

### Estado vacío

- Icono grande + texto descriptivo cuando no hay datos.
  - Ej: "No hay jugadores. Agrega tu primer jugador."
  - Ej: "No hay preguntas en esta categoría."

### Error

- No se esperan errores de red (todo es local).
- Si ocurre un error de BD, mostrar: "Ocurrió un error inesperado" con botón de reintentar.

---

## Diseño adaptable

### Teléfonos pequeños (< 360dp width)

- Márgenes reducidos: `12dp` horizontal.
- Cards de ancho completo.
- Botones en columna (apilados).
- Tipografía: reducir `displayMedium` → `titleLarge` en pantalla de juego.

### Teléfonos grandes (360dp–600dp width)

- Márgenes estándar: `16dp`.
- Cards con ancho máximo de `360dp` centradas.
- Layout normal.

### Tablets (> 600dp width)

- Márgenes amplios: `32dp`.
- Cards con ancho máximo de `480dp` centradas.
- Soporte para orientación horizontal y vertical.
- Lista de jugadores en grid de 2 columnas.
- Categorías en grid de 2 columnas.
- Botones más grandes: padding `24dp` vertical.

### Estrategia general

```kotlin
@Composable
fun AdaptiveContent(
    content: @Composable (WindowWidthSizeClass) -> Unit
) {
    val configuration = LocalConfiguration.current
    val isTablet = configuration.screenWidthDp >= 600
    val widthSizeClass = if (isTablet) WindowWidthSizeClass.Expanded
                         else WindowWidthSizeClass.Compact

    content(widthSizeClass)
}
```

---

## Estructura de pantallas

### HomeScreen

```
┌────────────────────────────┐
│                            │
│                            │
│    VERDAD O RETO           │
│    (displayMedium)         │
│                            │
│    [ ▶ JUGAR ]             │
│    [ ⚙ AJUSTES ]           │
│    [ ℹ ACERCA DE ]         │
│                            │
│    🌙 Modo Oscuro [Switch]  │
│                            │
└────────────────────────────┘
```

### GameScreen

```
┌────────────────────────────┐
│ Turno de: Ismael  (si hay) │
│                            │
│  ┌──────────────────────┐  │
│  │     VERDAD / RETO     │  │
│  │  Categoría: Divertido │  │
│  │  ♡ (solo verdades)   │  │
│  │                      │  │
│  │ "Pregunta aquí"      │  │
│  │                      │  │
│  │ [Siguiente] [Omitir] │  │
│  └──────────────────────┘  │
│                            │
└────────────────────────────┘
```

### SettingsScreen

```
┌────────────────────────────┐
│ ← Ajustes                  │
│                            │
│ 👥 Jugadores        ›      │
│ 📂 Categorías        ›      │
│ 🔊 Sonidos        [Switch] │
│ 📳 Vibración       [Switch] │
│ ─────────────────────────   │
│ 💾 Importar categorías     │
│ 📤 Exportar categorías     │
│ ─────────────────────────   │
│ 🔄 Restaurar configuración │
│                            │
└────────────────────────────┘
```

### PlayersScreen

```
┌────────────────────────────┐
│ ← Jugadores           [+agregar] │
│                            │
│ ┌────────────────────────┐ │
│ │ 👤 Ismael         ✏️ 🗑️ │ │
│ ├────────────────────────┤ │
│ │ 👤 María           ✏️ 🗑️ │ │
│ ├────────────────────────┤ │
│ │ 👤 Carlos          ✏️ 🗑️ │ │
│ └────────────────────────┘ │
│                            │
│ Sin límite de jugadores    │
└────────────────────────────┘
```

### CategoriesScreen

```
┌────────────────────────────┐
│ ← Categorías           [+] │
│                            │
│ Divertido        [Switch]  │
│ Cristianas       [Switch]  │
│ Intelectual      [Switch]  │
│ Profunda         [Switch]  │
│ Favorita         [Switch]  │
│ ─────────────────────────  │
│ Personalizadas    ›        │
│                            │
└────────────────────────────┘
```

### AboutScreen

```
┌────────────────────────────┐
│ ← Acerca de                │
│                            │
│    VERDAD O RETO            │
│    v1.0                    │
│                            │
│ Juego clásico de Verdad o  │
│ Reto para Android.         │
│                            │
│ Desarrollado por           │
│ [nombre del desarrollador] │
│                            │
│  Política de privacidad    │
│                            │
└────────────────────────────┘
```
