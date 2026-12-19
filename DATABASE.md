# Base de datos — Verdad o Reto

## Especificación de Room

La base de datos utiliza **Room** para almacenamiento persistente local. Se compone de 3 entidades, sus DAOs y repositorios.

No existe `SettingsEntity`: toda la configuración (tema, sonidos, vibración, categorías activas) se almacena en **DataStore**.

No existe `FavoriteQuestionEntity`: el estado de favorito es un campo booleano (`isFavorite`) dentro de `QuestionEntity`.

---

## Entidades

### PlayerEntity

Almacena los jugadores creados por el usuario. Cada jugador puede desactivarse temporalmente sin perder sus datos.

| Columna | Tipo | Restricciones |
|---|---|---|
| `playerId` | `Long` (PK) | Autogenerado |
| `name` | `String` | `@NonNull`, no vacío |
| `isActive` | `Boolean` | `true` por defecto |
| `createdAt` | `Long` | Timestamp Unix |
| `updatedAt` | `Long` | Timestamp Unix |

```kotlin
@Entity(tableName = "players")
data class PlayerEntity(
    @PrimaryKey(autoGenerate = true) val playerId: Long = 0,
    val name: String,
    val isActive: Boolean = true,
    val createdAt: Long = System.currentTimeMillis(),
    val updatedAt: Long = System.currentTimeMillis()
)
```

### CategoryEntity

Representa una categoría de preguntas. Puede ser predefinida o personalizada. Incluye identidad visual mediante icono y color.

| Columna | Tipo | Restricciones |
|---|---|---|
| `categoryId` | `Long` (PK) | Autogenerado |
| `name` | `String` | `@NonNull`, único |
| `icon` | `String` | Nombre del icono Material |
| `color` | `Long` | Color ARGB para identidad visual |
| `isPreset` | `Boolean` | `false` = personalizada |
| `isActive` | `Boolean` | `true` = seleccionada para jugar |
| `orderIndex` | `Int` | Para ordenar en la UI |
| `createdAt` | `Long` | Timestamp Unix |

```kotlin
@Entity(tableName = "categories")
data class CategoryEntity(
    @PrimaryKey(autoGenerate = true) val categoryId: Long = 0,
    val name: String,
    val icon: String = "category",
    val color: Long = 0xFF6750A4,
    val isPreset: Boolean,
    val isActive: Boolean = false,
    val orderIndex: Int = 0,
    val createdAt: Long = System.currentTimeMillis()
)
```

### QuestionEntity

Almacena una pregunta (verdad o reto). Contiene metadatos para seguimiento de uso, estado y control de calidad.

| Columna | Tipo | Restricciones |
|---|---|---|
| `questionId` | `Long` (PK) | Autogenerado |
| `categoryId` | `Long` | FK → `categories.categoryId` |
| `text` | `String` | `@NonNull` |
| `type` | `String` | `"truth"` o `"dare"` |
| `isFavorite` | `Boolean` | `false` por defecto |
| `isCustom` | `Boolean` | `true` = creada por usuario |
| `timesShown` | `Int` | Contador de veces mostrada |
| `enabled` | `Boolean` | `true` por defecto; permite deshabilitar preguntas |
| `createdAt` | `Long` | Timestamp Unix |
| `updatedAt` | `Long` | Timestamp Unix |

```kotlin
@Entity(
    tableName = "questions",
    foreignKeys = [ForeignKey(
        entity = CategoryEntity::class,
        parentColumns = ["categoryId"],
        childColumns = ["categoryId"],
        onDelete = ForeignKey.CASCADE
    )],
    indices = [
        Index("categoryId"),
        Index("type"),
        Index("isFavorite"),
        Index("enabled"),
        Index("categoryId", "type"),
        Index("categoryId", "type", "enabled")
    ]
)
data class QuestionEntity(
    @PrimaryKey(autoGenerate = true) val questionId: Long = 0,
    val categoryId: Long,
    val text: String,
    val type: String, // "truth" o "dare"
    val isFavorite: Boolean = false,
    val isCustom: Boolean = false,
    val timesShown: Int = 0,
    val enabled: Boolean = true,
    val createdAt: Long = System.currentTimeMillis(),
    val updatedAt: Long = System.currentTimeMillis()
)
```

---

## Relaciones

### Categoría con preguntas

