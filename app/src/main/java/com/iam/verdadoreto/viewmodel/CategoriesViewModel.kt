package com.iam.verdadoreto.viewmodel

import android.util.Log
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.database.entity.CategoryEntity
import com.iam.verdadoreto.data.repository.CategoryRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class CategoriesUiState(
    val categories: List<CategoryEntity> = emptyList()
)

class CategoriesViewModel(
    private val categoryRepository: CategoryRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(CategoriesUiState())
    val uiState: StateFlow<CategoriesUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            Log.i("CategoriesViewModel", "init: collecting categories flow")
            categoryRepository.categories.collect { categories ->
                Log.i("CategoriesViewModel", "categories updated: count=${categories.size}")
                _uiState.value = _uiState.value.copy(categories = categories)
            }
        }
    }

    fun toggleCategoryActive(categoryId: Long, isActive: Boolean) {
        viewModelScope.launch {
            categoryRepository.toggleActive(categoryId, isActive)
        }
    }

    fun addCustomCategory(name: String) {
        viewModelScope.launch {
            categoryRepository.addCategory(
                name = name,
                icon = "category",
                color = 0xFFF6B93B,
                isPreset = false
            )
        }
    }

    fun updateCategory(category: CategoryEntity) {
        viewModelScope.launch {
            categoryRepository.updateCategory(category)
        }
    }

    fun trashCategory(category: CategoryEntity) {
        viewModelScope.launch {
            categoryRepository.trashCategory(category)
        }
    }

    companion object {
        fun factory(categoryRepository: CategoryRepository): ViewModelProvider.Factory {
            return object : ViewModelProvider.Factory {
                @Suppress("UNCHECKED_CAST")
                override fun <T : ViewModel> create(modelClass: Class<T>): T {
                    return CategoriesViewModel(categoryRepository) as T
                }
            }
        }
    }
}
