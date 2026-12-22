# ADR-0020: Datos del negocio editables en el panel y usados como etiquetas

- **Estado:** Aceptado · pendiente de implementar (WP-17)
- **Fecha:** 2026-12-22
- **Decide:** Lamb
- **Al implementarlo:** cambia la regla 1 de `AGENTS.md` (el teléfono sale de este módulo, no de `config('site.phone')`) y define las etiquetas que usa ADR-0018.

## Contexto

- Teléfono, email, dirección, horario, licencia, redes y aviso de SMS viven en `config/site.php`. Cambiar el horario del sábado pide un deploy, y ese dato sigue pendiente del cliente.
- Los mismos datos salen en header, footer, bloques, correos y, con WP-05, en el JSON-LD que lee Google. Tienen que coincidir en todas partes.
- Algunas páginas ya tienen el teléfono, el email y la licencia **escritos a mano** en su contenido (Contact, por ejemplo). Cambiar la configuración no las cambia.

## Decisión

**Un módulo *Business info* guarda los datos una sola vez. Todo el sitio los lee de ahí, y en cualquier texto se insertan con una etiqueta.**

### Qué se edita

| Grupo | Datos | Etiquetas |
|---|---|---|
| **Contact** | Teléfono, email | `{{phone}}` `{{phone_link}}` `{{email}}` `{{email_link}}` |
| **Location** | Dirección, área de servicio | `{{address}}` `{{service_area}}` |
| **Hours** | Días, apertura y cierre | `{{hours}}` |
| **Company** | Nombre, frase, licencia | `{{business_name}}` `{{tagline}}` `{{license}}` |
| **Legal** | Aviso de SMS | `{{sms_notice}}` |
| **Social** | Facebook, Instagram, LinkedIn | `{{facebook_url}}` `{{instagram_url}}` `{{linkedin_url}}` |
| **Custom** | Los que hagan falta: "200+ properties", un segundo teléfono | La que se elija, por ejemplo `{{properties_managed}}` |

- El teléfono se escribe **una vez**; el formato visible y el enlace `tel:` se calculan solos. Igual el horario y su texto.
- `{{year}}` también existe y es automática.
- Junto a cada dato: su etiqueta, un botón para copiarla y **Used in**, con las páginas donde aparece.

### Dónde funcionan las etiquetas
- En los textos y enlaces de todos los bloques, en header y footer, y en título y descripción SEO.
- El editor tiene un botón **Insert business info**, y el preview muestra el valor real.
- Es una lista cerrada con reemplazo de texto: **no se ejecuta Blade ni PHP**. El valor se inserta como texto, así que no puede meter HTML.
- No se reemplazan dentro de `<style>` ni `<script>`: ahí `{{ }}` puede ser código.
- Una etiqueta que no existe queda como texto y el editor avisa.

### Guardar y publicar
- **Solo un admin edita.** Los diseñadores ven los datos y copian etiquetas.
- A diferencia de las páginas, **guardar cambia el sitio al momento**. Antes se confirma, viendo el valor anterior, el nuevo y en cuántas páginas sale.
- Queda en un historial con autor, y se puede restaurar.
- No se puede dejar vacío el teléfono, el email, la licencia ni el aviso de SMS. Un dato propio no se borra mientras se use.

### Datos escritos a mano
- **Find hard-coded values** busca en las páginas el valor escrito a mano y ofrece cambiarlo por la etiqueta en las que se marquen. El cambio queda en borrador (ADR-0014).
- Si cambia el teléfono y quedan páginas con el viejo, el panel lo avisa.

### Por dentro
- Tabla `business_info` (`key`, `type`, `value`, `label`) y su historial.
- `config/site.php` queda como **valor inicial**: si un dato no está en la base, sale el de Git. Un deploy no pisa lo editado.
- Una sola clase, `App\Support\BusinessInfo`, la usan vistas, correos, JSON-LD y etiquetas. Reemplaza las lecturas de `config('site.*')` de estos datos. No se modifica la configuración de Laravel en marcha: los procesos de la cola se quedarían con el valor viejo.
- Guardar limpia la caché de todas las páginas (WP-05).

### Qué no va aquí
- Menú y enlaces del footer: están en su HTML (ADR-0018).
- Colores y tipografías: ADR-0016.
- Contraseñas, claves de API y SMTP: siguen en `.env` (regla 10).

## Alternativas consideradas

| Opción | Complejidad | A favor | En contra |
|---|---|---|---|
| Seguir en `config/site.php` | Ninguna | Historial en Git | Cada cambio es un deploy |
| Campos fijos sin etiquetas | Baja | Simple | No llega al HTML de los diseñadores, donde se escriben a mano |
| Plugin de settings de Filament | Baja | Formulario casi hecho | Otra dependencia, y faltan etiquetas, historial y "Used in" |
| Con borrador y publicación, como las páginas | Alta | Mismo flujo | Demasiado para cambiar un horario; confirmar alcanza |
| **Módulo propio con etiquetas (elegida)** | Media | Un dato, un lugar | Hay que enseñar a usar las etiquetas |

## Consecuencias

- Cambiar teléfono u horario toma segundos y llega igual al sitio, los correos y Google.
- Las etiquetas deben existir **antes** de que los diseñadores rehagan las páginas; si no, los datos quedan escritos a mano otra vez.
- El brief cambia: la IA debe usar `<a href="{{phone_link}}">{{phone}}</a>` y nunca el número.
- Un error aquí se ve en todo el sitio al instante. Por eso solo edita el admin, con confirmación e historial.
- Los enlaces de los bloques hoy validan la URL: deben aceptar las etiquetas de enlace.
- Los datos editados no están en Git: dependen del backup de la base.
- El horario y la dirección también están en Google Business Profile. Este módulo no lo actualiza; el panel lo recuerda al cambiarlos.
- Revisar si: hay varias oficinas con teléfono y dirección propios. Serían un modelo `Location`, no más etiquetas.
