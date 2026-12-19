package com.iam.verdadoreto.data.importexport

import com.iam.verdadoreto.core.constants.AppConstants

data class ImportCategory(
    val name: String,
    val icon: String,
    val color: String,
    val questions: List<ImportQuestion>
)

data class ImportQuestion(
    val type: String,
    val text: String
)

data class ImportData(
    val version: Int = AppConstants.JSON_FORMAT_VERSION,
    val categories: List<ImportCategory>
)

object JsonParser {

    fun parseImportJson(jsonString: String): ImportData? {
        return try {
            val trimmed = jsonString.trim()
            if (!trimmed.startsWith("{") || !trimmed.endsWith("}")) return null
            parseJsonObject(trimmed)
        } catch (_: Exception) {
            null
        }
    }

    fun serializeExportJson(categories: List<ImportCategory>): String {
        val cats = categories.joinToString(",\n") { cat ->
            val questions = cat.questions.joinToString(",\n") { q ->
                """      { "type": "${q.type}", "text": "${q.text}" }"""
            }
            """    {
      |      "name": "${cat.name}",
      |      "icon": "${cat.icon}",
      |      "color": "${cat.color}",
      |      "questions": [
      |$questions
      |      ]
      |    }""".trimMargin()
        }
        return """{
  |  "version": ${AppConstants.JSON_FORMAT_VERSION},
  |  "categories": [
  |$cats
  |  ]
  |}""".trimMargin()
    }

    private fun parseJsonObject(json: String): ImportData? {
        if (!json.contains("\"version\"") || !json.contains("\"categories\"")) return null
        val version = extractInt(json, "version") ?: AppConstants.JSON_FORMAT_VERSION
        val categoriesJson = extractArray(json, "categories") ?: return null
        val categories = parseCategoriesArray(categoriesJson)
        return ImportData(version = version, categories = categories)
    }

    private fun parseCategoriesArray(arrayJson: String): List<ImportCategory> {
        val result = mutableListOf<ImportCategory>()
        var depth = 0
        var start = -1
        for (i in arrayJson.indices) {
            when (arrayJson[i]) {
                '{' -> { if (depth++ == 0) start = i }
                '}' -> { if (--depth == 0 && start >= 0) {
                    val obj = arrayJson.substring(start, i + 1)
                    parseCategoryObject(obj)?.let { result.add(it) }
                    start = -1
                }}
            }
        }
        return result
    }

    private fun parseCategoryObject(json: String): ImportCategory? {
        val name = extractString(json, "name") ?: return null
        val icon = extractString(json, "icon") ?: "category"
        val color = extractString(json, "color") ?: "#6750A4"
        val questionsJson = extractArray(json, "questions") ?: return null
        val questions = parseQuestionsArray(questionsJson)
        return ImportCategory(name = name, icon = icon, color = color, questions = questions)
    }

    private fun parseQuestionsArray(arrayJson: String): List<ImportQuestion> {
        val result = mutableListOf<ImportQuestion>()
        var depth = 0
        var start = -1
        for (i in arrayJson.indices) {
            when (arrayJson[i]) {
                '{' -> { if (depth++ == 0) start = i }
                '}' -> { if (--depth == 0 && start >= 0) {
                    val obj = arrayJson.substring(start, i + 1)
                    parseQuestionObject(obj)?.let { result.add(it) }
                    start = -1
                }}
            }
        }
        return result
    }

    private fun parseQuestionObject(json: String): ImportQuestion? {
        val type = extractString(json, "type") ?: return null
        val text = extractString(json, "text") ?: return null
        return ImportQuestion(type = type, text = text)
    }

    private fun extractString(json: String, key: String): String? {
        val pattern = "\"$key\"\\s*:\\s*\""
        val match = Regex(pattern).find(json) ?: return null
        val start = match.range.last + 1
        val sb = StringBuilder()
        var i = start
        while (i < json.length) {
            when (json[i]) {
                '\\' -> { i++; if (i < json.length) sb.append(json[i]) }
                '"' -> return sb.toString()
                else -> sb.append(json[i])
            }
            i++
        }
        return null
    }

    private fun extractInt(json: String, key: String): Int? {
        val pattern = "\"$key\"\\s*:\\s*(\\d+)"
        return Regex(pattern).find(json)?.groupValues?.get(1)?.toIntOrNull()
    }

    private fun extractArray(json: String, key: String): String? {
        val pattern = "\"$key\"\\s*:\\s*\\["
        val match = Regex(pattern).find(json) ?: return null
        val start = match.range.last + 1
        var depth = 1
        for (i in start until json.length) {
            when (json[i]) {
                '[' -> depth++
                ']' -> { depth--; if (depth == 0) return json.substring(start, i) }
            }
        }
        return null
    }
}
