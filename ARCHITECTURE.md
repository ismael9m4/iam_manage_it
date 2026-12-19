# Arquitectura — Verdad o Reto

## Clean Architecture en 3 capas

```
┌──────────────────────────────────────────────────┐
│                    UI LAYER                       │
│  Screen (Compose) ←→ ViewModel (StateFlow)       │
│                                                    │
│  HomeScreen    SettingsScreen    PlayersScreen    │
│  CategoriesScreen  GameScreen    AboutScreen     │
├──────────────────────────────────────────────────┤
│                  DOMAIN LAYER                     │
│  Modelos de negocio, lógica del juego            │
│                                                    │
│  GameEngine    Question    Category    TurnResult │
├──────────────────────────────────────────────────┤
│                   DATA LAYER                      │
│  Room (DAO + Entity)    DataStore    Repository   │
│                                                    │
│  PlayerRepository  CategoryRepository             │
│  QuestionRepository  PreferencesManager          │
└──────────────────────────────────────────────────┘
```

### Principios

- **Flujo unidireccional de datos**: Screen → Event → ViewModel → StateFlow → Screen.
- **Inversión de dependencias**: La capa UI depende de Domain, Data depende de Domain.
- **Inyección manual**: Los repositorios y viewmodels reciben sus dependencias por constructor.

---

## Flujo de datos por capa

```
 Screen (UI)
   │  Observa StateFlow<UiState>
   │  Envía eventos (UserAction)
   ▼
 ViewModel
   │  Procesa eventos
   │  Llama a repositorios / GameEngine
   │  Actualiza StateFlow
   ▼
 Repository
   │  Abstrae origen de datos (Room o DataStore)
   ▼
 DAO / DataStore
   │  Operaciones sobre BD / preferencias
   ▼
 SQLite / Archivo de preferencias
```

---

## Mapa de navegación

```
                        ┌─────────────┐
                        │  HomeScreen  │
                        └──────┬──────┘
                               │
               ┌───────────────┼───────────────┐
               │               │               │
               ▼               ▼               ▼
        ┌──────────┐   ┌──────────────┐   ┌──────────┐
        │ Settings  │   │   GameScreen │   │  About   │
        │  Screen   │   │              │   │  Screen  │
        └─────┬─────┘   └──────────────┘   └──────────┘
              │
        ┌─────┴─────┐
        │           │
        ▼           ▼
  ┌──────────┐ ┌──────────────┐
  │ Players  │ │ Categories   │
  │  Screen  │ │   Screen     │
  └──────────┘ └──────────────┘
```

### Rutas de navegación

| Ruta | Screen | ViewModel |
|---|---|---|
| `home` | `HomeScreen` | `HomeViewModel` |
| `settings` | `SettingsScreen` | `SettingsViewModel` |
| `players` | `PlayersScreen` | `PlayersViewModel` |
| `categories` | `CategoriesScreen` | `CategoriesViewModel` |
| `category_detail/{categoryId}` | `CategoryDetailScreen` | `CategoryDetailViewModel` |
| `game` | `GameScreen` | `GameViewModel` |
| `about` | `AboutScreen` | `AboutViewModel` |

---

## Flujo de navegación detallado

### HomeScreen
```
HomeScreen
├── ▶ JUGAR → NavController.navigate("game")
├── ⚙ AJUSTES → NavController.navigate("settings")
├── ℹ ACERCA DE → NavController.navigate("about")
└── 🌙 Modo Oscuro → HomeViewModel.toggleDarkMode()
    → PreferencesManager.saveDarkMode()
    → Theme recompose
```

### SettingsScreen
```
SettingsScreen
├── 👥 Jugadores → NavController.navigate("players")
├── 📂 Categorías → NavController.navigate("categories")
├── 🔊 Sonidos → SettingsViewModel.toggleSound()
├── 📳 Vibración → SettingsViewModel.toggleVibration()
├── 💾 Importar → Launcher(GetContent) → parse JSON → QuestionRepository
├── 📤 Exportar → Launcher(CreateDocument) → serialize JSON
└── 🔄 Restaurar → Dialog confirm → reset DataStore + Room
```

