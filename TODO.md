# TODO — Verdad o Reto

## Sprint 1 — Estructura base y navegación

- [ ] Crear paquete `ui/theme/` con:
  - `Color.kt` (paleta claro/oscuro)
  - `Type.kt` (tipografía)
  - `Theme.kt` (tema principal)
- [ ] Crear `navigation/NavGraph.kt` con rutas:
  - `home`
  - `settings`
  - `players`
  - `categories`
  - `about`
  - `game`
- [ ] Crear `MainActivity.kt` (solo inicia la app)
- [ ] Crear `VerdadORetoApp.kt` (punto de entrada Compose)
- [ ] Crear `ui/screens/HomeScreen.kt` + `HomeViewModel.kt`:
  - Título "VERDAD O RETO"
  - Botón JUGAR
  - Botón AJUSTES
  - Botón ACERCA DE
  - Toggle modo oscuro
- [ ] Crear `ui/screens/SettingsScreen.kt` + `SettingsViewModel.kt`:
  - Opciones de ajustes (lista)
  - Navegación a subpantallas
- [ ] Crear `ui/screens/AboutScreen.kt` + `AboutViewModel.kt`:
  - Información de la app
- [ ] Crear `data/preferences/PreferencesManager.kt`:
  - Modo oscuro
  - Sonidos
  - Vibración
- [ ] Implementar modo oscuro funcional con DataStore

## Sprint 2 — Base de datos y persistencia

- [ ] Crear entidades Room:
  - `PlayerEntity`
  - `CategoryEntity`
  - `QuestionEntity`
  - `SettingsEntity`
- [ ] Crear DAOs:
  - `PlayerDao`
  - `CategoryDao`
  - `QuestionDao`
- [ ] Crear `VerdadORetoDatabase.kt`:
  - Definir BD con versiones y migraciones
  - DatabaseProvider para inyección manual
- [ ] Crear repositorios:
  - `PlayerRepository`
  - `CategoryRepository`
  - `QuestionRepository`
- [ ] Crear `ui/screens/PlayersScreen.kt` + `PlayersViewModel.kt`:
  - Lista de jugadores
  - Agregar, editar, eliminar
  - Validaciones (nombre vacío, repetido)
- [ ] Crear `ui/screens/CategoriesScreen.kt` + `CategoriesViewModel.kt`:
  - Seleccionar categorías activas
  - Ver/editar categorías personalizadas
  - Agregar verdades y retos personalizados
- [ ] Implementar sistema de Favoritos:
  - Tabla `FavoriteQuestionEntity`
  - Lógica para marcar/desmarcar
  - Categoría "Favorita" dinámica

## Sprint 3 — Motor del juego

- [ ] Crear `domain/model/`:
  - `GameState` (estado del juego)
  - `TurnResult` (resultado del turno)
  - `Question` (modelo de dominio)
  - `Category` (modelo de dominio)
- [ ] Crear `GameEngine` (lógica principal del juego):
  - Selección de jugador secuencial
  - Selección aleatoria de categoría activa
  - Selección 50/50 Verdad o Reto
  - Selección de pregunta aleatoria sin repetición
  - Ciclo completo con reinicio al agotar preguntas
- [ ] Crear `ui/screens/GameScreen.kt` + `GameViewModel.kt`:
  - Mostrar turno actual (si hay jugadores)
  - Mostrar tarjeta (Verdad o Reto)
  - Botones Siguiente / Omitir
  - Gesture de deslizar hacia abajo
  - Corazón de favorito (solo en Verdades)
- [ ] Crear `ui/components/QuestionCard.kt`:
  - Componente reutilizable para tarjeta
  - Animación de entrada/salida
  - Gesture de deslizamiento

## Sprint 4 — Importar/Exportar y optimización

- [ ] Implementar exportación de categorías a JSON:
  - Serializar categorías + preguntas
  - Guardar archivo en almacenamiento externo
- [ ] Implementar importación de categorías desde JSON:
  - Leer archivo JSON
  - Validar estructura
  - Insertar en Room
- [ ] Optimización de consultas Room:
  - Índices en columnas frecuentes
  - Consultas reactivas con Flow
- [ ] Revisión de rendimiento:
  - Eliminar recomposiciones innecesarias
  - Verificar memoria en listas largas
- [ ] Pruebas manuales de flujo completo

## Sprint 5 — Preparación Google Play

- [ ] Generar icono de la aplicación (adaptive icon)
- [ ] Crear y configurar `proguard-rules.pro`
- [ ] Configurar `build.gradle.kts` para release:
  - `isMinifyEnabled = true`
  - Firmar con keystore
- [ ] Probar APK release en dispositivo físico
- [ ] Crear capturas de pantalla para la tienda
- [ ] Redactar descripción para Google Play
- [ ] Preparar política de privacidad
- [ ] Generar bundle (.aab) firmado
