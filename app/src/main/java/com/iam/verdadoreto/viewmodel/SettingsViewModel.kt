package com.iam.verdadoreto.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.iam.verdadoreto.data.importexport.ImportCategory
import com.iam.verdadoreto.data.importexport.ImportQuestion
import com.iam.verdadoreto.data.importexport.JsonParser
import com.iam.verdadoreto.data.importexport.JsonValidator
import com.iam.verdadoreto.data.preferences.PreferencesManager
import com.iam.verdadoreto.data.repository.CategoryRepository
import com.iam.verdadoreto.data.repository.QuestionRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.launch

data class SettingsUiState(
    val isSoundEnabled: Boolean = false,
    val isVibrationEnabled: Boolean = false,
    val importExportMessage: String? = null,
    val importExportError: String? = null
)

class SettingsViewModel(
    private val preferencesManager: PreferencesManager,
    private val categoryRepository: CategoryRepository? = null,
    private val questionRepository: QuestionRepository? = null
) : ViewModel() {

    private val _uiState = MutableStateFlow(SettingsUiState())
    val uiState: StateFlow<SettingsUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            preferencesManager.isSoundEnabled.collect { enabled ->
                _uiState.value = _uiState.value.copy(isSoundEnabled = enabled)
            }
        }
        viewModelScope.launch {
            preferencesManager.isVibrationEnabled.collect { enabled ->
                _uiState.value = _uiState.value.copy(isVibrationEnabled = enabled)
            }
        }
    }

    fun onToggleSound() {
        viewModelScope.launch {
            preferencesManager.setSoundEnabled(!_uiState.value.isSoundEnabled)
        }
    }

    fun onToggleVibration() {
        viewModelScope.launch {
            preferencesManager.setVibrationEnabled(!_uiState.value.isVibrationEnabled)
        }
    }

    fun onResetSettings() {
        viewModelScope.launch {
            preferencesManager.resetAll()
        }
    }

    fun getExportJson(onReady: (String) -> Unit) {
        viewModelScope.launch {
            try {
                val catRepo = categoryRepository ?: return@launch
                val qRepo = questionRepository ?: return@launch
                val categories = catRepo.categories.first()
                val importCategories = categories.map { cat ->
                    val questions = qRepo.getQuestionsByCategory(cat.categoryId).first()
                    ImportCategory(
                        name = cat.name,
                        icon = cat.icon,
                        color = "#${cat.color.toString(16).padStart(8, '0').drop(2)}",
                        questions = questions.map { q ->
                            ImportQuestion(
                                type = q.type,
                                text = q.text
                            )
                        }
                    )
                }
                val json = JsonParser.serializeExportJson(importCategories)
                onReady(json)
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(importExportError = "Error al exportar: ${e.message}")
            }
        }
    }

    fun importFromJson(jsonString: String) {
        viewModelScope.launch {
            try {
                val data = JsonParser.parseImportJson(jsonString)
                if (data == null) {
                    _uiState.value = _uiState.value.copy(importExportError = "JSON inválido")
                    return@launch
                }
                val validation = JsonValidator.validate(data)
                if (validation is JsonValidator.ValidationResult.Invalid) {
                    _uiState.value = _uiState.value.copy(
                        importExportError = validation.errors.joinToString("\n")
                    )
                    return@launch
                }
                val catRepo = categoryRepository ?: return@launch
                val qRepo = questionRepository ?: return@launch
                var imported = 0
                for (ic in data.categories) {
                    val colorStr = if (ic.color.startsWith("#")) ic.color.substring(1) else ic.color
                    val colorLong = colorStr.toLongOrNull(16) ?: 0xFFF6B93B
                    val catId = catRepo.addCategory(ic.name, ic.icon, colorLong, false)
                    for (iq in ic.questions) {
                        qRepo.addQuestion(catId, iq.text, iq.type)
                    }
                    imported++
                }
                _uiState.value = _uiState.value.copy(
                    importExportMessage = "Importadas $imported categorías correctamente"
                )
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(importExportError = "Error al importar: ${e.message}")
            }
        }
    }

    fun clearMessages() {
        _uiState.value = _uiState.value.copy(importExportMessage = null, importExportError = null)
    }

    companion object {
        fun factory(
            preferencesManager: PreferencesManager,
            categoryRepository: CategoryRepository? = null,
            questionRepository: QuestionRepository? = null
        ): ViewModelProvider.Factory {
            return object : ViewModelProvider.Factory {
                @Suppress("UNCHECKED_CAST")
                override fun <T : ViewModel> create(modelClass: Class<T>): T {
                    return SettingsViewModel(preferencesManager, categoryRepository, questionRepository) as T
                }
            }
        }
    }
}