### PlayersScreen
```
PlayersScreen
├── Lista de jugadores (Flow<PlayerEntity>)
├── ➕ Agregar → ModalBottomSheet → PlayerRepository.insert()
├── ✏️ Editar → ModalBottomSheet precargado → PlayerRepository.update()
├── 🗑️ Eliminar → Dialog confirm → PlayerRepository.delete()
└── Toggle activo → PlayerRepository.update(isActive)
```

### CategoriesScreen
```
CategoriesScreen
├── Lista de categorías (Flow<CategoryEntity>)
├── Switch activar/desactivar → CategoryRepository.toggleActive()
└── ➕ Nueva personalizada → ModalBottomSheet → CategoryRepository.insert()
```

### GameScreen
```
GameScreen
├── Mostrar turno actual (si hay jugadores activos)
├── GameViewModel.gameState: StateFlow<GameState>
│   ├── QuestionCard (Verdad o Reto)
│   ├── ♡ Favorite → GameRepository.toggleFavorite()
│   ├── Siguiente → GameViewModel.nextQuestion()
│   ├── Omitir → GameViewModel.skipQuestion()
│   └── Deslizar abajo → GameViewModel.nextQuestion()
├── GameViewModel
│   ├── Llama a GameRepository para obtener datos
│   └── Pasa datos resueltos al GameEngine
└── GameEngine (independiente de la BD)
    ├── Recibe datos ya resueltos desde GameViewModel
    ├── Seleccionar jugador secuencial
    ├── Elegir categoría activa aleatoria
    ├── Decidir Verdad/Reto (50/50)
    ├── Elegir pregunta (recibe lista, elige sin repetir)
    └── Devuelve resultado del turno
```

GameViewModel actúa como orquestador:
```
GameViewModel
  ├── Obtiene jugadores activos de PlayerRepository
  ├── Obtiene categorías activas de CategoryRepository
  ├── Obtiene preguntas de QuestionRepository
  ├── Pasa datos procesados al GameEngine
  └── GameEngine devuelve TurnResult
```

---

## Estructura de archivos

```
src/main/java/com/iam/verdadoreto/
│
├── MainActivity.kt
│   └── setContent { VerdadORetoTheme { NavGraph() } }
│
├── VerdadORetoApp.kt
│   └── Composable raíz: Theme + NavHost + SnackbarHost
│
├── data/
│   ├── database/
│   │   ├── VerdadORetoDatabase.kt
│   │   ├── dao/
│   │   │   ├── PlayerDao.kt
│   │   │   ├── CategoryDao.kt
│   │   │   └── QuestionDao.kt
│   │   └── entity/
│   │       ├── PlayerEntity.kt
│   │       ├── CategoryEntity.kt
│   │       └── QuestionEntity.kt
│   ├── preferences/
│   │   └── PreferencesManager.kt
│   └── repository/
│       ├── PlayerRepository.kt
│       ├── CategoryRepository.kt
│       └── QuestionRepository.kt
│
├── core/
│   ├── constants/
│   │   └── AppConstants.kt
│   ├── designsystem/
│   │   ├── Color.kt
│   │   ├── Type.kt
│   │   └── Theme.kt
│   ├── extensions/
│   │   └── Extensions.kt
│   └── utils/
│       ├── JsonParser.kt
│       └── JsonValidator.kt
│
├── data/
│   ├── database/
│   │   ├── VerdadORetoDatabase.kt
│   │   ├── dao/
│   │   │   ├── PlayerDao.kt
│   │   │   ├── CategoryDao.kt
│   │   │   └── QuestionDao.kt
│   │   └── entity/
│   │       ├── PlayerEntity.kt
│   │       ├── CategoryEntity.kt
│   │       └── QuestionEntity.kt
│   ├── preferences/
│   │   └── PreferencesManager.kt
│   └── repository/
│       ├── PlayerRepository.kt
│       ├── CategoryRepository.kt
│       ├── QuestionRepository.kt
│       └── GameRepository.kt
│
├── domain/
│   ├── model/
│   │   ├── GameState.kt
│   │   ├── TurnResult.kt
│   │   └── GameSession.kt
│   └── GameEngine.kt
│
├── navigation/
│   └── NavGraph.kt
│
├── ui/
│   ├── components/
│   │   ├── QuestionCard.kt
│   │   ├── PlayerListItem.kt
│   │   ├── SettingsItem.kt
│   │   └── EmptyState.kt
│   └── screens/
│       ├── HomeScreen.kt
│       ├── SettingsScreen.kt
│       ├── PlayersScreen.kt
│       ├── CategoriesScreen.kt
│       ├── CategoryDetailScreen.kt
│       ├── GameScreen.kt
│       └── AboutScreen.kt
│
└── viewmodel/
    ├── HomeViewModel.kt
    ├── SettingsViewModel.kt
    ├── PlayersViewModel.kt
    ├── CategoriesViewModel.kt
    ├── CategoryDetailViewModel.kt
    ├── GameViewModel.kt
    └── AboutViewModel.kt
```

