package com.iam.verdadoreto.domain.model

data class GameRecord(
    val id: Long,
    val playerNames: List<String>,
    val categoriesUsed: List<String>,
    val totalRounds: Int,
    val truthCount: Int,
    val dareCount: Int,
    val timestamp: Long
)
