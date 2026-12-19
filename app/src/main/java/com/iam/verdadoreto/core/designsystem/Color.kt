package com.iam.verdadoreto.core.designsystem

import androidx.compose.ui.graphics.Color

object BrandColors {
    val Gold = Color(0xFFF6B93B)
    val GoldBright = Color(0xFFFFD54F)
    val GoldLight = Color(0xFFFFF3D6)
    val GoldDark = Color(0xFFC68A00)
    val Red = Color(0xFFD62828)
    val RedBright = Color(0xFFFF5A4F)
    val RedLight = Color(0xFFFFDAD4)
    val RedDark = Color(0xFF7F1D0D)
    val Orange = Color(0xFFE8682A)
    val OrangeLight = Color(0xFFFFE0B2)
    val WarmWhite = Color(0xFFFFF8E8)
    val DarkGray = Color(0xFF2D2D2D)
    val VeryDark = Color(0xFF1A1A1A)
    val WarmGray = Color(0xFFF5F0EB)
    val MidGray = Color(0xFF9E9E9E)
    val CardDark = Color(0xFF383025)
    val SurfaceDark = Color(0xFF211C16)
    val VeryDarkWarm = Color(0xFF15120E)
    val Shadow = Color(0x1A3E2723)
}

object CategoryColors {
    val Divertido = Color(0xFFE8682A)
    val Cristianas = Color(0xFF1565C0)
    val Intelectual = Color(0xFF2E7D32)
    val Profunda = Color(0xFF6A1B9A)
    val Favorita = Color(0xFFD62828)
}

fun Color.textOnColor(): Color {
    val luminance = 0.299f * red + 0.587f * green + 0.114f * blue
    return if (luminance > 0.5f) Color.Black else Color.White
}