---

## Flujo de inicio de la aplicación

```
Application.onCreate()
  └── DatabaseProvider.initialize(this)
  └── PreferencesManager.initialize(this)

MainActivity.onCreate()
  └── setContent {
        VerdadORetoTheme(
            darkMode = PreferencesManager.isDarkMode.collectAsState()
        ) {
            NavGraph()
        }
      }
```

---

## Patrón ViewModel

Cada ViewModel:

1. Expone un `StateFlow<UiState>` inmutable.
2. Recibe repositorios por constructor (inyección manual).
3. Procesa eventos a través de una función `onEvent(event: UiEvent)`.
4. Usa `viewModelScope.launch` para operaciones asíncronas.

```kotlin
class ExampleViewModel(
    private val repository: ExampleRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(ExampleUiState())
    val uiState: StateFlow<ExampleUiState> = _uiState.asStateFlow()

    fun onEvent(event: ExampleEvent) {
        when (event) {
            is ExampleEvent.DoSomething -> handleSomething()
        }
    }

    private fun handleSomething() {
        viewModelScope.launch {
            repository.doSomething()
            _uiState.update { it.copy(/* ... */) }
        }
    }
}
```

---

## Patrón Screen

Cada Screen:

1. Recibe el `NavController` y el `ViewModel` (obtenido con `viewModel()` o paso manual).
2. Observa `uiState` con `collectAsStateWithLifecycle()`.
3. Envía eventos al ViewModel.
4. No contiene lógica de negocio.

```kotlin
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

@Composable
private fun ExampleContent(
    state: ExampleUiState,
    onEvent: (ExampleEvent) -> Unit,
    onBack: () -> Unit
) {
    // UI pura
}
```

---

## Manejo de estado global

| Estado | Dónde se almacena | Cómo se accede |
|---|---|---|
| Tema oscuro | `DataStore` | `PreferencesManager.isDarkMode: Flow<Boolean>` |
| Sonidos | `DataStore` | `PreferencesManager.isSoundEnabled: Flow<Boolean>` |
| Vibración | `DataStore` | `PreferencesManager.isVibrationEnabled: Flow<Boolean>` |
| Categorías activas | `DataStore` | `PreferencesManager.activeCategoryIds: Flow<Set<Long>>` |
| Jugadores | `Room` | `PlayerRepository.players: Flow<List<PlayerEntity>>` |
| Categorías | `Room` | `CategoryRepository.categories: Flow<List<CategoryEntity>>` |
| Preguntas | `Room` | `QuestionRepository.getQuestionsByCategory(): Flow<List<...>>` |
| Datos del juego | `Room` | `GameRepository` (compone datos de varios DAOs) |
| Estado del juego | `ViewModel` | `GameViewModel.gameState: StateFlow<GameState>` |

---

## Inyección manual

No se usan frameworks de DI. Cada clase expone sus dependencias por constructor y se crean explícitamente:

```kotlin
object AppModule {
    private lateinit var application: Application

    fun initialize(app: Application) {
        application = app
        DatabaseProvider.initialize(app)
        PreferencesManager.initialize(app)
    }

    fun providePlayerRepository(): PlayerRepository {
        return PlayerRepository(DatabaseProvider.getDatabase().playerDao())
    }

    fun provideCategoryRepository(): CategoryRepository {
        return CategoryRepository(DatabaseProvider.getDatabase().categoryDao())
    }

    fun provideQuestionRepository(): QuestionRepository {
        return QuestionRepository(DatabaseProvider.getDatabase().questionDao())
    }

    fun provideGameRepository(): GameRepository {
        return GameRepository(
            DatabaseProvider.getDatabase().categoryDao(),
            DatabaseProvider.getDatabase().questionDao()
        )
    }
}
```
