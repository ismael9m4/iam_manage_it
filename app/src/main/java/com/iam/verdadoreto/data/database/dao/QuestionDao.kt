package com.iam.verdadoreto.data.database.dao

import androidx.room.Dao
import androidx.room.Delete
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.Query
import androidx.room.Update
import com.iam.verdadoreto.data.database.entity.QuestionEntity
import kotlinx.coroutines.flow.Flow

@Dao
interface QuestionDao {

    @Query("SELECT * FROM questions WHERE category_id = :categoryId AND is_deleted = 0")
    fun getQuestionsByCategory(categoryId: Long): Flow<List<QuestionEntity>>

    @Query("SELECT * FROM questions WHERE category_id = :categoryId AND type = :type AND is_deleted = 0")
    fun getQuestionsByCategoryAndType(categoryId: Long, type: String): Flow<List<QuestionEntity>>

    @Query("SELECT * FROM questions WHERE is_favorite = 1 AND enabled = 1 AND is_deleted = 0")
    fun getFavorites(): Flow<List<QuestionEntity>>

    @Query("SELECT * FROM questions WHERE is_deleted = 1 ORDER BY deleted_at DESC")
    fun getTrashed(): Flow<List<QuestionEntity>>

    @Query("SELECT * FROM questions WHERE is_deleted = 0 AND (LOWER(text) LIKE '%' || LOWER(:query) || '%' OR LOWER(type) LIKE '%' || LOWER(:query) || '%') AND (:categoryId IS NULL OR category_id = :categoryId)")
    fun searchQuestions(query: String, categoryId: Long? = null): Flow<List<QuestionEntity>>

    @Query("SELECT * FROM questions WHERE question_id = :id")
    suspend fun getQuestionById(id: Long): QuestionEntity?

    @Query("SELECT COUNT(*) FROM questions WHERE is_deleted = 1")
    fun getTrashCount(): Flow<Int>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertQuestion(question: QuestionEntity): Long

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertQuestions(questions: List<QuestionEntity>): List<Long>

    @Update
    suspend fun updateQuestion(question: QuestionEntity)

    @Delete
    suspend fun deleteQuestion(question: QuestionEntity)

    @Query("UPDATE questions SET is_deleted = 1, deleted_at = :deletedAt, enabled = 0 WHERE question_id = :id")
    suspend fun trashQuestion(id: Long, deletedAt: Long = System.currentTimeMillis())

    @Query("UPDATE questions SET is_deleted = 0, deleted_at = 0, enabled = 1 WHERE question_id = :id")
    suspend fun restoreQuestion(id: Long)

    @Query("DELETE FROM questions WHERE is_deleted = 1")
    suspend fun purgeDeletedQuestions()

    @Query("SELECT * FROM questions ORDER BY question_id ASC")
    fun getAllQuestionsRaw(): Flow<List<QuestionEntity>>
}
