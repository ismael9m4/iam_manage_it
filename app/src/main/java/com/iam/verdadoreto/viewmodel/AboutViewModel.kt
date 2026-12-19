package com.iam.verdadoreto.viewmodel

import androidx.lifecycle.ViewModel

data class AboutUiState(
    val appVersion: String = "1.0.0",
    val appName: String = "Verdad o Reto",
    val description: String = "Juego clásico de Verdad o Reto para Android. 100% offline y sin conexión a internet.",
    val developerName: String = "Ismael",
    val developerEmail: String = "ismael@verdadoreto.app",
    val licenseName: String = "MIT License",
    val licenseUrl: String = "https://opensource.org/licenses/MIT"
)

class AboutViewModel : ViewModel() {
    val uiState = AboutUiState()
}
