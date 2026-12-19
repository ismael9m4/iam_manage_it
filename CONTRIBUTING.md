# Contributing — Verdad o Reto

Guía de convenciones y reglas para mantener el proyecto limpio, escalable y consistente.

---

## Convenciones de nombres

| Elemento | Convención | Ejemplo |
|---|---|---|
| Paquetes | `minusculas.sin.guiones` | `com.iam.verdadoreto.data.repository` |
| Clases/Interfaces | `PascalCase` | `PlayerRepository`, `GameViewModel` |
| Funciones | `camelCase` | `getAllPlayers()`, `onEvent()` |
| Variables | `camelCase` | `playerCount`, `isDarkMode` |
| Constantes | `UPPER_SNAKE_CASE` | `MAX_PLAYERS`, `DEFAULT_CATEGORY` |
| Archivos Compose | `PascalCase` + sufijo | `HomeScreen.kt`, `QuestionCard.kt` |
| Archivos ViewModel | `PascalCase` + `ViewModel` | `HomeViewModel.kt` |
| Archivos DAO | `PascalCase` + `Dao` | `PlayerDao.kt` |
| Archivos Entity | `PascalCase` + `Entity` | `PlayerEntity.kt` |
| Archivos Repository | `PascalCase` + `Repository` | `PlayerRepository.kt` |
| Rutas de navegación | `camelCase` | `"home"`, `"settings"`, `"categoryDetail"` |

---

## Cómo crear una Screen

1. Crear el archivo `XScreen.kt` en `ui/screens/`.
2. Definir el `UiState` (data class con los estados de la UI).
3. Definir los eventos como `sealed interface XxxEvent`.
4. Crear el Composable público `XScreen(navController, viewModel)`.
5. Extraer el contenido en un Composable privado `XContent(state, onEvent, onBack)`.
6. NO incluir lógica de negocio en la Screen.

**Estructura mínima:**

```kotlin
// UiState
data class ExampleUiState(
    val isLoading: Boolean = true,
    val items: List<String> = emptyList(),
    val error: String? = null
)

// Eventos
sealed interface ExampleEvent {
    data object Load : ExampleEvent
    data class DeleteItem(val id: String) : ExampleEvent
}

// Screen (pública, conecta ViewModel)
@Composable
fun ExampleScreen(
    navController: NavController,
    viewModel: ExampleViewModel = viewModel()
) {
    val uiState by viewModel.uiState.collectAsStateWithLifecycle()
    ExampleContent(
        state = uiState,
        onEvent = viewModel::onEvent,
        onBack = { navController.popBackStack() }
    )
}

// Content (privada, solo UI)
@Composable
private fun ExampleContent(
    state: ExampleUiState,
    onEvent: (ExampleEvent) -> Unit,
    onBack: () -> Unit
) {
    // UI aquí
}
```

---

## Cómo crear un ViewModel

1. Crear el archivo `XViewModel.kt` en `viewmodel/`.
2. Heredar de `ViewModel()`.
3. Definir `_uiState: MutableStateFlow<XUiState>` expuesto como `uiState: StateFlow<XUiState>`.
4. Definir función `onEvent(event: XEvent)` con un `when` para cada evento.
5. Usar `viewModelScope.launch` para corrutinas.
6. Recibir repositorios por constructor.

```kotlin
class ExampleViewModel(
    private val repository: ExampleRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(ExampleUiState())
    val uiState: StateFlow<ExampleUiState> = _uiState.asStateFlow()

    init { loadData() }

    fun onEvent(event: ExampleEvent) {
        when (event) {
            is ExampleEvent.Load -> loadData()
            is ExampleEvent.DeleteItem -> deleteItem(event.id)
        }
    }

    private fun loadData() {
        viewModelScope.launch {
            repository.getItems().collect { items ->
                _uiState.update { it.copy(items = items, isLoading = false) }
            }
        }
    }

    private fun deleteItem(id: String) {
        viewModelScope.launch {
            repository.deleteItem(id)
        }
    }
}
```

---

## Cómo agregar una categoría

### Categoría predefinida (en prepoblado)

1. Abrir `VerdadORetoDatabase.kt`.
2. Agregar la categoría en `PrepopulateCallback.onCreate()`.
3. Definir: `name`, `icon`, `color`, `isPreset = true`, `isActive = false`.
4. Agregar verdades y retos como `QuestionEntity` con `isCustom = false`.

### Categoría personalizada (desde la UI)

1. El usuario completa un formulario en `CategoryDetailScreen`.
2. `CategoryDetailViewModel` llama a `CategoryRepository.addCategory(name, icon, color, isPreset = false)`.
3. Luego agrega preguntas con `QuestionRepository.addQuestion()`.

---

## Cómo agregar un Repository

1. Crear `XRepository.kt` en `data/repository/`.
2. Recibir el DAO correspondiente por constructor.
3. Exponer `Flow` para datos reactivos.
4. Usar `suspend` para operaciones de escritura.
5. NO exponer el DAO directamente; encapsular las queries.

```kotlin
class ExampleRepository(
    private val dao: ExampleDao
) {
    val items: Flow<List<ExampleEntity>> = dao.getAll()

    suspend fun addItem(name: String): Long {
        return dao.insert(ExampleEntity(name = name))
    }

    suspend fun deleteItem(item: ExampleEntity) {
        dao.delete(item)
    }
}
```

---

## Reglas de código

| Regla | Descripción |
|---|---|
| **Nada de XML** | Toda la UI debe ser Compose |
| **Nada de Java** | Proyecto 100% Kotlin |
| **Sin frameworks de DI** | Inyección manual mediante `AppModule` |
| **Sin Firebase ni Internet** | 100% offline |
| **StateFlow siempre** | Nunca usar `MutableState` directamente desde ViewModel |
| **Un archivo por clase** | Salvo clases pequeñas muy relacionadas |
| **Documentar lo público** | KDoc en funciones y clases expuestas |
| **Código muerto = error** | Eliminar imports, variables y funciones sin usar |
| **Sin TODO en código** | Usar `TODO.md` para tareas pendientes |
| **Commits atómicos** | Un cambio lógico por commit |

---

## Flujo de trabajo

### Para agregar una funcionalidad nueva

1. Verificar `TODO.md` y mover la tarea a `in_progress`.
2. Crear rama: `feature/nombre-corto`.
3. Implementar siguiendo la arquitectura: Entity → DAO → Repository → ViewModel → Screen.
4. Verificar que compile sin errores.
5. Actualizar `TODO.md` marcando como completado.
6. Hacer commit con mensaje descriptivo.

### Para corregir un bug

1. Crear rama: `fix/descripcion-corta`.
2. Identificar la causa en la capa correspondiente.
3. Corregir sin romper la separación de capas.
4. Verificar que compile.
5. Hacer commit.

---

## Estilo de código

| Preferencia | Opción |
|---|---|
| Indentación | 4 espacios |
| Límite de línea | 120 caracteres |
| Braces | K&R (misma línea) |
| Espaciado | 1 línea entre funciones |
| Imports | Organizados por Android Studio |
| Comentarios | KDoc para APIs públicas |
| Nombres de recursos | `snake_case` |
