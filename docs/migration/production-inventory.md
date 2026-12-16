# Inventario del sitio en producción (Squarespace)

Captura del **16 de diciembre de 2026** de https://www.4-evergone.com. El texto de las páginas sembradas en este repo es **un borrador parafraseado** a partir de esta captura: el texto exacto se toma del export XML de Squarespace en WP-09.

## URLs (sitemap.xml)

| URL actual | Slug nuevo | Acción |
|---|---|---|
| /home | `/` (slug `home`) | 301 `/home` → `/` |
| /hoas-and-community | /hoas-and-community | Conservar |
| /hoas-and-community-1 | — | 301 → /hoas-and-community (duplicado) |
| /lawn-service | /lawn-service | Conservar |
| /fertilization | /fertilization | Conservar; retargetear a WPB + HOA |
| /pest-control | /pest-control | Conservar; hoy está `noindex` y sin meta → indexar con copy B2B |
| /about | /about | Conservar; hoy no tiene H1 |
| /contact | /contact | Conservar; agregar formulario real |
| /join-team | /join-team | Conservar; formulario de careers |
| /privacy-policy | /privacy-policy | Conservar (texto legal exacto del export) |
| /terms-conditions | /terms-conditions | Conservar; 301 `/terms-and-conditions` → aquí |
| /services | — | 301 → /lawn-service (era una carpeta de navegación) |
| /cart | — | 301 → / (Squarespace commerce, no se usa) |

También existió una página de Termites (tarea de Notion "Termites page", hecha). No aparece en el sitemap: confirmar si se conserva.

## Datos globales (header / footer)

- **Navegación:** HOA → /hoas-and-community · Services (Lawn Service, Fertilization, Pest Control) · Join the team → /join-team · Contact Us → /contact
- **Teléfono oficial:** (954) 514-7295 → `tel:+19545147295` (en producción varios enlaces usan `tel:9545147295`, sin +1)
- **Email:** info@4-evergone.com
- **Dirección:** 2255 Glades Rd Ste 324A, Boca Raton, FL 33431
- **Horario:** lunes a viernes 8am–6pm; sábado 8am–2pm (la página de contacto dice "Saturday 8am" sin hora de cierre, y lawn-service dice "Mon–Sat 8AM–6PM": **confirmar con el cliente**)
- **Licencia:** JB358897
- **Redes:** Facebook (profile.php?id=100089689880858), Instagram @4evergonellc, LinkedIn company/4-evergone-llc
- **Legal:** /privacy-policy, /terms-conditions
- **Aviso SMS:** el bloque de contacto incluye aviso de opt-out por SMS (STOP / HELP): conservarlo junto a los formularios.

## Cifras que se repiten (deben ser coherentes en todo el sitio)
15+ años en Palm Beach County · 200+ propiedades · 500+ hogares protegidos · 17 comunidades (en About dice 17+) · 4.7 en Google · "1 contract, 1 vendor".

## Problemas encontrados para corregir en la migración
- Placeholder "xx-xx%" en la FAQ de mosquitos (home, pest control, fertilization).
- Typos: "Stop Wating", "assement", "Bocan Raton", "on going", "Palm Beach Country/COuntry", "drough".
- FAQ de pest control dentro de la página de fertilización; encabezado "Lawn Care FAQ" vacío.
- Dos H1 en /lawn-service; ningún H1 en /about.
- CTAs que apuntan a WhatsApp (`wa.me/19545147295`) mezclados con /contact: definir un solo destino.
- Lista de área de servicio en la home incluye ciudades de Broward (Pembroke Pines, Miramar, Pompano…): recortar a Palm Beach County según la estrategia SEO.
- Referencias a "Boca Raton" en copy que debería apuntar a West Palm Beach / Palm Beach County.
- Imágenes sin texto alternativo; bloques de imagen duplicados.
- Enlaces de términos inconsistentes (/terms-conditions vs /terms-and-conditions).
