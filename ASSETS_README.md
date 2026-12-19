# Verdad o Reto — Guía de Recursos Gráficos

## 📁 Estructura de carpetas

```
res/
├── drawable/              → Vectores e imágenes (tamaño independiente)
├── drawable-night/        → Versiones para modo oscuro (mismo nombre que en drawable/)
├── font/                  → Tipografías personalizadas (TTF)
├── mipmap-anydpi/         → Iconos adaptativos (XML que referencia drawable/)
├── mipmap-*-dpi/          → Iconos rasterizados legacy (PNG/WebP)
├── raw/                   → Archivos sin procesar (HTML, JSON, audio)
├── values/                → Colores, temas, strings XML
└── xml/                   → Reglas de backup y extracción de datos
```

---

## 🎯 Recursos del Icono (Launcher)

### `res/drawable/ic_launcher_foreground.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Primer plano del icono adaptativo (cualquier fondo) |
| **Formato** | Vector drawable (SVG) |
| **Dimensiones** | 108×108dp (viewport) |
| **Fondo** | ❌ Transparente |
| **Resolución** | Escalable (vectorial) |
| **Nota** | Solo las formas visibles; el fondo se define aparte |

### `res/drawable/ic_launcher_background.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Fondo del icono adaptativo |
| **Formato** | Vector drawable o color sólido |
| **Dimensiones** | 108×108dp |
| **Fondo** | ✅ NO transparente (rellena todo) |
| **Nota** | Actualmente dorado sólido #F6B93B |

### `res/drawable/ic_launcher_monochrome.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Icono monocromático (Android 13+) |
| **Formato** | Vector drawable (solo canal alfa) |
| **Dimensiones** | 108×108dp |
| **Fondo** | ❌ Transparente |
| **Nota** | El SO aplica su propio color de tinte; usar solo blanco |

### `res/mipmap-anydpi/ic_launcher.xml` y `ic_launcher_round.xml`
- Archivos XML que ensamblan las capas del adaptive icon
- No requieren reemplazo si solo cambian los drawables referenciados

### `res/mipmap-*-dpi/ic_launcher*.webp`
- Versiones rasterizadas legacy (para pre-API 26)
- **Reemplazar** con WebP de 48×48 (mdpi), 72×72 (hdpi), 96×96 (xhdpi), 144×144 (xxhdpi), 192×192 (xxxhdpi)

---

## 🖼️ Recursos de Pantalla

### `res/drawable/splash_logo.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Logo en pantalla de bienvenida (splash) |
| **Formato** | Vector drawable (SVG) |
| **Dimensiones** | 128×128dp |
| **Fondo** | ❌ Transparente |
| **Color** | Blanco (sobre fondo splash_bg dorado) |

### `res/drawable/splash_background.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Fondo decorativo del splash |
| **Formato** | Vector drawable o PNG |
| **Dimensiones** | 360×640dp |
| **Fondo** | ✅ NO transparente |

### `res/drawable-night/splash_background.xml`
- Versión oscura del fondo de splash (mismas especificaciones)

---

## 🏠 Recursos del Menú Principal

### `res/drawable/logo_app.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Logo principal en pantalla Acerca de y encabezados |
| **Formato** | Vector drawable (SVG) |
| **Dimensiones** | 128×128dp |
| **Fondo** | ❌ Transparente |
| **Nota** | Debe ser reconocible, con las letras V y R |

### `res/drawable/home_banner.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Banner decorativo en la pantalla de inicio |
| **Formato** | Vector drawable o PNG |
| **Dimensiones** | 360×120dp (ancho completo) |
| **Fondo** | ✅ NO transparente o con fondo propio |

---

## 🎨 Fondos

### `res/drawable/background_main.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Fondo decorativo de la app en modo claro |
| **Formato** | Vector drawable, PNG o NinePatch |
| **Dimensiones** | 360×640dp (mínimo) |
| **Fondo** | ✅ NO transparente |
| **Estilo** | Textura/patrón sutil, colores cálidos |

### `res/drawable-night/background_dark.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Fondo decorativo en modo oscuro |
| **Formato** | Vector drawable, PNG o NinePatch |
| **Dimensiones** | 360×640dp |
| **Fondo** | ✅ NO transparente |
| **Estilo** | Oscuro, misma composición que background_main |

---

## 📐 Decoraciones

### `res/drawable/header_decoration.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Línea/barra decorativa debajo del TopAppBar |
| **Formato** | Vector drawable |
| **Dimensiones** | 360×8dp |
| **Fondo** | ❌ Transparente |
| **Estilo** | Línea fina con colores de marca |

### `res/drawable-night/header_decoration.xml`
- Versión oscura (colores más brillantes para contraste)

### `res/drawable/screen_header.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Fondo decorativo para encabezados de sección |
| **Formato** | Vector drawable |
| **Dimensiones** | 360×56dp |
| **Fondo** | ✅ NO transparente |

### `res/drawable-night/screen_header.xml`
- Versión oscura del encabezado

---

## 🏷️ Categorías

### `res/drawable/category_placeholder.xml`
| Campo | Valor |
|-------|-------|
| **Uso** | Icono por defecto para categorías sin icono propio |
| **Formato** | Vector drawable (SVG) |
| **Dimensiones** | 48×48dp |
| **Fondo** | ❌ Transparente |
| **Estilo** | Símbolo genérico (estrella, etiqueta) |

---

## 🔤 Tipografía

### `res/font/fredoka.xml`
- Fuente Fredoka Variable (pesos 300–900)
- Formato: TTF variable
- Descargada de Google Fonts
- No reemplazar sin cambiar Type.kt

---

## 📄 Archivos de Texto

### `res/raw/privacy_policy.html`
- Política de privacidad en HTML
- Para referencia en Google Play Console
- También disponible como pantalla nativa en la app

---

## ⚙️ Buenas Prácticas al Reemplazar

1. **Nunca cambiar nombres de archivo** — las referencias están hardcodeadas
2. **Mantener el mismo formato** (SVG vectorial preferido)
3. **Coordenadas viewport**: no cambiar sin actualizar el código Compose que usa el drawable
4. **Transparencia**: respetar si el fondo debe ser transparente o no
5. **Modo oscuro**: siempre crear versión en `drawable-night/` con el mismo nombre
6. **Probar en**: Android 12, 13, 14, 15 (API 31–35) y en dispositivo físico
7. **Rasterizar iconos**: después de cambiar el adaptive icon, regenerar los WebP en cada `mipmap-*-dpi/`
8. **Tamaños de icono legacy**:
   - mdpi: 48×48px
   - hdpi: 72×72px
   - xhdpi: 96×96px
   - xxhdpi: 144×144px
   - xxxhdpi: 192×192px

---

## 📋 Checklist de Reemplazo

- [ ] `ic_launcher_foreground.xml` — logo en primer plano
- [ ] `ic_launcher_background.xml` — fondo del icono
- [ ] `ic_launcher_monochrome.xml` — silueta monocromática
- [ ] Iconos rasterizados en `mipmap-*-dpi/`
- [ ] `splash_logo.xml` — logo de splash
- [ ] `splash_background.xml` — fondo de splash
- [ ] `logo_app.xml` — logo principal
- [ ] `home_banner.xml` — banner del menú
- [ ] `background_main.xml` — fondo claro
- [ ] `background_dark.xml` — fondo oscuro
- [ ] `header_decoration.xml` — decoración claro + oscuro
- [ ] `screen_header.xml` — encabezado claro + oscuro
- [ ] `category_placeholder.xml` — icono genérico de categoría
- [ ] Versiones en `drawable-night/` para cada recurso que lo requiera