```
CategoryEntity (1) ──→ QuestionEntity (N)
```

Una categoría contiene muchas preguntas. Al eliminar una categoría, se eliminan en cascada sus preguntas.

---

## Diagrama ER (textual)

```
┌──────────────────┐       ┌──────────────────────────────────┐
│  PlayerEntity     │       │  QuestionEntity                  │
├──────────────────┤       ├──────────────────────────────────┤
│ playerId PK      │       │ questionId PK                    │
│ name             │       │ categoryId FK ───────────────────┐│
│ isActive         │       │ text                             ││
│ createdAt        │       │ type (truth/dare)                ││
│ updatedAt        │       │ isFavorite                       ││
└──────────────────┘       │ isCustom                         ││
                           │ timesShown                       ││
┌──────────────────┐       │ enabled                          ││
│  CategoryEntity   │       │ createdAt                        ││
├──────────────────┤       │ updatedAt                        ││
│ categoryId PK    │──┘    └──────────────────────────────────┘│
│ name             │                                           │
│ icon             │                                           │
│ color            │                                           │
│ isPreset         │                                           │
│ isActive         │                                           │
│ orderIndex       │                                           │
│ createdAt        │                                           │
└──────────────────┘                                           │
```

---

## DAOs

### PlayerDao

| Método | Query | Retorno |
|---|---|---|
| `getAllPlayers()` | `SELECT * FROM players ORDER BY name ASC` | `Flow<List<PlayerEntity>>` |
| `getActivePlayers()` | `SELECT * FROM players WHERE isActive = 1 ORDER BY name ASC` | `Flow<List<PlayerEntity>>` |
| `getPlayerById(id)` | `SELECT * FROM players WHERE playerId = :id` | `PlayerEntity?` |
| `insertPlayer(player)` | `INSERT INTO players` | `Long` |
| `updatePlayer(player)` | `UPDATE players SET name = :name, isActive = :isActive, updatedAt = :updatedAt WHERE playerId = :id` | `Unit` |
| `deletePlayer(player)` | `DELETE FROM players WHERE playerId = :id` | `Unit` |
| `getPlayerCount()` | `SELECT COUNT(*) FROM players` | `Flow<Int>` |

### CategoryDao

| Método | Query | Retorno |
|---|---|---|
| `getAllCategories()` | `SELECT * FROM categories ORDER BY orderIndex ASC` | `Flow<List<CategoryEntity>>` |
| `getActiveCategories()` | `SELECT * FROM categories WHERE isActive = 1 ORDER BY orderIndex ASC` | `Flow<List<CategoryEntity>>` |
| `getPresetCategories()` | `SELECT * FROM categories WHERE isPreset = 1 ORDER BY orderIndex ASC` | `Flow<List<CategoryEntity>>` |
| `getCustomCategories()` | `SELECT * FROM categories WHERE isPreset = 0 ORDER BY orderIndex ASC` | `Flow<List<CategoryEntity>>` |
| `getCategoryById(id)` | `SELECT * FROM categories WHERE categoryId = :id` | `CategoryEntity?` |
| `insertCategory(category)` | `INSERT INTO categories` | `Long` |
| `updateCategory(category)` | `UPDATE categories SET ... WHERE categoryId = :id` | `Unit` |
| `deleteCategory(category)` | `DELETE FROM categories WHERE categoryId = :id` | `Unit` |
| `updateIsActive(categoryId, isActive)` | `UPDATE categories SET isActive = :active WHERE categoryId = :id` | `Unit` |

### QuestionDao

