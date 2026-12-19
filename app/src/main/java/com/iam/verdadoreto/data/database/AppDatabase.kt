package com.iam.verdadoreto.data.database

import android.content.Context
import android.util.Log
import androidx.room.Database
import androidx.room.Room
import androidx.room.RoomDatabase
import androidx.room.RoomDatabase.JournalMode
import androidx.sqlite.db.SupportSQLiteDatabase
import com.iam.verdadoreto.data.database.dao.CategoryDao
import com.iam.verdadoreto.data.database.dao.PlayerDao
import com.iam.verdadoreto.data.database.dao.QuestionDao
import com.iam.verdadoreto.data.database.entity.CategoryEntity
import com.iam.verdadoreto.data.database.entity.PlayerEntity
import com.iam.verdadoreto.data.database.entity.QuestionEntity

private const val TAG = "AppDatabase"

@Database(
    entities = [CategoryEntity::class, PlayerEntity::class, QuestionEntity::class],
    version = 2,
    exportSchema = false
)
abstract class AppDatabase : RoomDatabase() {

    abstract fun categoryDao(): CategoryDao
    abstract fun playerDao(): PlayerDao
    abstract fun questionDao(): QuestionDao

    companion object {
        @Volatile
        private var INSTANCE: AppDatabase? = null

        fun getInstance(context: Context): AppDatabase {
            Log.i(TAG, "getInstance: INSTANCE=${INSTANCE != null}")
            return INSTANCE ?: synchronized(this) {
                INSTANCE ?: buildDatabase(context).also { INSTANCE = it }
            }
        }

        private fun buildDatabase(context: Context): AppDatabase {
            Log.i(TAG, "buildDatabase: creating Room.databaseBuilder")
            return Room.databaseBuilder(
                context.applicationContext,
                AppDatabase::class.java,
                "verdadoreto.db"
            )
                .fallbackToDestructiveMigration(dropAllTables = true)
                .setJournalMode(JournalMode.WRITE_AHEAD_LOGGING)
                .addCallback(object : Callback() {
                    override fun onCreate(db: SupportSQLiteDatabase) {
                        super.onCreate(db)
                        Log.i(TAG, "=== onCreate callback FIRED ===")
                        prepopulateSQLite(db)
                    }

                    override fun onDestructiveMigration(db: SupportSQLiteDatabase) {
                        super.onDestructiveMigration(db)
                        Log.w(TAG, "=== onDestructiveMigration callback FIRED ===")
                        Log.w(TAG, "Tables were dropped and recreated. Running prepopulate.")
                        prepopulateSQLite(db)
                    }

                    override fun onOpen(db: SupportSQLiteDatabase) {
                        super.onOpen(db)
                        val catCount = db.query("SELECT COUNT(*) FROM categories").use { c ->
                            if (c.moveToFirst()) c.getInt(0) else -1
                        }
                        val qCount = db.query("SELECT COUNT(*) FROM questions").use { c ->
                            if (c.moveToFirst()) c.getInt(0) else -1
                        }
                        val pCount = db.query("SELECT COUNT(*) FROM players").use { c ->
                            if (c.moveToFirst()) c.getInt(0) else -1
                        }
                        Log.i(TAG, "onOpen: categories=$catCount, questions=$qCount, players=$pCount")

                        if (catCount == 0) {
                            Log.w(TAG, "onOpen: categories table is EMPTY — running emergency prepopulate")
                            prepopulateSQLite(db)
                            val afterCat = db.query("SELECT COUNT(*) FROM categories").use { c ->
                                if (c.moveToFirst()) c.getInt(0) else -1
                            }
                            val afterQ = db.query("SELECT COUNT(*) FROM questions").use { c ->
                                if (c.moveToFirst()) c.getInt(0) else -1
                            }
                            Log.w(TAG, "onOpen: AFTER emergency prepopulate — categories=$afterCat, questions=$afterQ")
                        }
                    }
                })
                .build()
        }

        private fun prepopulateSQLite(db: SupportSQLiteDatabase) {
            Log.i(TAG, "prepopulateSQLite: START")
            val now = System.currentTimeMillis()

            val insertCat = db.compileStatement(
                "INSERT INTO categories (name, icon, color, is_preset, is_active, is_deleted, deleted_at, order_index, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            )

            fun insertCategory(name: String, icon: String, color: Long, isActive: Boolean, order: Int): Long {
                insertCat.clearBindings()
                insertCat.bindString(1, name)
                insertCat.bindString(2, icon)
                insertCat.bindLong(3, color)
                insertCat.bindLong(4, 1)
                insertCat.bindLong(5, if (isActive) 1 else 0)
                insertCat.bindLong(6, 0)
                insertCat.bindLong(7, 0)
                insertCat.bindLong(8, order.toLong())
                insertCat.bindLong(9, now)
                val id = insertCat.executeInsert()
                Log.i(TAG, "  category inserted: '$name' id=$id active=$isActive")
                return id
            }

            val divertidoId = insertCategory("Divertido", "celebration", 0xFFFF6F00, true, 0)
            val cristianasId = insertCategory("Cristianas", "church", 0xFF1565C0, false, 1)
            val intelectualId = insertCategory("Intelectual", "auto_stories", 0xFF2E7D32, false, 2)
            val profundaId = insertCategory("Profunda", "psychology", 0xFF6A1B9A, false, 3)
            insertCategory("Favorita", "favorite", 0xFFC62828, false, 4)

            insertCat.close()

            val insertQ = db.compileStatement(
                "INSERT INTO questions (category_id, text, type, is_favorite, is_custom, times_shown, enabled, is_deleted, deleted_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            )

            var questionCount = 0
            fun insertQuestion(categoryId: Long, text: String, type: String) {
                insertQ.clearBindings()
                insertQ.bindLong(1, categoryId)
                insertQ.bindString(2, text)
                insertQ.bindString(3, type)
                insertQ.bindLong(4, 0)
                insertQ.bindLong(5, 0)
                insertQ.bindLong(6, 0)
                insertQ.bindLong(7, 1)
                insertQ.bindLong(8, 0)
                insertQ.bindLong(9, 0)
                insertQ.bindLong(10, now)
                insertQ.bindLong(11, now)
                insertQ.executeInsert()
                questionCount++
            }

            // Divertido (truth)
            insertQuestion(divertidoId, "Cual ha sido tu momento mas vergonzoso?", "truth")
            insertQuestion(divertidoId, "Que es lo mas loco que has hecho por amor?", "truth")
            insertQuestion(divertidoId, "Cual es tu secreto mas embarazoso?", "truth")
            insertQuestion(divertidoId, "Alguna vez has espiado a alguien?", "truth")
            insertQuestion(divertidoId, "Cual es la mentira mas grande que has dicho?", "truth")
            insertQuestion(divertidoId, "Que harias si fueras invisible por un dia?", "truth")
            insertQuestion(divertidoId, "Cual es tu mayor tonteria?", "truth")
            insertQuestion(divertidoId, "Alguna vez has hecho algo ilegal?", "truth")
            // Divertido (dare)
            insertQuestion(divertidoId, "Haz una imitacion de un animal", "dare")
            insertQuestion(divertidoId, "Canta una cancion con la letra inventada", "dare")
            insertQuestion(divertidoId, "Baila durante 30 segundos sin musica", "dare")
            insertQuestion(divertidoId, "Habla con un acento diferente por 3 minutos", "dare")
            insertQuestion(divertidoId, "Haz 10 lagartijas", "dare")
            insertQuestion(divertidoId, "Cuenta un chiste malo", "dare")
            insertQuestion(divertidoId, "Imita a un companero del grupo", "dare")
            insertQuestion(divertidoId, "Come algo sin usar las manos", "dare")

            // Cristianas (truth)
            insertQuestion(cristianasId, "Cual es tu historia biblica favorita?", "truth")
            insertQuestion(cristianasId, "Que cambio ha hecho Dios en tu vida?", "truth")
            insertQuestion(cristianasId, "Cual es tu mayor desafio espiritual?", "truth")
            insertQuestion(cristianasId, "Que significa para ti la fe?", "truth")
            insertQuestion(cristianasId, "Compartes tu fe con otros?", "truth")
            insertQuestion(cristianasId, "Que promesa de Dios te sostiene?", "truth")
            insertQuestion(cristianasId, "Cual es tu parabola favorita?", "truth")
            insertQuestion(cristianasId, "Como manejas las pruebas segun tu fe?", "truth")
            // Cristianas (dare)
            insertQuestion(cristianasId, "Cita un versiculo biblico de memoria", "dare")
            insertQuestion(cristianasId, "Ora en voz alta por el grupo", "dare")
            insertQuestion(cristianasId, "Comparte tu cancion cristiana favorita", "dare")
            insertQuestion(cristianasId, "Lee un salmo en voz alta", "dare")
            insertQuestion(cristianasId, "Escribe una nota de animo para alguien", "dare")
            insertQuestion(cristianasId, "Ayuda a alguien con una tarea esta semana", "dare")
            insertQuestion(cristianasId, "Da un consejo basado en la Biblia", "dare")
            insertQuestion(cristianasId, "Haz una obra de bondad anonima", "dare")

            // Intelectual (truth)
            insertQuestion(intelectualId, "Cual es el libro que mas te ha marcado?", "truth")
            insertQuestion(intelectualId, "Que tema te gustaria dominar?", "truth")
            insertQuestion(intelectualId, "Cual fue tu mejor nota en la escuela?", "truth")
            insertQuestion(intelectualId, "Que idioma te gustaria aprender?", "truth")
            insertQuestion(intelectualId, "Quien es tu referente intelectual?", "truth")
            insertQuestion(intelectualId, "Que habilidad practica te gustaria tener?", "truth")
            insertQuestion(intelectualId, "Cual es el problema del mundo que mas te preocupa?", "truth")
            insertQuestion(intelectualId, "Que pelicula te hizo pensar profundamente?", "truth")
            // Intelectual (dare)
            insertQuestion(intelectualId, "Explica un concepto complejo en 1 minuto", "dare")
            insertQuestion(intelectualId, "Resuelve un acertijo en voz alta", "dare")
            insertQuestion(intelectualId, "Nombra 5 capitales del mundo", "dare")
            insertQuestion(intelectualId, "Define 3 palabras del diccionario", "dare")
            insertQuestion(intelectualId, "Explica como funciona algo cotidiano", "dare")
            insertQuestion(intelectualId, "Haz una linea de tiempo de 5 inventos", "dare")
            insertQuestion(intelectualId, "Dibuja un mapa mental del grupo", "dare")
            insertQuestion(intelectualId, "Debate un tema con argumentos logicos", "dare")

            // Profunda (truth)
            insertQuestion(profundaId, "Cual es tu mayor miedo?", "truth")
            insertQuestion(profundaId, "Que cambiarias de tu pasado?", "truth")
            insertQuestion(profundaId, "Cual es sueno mas grande?", "truth")
            insertQuestion(profundaId, "Que es lo que mas valoras en una persona?", "truth")
            insertQuestion(profundaId, "Cuando fue la ultima vez que lloraste?", "truth")
            insertQuestion(profundaId, "Que te impide ser totalmente feliz?", "truth")
            insertQuestion(profundaId, "Como te ves en 10 anos?", "truth")
            insertQuestion(profundaId, "Que es el amor para ti?", "truth")
            // Profunda (dare)
            insertQuestion(profundaId, "Comparte algo que nunca has contado", "dare")
            insertQuestion(profundaId, "Escribe una carta a tu yo del futuro", "dare")
            insertQuestion(profundaId, "Cierra los ojos y describe tu lugar feliz", "dare")
            insertQuestion(profundaId, "Abraza a alguien del grupo sinceramente", "dare")
            insertQuestion(profundaId, "Di algo que aprecias de cada persona", "dare")
            insertQuestion(profundaId, "Comparte una meta personal y un plan", "dare")
            insertQuestion(profundaId, "Guarda silencio y escucha a los demas", "dare")
            insertQuestion(profundaId, "Escribe un cumplido para cada jugador", "dare")

            insertQ.close()
            Log.i(TAG, "prepopulateSQLite: END — inserted 5 categories and $questionCount questions")
        }
    }
}
