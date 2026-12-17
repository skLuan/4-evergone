# ADR-0011: Biblioteca de medios propia en Filament

- **Estado:** Propuesto · implementado en WP-03
- **Fecha:** 2026-12-17
- **Decide:** Lamb

## Contexto

- ADR-0003 dice que las imágenes se suben "a la biblioteca de medios", pero no existe ni se decidió cómo hacerla.
- Hay dos consumidores distintos:
  - **bloques estructurados** (WP-03: `hero`, `before_after`, `case_study`, `testimonials`, `feature_grid`) que necesitan elegir una imagen;
  - **el bloque HTML** de diseñadores, que necesita una **URL** para pegar en `<img src>`.
- WP-09 migra las imágenes de Squarespace (CDN de Squarespace, que deja de servir al cancelar el plan): tienen que quedar en nuestro storage.
- Requisito de velocidad: imágenes WebP con tamaño correcto (`architecture.md` §1). Hosting compartido: sin servicios de imágenes externos, solo GD.
- ADR-0002 descartó plugins comunitarios de Filament que van detrás de las versiones mayores.

## Decisión

1. Modelo **`Media`** propio: `disk`, `path`, `filename`, `mime_type`, `size`, `width`, `height`, `alt`, `caption`, `variants` (JSON con anchos generados), `uploaded_by`, timestamps. Archivos en el disco `public` bajo `media/AAAA/MM/`.
2. **`MediaResource`** en Filament (admin y designer): subir con `FileUpload` (JPG, PNG, WebP; máx. 8 MB), `alt` obligatorio, grilla con miniaturas, acción "Copiar URL" para el bloque HTML.
3. **Variantes al subir, en cola**: un job genera WebP a 640, 1024 y 1600 px de ancho (sin agrandar) con `intervention/image` y driver GD. El original se conserva.
4. Los bloques estructurados guardan **`media_id`** en su JSON y un componente Blade `<x-media :id>` imprime `<img>` con `srcset`, `width`, `height`, `alt` y `loading="lazy"` (salvo el hero, que va `eager` + `fetchpriority="high"`).
5. **SVG no se sube por la biblioteca** (puede llevar scripts). El logo y los íconos del tema son archivos del repo.
6. Las URLs son **relativas** (`/storage/media/…`): el contenido no se rompe al pasar de local a staging y a producción.
7. Borrar un medio que usa algún bloque estructurado se bloquea (se busca su `media_id` en `pages.blocks`). En el bloque HTML no se puede rastrear: la acción de borrar avisa y pide confirmación.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| `spatie/laravel-medialibrary` + plugin oficial de Filament | Conversiones y `srcset` hechos; plugin mantenido por Filament | Los medios se cuelgan de un modelo (`Page`), no hay biblioteca suelta de la que copiar URLs; difícil de referenciar desde el JSON de bloques |
| Plugin comunitario (Curator u otro) | UI de biblioteca completa | Mismo riesgo que Fabricator (ADR-0002): depende del ritmo del autor con Filament 5 |
| `FileUpload` suelto en cada bloque, sin biblioteca | Lo más simple | Sin `alt` centralizado, sin variantes, imágenes duplicadas, nada que copiar para el bloque HTML |
| **Modelo `Media` propio (elegida)** | Una biblioteca para los dos consumidores; poco código; sin plugins de terceros en el admin | Hay que escribir el job de variantes y el componente `<x-media>` |

## Consecuencias

- Nueva dependencia: `intervention/image` **v4** (Laravel-agnóstica, solo GD; GD ya está en el Dockerfile y en Hostinger). La API de v4 no es la de v3: `ImageManager::usingDriver(...)`, `decodeBinary()`, `encode(new WebpEncoder(...))`.
- WP-03 necesita la biblioteca antes de los bloques con imagen: se agrega como primera tarea de WP-03 (o un WP-03a si no cabe en una sesión).
- WP-09 importa las imágenes de Squarespace como registros `Media` y reescribe las URLs del HTML importado.
- El respaldo de medios es el de `storage/app/public` (WP-08 debe incluirlo junto con la base).
- Revisar si el volumen de imágenes crece mucho (cientos de MB) o si el cliente quiere video propio: ahí convendría un bucket (S3/R2) como disco.
