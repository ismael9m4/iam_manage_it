package com.iam.verdadoreto.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.preferences.HistoryManager
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class GameStats(
    val totalGames: Int = 0,
    val totalRounds: Int = 0,
    val totalTruths: Int = 0,
    val totalDares: Int = 0,
    val avgRoundsPerGame: Float = 0f,
    val topCategory: String = "",
    val topCategoryCount: Int = 0,
    val topPlayer: String = "",
    val topPlayerCount: Int = 0
)

data class StatsUiState(
    val stats: GameStats = GameStats(),
    val isEmpty: Boolean = true
)

class StatsViewModel(
    private val historyManager: HistoryManager
) : ViewModel() {

    private val _uiState = MutableStateFlow(StatsUiState())
    val uiState: StateFlow<StatsUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            historyManager.history.collect { records ->
                if (records.isEmpty()) {
                    _uiState.value = StatsUiState(isEmpty = true)
                    return@collect
                }

                val totalGames = records.size
                val totalRounds = records.sumOf { it.totalRounds }
                val totalTruths = records.sumOf { it.truthCount }
                val totalDares = records.sumOf { it.dareCount }
                val avgRoundsPerGame = if (totalGames > 0) totalRounds.toFloat() / totalGames else 0f

                val categoryCounts = mutableMapOf<String, Int>()
                val playerCounts = mutableMapOf<String, Int>()
                for (r in records) {
                    for (c in r.categoriesUsed) {
                        categoryCounts[c] = (categoryCounts[c] ?: 0) + 1
                    }
                    for (p in r.playerNames) {
                        playerCounts[p] = (playerCounts[p] ?: 0) + 1
                    }
                }

                val topCategory = categoryCounts.maxByOrNull { it.value }
                val topPlayer = playerCounts.maxByOrNull { it.value }

                _uiState.value = StatsUiState(
                    stats = GameStats(
                        totalGames = totalGames,
                        totalRounds = totalRounds,
                        totalTruths = totalTruths,
                        totalDares = totalDares,
                        avgRoundsPerGame = avgRoundsPerGame,
                        topCategory = topCategory?.key ?: "",
                        topCategoryCount = topCategory?.value ?: 0,
                        topPlayer = topPlayer?.key ?: "",
                        topPlayerCount = topPlayer?.value ?: 0
                    ),
                    isEmpty = false
                )
            }
        }
    }

    companion object {
        fun factory(historyManager: HistoryManager): ViewModelProvider.Factory =
            object : ViewModelProvider.Factory {
                @Suppress("UNCHECKED_CAST")
                override fun <T : ViewModel> create(modelClass: Class<T>): T {
                    return StatsViewModel(historyManager) as T
                }
            }
    }
}
