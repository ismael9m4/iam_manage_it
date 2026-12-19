package com.iam.verdadoreto.viewmodel

import android.util.Log
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.database.entity.CategoryEntity
import com.iam.verdadoreto.data.database.entity.PlayerEntity
import com.iam.verdadoreto.data.preferences.HistoryManager
import com.iam.verdadoreto.data.repository.CategoryRepository
import com.iam.verdadoreto.data.repository.PlayerRepository
import com.iam.verdadoreto.data.repository.QuestionRepository
import com.iam.verdadoreto.domain.GameEngine
import com.iam.verdadoreto.domain.model.GameRecord
import com.iam.verdadoreto.domain.model.GameState
import com.iam.verdadoreto.domain.model.Question
import com.iam.verdadoreto.domain.model.QuestionType
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.launch

private const val TAG = "GameVM"

class GameViewModel(
    private val categoryRepository: CategoryRepository,
    private val questionRepository: QuestionRepository,
    private val playerRepository: PlayerRepository,
    private val historyManager: HistoryManager? = null
) : ViewModel() {

    private val _gameState = MutableStateFlow(GameState())
    val gameState: StateFlow<GameState> = _gameState.asStateFlow()

    private val gameEngine = GameEngine()
    private var players: List<PlayerEntity> = emptyList()
    private var categories: List<CategoryEntity> = emptyList()
    private var currentPlayerIndex = 0
    private var totalRounds = 0
    private var truthCount = 0
    private var dareCount = 0

    private fun activePlayers(): List<PlayerEntity> = players.filter { it.isActive }

    private fun currentPlayerName(): String? {
        val active = activePlayers()
        if (active.isEmpty()) return null
        return active[currentPlayerIndex % active.size].name
    }

    init {
        Log.i(TAG, "=== INIT === gameState=${_gameState.value}")
        loadGameData()
    }

    private fun loadGameData() {
        viewModelScope.launch {
            Log.i(TAG, "[1] loadGameData: START — collecting activePlayers.first()")
            try {
                players = playerRepository.activePlayers.first()
                Log.i(TAG, "[2] loadGameData: activePlayers received — count=${players.size}")
                for (p in players) {
                    Log.i(TAG, "       player: id=${p.playerId} name='${p.name}' active=${p.isActive}")
                }
            } catch (e: Exception) {
                Log.e(TAG, "[2] loadGameData: FAILED to load players", e)
                players = emptyList()
            }

            Log.i(TAG, "[3] loadGameData: collecting activeCategories.first()")
            try {
                categories = categoryRepository.activeCategories.first()
                Log.i(TAG, "[4] loadGameData: activeCategories received — count=${categories.size}")
                for (cat in categories) {
                    Log.i(TAG, "       category: id=${cat.categoryId} name='${cat.name}' active=${cat.isActive}")
                }
            } catch (e: Exception) {
                Log.e(TAG, "[4] loadGameData: FAILED to load categories", e)
                categories = emptyList()
            }

            Log.i(TAG, "[5] loadGameData: END — setting isChoosing=true")
            _gameState.value = GameState(
                isLoading = false,
                isChoosing = true,
                currentPlayerName = currentPlayerName()
            )
        }
    }

    fun requestTruth() {
        Log.i(TAG, "requestTruth: user chose TRUTH")
        generateTurn(QuestionType.TRUTH)
    }

    fun requestDare() {
        Log.i(TAG, "requestDare: user chose DARE")
        generateTurn(QuestionType.DARE)
    }

    fun nextQuestion() {
        totalRounds++
        val q = _gameState.value.currentQuestion
        if (q != null) {
            if (_gameState.value.questionType == QuestionType.TRUTH) truthCount++ else dareCount++
        }
        Log.i(TAG, "nextQuestion: totalRounds=$totalRounds truth=$truthCount dare=$dareCount")
        _gameState.value = GameState(
            isLoading = false,
            isChoosing = true,
            currentPlayerName = currentPlayerName()
        )
    }

    fun skipQuestion() {
        Log.i(TAG, "skipQuestion: currentQuestion=${_gameState.value.currentQuestion?.text}")
        if (_gameState.value.currentQuestion != null) {
            gameEngine.resetSession()
        }
        _gameState.value = GameState(
            isLoading = false,
            isChoosing = true,
            currentPlayerName = currentPlayerName()
        )
    }

    fun toggleFavorite() {
        val question = _gameState.value.currentQuestion ?: return
        viewModelScope.launch {
            val q = questionRepository.getQuestionById(question.id) ?: return@launch
            questionRepository.updateQuestion(
                q.copy(isFavorite = !q.isFavorite)
            )
            _gameState.value = _gameState.value.copy(isFavorite = !question.isFavorite)
            Log.i(TAG, "toggleFavorite: question id=${question.id} isFavorite=${!question.isFavorite}")
        }
    }

    fun endGame() {
        totalRounds++
        val q = _gameState.value.currentQuestion
        if (q != null) {
            if (_gameState.value.questionType == QuestionType.TRUTH) truthCount++ else dareCount++
        }
        Log.i(TAG, "endGame: totalRounds=$totalRounds truth=$truthCount dare=$dareCount")
        if (totalRounds > 0) {
            viewModelScope.launch {
                historyManager?.addRecord(
                    GameRecord(
                        id = 0,
                        playerNames = players.filter { it.isActive }.map { it.name },
                        categoriesUsed = categories.map { it.name },
                        totalRounds = totalRounds,
                        truthCount = truthCount,
                        dareCount = dareCount,
                        timestamp = System.currentTimeMillis()
                    )
                )
            }
        }
    }

    private fun generateTurn(requestedType: QuestionType? = null) {
        viewModelScope.launch {
            Log.i(TAG, "[G1] generateTurn: START")
            val activeCategoryIds = categories.map { it.categoryId }
            Log.i(TAG, "[G2] generateTurn: activeCategoryIds=$activeCategoryIds (${activeCategoryIds.size} categories)")

            if (activeCategoryIds.isEmpty()) {
                Log.w(TAG, "[G3] generateTurn: NO ACTIVE CATEGORIES → setting isEmpty")
                _gameState.value = GameState(isLoading = false, isEmpty = true, message = "Activa al menos una categoría")
                Log.i(TAG, "[G3] gameState AFTER: ${_gameState.value}")
                return@launch
            }

            val playerNames = players.filter { it.isActive }.map { it.name }
            Log.i(TAG, "[G4] generateTurn: playerNames=$playerNames (${playerNames.size} players)")

            val allQuestions = mutableMapOf<Long, List<Question>>()
            val categoryNames = mutableMapOf<Long, String>()
            val categoryColors = mutableMapOf<Long, Long>()

            for (categoryId in activeCategoryIds) {
                val cat = categories.find { it.categoryId == categoryId } ?: continue
                categoryNames[categoryId] = cat.name
                categoryColors[categoryId] = cat.color

                Log.i(TAG, "[G5] generateTurn: loading questions for category '${cat.name}' (id=$categoryId)")
                try {
                    val repoQuestions = questionRepository.getQuestionsByCategory(categoryId).first()
                    Log.i(TAG, "[G6] generateTurn: '${cat.name}' → ${repoQuestions.size} questions from DB")
                    for (rq in repoQuestions.take(3)) {
                        Log.i(TAG, "       sample: id=${rq.questionId} type=${rq.type} enabled=${rq.enabled} deleted=${rq.isDeleted} text='${rq.text}'")
                    }
                    if (repoQuestions.size > 3) {
                        Log.i(TAG, "       ... and ${repoQuestions.size - 3} more")
                    }
                    val questions = repoQuestions.map {
                        Question(
                            id = it.questionId,
                            categoryId = it.categoryId,
                            text = it.text,
                            type = if (it.type == "truth") QuestionType.TRUTH else QuestionType.DARE,
                            isFavorite = it.isFavorite
                        )
                    }
                    allQuestions[categoryId] = questions
                } catch (e: Exception) {
                    Log.e(TAG, "[G6] generateTurn: FAILED to load questions for category '${cat.name}'", e)
                }
            }

            val totalQuestionCount = allQuestions.values.sumOf { it.size }
            Log.i(TAG, "[G7] generateTurn: total questions loaded = $totalQuestionCount across ${allQuestions.size} categories")

            Log.i(TAG, "[G8] generateTurn: calling GameEngine.generateTurn()")
            val result = gameEngine.generateTurn(
                questions = allQuestions,
                categoryNames = categoryNames,
                categoryColors = categoryColors,
                activeCategoryIds = activeCategoryIds,
                playerNames = playerNames,
                currentPlayerIndex = currentPlayerIndex,
                requestedType = requestedType
            )

            if (result != null) {
                Log.i(TAG, "[G9] generateTurn: RESULT obtained")
                Log.i(TAG, "       question='${result.question.text}'")
                Log.i(TAG, "       type=${result.questionType}")
                Log.i(TAG, "       category='${result.categoryName}'")
                Log.i(TAG, "       player='${result.playerName}'")
                currentPlayerIndex = if (playerNames.isNotEmpty()) {
                    (currentPlayerIndex + 1) % playerNames.size
                } else 0

                val newState = GameState(
                    isLoading = false,
                    currentPlayerName = result.playerName,
                    currentQuestion = result.question,
                    questionType = result.questionType,
                    categoryName = result.categoryName,
                    categoryColor = result.categoryColor,
                    isFavorite = result.question.isFavorite,
                    showFavoriteIcon = result.questionType == QuestionType.TRUTH
                )
                Log.i(TAG, "[G10] generateTurn: SETTING gameState — isLoading=${newState.isLoading} isEmpty=${newState.isEmpty} question='${newState.currentQuestion?.text}' type=${newState.questionType}")
                _gameState.value = newState
            } else {
                Log.w(TAG, "[G9] generateTurn: RESULT IS NULL — no questions available for requested type")
                _gameState.value = _gameState.value.copy(
                    isLoading = false,
                    isChoosing = true,
                    message = "No hay preguntas de ${if (requestedType == QuestionType.TRUTH) "verdad" else "reto"} disponibles"
                )
            }
        }
    }

    companion object {
        fun factory(
            categoryRepository: CategoryRepository,
            questionRepository: QuestionRepository,
            playerRepository: PlayerRepository,
            historyManager: HistoryManager? = null
        ): ViewModelProvider.Factory {
            return object : ViewModelProvider.Factory {
                @Suppress("UNCHECKED_CAST")
                override fun <T : ViewModel> create(modelClass: Class<T>): T {
                    Log.i(TAG, "Factory.create: creating GameViewModel instance")
                    return GameViewModel(categoryRepository, questionRepository, playerRepository, historyManager) as T
                }
            }
        }
    }
}
