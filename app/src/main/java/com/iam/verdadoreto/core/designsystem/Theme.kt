package com.iam.verdadoreto.core.designsystem

import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp

private val LightColorScheme = lightColorScheme(
    primary = BrandColors.Red,
    onPrimary = Color.White,
    primaryContainer = BrandColors.RedLight,
    onPrimaryContainer = BrandColors.RedDark,
    secondary = BrandColors.Gold,
    onSecondary = BrandColors.VeryDark,
    secondaryContainer = BrandColors.GoldLight,
    onSecondaryContainer = BrandColors.GoldDark,
    tertiary = BrandColors.Orange,
    onTertiary = Color.White,
    tertiaryContainer = BrandColors.OrangeLight,
    onTertiaryContainer = BrandColors.VeryDark,
    background = BrandColors.WarmWhite,
    onBackground = BrandColors.VeryDark,
    surface = Color.White,
    onSurface = BrandColors.VeryDark,
    surfaceVariant = BrandColors.WarmGray,
    onSurfaceVariant = BrandColors.DarkGray,
    error = BrandColors.Red,
    onError = Color.White,
    errorContainer = BrandColors.RedLight,
    onErrorContainer = BrandColors.RedDark,
    outline = BrandColors.MidGray,
    outlineVariant = BrandColors.WarmGray,
    inverseSurface = BrandColors.VeryDark,
    inverseOnSurface = BrandColors.WarmWhite,
    inversePrimary = BrandColors.GoldBright,
    surfaceTint = BrandColors.Red,
    scrim = BrandColors.Shadow
)

private val DarkColorScheme = darkColorScheme(
    primary = BrandColors.RedBright,
    onPrimary = BrandColors.VeryDark,
    primaryContainer = BrandColors.RedDark,
    onPrimaryContainer = BrandColors.RedLight,
    secondary = BrandColors.GoldBright,
    onSecondary = BrandColors.VeryDark,
    secondaryContainer = BrandColors.GoldDark,
    onSecondaryContainer = BrandColors.GoldLight,
    tertiary = BrandColors.OrangeLight,
    onTertiary = BrandColors.VeryDark,
    tertiaryContainer = BrandColors.Orange,
    onTertiaryContainer = BrandColors.WarmWhite,
    background = BrandColors.VeryDarkWarm,
    onBackground = BrandColors.WarmWhite,
    surface = BrandColors.SurfaceDark,
    onSurface = BrandColors.WarmWhite,
    surfaceVariant = BrandColors.CardDark,
    onSurfaceVariant = BrandColors.WarmGray,
    error = BrandColors.RedBright,
    onError = BrandColors.VeryDark,
    errorContainer = BrandColors.RedDark,
    onErrorContainer = BrandColors.RedLight,
    outline = BrandColors.MidGray,
    outlineVariant = BrandColors.CardDark,
    inverseSurface = BrandColors.WarmWhite,
    inverseOnSurface = BrandColors.VeryDark,
    inversePrimary = BrandColors.Red,
    surfaceTint = BrandColors.RedBright,
    scrim = BrandColors.Shadow
)

private val VerdadORetoShapes = Shapes(
    small = RoundedCornerShape(12.dp),
    medium = RoundedCornerShape(20.dp),
    large = RoundedCornerShape(24.dp),
    extraLarge = RoundedCornerShape(32.dp)
)

@Composable
fun VerdadORetoTheme(
    content: @Composable () -> Unit
) {
    val darkTheme = isSystemInDarkTheme()
    val colorScheme = if (darkTheme) DarkColorScheme else LightColorScheme

    MaterialTheme(
        colorScheme = colorScheme,
        typography = VerdadORetoTypography,
        shapes = VerdadORetoShapes,
        content = content
    )
}
