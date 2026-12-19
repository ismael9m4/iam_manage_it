package com.iam.verdadoreto.viewmodel

import android.util.Log
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.database.entity.PlayerEntity
import com.iam.verdadoreto.data.repository.PlayerRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class PlayersUiState(
    val players: List<PlayerEntity> = emptyList(),
    val showNameWarning: Boolean = false,
    val warningMessage: String? = null
)

class PlayersViewModel(
    private val playerRepository: PlayerRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(PlayersUiState())
    val uiState: StateFlow<PlayersUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            Log.i("PlayersViewModel", "init: collecting players flow")
            playerRepository.players.collect { players ->
                Log.i("PlayersViewModel", "players updated: count=${players.size}")
                _uiState.value = _uiState.value.copy(players = players)
            }
        }
    }

    fun addPlayer(name: String) {
        val trimmed = name.trim()
        if (trimmed.isEmpty()) return

        viewModelScope.launch {
            val existing = _uiState.value.players.any {
                it.name.equals(trimmed, ignoreCase = true)
            }
            if (existing) {
                _uiState.value = _uiState.value.copy(
                    showNameWarning = true,
                    warningMessage = "Ya existe un jugador con ese nombre"
                )
            } else {
                playerRepository.addPlayer(trimmed)
            }
        }
    }

    fun updatePlayer(player: PlayerEntity) {
        viewModelScope.launch {
            playerRepository.updatePlayer(player)
        }
    }

    fun deletePlayer(player: PlayerEntity) {
        viewModelScope.launch {
            playerRepository.deletePlayer(player)
        }
    }

    fun dismissWarning() {
        _uiState.value = _uiState.value.copy(showNameWarning = false, warningMessage = null)
    }

    companion object {
        fun factory(playerRepository: PlayerRepository): ViewModelProvider.Factory {
            return object : ViewModelProvider.Factory {
                @Suppress("UNCHECKED_CAST")
                override fun <T : ViewModel> create(modelClass: Class<T>): T {
                    return PlayersViewModel(playerRepository) as T
                }
            }
        }
    }
}
