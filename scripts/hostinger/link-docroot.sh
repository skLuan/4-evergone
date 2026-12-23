#!/usr/bin/env bash
#
# Publica el public/ de Laravel dentro de un docroot de Hostinger SIN reemplazarlo (ADR-0022).
#
#   bash scripts/hostinger/link-docroot.sh <app>/public <docroot> [nombres a conservar...]
#
# Hostinger solo sirve subdominios desde carpetas dentro de public_html, así que public_html no
# puede ser un symlink a la app de producción: se llevaría a staging por delante. El docroot sigue
# siendo una carpeta real y cada entrada de public/ se enlaza dentro:
#
#   public_html/index.php  -> <app>/public/index.php   (PHP resuelve el enlace: __DIR__ es <app>/public)
#   public_html/build      -> <app>/public/build
#   public_html/.htaccess     copia marcada como gestionada
#   public_html/staging       se conserva
#
# Lo que había en el docroot y no es nuestro se mueve a <app>/storage/app/docroot-backup/<fecha>/,
# fuera del alcance de la web. Se puede correr las veces que haga falta.
# Adaptado de skLuan/thelamb.studio-web. Pruebas: tests/Feature/LinkDocrootScriptTest.php

set -euo pipefail

if [ $# -lt 2 ]; then
    echo "usage: $0 <app>/public <docroot> [names to keep...]" >&2
    exit 64
fi

src="$(cd "$1" && pwd -P)"
# La carpeta la crea hPanel. Si no existe, la ruta está mal: crearla escondería el error.
[ -d "$2" ] || { echo "Docroot $2 does not exist. Create the site or subdomain in hPanel first." >&2; exit 1; }
docroot="$(cd "$2" && pwd -P)"
shift 2

# Validación de SSL, CGI de Hostinger y staging: siempre se conservan.
keep=(".well-known" "cgi-bin" "staging" "$@")
marker="# 4-evergone:managed-by-deploy"
backup_root="$(dirname "$src")/storage/app/docroot-backup"
backup=""

# El hosting de staging lo comparten otros sitios: una ruta equivocada no puede tocar los suyos.
if [ -f "$(dirname "$docroot")/artisan" ]; then
    echo "Docroot $docroot is the public folder of a Laravel app. Refusing to touch it." >&2
    exit 1
fi
if [ -L "$docroot/index.php" ] && [ "$(readlink "$docroot/index.php")" != "$src/index.php" ]; then
    echo "Docroot $docroot already serves another app: $(readlink "$docroot/index.php"). Refusing to touch it." >&2
    exit 1
fi

is_kept() {
    local name="$1" k
    for k in "${keep[@]}"; do
        [ "$k" = "$name" ] && return 0
    done
    return 1
}

move_to_backup() {
    if [ -z "$backup" ]; then
        backup="$backup_root/$(date +%Y%m%d-%H%M%S)"
        mkdir -p "$backup"
        echo "Previous docroot files moved to $backup"
    fi
    mv "$1" "$backup/"
}

shopt -s dotglob nullglob

# 1. Apartar lo que no es nuestro.
for entry in "$docroot"/*; do
    name="$(basename "$entry")"
    is_kept "$name" && continue
    [ -L "$entry" ] && continue
    [ "$name" = ".htaccess" ] && grep -qF "$marker" "$entry" && continue
    move_to_backup "$entry"
done

# 2. Enlazar cada entrada de public/. El .htaccess se copia: hPanel puede querer editarlo.
for entry in "$src"/*; do
    name="$(basename "$entry")"
    if is_kept "$name"; then
        echo "Warning: public/$name has the name of a kept docroot entry; not linked." >&2
        continue
    fi
    if [ "$name" = ".htaccess" ]; then
        { echo "$marker"; cat "$entry"; } > "$docroot/.htaccess.tmp"
        mv -f "$docroot/.htaccess.tmp" "$docroot/.htaccess"
        continue
    fi
    ln -sfn "$entry" "$docroot/$name"
done

# 3. Quitar los enlaces a archivos que ya no existen en public/.
for entry in "$docroot"/*; do
    [ -L "$entry" ] || continue
    case "$(readlink "$entry")" in
        "$src"/*) [ -e "$entry" ] || rm -f "$entry" ;;
    esac
done

echo "Docroot $docroot linked to $src"