| Método | Query | Retorno |
|---|---|---|
| `getQuestionsByCategory(categoryId)` | `SELECT * FROM questions WHERE categoryId = :id ORDER BY createdAt ASC` | `Flow<List<QuestionEntity>>` |
| `getQuestionsByCategoryAndType(categoryId, type)` | `SELECT * FROM questions WHERE categoryId = :id AND type = :type ORDER BY createdAt ASC` | `Flow<List<QuestionEntity>>` |
| `getTruthsByCategory(categoryId)` | `SELECT * FROM questions WHERE categoryId = :id AND type = 'truth' AND enabled = 1 ORDER BY createdAt ASC` | `Flow<List<QuestionEntity>>` |
| `getDaresByCategory(categoryId)` | `SELECT * FROM questions WHERE categoryId = :id AND type = 'dare' AND enabled = 1 ORDER BY createdAt ASC` | `Flow<List<QuestionEntity>>` |
| `getFavorites()` | `SELECT * FROM questions WHERE isFavorite = 1 AND enabled = 1` | `Flow<List<QuestionEntity>>` |
| `getQuestionById(id)` | `SELECT * FROM questions WHERE questionId = :id` | `QuestionEntity?` |
| `getAllQuestions()` | `SELECT * FROM questions` | `Flow<List<QuestionEntity>>` |
| `insertQuestion(question)` | `INSERT INTO questions` | `Long` |
| `insertQuestions(questions)` | `INSERT INTO questions` (batch) | `List<Long>` |
| `updateQuestion(question)` | `UPDATE questions SET text = :text, isFavorite = :isFavorite, isCustom = :isCustom, timesShown = :timesShown, enabled = :enabled, updatedAt = :updatedAt WHERE questionId = :id` | `Unit` |
| `deleteQuestion(question)` | `DELETE FROM questions WHERE questionId = :id` | `Unit` |
| `incrementTimesShown(questionId)` | `UPDATE questions SET timesShown = timesShown + 1, updatedAt = :updatedAt WHERE questionId = :id` | `Unit` |
| `getQuestionCountByCategory(categoryId)` | `SELECT COUNT(*) FROM questions WHERE categoryId = :id` | `Flow<Int>` |
| `getRandomQuestion(categoryId, type)` | `SELECT * FROM questions WHERE categoryId = :id AND type = :type AND enabled = 1 ORDER BY RANDOM() LIMIT 1` | `QuestionEntity?` |

---

## Repositorios

Cada repositorio encapsula su DAO y expone `Flow` para reactividad. Todas las operaciones que modifican la BD se ejecutan en un `Dispatchers.IO`.

### PlayerRepository

- `players: Flow<List<PlayerEntity>>`
- `activePlayers: Flow<List<PlayerEntity>>`
- `playerCount: Flow<Int>`
- `suspend fun addPlayer(name: String): Long`
- `suspend fun updatePlayer(player: PlayerEntity)`
- `suspend fun deletePlayer(player: PlayerEntity)`
- `suspend fun getPlayerById(id: Long): PlayerEntity?`

### CategoryRepository

- `categories: Flow<List<CategoryEntity>>`
- `activeCategories: Flow<List<CategoryEntity>>`
- `presetCategories: Flow<List<CategoryEntity>>`
- `customCategories: Flow<List<CategoryEntity>>`
- `suspend fun addCategory(name: String, icon: String, color: Long, isPreset: Boolean): Long`
- `suspend fun updateCategory(category: CategoryEntity)`
- `suspend fun deleteCategory(category: CategoryEntity)`
- `suspend fun toggleActive(categoryId: Long, isActive: Boolean)`

### QuestionRepository

- `getQuestionsByCategory(categoryId: Long): Flow<List<QuestionEntity>>`
- `getQuestionsByCategoryAndType(categoryId: Long, type: String): Flow<List<QuestionEntity>>`
- `getFavorites(): Flow<List<QuestionEntity>>`
- `suspend fun addQuestion(categoryId: Long, text: String, type: String): Long`
- `suspend fun addQuestions(questions: List<QuestionEntity>): List<Long>`
- `suspend fun updateQuestion(question: QuestionEntity)`
- `suspend fun deleteQuestion(question: QuestionEntity)`

### GameRepository

Repositorio que compone datos de CategoryDao y QuestionDao para el motor del juego. El `GameEngine` nunca accede a Room directamente; `GameRepository` es el intermediario.

- `suspend fun getActiveCategories(): List<CategoryEntity>`
- `suspend fun getAvailableQuestions(categoryId: Long, type: String, excludeIds: Set<Long>): List<QuestionEntity>`
- `suspend fun getRandomQuestion(categoryId: Long, type: String): QuestionEntity?`
- `suspend fun incrementTimesShown(questionId: Long)`
- `suspend fun toggleFavorite(questionId: Long)`

```
GameViewModel → GameRepository → CategoryDao + QuestionDao → Room
       ↓
  GameEngine (solo datos en memoria)
```

---

## Base de datos

