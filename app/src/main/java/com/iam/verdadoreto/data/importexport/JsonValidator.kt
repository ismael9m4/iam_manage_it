package com.iam.verdadoreto.data.importexport

import com.iam.verdadoreto.core.constants.AppConstants

object JsonValidator {

    sealed interface ValidationResult {
        data object Valid : ValidationResult
        data class Invalid(val errors: List<String>) : ValidationResult
    }

    fun validate(importData: ImportData): ValidationResult {
        val errors = mutableListOf<String>()

        if (importData.version <= 0 || importData.version > AppConstants.JSON_FORMAT_VERSION) {
            errors.add("Versión de formato no soportada: ${importData.version}")
        }

        if (importData.categories.isEmpty()) {
            errors.add("El archivo debe contener al menos una categoría")
        }

        importData.categories.forEachIndexed { index, category ->
            if (category.name.isBlank()) {
                errors.add("Categoría #${index + 1}: el nombre no puede estar vacío")
            }
            if (category.questions.isEmpty()) {
                errors.add("Categoría '${category.name}': debe contener al menos una pregunta")
            }
            category.questions.forEachIndexed { qIndex, question ->
                if (question.type != "truth" && question.type != "dare") {
                    errors.add("Categoría '${category.name}', pregunta #${qIndex + 1}: type debe ser 'truth' o 'dare'")
                }
                if (question.text.isBlank()) {
                    errors.add("Categoría '${category.name}', pregunta #${qIndex + 1}: el texto no puede estar vacío")
                }
            }
        }

        return if (errors.isEmpty()) ValidationResult.Valid
        else ValidationResult.Invalid(errors)
    }
}
