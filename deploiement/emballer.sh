#!/usr/bin/env bash
# Fabrique l'archive à envoyer sur le serveur, à partir de ce qui est enregistré dans Git. Usage : bash deploiement/emballer.sh <dossier de sortie>
set -Eeuo pipefail
RACINE=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)
SORTIE=$(mkdir -p "${1:?dossier de sortie}" && cd "$1" && pwd -P)
NOM=gestparc-$(date +%F)-$(git -C "$RACINE" rev-parse --short HEAD)
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
mkdir "$T/$NOM"
git -C "$RACINE" archive HEAD | tar -x -C "$T/$NOM"
cd "$T/$NOM"
composer install --no-interaction --no-progress --quiet --no-scripts
cp -a "$RACINE/node_modules/." node_modules 2>/dev/null || npm ci --silent
npx vite build >"$T/vite.log" 2>&1 || { cat "$T/vite.log"; exit 1; }
composer install --no-interaction --no-progress --quiet --no-dev --optimize-autoloader --no-scripts
# Rien de tout cela ne sert au site : outils de développement, notes internes, vidéos de présentation.
rm -rf node_modules tests docs scripts public/Videos public/screenshot*.png stubs package*.json vite.config.js postcss.config.js tailwind.config.js phpunit.xml \
    ./*.ps1 ./*.bat TODO*.md MAIL_FIX.md API_TESTING_GUIDE.md TEST_API_EXACT_POSTMAN.json fix_*.php replace_*.php test_*.php .editorconfig .gitattributes .vscode
rm -f bootstrap/cache/*.php .env
cd "$T"
tar -czf "$SORTIE/$NOM.tar.gz" "$NOM"
cd "$SORTIE" && sha256sum "$NOM.tar.gz" >"$NOM.tar.gz.sha256"
ls -lh "$SORTIE/$NOM.tar.gz"
