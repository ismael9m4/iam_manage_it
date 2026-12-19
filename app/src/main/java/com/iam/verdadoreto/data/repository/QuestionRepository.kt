package com.iam.verdadoreto.data.repository

import com.iam.verdadoreto.data.database.dao.QuestionDao
import com.iam.verdadoreto.data.database.entity.QuestionEntity
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.withContext

class QuestionRepository(private val dao: QuestionDao) {

    fun getQuestionsByCategory(categoryId: Long): Flow<List<QuestionEntity>> {
        return dao.getQuestionsByCategory(categoryId)
    }

    fun getQuestionsByCategoryAndType(categoryId: Long, type: String): Flow<List<QuestionEntity>> {
        return dao.getQuestionsByCategoryAndType(categoryId, type)
    }

    fun getFavorites(): Flow<List<QuestionEntity>> = dao.getFavorites()

    fun getTrashedQuestions(): Flow<List<QuestionEntity>> = dao.getTrashed()

    fun getTrashCount(): Flow<Int> = dao.getTrashCount()

    fun searchQuestions(query: String, categoryId: Long? = null): Flow<List<QuestionEntity>> {
        return dao.searchQuestions(query, categoryId)
    }

    suspend fun addQuestion(categoryId: Long, text: String, type: String): Long {
        return withContext(Dispatchers.IO) {
            dao.insertQuestion(
                QuestionEntity(categoryId = categoryId, text = text, type = type, isCustom = true)
            )
        }
    }

    suspend fun addQuestions(questions: List<QuestionEntity>): List<Long> {
        return withContext(Dispatchers.IO) {
            dao.insertQuestions(questions)
        }
    }

    suspend fun updateQuestion(question: QuestionEntity) = withContext(Dispatchers.IO) {
        dao.updateQuestion(question.copy(updatedAt = System.currentTimeMillis()))
    }

    suspend fun deleteQuestion(question: QuestionEntity) = withContext(Dispatchers.IO) {
        dao.deleteQuestion(question)
    }

    suspend fun trashQuestion(question: QuestionEntity) = withContext(Dispatchers.IO) {
        dao.trashQuestion(question.questionId, System.currentTimeMillis())
    }

    suspend fun restoreQuestion(id: Long) = withContext(Dispatchers.IO) {
        dao.restoreQuestion(id)
    }

    suspend fun purgeDeletedQuestions() = withContext(Dispatchers.IO) {
        dao.purgeDeletedQuestions()
    }

    suspend fun getQuestionById(id: Long): QuestionEntity? {
        return withContext(Dispatchers.IO) { dao.getQuestionById(id) }
    }
}
