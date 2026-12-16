# ADR-0002: Páginas como lista de bloques en base de datos (implementación propia)

- **Estado:** Aceptado
- **Fecha:** 2026-12-16
- **Decide:** Lamb

## Contexto

- Cada página del sitio tiene secciones (hero, estadísticas, pasos, FAQ, CTA, testimonios…).
- Los diseñadores quieren pegar HTML generado por sus agentes en el cuerpo de la página, como hacían con los Code Blocks de Squarespace, pero a nivel de página.
- Header y footer no deben ser editables desde el admin (son parte del tema).
- El código se despliega desde GitHub; el contenido se edita en producción. Un deploy no puede pisar contenido.

## Decisión

1. Modelo `Page` con: `title`, `slug` (único), `status` (`draft` | `published`), `blocks` (JSON), campos SEO (`meta_title`, `meta_description`, `og_image`, `noindex`, `canonical_url`, `schema_type`), `published_at`.
2. `blocks` es un arreglo ordenado de `{ type, data }`, editado con el campo **Builder** nativo de Filament. Cada tipo de bloque tiene:
   - una clase PHP que define su formulario (`app/Filament/Blocks/*`),
   - una vista Blade que lo renderiza (`resources/views/blocks/<type>.blade.php`).
3. Tipos iniciales: `html` (HTML libre de diseñadores, con `CodeEditor` de Filament), `hero`, `rich_text`, `cta`.
4. Una sola ruta pública captura los slugs (`/{slug?}`) y renderiza la página publicada dentro del layout del tema.
5. **Contenido en base de datos, código en Git.** Los deploys nunca tocan contenido. El respaldo del contenido son los backups de la base.

## Alternativas consideradas

| Opción | A favor | En contra |
|---|---|---|
| Plugin Filament Fabricator | Routing y layouts hechos | Depende de un plugin comunitario que va detrás de las versiones mayores de Filament; nuestro caso necesita poco de lo que ofrece |
| Páginas como vistas Blade en el repo | Cero CMS | Los diseñadores no pueden editar sin Git; cada cambio pasa por un deploy |
| Contenido en archivos (estilo Statamic) | Historial en Git | Conflictos entre deploys y ediciones en producción |
| **Builder nativo + modelo propio (elegida)** | Pocas piezas, todo nuestro, compatible con futuras versiones de Filament | Borradores, versiones y preview los construimos nosotros |

## Consecuencias

- Agregar un tipo de bloque = una clase + una vista + registrarlo en `App\Filament\Blocks\BlockRegistry`.
- El futuro pipeline Figma → deploy solo tiene que producir bloques con este formato.
- Pendiente (WP-04): tabla `page_versions`, flujo borrador → publicado por rol, preview con URL firmada.
- Revisar si: aparecen colecciones con estructura propia (ubicaciones, servicios, posts). Esas van como modelos propios, no como páginas.
