package com.iam.verdadoreto.data.repository

import com.iam.verdadoreto.data.database.dao.CategoryDao
import com.iam.verdadoreto.data.database.entity.CategoryEntity
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.withContext

class CategoryRepository(private val dao: CategoryDao) {

    val categories: Flow<List<CategoryEntity>> = dao.getAllCategories()

    val activeCategories: Flow<List<CategoryEntity>> = dao.getActiveCategories()

    fun getTrashedCategories(): Flow<List<CategoryEntity>> = dao.getTrashedCategories()

    fun getTrashCount(): Flow<Int> = dao.getTrashCount()

    suspend fun addCategory(name: String, icon: String, color: Long, isPreset: Boolean): Long {
        return withContext(Dispatchers.IO) {
            dao.insertCategory(
                CategoryEntity(name = name, icon = icon, color = color, isPreset = isPreset)
            )
        }
    }

    suspend fun updateCategory(category: CategoryEntity) = withContext(Dispatchers.IO) {
        dao.updateCategory(category)
    }

    suspend fun deleteCategory(category: CategoryEntity) = withContext(Dispatchers.IO) {
        dao.deleteCategory(category)
    }

    suspend fun trashCategory(category: CategoryEntity) = withContext(Dispatchers.IO) {
        dao.trashCategory(category.categoryId, System.currentTimeMillis())
    }

    suspend fun restoreCategory(id: Long) = withContext(Dispatchers.IO) {
        dao.restoreCategory(id)
    }

    suspend fun purgeDeletedCategories() = withContext(Dispatchers.IO) {
        dao.purgeDeletedCategories()
    }

    suspend fun toggleActive(categoryId: Long, isActive: Boolean) = withContext(Dispatchers.IO) {
        dao.updateIsActive(categoryId, isActive)
    }

    suspend fun getCategoryById(id: Long): CategoryEntity? = withContext(Dispatchers.IO) {
        dao.getCategoryById(id)
    }
}
