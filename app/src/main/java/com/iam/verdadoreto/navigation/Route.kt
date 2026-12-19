package com.iam.verdadoreto.navigation

sealed class Route(val route: String) {
    object Splash : Route("splash")
    object Home : Route("home")
    object Settings : Route("settings")
    object Players : Route("players")
    object Categories : Route("categories")
    object CategoryDetail : Route("category_detail/{categoryId}") {
        fun createRoute(categoryId: Long) = "category_detail/$categoryId"
    }
    object Game : Route("game")
    object Favorites : Route("favorites")
    object History : Route("history")
    object Stats : Route("stats")
    object Trash : Route("trash")
    object About : Route("about")
    object PrivacyPolicy : Route("privacy_policy")
}

