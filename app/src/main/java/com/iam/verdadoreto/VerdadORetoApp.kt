package com.iam.verdadoreto

import androidx.appcompat.app.AppCompatDelegate
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.platform.LocalContext
import androidx.navigation.compose.rememberNavController
import com.iam.verdadoreto.core.designsystem.VerdadORetoTheme
import com.iam.verdadoreto.data.backup.AutoBackupManager
import com.iam.verdadoreto.data.database.AppDatabase
import com.iam.verdadoreto.data.preferences.HistoryManager
import com.iam.verdadoreto.data.preferences.PreferencesManager
import com.iam.verdadoreto.data.repository.CategoryRepository
import com.iam.verdadoreto.data.repository.PlayerRepository
import com.iam.verdadoreto.data.repository.QuestionRepository
import com.iam.verdadoreto.navigation.NavGraph
import kotlinx.coroutines.flow.distinctUntilChanged

@Composable
fun VerdadORetoApp() {
    val context = LocalContext.current
    val database = remember { AppDatabase.getInstance(context) }
    val preferencesManager = remember { PreferencesManager(context) }
    val historyManager = remember { HistoryManager(context) }
    val playerRepository = remember { PlayerRepository(database.playerDao()) }
    val categoryRepository = remember { CategoryRepository(database.categoryDao()) }
    val questionRepository = remember { QuestionRepository(database.questionDao()) }

    val autoBackupManager = remember {
        AutoBackupManager(context, database.categoryDao(), database.questionDao(), database.playerDao())
    }

    LaunchedEffect(Unit) {
        preferencesManager.isDarkMode
            .distinctUntilChanged()
            .collect { isDark ->
                AppCompatDelegate.setDefaultNightMode(
                    if (isDark) AppCompatDelegate.MODE_NIGHT_YES else AppCompatDelegate.MODE_NIGHT_NO
                )
            }
    }

    LaunchedEffect(Unit) {
        autoBackupManager.performBackupIfNeeded()
    }

    VerdadORetoTheme {
        val navController = rememberNavController()
        NavGraph(
            navController = navController,
            preferencesManager = preferencesManager,
            historyManager = historyManager,
            playerRepository = playerRepository,
            categoryRepository = categoryRepository,
            questionRepository = questionRepository,
            context = context
        )
    }
}
