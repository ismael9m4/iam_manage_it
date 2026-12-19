package com.iam.verdadoreto.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.repository.CategoryRepository
import com.iam.verdadoreto.data.repository.QuestionRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.combine
import kotlinx.coroutines.launch

data class TrashItem(
    val id: Long,
    val type: TrashType,
    val name: String,
    val deletedAt: Long,
    val categoryName: String? = null
)

enum class TrashType { CATEGORY, QUESTION }

data class TrashUiState(
    val items: List<TrashItem> = emptyList(),
    val isEmpty: Boolean = true
)

class TrashViewModel(
    private val categoryRepository: CategoryRepository,
    private val questionRepository: QuestionRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(TrashUiState())
    val uiState: StateFlow<TrashUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            combine(
                categoryRepository.getTrashedCategories(),
                questionRepository.getTrashedQuestions()
            ) { cats, questions ->
                val items = mutableListOf<TrashItem>()
                cats.forEach { cat ->
                    items.add(
                        TrashItem(
                            id = cat.categoryId,
                            type = TrashType.CATEGORY,
                            name = cat.name,
                            deletedAt = cat.deletedAt
                        )
                    )
                }
                questions.forEach { q ->
                    items.add(
                        TrashItem(
                            id = q.questionId,
                            type = TrashType.QUESTION,
                            name = q.text,
                            deletedAt = q.deletedAt
                        )
                    )
                }
                items.sortByDescending { it.deletedAt }
                TrashUiState(items = items, isEmpty = items.isEmpty())
            }.collect { _uiState.value = it }
        }
    }

    fun restoreItem(item: TrashItem) {
        viewModelScope.launch {
            when (item.type) {
                TrashType.CATEGORY -> categoryRepository.restoreCategory(item.id)
                TrashType.QUESTION -> questionRepository.restoreQuestion(item.id)
            }
        }
    }

    fun permanentlyDeleteItem(item: TrashItem) {
        viewModelScope.launch {
            when (item.type) {
                TrashType.CATEGORY -> {
                    categoryRepository.getCategoryById(item.id)?.let {
                        categoryRepository.deleteCategory(it)
                    }
                }
                TrashType.QUESTION -> {
                    questionRepository.getQuestionById(item.id)?.let {
                        questionRepository.deleteQuestion(it)
                    }
                }
            }
        }
    }

    fun emptyTrash() {
        viewModelScope.launch {
            categoryRepository.purgeDeletedCategories()
            questionRepository.purgeDeletedQuestions()
        }
    }

    companion object {
        fun factory(
            categoryRepository: CategoryRepository,
            questionRepository: QuestionRepository
        ): ViewModelProvider.Factory = object : ViewModelProvider.Factory {
            @Suppress("UNCHECKED_CAST")
            override fun <T : ViewModel> create(modelClass: Class<T>): T {
                return TrashViewModel(categoryRepository, questionRepository) as T
            }
        }
    }
}