```kotlin
@Database(
    entities = [
        PlayerEntity::class,
        CategoryEntity::class,
        QuestionEntity::class
    ],
    version = 1,
    exportSchema = true
)
abstract class VerdadORetoDatabase : RoomDatabase() {
    abstract fun playerDao(): PlayerDao
    abstract fun categoryDao(): CategoryDao
    abstract fun questionDao(): QuestionDao

    companion object {
        @Volatile private var INSTANCE: VerdadORetoDatabase? = null

        fun getInstance(context: Context): VerdadORetoDatabase {
            return INSTANCE ?: synchronized(this) {
                INSTANCE ?: Room.databaseBuilder(
                    context.applicationContext,
                    VerdadORetoDatabase::class.java,
                    "verdadoreto.db"
                )
                    .addCallback(PrepopulateCallback(context))
                    .build()
                    .also { INSTANCE = it }
            }
        }
    }
}
```

### DatabaseProvider

Se utiliza un objeto `DatabaseProvider` para inyección manual:

```kotlin
object DatabaseProvider {
    private var database: VerdadORetoDatabase? = null

    fun initialize(context: Context) {
        database = VerdadORetoDatabase.getInstance(context)
    }

    fun getDatabase(): VerdadORetoDatabase {
        return database ?: throw IllegalStateException("Database not initialized")
    }
}
```

### Migraciones

Para la versión 1 no se requieren migraciones. En futuras versiones:

- Las migraciones se definirán como objetos `Migration` con `startVersion` y `endVersion`.
- Se usarán consultas SQL compatibles con Room.
- Se mantendrá `exportSchema = true` para generar el historial de esquemas.
- Las migraciones se registrarán en `Room.databaseBuilder().addMigration()`.

### Índices

| Tabla | Índices |
|---|---|
| `questions` | `categoryId`, `type`, `isFavorite`, `enabled`, `(categoryId, type)`, `(categoryId, type, enabled)` |
| `categories` | `name` (único) |

### Callback de población inicial

```kotlin
class PrepopulateCallback(
    private val context: Context
) : RoomDatabase.Callback() {
    override fun onCreate(db: SupportSQLiteDatabase) {
        super.onCreate(db)
        // Insertar categorías predefinidas con sus preguntas
        CoroutineScope(Dispatchers.IO).launch {
            val database = VerdadORetoDatabase.getInstance(context)
            prepopulate(database)
        }
    }
}
```

---

## Poblado inicial (Prepopulate)

Al crear la base de datos por primera vez, se insertan las categorías predefinidas con sus preguntas.

### Categoría: Divertido

- **icon**: `"celebration"`, **color**: `0xFFFF6F00` (naranja)
- **isActive**: `true` (única activa por defecto)

| Verdades | Retos |
|---|---|
| ¿Cuál ha sido tu momento más vergonzoso? | Haz una imitación de un animal |
| ¿Qué es lo más loco que has hecho por amor? | Canta una canción con la letra inventada |
| ¿Cuál es tu secreto más embarazoso? | Baila durante 30 segundos sin música |
| ¿Alguna vez has espiado a alguien? | Habla con un acento diferente por 3 minutos |
| ¿Cuál es la mentira más grande que has dicho? | Haz 10 lagartijas |
| ¿Qué harías si fueras invisible por un día? | Cuenta un chiste malo |
| ¿Cuál es tu mayor tontería? | Imita a un compañero del grupo |
| ¿Alguna vez has hecho algo ilegal? | Come algo sin usar las manos |

### Categoría: Cristianas

- **icon**: `"church"`, **color**: `0xFF1565C0` (azul)

| Verdades | Retos |
|---|---|
| ¿Cuál es tu historia bíblica favorita? | Cita un versículo bíblico de memoria |
| ¿Qué cambio ha hecho Dios en tu vida? | Ora en voz alta por el grupo |
| ¿Cuál es tu mayor desafío espiritual? | Comparte tu canción cristiana favorita |
| ¿Qué significa para ti la fe? | Lee un salmo en voz alta |
| ¿Cómo compartes tu fe con otros? | Escribe una nota de ánimo para alguien |
| ¿Qué promesa de Dios te sostiene? | Ayuda a alguien con una tarea esta semana |
| ¿Cuál es tu parábola favorita? | Da un consejo basado en la Biblia |
| ¿Cómo manejas las pruebas según tu fe? | Haz una obra de bondad anónima |

