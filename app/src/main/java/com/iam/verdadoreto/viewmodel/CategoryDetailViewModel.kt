package com.iam.verdadoreto.viewmodel

import android.util.Log
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.database.entity.CategoryEntity
import com.iam.verdadoreto.data.database.entity.QuestionEntity
import com.iam.verdadoreto.data.repository.CategoryRepository
import com.iam.verdadoreto.data.repository.QuestionRepository
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class CategoryDetailUiState(
    val category: CategoryEntity? = null,
    val questions: List<QuestionEntity> = emptyList(),
    val isLoading: Boolean = true,
    val searchQuery: String = "",
    val isSearchActive: Boolean = false,
    val editingDuplicated: QuestionEntity? = null
)

class CategoryDetailViewModel(
    private val categoryId: Long,
    private val categoryRepository: CategoryRepository,
    private val questionRepository: QuestionRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(CategoryDetailUiState())
    val uiState: StateFlow<CategoryDetailUiState> = _uiState.asStateFlow()

    private var questionsJob: Job? = null
    private var searchJob: Job? = null

    init {
        loadCategory()
        collectQuestions()
    }

    private fun loadCategory() {
        viewModelScope.launch {
            val category = categoryRepository.getCategoryById(categoryId)
            Log.i("CategoryDetailVM", "loadCategory: id=$categoryId found=${category != null} name=${category?.name}")
            _uiState.value = _uiState.value.copy(category = category)
        }
    }

    private fun collectQuestions() {
        questionsJob?.cancel()
        questionsJob = viewModelScope.launch {
            questionRepository.getQuestionsByCategory(categoryId).collect { questions ->
                Log.i("CategoryDetailVM", "loadQuestions: categoryId=$categoryId count=${questions.size}")
                _uiState.value = _uiState.value.copy(
                    questions = questions,
                    isLoading = false
                )
            }
        }
    }

    fun onSearchQueryChanged(query: String) {
        _uiState.value = _uiState.value.copy(searchQuery = query, isSearchActive = query.isNotBlank())
        searchJob?.cancel()
        if (query.isBlank()) {
            collectQuestions()
            return
        }
        questionsJob?.cancel()
        searchJob = viewModelScope.launch {
            delay(300)
            questionRepository.searchQuestions(query, categoryId).collect { results ->
                _uiState.value = _uiState.value.copy(questions = results)
            }
        }
    }

    fun clearSearch() {
        _uiState.value = _uiState.value.copy(searchQuery = "", isSearchActive = false)
        searchJob?.cancel()
        collectQuestions()
    }

    fun addQuestion(text: String, type: String) {
        viewModelScope.launch {
            questionRepository.addQuestion(categoryId, text, type)
        }
    }

    fun updateQuestion(question: QuestionEntity) {
        viewModelScope.launch {
            questionRepository.updateQuestion(question)
        }
    }

    fun duplicateQuestion(question: QuestionEntity) {
        viewModelScope.launch {
            val newId = questionRepository.addQuestion(categoryId, question.text, question.type)
            val duplicated = questionRepository.getQuestionById(newId)
            _uiState.value = _uiState.value.copy(editingDuplicated = duplicated)
        }
    }

    fun clearEditingDuplicated() {
        _uiState.value = _uiState.value.copy(editingDuplicated = null)
    }

    fun trashQuestion(question: QuestionEntity) {
        viewModelScope.launch {
            questionRepository.trashQuestion(question)
        }
    }

    fun toggleFavorite(question: QuestionEntity) {
        viewModelScope.launch {
            questionRepository.updateQuestion(
                question.copy(isFavorite = !question.isFavorite)
            )
        }
    }

    companion object {
        fun factory(
            categoryId: Long,
            categoryRepository: CategoryRepository,
            questionRepository: QuestionRepository
        ): ViewModelProvider.Factory {
            return object : ViewModelProvider.Factory {
                @Suppress("UNCHECKED_CAST")
                override fun <T : ViewModel> create(modelClass: Class<T>): T {
                    return CategoryDetailViewModel(categoryId, categoryRepository, questionRepository) as T
                }
            }
        }
    }
}
