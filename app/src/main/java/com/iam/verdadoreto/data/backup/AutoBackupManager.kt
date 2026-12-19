package com.iam.verdadoreto.data.backup

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import com.iam.verdadoreto.data.database.dao.CategoryDao
import com.iam.verdadoreto.data.database.dao.PlayerDao
import com.iam.verdadoreto.data.database.dao.QuestionDao
import com.iam.verdadoreto.data.database.entity.CategoryEntity
import com.iam.verdadoreto.data.database.entity.PlayerEntity
import com.iam.verdadoreto.data.database.entity.QuestionEntity
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.util.Date

private val Context.backupDataStore by preferencesDataStore(name = "backup_prefs")

class AutoBackupManager(
    private val context: Context,
    private val categoryDao: CategoryDao,
    private val questionDao: QuestionDao,
    private val playerDao: PlayerDao
) {
    companion object {
        private const val BACKUP_INTERVAL_MS = 7 * 24 * 60 * 60 * 1000L
        private val KEY_LAST_BACKUP = longPreferencesKey("last_backup_timestamp")
        private const val BACKUP_DIR = "backups"
        private const val MAX_BACKUPS = 5
    }

    suspend fun getLastBackupTime(): Long {
        return context.backupDataStore.data.map { prefs ->
            prefs[KEY_LAST_BACKUP] ?: 0L
        }.first()
    }

    suspend fun shouldBackup(): Boolean {
        val lastBackup = getLastBackupTime()
        return Date().time - lastBackup >= BACKUP_INTERVAL_MS
    }

    suspend fun performBackupIfNeeded(): Boolean {
        if (!shouldBackup()) return false
        return performBackup()
    }

    suspend fun performBackup(): Boolean {
        return try {
            val categories = categoryDao.getAllCategoriesRaw().first()
            val questions = questionDao.getAllQuestionsRaw().first()
            val players = playerDao.getAllPlayers().first()

            val backupDir = File(context.filesDir, BACKUP_DIR)
            if (!backupDir.exists()) backupDir.mkdirs()

            val timestamp = Date().time
            val backupFile = File(backupDir, "backup_$timestamp.json")
            val json = buildBackupJson(categories, questions, players)
            backupFile.writeText(json.toString(2))

            cleanupOldBackups(backupDir)

            context.backupDataStore.edit { prefs ->
                prefs[KEY_LAST_BACKUP] = timestamp
            }
            true
        } catch (e: Exception) {
            false
        }
    }

    private fun buildBackupJson(
        categories: List<CategoryEntity>,
        questions: List<QuestionEntity>,
        players: List<PlayerEntity>
    ): JSONObject {
        return JSONObject().apply {
            put("version", 1)
            put("timestamp", Date().time)

            val catsArray = JSONArray()
            categories.forEach { c ->
                catsArray.put(JSONObject().apply {
                    put("id", c.categoryId)
                    put("name", c.name)
                    put("icon", c.icon)
                    put("color", c.color)
                    put("isDeleted", c.isDeleted)
                    put("deletedAt", c.deletedAt)
                    put("createdAt", c.createdAt)
                })
            }
            put("categories", catsArray)

            val qsArray = JSONArray()
            questions.forEach { q ->
                qsArray.put(JSONObject().apply {
                    put("id", q.questionId)
                    put("categoryId", q.categoryId)
                    put("text", q.text)
                    put("type", q.type)
                    put("isFavorite", q.isFavorite)
                    put("timesShown", q.timesShown)
                    put("isDeleted", q.isDeleted)
                    put("deletedAt", q.deletedAt)
                    put("createdAt", q.createdAt)
                    put("updatedAt", q.updatedAt)
                })
            }
            put("questions", qsArray)

            val psArray = JSONArray()
            players.forEach { p ->
                psArray.put(JSONObject().apply {
                    put("id", p.playerId)
                    put("name", p.name)
                })
            }
            put("players", psArray)
        }
    }

    private fun cleanupOldBackups(backupDir: File) {
        val files = backupDir.listFiles()
            ?.filter { it.name.startsWith("backup_") && it.name.endsWith(".json") }
            ?.sortedByDescending { it.lastModified() }
            ?: return

        if (files.size > MAX_BACKUPS) {
            files.drop(MAX_BACKUPS).forEach { it.delete() }
        }
    }
}