### Categoría: Intelectual

- **icon**: `"auto_stories"`, **color**: `0xFF2E7D32` (verde)

| Verdades | Retos |
|---|---|
| ¿Cuál es el libro que más te ha marcado? | Explica un concepto complejo en 1 minuto |
| ¿Qué tema te gustaría dominar? | Resuelve un acertijo en voz alta |
| ¿Cuál fue tu mejor nota en la escuela? | Nombra 5 capitales del mundo |
| ¿Qué idioma te gustaría aprender? | Define 3 palabras del diccionario |
| ¿Quién es tu referente intelectual? | Explica cómo funciona algo cotidiano |
| ¿Qué habilidad práctica te gustaría tener? | Haz una línea de tiempo de 5 inventos |
| ¿Cuál es el problema del mundo que más te preocupa? | Dibuja un mapa mental del grupo |
| ¿Qué película te hizo pensar profundamente? | Debate un tema con argumentos lógicos |

### Categoría: Profunda

- **icon**: `"psychology"`, **color**: `0xFF6A1B9A` (púrpura)

| Verdades | Retos |
|---|---|
| ¿Cuál es tu mayor miedo? | Comparte algo que nunca has contado |
| ¿Qué cambiarías de tu pasado? | Escribe una carta a tu yo del futuro |
| ¿Cuál es tu sueño más grande? | Cierra los ojos y describe tu lugar feliz |
| ¿Qué es lo que más valoras en una persona? | Abraza a alguien del grupo sinceramente |
| ¿Cuándo fue la última vez que lloraste? | Di algo que aprecias de cada persona |
| ¿Qué te impide ser totalmente feliz? | Comparte una meta personal y un plan |
| ¿Cómo te ves en 10 años? | Guarda silencio y escucha a los demás |
| ¿Qué es el amor para ti? | Escribe un cumplido para cada jugador |

---

## Formato JSON de importación/exportación

### Estructura del archivo

```json
{
  "version": 1,
  "categories": [
    {
      "name": "Cristianas",
      "icon": "church",
      "color": "#1565C0",
      "questions": [
        {
          "type": "truth",
          "text": "¿Cuál es tu historia bíblica favorita?"
        },
        {
          "type": "dare",
          "text": "Cita un versículo bíblico de memoria"
        }
      ]
    },
    {
      "name": "Películas",
      "icon": "movie",
      "color": "#C62828",
      "questions": [
        {
          "type": "truth",
          "text": "¿Cuál es tu película favorita?"
        },
        {
          "type": "dare",
          "text": "Actúa una escena de película"
        }
      ]
    }
  ]
}
```

### Reglas

| Campo | Tipo | Obligatorio | Descripción |
|---|---|---|---|
| `version` | `Int` | Sí | Versión del formato (actual: 1) |
| `categories` | `Array` | Sí | Lista de categorías a importar |
| `categories[].name` | `String` | Sí | Nombre de la categoría |
| `categories[].icon` | `String` | No | Nombre del icono Material ("category" por defecto) |
| `categories[].color` | `String` | No | Color en hex (`#RRGGBB` o `#AARRGGBB`) |
| `categories[].questions` | `Array` | Sí | Lista de preguntas |
| `categories[].questions[].type` | `String` | Sí | `"truth"` o `"dare"` |
| `categories[].questions[].text` | `String` | Sí | Texto de la pregunta |

### Comportamiento en importación

1. Si el nombre de la categoría ya existe en la BD, se omite y se notifica al usuario.
2. Si la categoría no existe, se crea como personalizada (`isPreset = false`).
3. Todas las preguntas se insertan con `isCustom = true`.
4. Los campos `icon` y `color` se asignan si están presentes; si no, se usan valores por defecto.
5. La importación es transaccional: si algo falla, no se persiste ningún cambio.

### Comportamiento en exportación

1. Se exportan solo las categorías personalizadas (`isPreset = false`) más las predefinidas que tengan preguntas personalizadas agregadas.
2. Las preguntas predefinidas (`isCustom = false`) no se exportan.
3. El archivo se guarda en `Documents/VerdadOReto/` con nombre `categorias_export_YYYYMMDD_HHmmss.json`.
4. Se usa `SAF (Storage Access Framework)` para la selección de ubicación.
