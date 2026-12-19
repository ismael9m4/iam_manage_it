package com.iam.verdadoreto.navigation

import androidx.compose.animation.core.tween
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.animation.scaleIn
import androidx.compose.animation.scaleOut
import androidx.compose.runtime.Composable
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewmodel.compose.LocalViewModelStoreOwner
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.navArgument
import com.iam.verdadoreto.data.preferences.HistoryManager
import com.iam.verdadoreto.data.preferences.PreferencesManager
import com.iam.verdadoreto.data.repository.CategoryRepository
import com.iam.verdadoreto.data.repository.PlayerRepository
import com.iam.verdadoreto.data.repository.QuestionRepository
import com.iam.verdadoreto.ui.screens.AboutScreen
import com.iam.verdadoreto.ui.screens.CategoriesScreen
import com.iam.verdadoreto.ui.screens.CategoryDetailScreen
import com.iam.verdadoreto.ui.screens.FavoritesScreen
import com.iam.verdadoreto.ui.screens.GameScreen
import com.iam.verdadoreto.ui.screens.HistoryScreen
import com.iam.verdadoreto.ui.screens.HomeScreen
import com.iam.verdadoreto.ui.screens.SplashScreen
import com.iam.verdadoreto.ui.screens.StatsScreen
import com.iam.verdadoreto.ui.screens.PlayersScreen
import com.iam.verdadoreto.ui.screens.PrivacyPolicyScreen
import com.iam.verdadoreto.ui.screens.SettingsScreen
import com.iam.verdadoreto.ui.screens.TrashScreen
import com.iam.verdadoreto.viewmodel.AboutViewModel
import com.iam.verdadoreto.viewmodel.CategoriesViewModel
import com.iam.verdadoreto.viewmodel.CategoryDetailViewModel
import com.iam.verdadoreto.viewmodel.FavoritesViewModel
import com.iam.verdadoreto.viewmodel.GameViewModel
import com.iam.verdadoreto.viewmodel.HistoryViewModel
import com.iam.verdadoreto.viewmodel.HomeViewModel
import com.iam.verdadoreto.viewmodel.StatsViewModel
import com.iam.verdadoreto.viewmodel.PlayersViewModel
import com.iam.verdadoreto.viewmodel.SettingsViewModel
import com.iam.verdadoreto.viewmodel.TrashViewModel

@Composable
fun <T : ViewModel> createViewModel(
    modelClass: Class<T>,
    factory: ViewModelProvider.Factory,
    key: String? = null
): T {
    val owner = checkNotNull(LocalViewModelStoreOwner.current)
    val provider = ViewModelProvider(owner, factory)
    return if (key != null) {
        provider.get(key, modelClass)
    } else {
        provider.get(modelClass)
    }
}

@Composable
fun NavGraph(
    navController: NavHostController,
    preferencesManager: PreferencesManager,
    historyManager: HistoryManager,
    playerRepository: PlayerRepository,
    categoryRepository: CategoryRepository,
    questionRepository: QuestionRepository,
    context: android.content.Context
) {
    NavHost(
        navController = navController,
        startDestination = Route.Splash.route,
        enterTransition = { fadeIn(animationSpec = tween(300)) + scaleIn(animationSpec = tween(300), initialScale = 0.92f) },
        exitTransition = { fadeOut(animationSpec = tween(250)) + scaleOut(animationSpec = tween(250), targetScale = 0.92f) },
        popEnterTransition = { fadeIn(animationSpec = tween(300)) + scaleIn(animationSpec = tween(300), initialScale = 0.92f) },
        popExitTransition = { fadeOut(animationSpec = tween(250)) + scaleOut(animationSpec = tween(250), targetScale = 0.92f) }
    ) {
        composable(Route.Splash.route) {
            SplashScreen(navController = navController)
        }

        composable(Route.Home.route) {
            val vm = createViewModel(HomeViewModel::class.java, HomeViewModel.factory(preferencesManager))
            HomeScreen(navController = navController, viewModel = vm)
        }

        composable(Route.Settings.route) {
            val vm = createViewModel(
                SettingsViewModel::class.java,
                SettingsViewModel.factory(preferencesManager, categoryRepository, questionRepository)
            )
            SettingsScreen(navController = navController, viewModel = vm)
        }

        composable(Route.Players.route) {
            val vm = createViewModel(PlayersViewModel::class.java, PlayersViewModel.factory(playerRepository))
            PlayersScreen(navController = navController, viewModel = vm)
        }

        composable(Route.Categories.route) {
            val vm = createViewModel(CategoriesViewModel::class.java, CategoriesViewModel.factory(categoryRepository))
            CategoriesScreen(navController = navController, viewModel = vm)
        }

        composable(
            route = Route.CategoryDetail.route,
            arguments = listOf(navArgument("categoryId") { type = NavType.LongType })
        ) { backStackEntry ->
            val categoryId = backStackEntry.arguments?.getLong("categoryId") ?: return@composable
            val vm = createViewModel(
                CategoryDetailViewModel::class.java,
                CategoryDetailViewModel.factory(categoryId, categoryRepository, questionRepository),
                key = "category_detail_$categoryId"
            )
            CategoryDetailScreen(
                navController = navController,
                categoryId = categoryId,
                viewModel = vm
            )
        }

        composable(Route.Game.route) {
            val vm = createViewModel(
                GameViewModel::class.java,
                GameViewModel.factory(categoryRepository, questionRepository, playerRepository, historyManager)
            )
            GameScreen(navController = navController, viewModel = vm)
        }

        composable(Route.Favorites.route) {
            val vm = createViewModel(
                FavoritesViewModel::class.java,
                FavoritesViewModel.factory(questionRepository, categoryRepository)
            )
            FavoritesScreen(navController = navController, viewModel = vm)
        }

        composable(Route.History.route) {
            val vm = createViewModel(HistoryViewModel::class.java, HistoryViewModel.factory(historyManager))
            HistoryScreen(navController = navController, viewModel = vm)
        }

        composable(Route.Stats.route) {
            val vm = createViewModel(StatsViewModel::class.java, StatsViewModel.factory(historyManager))
            StatsScreen(navController = navController, viewModel = vm)
        }

        composable(Route.Trash.route) {
            val vm = createViewModel(
                TrashViewModel::class.java,
                TrashViewModel.factory(categoryRepository, questionRepository)
            )
            TrashScreen(navController = navController, viewModel = vm)
        }

        composable(Route.PrivacyPolicy.route) {
            PrivacyPolicyScreen(navController = navController)
        }

        composable(Route.About.route) {
            val vm = viewModel<AboutViewModel>()
            AboutScreen(navController = navController, viewModel = vm)
        }
    }
}
