# Decisiones de arquitectura — Verdad o Reto

Registro de decisiones técnicas (ADR) del proyecto. Cada entrada documenta una decisión importante, su contexto, la alternativa descartada y el motivo.

---

## ADR-001: Kotlin como lenguaje único

**Contexto:** Necesitamos un lenguaje moderno y seguro para Android.

**Decisión:** Usar Kotlin exclusivamente.

**Alternativa descartada:** Java.

**Motivo:** Kotlin es el lenguaje oficial de Android, tiene null-safety, corrutinas nativas, es conciso y está completamente integrado con Jetpack Compose.

---

## ADR-002: Jetpack Compose para la UI

**Contexto:** Necesitamos una tecnología de UI moderna y declarativa.

**Decisión:** Toda la interfaz se desarrolla con Jetpack Compose.

**Alternativa descartada:** XML + Fragments.

**Motivo:** Compose es la tecnología oficial de Google para UI en Android. Reduce el boilerplate, facilita la reutilización de componentes, tiene mejor integración con StateFlow y Material Design 3, y elimina la necesidad de ViewBinding/DataBinding.

---

## ADR-003: Material Design 3

**Contexto:** Necesitamos un sistema de diseño consistente y moderno.

**Decisión:** Usar Material Design 3 (Material You).

**Alternativa descartada:** Material Design 2, diseño propio.

**Motivo:** Material 3 ofrece color dinámico en Android 12+, componentes modernos, mejor accesibilidad y es el estándar recomendado por Google para nuevas aplicaciones.

---

## ADR-004: Color dinámico con fallback fijo

**Contexto:** El color dinámico de Android 12+ no está disponible en versiones anteriores.

**Decisión:** Usar `dynamicColorScheme` en API 31+ y un esquema fijo violeta como fallback en API < 31.

**Alternativa descartada:** Usar solo esquema fijo, o solo esquema dinámico.

**Motivo:** Ofrece la mejor experiencia en dispositivos modernos sin romper la compatibilidad con versiones anteriores.

---

## ADR-005: Room para persistencia estructural

**Contexto:** Necesitamos almacenar jugadores, categorías y preguntas con relaciones.

**Decisión:** Usar Room.

**Alternativa descartada:** SQLite puro, Realm.

**Motivo:** Room es la capa de abstracción oficial de Google sobre SQLite. Ofrece verificación en tiempo de compilación, integración con Flow y corrutinas, migraciones automáticas y es parte estable de Android Jetpack.

---

## ADR-006: DataStore para preferencias

**Contexto:** Necesitamos guardar configuración simple (modo oscuro, sonidos, vibración).

**Decisión:** Usar DataStore (Preferences).

**Alternativa descartada:** SharedPreferences, tabla `SettingsEntity` en Room.

**Motivo:** DataStore es la evolución oficial de SharedPreferences con soporte de Flow, operaciones asíncronas y consistencia transaccional. Las preferencias son clave-valor, no datos relacionales, por lo que no pertenecen a Room.

---

## ADR-007: Sin Firebase ni backend

**Contexto:** La aplicación debe funcionar completamente offline.

**Decisión:** Sin Firebase, sin internet, sin backend, sin servicios externos.

**Alternativa descartada:** Firebase Remote Config, Firestore, backend propio.

**Motivo:** La naturaleza del juego no requiere conexión. Mantenerlo offline protege la privacidad del usuario, elimina costos de servidor, evita depender de conectividad y simplifica la arquitectura.

---

## ADR-008: Inyección manual (sin DI framework)

**Contexto:** Necesitamos gestionar dependencias sin complejidad innecesaria.

**Decisión:** Inyección manual mediante un objeto `AppModule`.

**Alternativa descartada:** Hilt, Dagger, Koin.

**Motivo:** El proyecto tiene un número reducido de dependencias. Un único objeto `AppModule` con factory methods es suficiente. Evita la sobrecarga de aprendizaje, configuración y compilación que imponen los frameworks de DI.

---

## ADR-009: `isFavorite` como campo booleano (sin tabla separada)

**Contexto:** Necesitamos marcar preguntas como favoritas.

**Decisión:** Agregar `isFavorite: Boolean` en `QuestionEntity`.

**Alternativa descartada:** Tabla `FavoriteQuestionEntity` separada con relación N:N.

**Motivo:** Una pregunta solo necesita un bit de estado. Una tabla separada requiere joins, más código DAO y más migraciones. El booleano es más simple, eficiente y fácil de mantener.

---

## ADR-010: Catálogo visual de categorías

**Contexto:** Las categorías necesitan identidad visual en la UI.

**Decisión:** Agregar campos `icon` (String) y `color` (Long) en `CategoryEntity`.

**Alternativa descartada:** Mapa fijo en el código Kotlin con iconos y colores hardcodeados.

**Motivo:** Almacenar icono y color en la BD permite que las categorías personalizadas tengan su propia identidad visual sin modificar el código. También facilita la importación/exportación.

---

## ADR-011: `isActive` en PlayerEntity

**Contexto:** Los usuarios quieren excluir temporalmente a un jugador sin eliminarlo.

**Decisión:** Agregar `isActive: Boolean = true` en `PlayerEntity`.

**Alternativa descartada:** Eliminar y volver a crear el jugador.

**Motivo:** `isActive` permite mantener el historial y los datos del jugador. Es más seguro, evita pérdida de datos y es una experiencia de usuario superior.

---

## ADR-012: Sin Fragments

**Contexto:** Necesitamos navegar entre pantallas.

**Decisión:** Usar solo Navigation Compose, sin Fragments.

**Alternativa descartada:** Navigation con Fragments.

**Motivo:** Fragments añaden complejidad innecesaria cuando toda la UI es Compose. Navigation Compose es más simple, tiene mejor integración con el ciclo de vida de Compose y reduce el código.

---

## ADR-013: Motor del juego independiente de la BD

**Contexto:** El motor del juego necesita acceder a preguntas y categorías.

**Decisión:** El `GameEngine` recibe datos ya resueltos, nunca consulta Room directamente. La comunicación es: `GameViewModel → GameRepository → QuestionDao`.

**Alternativa descartada:** `GameEngine` llamando directamente a `QuestionDao`.

**Motivo:** Separar el motor del juego de la fuente de datos permite probarlo de forma aislada, cambiarlo de fuente (JSON, archivo, red futura) sin modificar su lógica, y respeta el principio de responsabilidad única.

---

## ADR-014: StateFlow para estado reactivo

**Contexto:** Necesitamos exponer estado desde ViewModel a la UI de forma reactiva.

**Decisión:** Usar `StateFlow` con `MutableStateFlow` interno.

**Alternativa descartada:** `LiveData`, `MutableState` en Compose.

**Motivo:** StateFlow es parte de Kotlin estándar, tiene soporte nativo de corrutinas, es inmutable hacia fuera (exponer como `StateFlow`, mutar como `MutableStateFlow`), y se integra perfectamente con `collectAsStateWithLifecycle()`.

---

## ADR-015: `timesShown` en QuestionEntity

**Contexto:** Queremos saber cuántas veces se ha mostrado cada pregunta.

**Decisión:** Agregar `timesShown: Int = 0` en `QuestionEntity`.

**Alternativa descartada:** Tabla separada de estadísticas.

**Motivo:** Es un contador simple que pertenece a la pregunta. Una tabla separada añadiría complejidad innecesaria para un único valor entero.
