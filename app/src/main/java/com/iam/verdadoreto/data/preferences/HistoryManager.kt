package com.iam.verdadoreto.data.preferences

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.longPreferencesKey
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import com.iam.verdadoreto.domain.model.GameRecord
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.map
import org.json.JSONArray
import org.json.JSONObject

private val Context.historyDataStore by preferencesDataStore(name = "game_history")

class HistoryManager(private val context: Context) {

    companion object {
        private val HISTORY_KEY = stringPreferencesKey("history")
        private val NEXT_ID_KEY = longPreferencesKey("next_id")
    }

    val history: Flow<List<GameRecord>> = context.historyDataStore.data.map { prefs ->
        val json = prefs[HISTORY_KEY] ?: "[]"
        parseHistory(json)
    }

    suspend fun addRecord(record: GameRecord) {
        context.historyDataStore.edit { prefs ->
            val nextId = (prefs[NEXT_ID_KEY] ?: 1L)
            val current = parseHistory(prefs[HISTORY_KEY] ?: "[]").toMutableList()
            current.add(0, record.copy(id = nextId))
            prefs[HISTORY_KEY] = serializeHistory(current)
            prefs[NEXT_ID_KEY] = nextId + 1
        }
    }

    suspend fun clearHistory() {
        context.historyDataStore.edit { prefs ->
            prefs.remove(HISTORY_KEY)
            prefs.remove(NEXT_ID_KEY)
        }
    }

    suspend fun deleteRecord(id: Long) {
        context.historyDataStore.edit { prefs ->
            val current = parseHistory(prefs[HISTORY_KEY] ?: "[]").toMutableList()
            current.removeAll { it.id == id }
            prefs[HISTORY_KEY] = serializeHistory(current)
        }
    }

    private fun parseHistory(json: String): List<GameRecord> {
        val arr = JSONArray(json)
        return (0 until arr.length()).map { i ->
            val obj = arr.getJSONObject(i)
            GameRecord(
                id = obj.getLong("id"),
                playerNames = (0 until obj.getJSONArray("players").length())
                    .map { obj.getJSONArray("players").getString(it) },
                categoriesUsed = (0 until obj.getJSONArray("categories").length())
                    .map { obj.getJSONArray("categories").getString(it) },
                totalRounds = obj.getInt("totalRounds"),
                truthCount = obj.getInt("truthCount"),
                dareCount = obj.getInt("dareCount"),
                timestamp = obj.getLong("timestamp")
            )
        }
    }

    private fun serializeHistory(records: List<GameRecord>): String {
        val arr = JSONArray()
        for (r in records) {
            arr.put(JSONObject().apply {
                put("id", r.id)
                put("players", JSONArray(r.playerNames))
                put("categories", JSONArray(r.categoriesUsed))
                put("totalRounds", r.totalRounds)
                put("truthCount", r.truthCount)
                put("dareCount", r.dareCount)
                put("timestamp", r.timestamp)
            })
        }
        return arr.toString()
    }
}
