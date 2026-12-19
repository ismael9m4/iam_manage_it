package com.iam.verdadoreto.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.database.entity.QuestionEntity
import com.iam.verdadoreto.data.repository.CategoryRepository
import com.iam.verdadoreto.data.repository.QuestionRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class FavoriteItem(
    val question: QuestionEntity,
    val categoryName: String,
    val categoryColor: Long
)

data class FavoritesUiState(
    val favorites: List<FavoriteItem> = emptyList(),
    val isEmpty: Boolean = true
)

class FavoritesViewModel(
    private val questionRepository: QuestionRepository,
    private val categoryRepository: CategoryRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(FavoritesUiState())
    val uiState: StateFlow<FavoritesUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            questionRepository.getFavorites().collect { questions ->
                val items = questions.map { q ->
                    val category = categoryRepository.getCategoryById(q.categoryId)
                    FavoriteItem(
                        question = q,
                        categoryName = category?.name ?: "Desconocida",
                        categoryColor = category?.color ?: 0xFFF6B93B
                    )
                }
                _uiState.value = FavoritesUiState(
                    favorites = items,
                    isEmpty = items.isEmpty()
                )
            }
        }
    }

    fun removeFavorite(question: QuestionEntity) {
        viewModelScope.launch {
            questionRepository.updateQuestion(question.copy(isFavorite = false))
        }
    }

    companion object {
        fun factory(
            questionRepository: QuestionRepository,
            categoryRepository: CategoryRepository
        ): ViewModelProvider.Factory = object : ViewModelProvider.Factory {
            @Suppress("UNCHECKED_CAST")
            override fun <T : ViewModel> create(modelClass: Class<T>): T {
                return FavoritesViewModel(questionRepository, categoryRepository) as T
            }
        }
    }
}
