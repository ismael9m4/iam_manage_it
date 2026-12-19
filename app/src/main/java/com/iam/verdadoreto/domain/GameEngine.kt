package com.iam.verdadoreto.domain

import android.util.Log
import com.iam.verdadoreto.domain.model.GameSession
import com.iam.verdadoreto.domain.model.Question
import com.iam.verdadoreto.domain.model.QuestionType
import com.iam.verdadoreto.domain.model.TurnResult
import kotlin.random.Random

private const val TAG = "GameEngine"

class GameEngine {

    private var session = GameSession()

    fun resetSession() {
        Log.i(TAG, "resetSession: clearing shownQuestionIds=${session.shownQuestionIds.size}, cycle=${session.currentCycle}")
        session = GameSession()
    }

    fun generateTurn(
        questions: Map<Long, List<Question>>,
        categoryNames: Map<Long, String>,
        categoryColors: Map<Long, Long>,
        activeCategoryIds: List<Long>,
        playerNames: List<String>,
        currentPlayerIndex: Int,
        requestedType: QuestionType? = null
    ): TurnResult? {
        Log.i(TAG, "=== generateTurn START ===")
        Log.i(TAG, "  activeCategoryIds=$activeCategoryIds")
        Log.i(TAG, "  playerNames=$playerNames")
        Log.i(TAG, "  currentPlayerIndex=$currentPlayerIndex")
        Log.i(TAG, "  requestedType=$requestedType")
        Log.i(TAG, "  questions map keys=${questions.keys}")
        for ((catId, qs) in questions) {
            Log.i(TAG, "  category $catId: ${qs.size} questions (${qs.count { it.type == QuestionType.TRUTH }} truths, ${qs.count { it.type == QuestionType.DARE }} dares)")
        }
        Log.i(TAG, "  session: shownIds=${session.shownQuestionIds.size}, cycle=${session.currentCycle}")

        if (activeCategoryIds.isEmpty()) {
            Log.w(TAG, "  RETURN NULL: activeCategoryIds is empty")
            return null
        }

        val type = requestedType ?: if (Random.nextBoolean()) QuestionType.TRUTH else QuestionType.DARE
        Log.i(TAG, "  selected type=$type")

        val shuffledCategories = activeCategoryIds.shuffled()
        Log.i(TAG, "  shuffledCategories=$shuffledCategories")

        // Pass 1: try to find unseen questions
        for (categoryId in shuffledCategories) {
            val categoryQuestions = questions[categoryId]
                ?.filter { it.id !in session.shownQuestionIds && it.type == type }
                ?: emptyList()
            Log.i(TAG, "  [pass1] category $categoryId '${categoryNames[categoryId]}': ${categoryQuestions.size} unseen ${type}s")

            if (categoryQuestions.isNotEmpty()) {
                val selected = categoryQuestions.random()
                session.shownQuestionIds.add(selected.id)

                val playerName = if (playerNames.isNotEmpty()) {
                    playerNames[currentPlayerIndex % playerNames.size]
                } else null

                session.currentPlayerIndex = if (playerNames.isNotEmpty()) {
                    (currentPlayerIndex + 1) % playerNames.size
                } else 0

                Log.i(TAG, "  PASS1 RESULT: question='${selected.text}' type=$type player='$playerName'")
                return TurnResult(
                    question = selected,
                    questionType = type,
                    categoryName = categoryNames[categoryId] ?: "",
                    categoryColor = categoryColors[categoryId] ?: 0xFFF6B93B,
                    playerName = playerName
                )
            }
        }

        // Pass 2: reset shownIds and try again (all questions of this type)
        Log.i(TAG, "  [pass2] resetting shownQuestionIds (all ${type}s already shown)")
        session.shownQuestionIds.clear()
        session.currentCycle++

        for (categoryId in shuffledCategories) {
            val categoryQuestions = questions[categoryId]
                ?.filter { it.type == type }
                ?: emptyList()
            Log.i(TAG, "  [pass2] category $categoryId '${categoryNames[categoryId]}': ${categoryQuestions.size} total ${type}s")

            if (categoryQuestions.isNotEmpty()) {
                val selected = categoryQuestions.random()
                val playerName = if (playerNames.isNotEmpty()) {
                    playerNames[currentPlayerIndex % playerNames.size]
                } else null

                session.currentPlayerIndex = if (playerNames.isNotEmpty()) {
                    (currentPlayerIndex + 1) % playerNames.size
                } else 0

                Log.i(TAG, "  PASS2 RESULT: question='${selected.text}' type=$type player='$playerName'")
                return TurnResult(
                    question = selected,
                    questionType = type,
                    categoryName = categoryNames[categoryId] ?: "",
                    categoryColor = categoryColors[categoryId] ?: 0xFFF6B93B,
                    playerName = playerName
                )
            }
        }

        Log.w(TAG, "  RETURN NULL: no questions found for type=$type in any category")
        return null
    }
}
