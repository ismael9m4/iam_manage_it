package com.iam.verdadoreto.ui.screens

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.navigation.NavController

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PrivacyPolicyScreen(navController: NavController) {
    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Política de Privacidad", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = { navController.popBackStack() }) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Volver")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.surface
                )
            )
        }
    ) { paddingValues ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(paddingValues)
                .padding(horizontal = 24.dp)
                .verticalScroll(rememberScrollState())
        ) {
            Spacer(modifier = Modifier.height(16.dp))

            Text(
                text = "Política de Privacidad",
                style = MaterialTheme.typography.headlineMedium,
                fontWeight = FontWeight.Bold
            )

            Spacer(modifier = Modifier.height(8.dp))

            Text(
                text = "Última actualización: 15 de julio de 2026",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Spacer(modifier = Modifier.height(24.dp))

            SectionHeader("1. Introducción")
            BodyText(
                "Esta aplicación, Verdad o Reto, es un juego offline que no recopila, almacena ni " +
                "transmite datos personales de los usuarios. La presente política describe cómo " +
                "manejamos la información en nuestra aplicación."
            )

            SectionHeader("2. Información que recopilamos")
            BodyText(
                "Esta aplicación no recopila ningún tipo de información personal. Todos los datos " +
                "generados por el uso de la aplicación (categorías, preguntas, historial de partidas, " +
                "preferencias) se almacenan exclusivamente en el dispositivo del usuario y nunca se " +
                "transmiten a servidores externos."
            )

            SectionHeader("3. Permisos")
            BodyText(
                "La aplicación no solicita permisos especiales de Android. No requiere acceso a " +
                "internet, cámara, micrófono, ubicación, contactos ni almacenamiento externo."
            )

            SectionHeader("4. Almacenamiento de datos")
            BodyText(
                "Los datos de la aplicación (categorías, preguntas, jugadores, historial de " +
                "partidas, preferencias de usuario) se almacenan internamente en el dispositivo " +
                "mediante archivos JSON y DataStore de Android. El usuario puede eliminar todos " +
                "los datos en cualquier momento desde los ajustes del sistema o desinstalando " +
                "la aplicación."
            )

            SectionHeader("5. Servicios de terceros")
            BodyText(
                "Esta aplicación no utiliza servicios de terceros, análisis, publicidad ni " +
                "seguimiento de ningún tipo. Es completamente independiente y funciona sin " +
                "conexión a internet."
            )

            SectionHeader("6. Seguridad")
            BodyText(
                "Al no recopilar ni transmitir datos personales, los riesgos de privacidad son " +
                "mínimos. Los datos locales están protegidos por el propio sistema de archivos " +
                "de Android y no son accesibles por otras aplicaciones."
            )

            SectionHeader("7. Cambios en esta política")
            BodyText(
                "Cualquier cambio en esta política de privacidad se reflejará en una nueva " +
                "versión de la aplicación. Se recomienda revisar periódicamente esta sección."
            )

            SectionHeader("8. Contacto")
            BodyText(
                "Si tienes preguntas sobre esta política de privacidad, puedes contactar al " +
                "desarrollador en: ismael@verdadoreto.app"
            )

            Spacer(modifier = Modifier.height(32.dp))
        }
    }
}

@Composable
private fun SectionHeader(text: String) {
    Text(
        text = text,
        style = MaterialTheme.typography.titleMedium,
        fontWeight = FontWeight.SemiBold,
        modifier = Modifier.padding(top = 16.dp, bottom = 4.dp)
    )
}

@Composable
private fun BodyText(text: String) {
    Text(
        text = text,
        style = MaterialTheme.typography.bodyMedium,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
        modifier = Modifier.fillMaxWidth()
    )
}
