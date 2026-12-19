package com.iam.verdadoreto.data.repository

import com.iam.verdadoreto.data.database.dao.PlayerDao
import com.iam.verdadoreto.data.database.entity.PlayerEntity
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.withContext

class PlayerRepository(private val dao: PlayerDao) {

    val players: Flow<List<PlayerEntity>> = dao.getAllPlayers()

    val activePlayers: Flow<List<PlayerEntity>> = dao.getActivePlayers()

    suspend fun addPlayer(name: String): Long = withContext(Dispatchers.IO) {
        dao.insertPlayer(PlayerEntity(name = name))
    }

    suspend fun updatePlayer(player: PlayerEntity) = withContext(Dispatchers.IO) {
        dao.updatePlayer(player.copy(updatedAt = System.currentTimeMillis()))
    }

    suspend fun deletePlayer(player: PlayerEntity) = withContext(Dispatchers.IO) {
        dao.deletePlayer(player)
    }
}
