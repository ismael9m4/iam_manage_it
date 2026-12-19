# Reglas del Proyecto — Verdad o Reto

Reglas obligatorias que rigen la arquitectura, el estilo y el desarrollo del proyecto.

## Arquitectura

- **MVVM** obligatorio en todas las pantallas.
- **Jetpack Compose** para toda la interfaz de usuario.
- **Material Design 3** como sistema de diseño único.
- **Navigation Compose** para la navegación entre pantallas.
- **Room** como base de datos local.
- **DataStore (Preferences)** para configuración persistente.
- **Coroutines + StateFlow** para operaciones asíncronas y reactividad.
- **Repository Pattern** para abstraer el acceso a datos.

## Prohibiciones

| Componente | Motivo |
|---|---|
| XML (layouts) | Toda la UI debe ser Compose |
| Java | Proyecto 100% Kotlin |
| Firebase | No debe depender de servicios externos |
| Hilt / Dagger / Koin | Inyección manual simple y explícita |
| Internet / Backend | Toda la información debe ser local |
| Servicios externos | Sin dependencias de red |

## Reglas de código

1. **MainActivity** solo inicia la aplicación; no contiene lógica ni UI.
2. **Cada pantalla** debe tener su archivo `*Screen.kt` y su `*ViewModel.kt`.
3. **Separación estricta** entre UI y lógica de negocio. Las Screens no contienen lógica; los ViewModels no contienen código Compose.
4. **No duplicar código**. Extraer componentes reutilizables a `ui/components/`.
5. **Nombres claros y descriptivos**. Seguir convenciones Kotlin: `camelCase` para variables/funciones, `PascalCase` para clases.
6. **Documentar** las partes importantes del código con comentarios KDoc en funciones y clases públicas.
7. **No usar variables globales** ni objetos acompañantes con estado mutable.
8. **No dejar código muerto** (funciones sin usar, imports sin referencia, ramas inalcanzables).
9. **No dejar TODO pendientes** en el código. Gestionar en `TODO.md`.
10. **StateFlow** para exponer estado desde ViewModel; nunca usar `MutableState` directamente desde el ViewModel.
11. **Navigation Compose** para toda navegación; no usar Fragments.
12. **Cada responsabilidad** debe estar en su propio archivo/clase.
13. **Compilación obligatoria antes de avanzar**: todo cambio debe compilar correctamente antes de continuar con la siguiente tarea. No se debe avanzar si existen errores de compilación, advertencias críticas o pruebas fallidas.
14. **Resumen por tarea**: cada tarea debe finalizar con un breve resumen indicando qué archivos fueron creados, modificados y el motivo de cada cambio. Esto facilita las revisiones y el mantenimiento del historial.

## Estructura de paquetes

```
com.iam.verdadoreto/
├── MainActivity.kt
├── core/
│   ├── constants/
│   ├── designsystem/       # Color.kt, Type.kt, Theme.kt
│   ├── extensions/
│   └── utils/
├── data/
│   ├── database/
│   │   ├── dao/
│   │   ├── entity/
│   │   └── VerdadORetoDatabase.kt
│   ├── preferences/
│   └── repository/
├── domain/
│   ├── model/
│   └── GameEngine.kt
├── navigation/
├── ui/
│   ├── components/
│   ├── screens/
│   └── theme/ (deprecated — mover a core/designsystem)
└── viewmodel/
```

## Decisiones de diseño

| Decisión | Alternativa descartada | Motivo |
|---|---|---|
| `isFavorite` en QuestionEntity | Tabla `FavoriteQuestionEntity` separada | Simplicidad, menos migraciones, consultas más rápidas |
| DataStore para preferencias | `SettingsEntity` en Room | Las preferencias son clave-valor, no relacionales |
| Color dinámico (Material You) en API 31+ | Paleta fija siempre | Mejor integración con el sistema |
| `isActive` en PlayerEntity | Eliminar jugador | Permite reactivar sin perder datos |
| Inyección manual (sin DI) | Hilt / Dagger / Koin | Menos dependencias, más control, proyecto pequeño |

## Principios

- **Clean Architecture**: separación en capas Data, Domain, UI.
- **SOLID**: aplicar cuando corresponda (especialmente SRP e ISP).
- Código listo para producción: sin incompletitudes, sin archivos vacíos, sin stubs.
