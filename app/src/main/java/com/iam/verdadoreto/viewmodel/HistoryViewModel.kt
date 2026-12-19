package com.iam.verdadoreto.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.preferences.HistoryManager
import com.iam.verdadoreto.domain.model.GameRecord
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class HistoryUiState(
    val records: List<GameRecord> = emptyList(),
    val isEmpty: Boolean = true
)

class HistoryViewModel(
    private val historyManager: HistoryManager
) : ViewModel() {

    private val _uiState = MutableStateFlow(HistoryUiState())
    val uiState: StateFlow<HistoryUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            historyManager.history.collect { records ->
                _uiState.value = HistoryUiState(
                    records = records,
                    isEmpty = records.isEmpty()
                )
            }
        }
    }

    fun clearHistory() {
        viewModelScope.launch {
            historyManager.clearHistory()
        }
    }

    fun deleteRecord(id: Long) {
        viewModelScope.launch {
            historyManager.deleteRecord(id)
        }
    }

    companion object {
        fun factory(historyManager: HistoryManager): ViewModelProvider.Factory =
            object : ViewModelProvider.Factory {
                @Suppress("UNCHECKED_CAST")
                override fun <T : ViewModel> create(modelClass: Class<T>): T {
                    return HistoryViewModel(historyManager) as T
                }
            }
    }
}
