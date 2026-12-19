package com.iam.verdadoreto.domain.model

data class GameState(
    val isLoading: Boolean = true,
    val isChoosing: Boolean = false,
    val currentPlayerName: String? = null,
    val currentQuestion: Question? = null,
    val questionType: QuestionType? = null,
    val categoryName: String = "",
    val categoryColor: Long = 0xFFF6B93B,
    val isFavorite: Boolean = false,
    val showFavoriteIcon: Boolean = true,
    val isEmpty: Boolean = false,
    val isFinished: Boolean = false,
    val message: String? = null
)

data class Question(
    val id: Long,
    val categoryId: Long,
    val text: String,
    val type: QuestionType,
    val isFavorite: Boolean
)

enum class QuestionType {
    TRUTH, DARE
}

data class TurnResult(
    val question: Question,
    val questionType: QuestionType,
    val categoryName: String,
    val categoryColor: Long,
    val playerName: String?
)

data class GameSession(
    val shownQuestionIds: MutableSet<Long> = mutableSetOf(),
    var currentPlayerIndex: Int = 0,
    var currentCycle: Int = 1
)
