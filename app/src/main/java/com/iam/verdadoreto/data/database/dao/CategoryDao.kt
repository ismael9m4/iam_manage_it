package com.iam.verdadoreto.data.database.dao

import androidx.room.Dao
import androidx.room.Delete
import androidx.room.Insert
import androidx.room.OnConflictStrategy
import androidx.room.Query
import androidx.room.Update
import com.iam.verdadoreto.data.database.entity.CategoryEntity
import kotlinx.coroutines.flow.Flow

@Dao
interface CategoryDao {

    @Query("SELECT * FROM categories WHERE is_deleted = 0 ORDER BY order_index ASC")
    fun getAllCategories(): Flow<List<CategoryEntity>>

    @Query("SELECT * FROM categories WHERE is_active = 1 AND is_deleted = 0 ORDER BY order_index ASC")
    fun getActiveCategories(): Flow<List<CategoryEntity>>

    @Query("SELECT * FROM categories WHERE is_deleted = 1 ORDER BY deleted_at DESC")
    fun getTrashedCategories(): Flow<List<CategoryEntity>>

    @Query("SELECT COUNT(*) FROM categories WHERE is_deleted = 1")
    fun getTrashCount(): Flow<Int>

    @Query("SELECT * FROM categories WHERE category_id = :id")
    suspend fun getCategoryById(id: Long): CategoryEntity?

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertCategory(category: CategoryEntity): Long

    @Update
    suspend fun updateCategory(category: CategoryEntity)

    @Delete
    suspend fun deleteCategory(category: CategoryEntity)

    @Query("UPDATE categories SET is_deleted = 1, deleted_at = :deletedAt WHERE category_id = :id")
    suspend fun trashCategory(id: Long, deletedAt: Long)

    @Query("UPDATE categories SET is_deleted = 0, deleted_at = 0 WHERE category_id = :id")
    suspend fun restoreCategory(id: Long)

    @Query("DELETE FROM categories WHERE is_deleted = 1")
    suspend fun purgeDeletedCategories()

    @Query("UPDATE categories SET is_active = :isActive WHERE category_id = :categoryId")
    suspend fun updateIsActive(categoryId: Long, isActive: Boolean)

    @Query("SELECT * FROM categories ORDER BY order_index ASC")
    fun getAllCategoriesRaw(): Flow<List<CategoryEntity>>
}
