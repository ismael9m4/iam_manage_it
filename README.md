# Verdad o Reto

Juego clásico de Verdad o Reto para dispositivos Android. Una experiencia moderna, offline y completamente local con Material Design 3.

## Descripción

Verdad o Reto es una aplicación Android que permite a grupos de amigos jugar al clásico juego de preguntas y desafíos. Los jugadores se turnan para elegir entre responder una verdad o cumplir un reto, con categorías temáticas que van desde lo divertido hasta lo más profundo.

La aplicación funciona completamente sin conexión a internet: toda la información se almacena localmente en el dispositivo.

## Objetivos

- Ofrecer una experiencia de juego fluida y atractiva con Material Design 3.
- Permitir personalización total: jugadores, categorías, preguntas y retos.
- Mantener el juego 100% offline y privado.
- Garantizar un código limpio, escalable y fácil de mantener.
- Preparar el proyecto para publicación en Google Play.

## Tecnologías utilizadas

| Tecnología | Propósito |
|---|---|
| **Kotlin** | Lenguaje principal |
| **Jetpack Compose** | UI declarativa |
| **Material Design 3** | Sistema de diseño |
| **Navigation Compose** | Navegación entre pantallas |
| **Room** | Base de datos local |
| **DataStore** | Almacenamiento de preferencias |
| **Coroutines / StateFlow** | Concurrencia y reactividad |
| **MVVM** | Patrón de arquitectura |
| **Repository Pattern** | Abstracción de datos |

## Arquitectura

El proyecto sigue **Clean Architecture** dividida en tres capas:

```
UI (Compose + ViewModel)
    ↕
Domain (Modelos, lógica de negocio)
    ↕
Data (Room, DataStore, Repositories)
```

- **Capa UI**: Screens, ViewModels, Componentes reutilizables.
- **Capa Domain**: Modelos de negocio, reglas del juego.
- **Capa Data**: Base de datos Room, DataStore, DAOs, Repositorios.

## Requisitos

- Android Studio Ladybug (2024.2.1) o superior.
- JDK 17+.
- Gradle 8.x.
- Kotlin 2.x.
- Min SDK: 26 (Android 8.0).
- Target SDK: 36 (Android 15).

## Cómo ejecutar el proyecto

1. Clona el repositorio:
   ```bash
   git clone https://github.com/tuusuario/verdadoreto.git
   ```
2. Abre el proyecto en Android Studio.
3. Sincroniza Gradle.
4. Selecciona un emulador o dispositivo físico (API 26+).
5. Ejecuta con `Run > Run 'app'`.

## Compatibilidad Android

| Parámetro | Valor |
|---|---|
| Min SDK | 26 (Android 8.0 Oreo) |
| Target SDK | 36 (Android 15) |
| Compile SDK | 36 |
| Dispositivos | Teléfonos y tablets |
| Orientación | Retrato y paisaje |

## Organización del proyecto

```
app/
├── src/main/java/com/iam/verdadoreto/
│   ├── MainActivity.kt
│   ├── core/
│   │   ├── constants/
│   │   ├── designsystem/
│   │   ├── extensions/
│   │   └── utils/
│   ├── data/
│   │   ├── database/
│   │   │   ├── dao/
│   │   │   ├── entity/
│   │   │   └── VerdadORetoDatabase.kt
│   │   ├── preferences/
│   │   │   └── PreferencesManager.kt
│   │   └── repository/
│   ├── domain/
│   │   ├── model/
│   │   └── GameEngine.kt
│   ├── navigation/
│   │   └── NavGraph.kt
│   ├── ui/
│   │   ├── components/
│   │   ├── screens/
│   │   └── theme/
│   └── viewmodel/
└── res/
    ├── values/
    └── ...

assets/
├── categorias/
│   ├── json/               # Archivos de importación/exportación
│   └── imagenes/           # Imágenes asociadas a categorías
└── iconos/                 # Iconos personalizados

docs/
├── ARCHITECTURE.md         # Arquitectura MVVM y flujo de navegación
├── CONTRIBUTING.md         # Reglas para contribuir al proyecto
├── DATABASE.md             # Diseño completo de la base de datos
├── DECISIONS.md            # Registro de decisiones técnicas (ADR)
├── GAME_RULES.md           # Reglas detalladas del motor del juego
├── PROJECT_RULES.md        # Reglas obligatorias del proyecto
├── SPECIFICATION.md        # Especificación funcional detallada
├── TODO.md                 # Plan de desarrollo por sprints
├── UI_GUIDE.md             # Guía de diseño de interfaz
└── VERSIONING.md           # Historial de versiones y roadmap
```

## Roadmap

| Etapa | Descripción |
|---|---|
| Sprint 1 | Navegación base, pantallas principales, modo oscuro |
| Sprint 2 | Base de datos Room, jugadores, categorías, favoritos |
| Sprint 3 | Motor del juego, tarjetas, selección aleatoria |
| Sprint 4 | Importar/exportar categorías, optimización |
| Sprint 5 | Preparación para Google Play |

## Licencia

Este proyecto está bajo la licencia MIT. Consulta el archivo `LICENSE` para más detalles.
