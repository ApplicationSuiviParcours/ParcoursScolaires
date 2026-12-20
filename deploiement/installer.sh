#!/usr/bin/env bash
# Met à jour GEST'PARC sur le serveur. À lancer depuis le dossier de la nouvelle version, décompressé à côté du site.
#
#   bash deploiement/installer.sh verifier  /chemin/du/site              contrôle, sans rien modifier
#   bash deploiement/installer.sh doublons  /chemin/du/site [numéros]    élèves inscrits deux fois ; garde les inscriptions données
#   bash deploiement/installer.sh repeter   /chemin/du/site base_vide    essaie la mise à jour sur une copie de la base
#   bash deploiement/installer.sh installer /chemin/du/site              sauvegarde puis installe
#   bash deploiement/installer.sh revenir   /chemin/du/site              remet l'ancienne version et l'ancienne base
#   bash deploiement/installer.sh restaurer /chemin/du/site [jour]       remet la base et les fichiers d'une sauvegarde quotidienne (2026-12-31)
#
# PHP=/chemin/vers/php bash …   pour choisir un autre PHP que celui par défaut.
set -Eeuo pipefail
umask 022

ACTION=${1:-aide}
SITE=${2:-}
PHP=${PHP:-php}
NOUVEAU=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd -P)
SAUVEGARDES=${SAUVEGARDES:-$HOME/sauvegardes-gestparc}

dire() { printf '\n== %s\n' "$*"; }
stop() { printf '\nARRÊT : %s\n' "$*" >&2; exit 1; }
aide() { sed -n '2,11p' "$NOUVEAU/deploiement/installer.sh" | sed 's/^# \{0,1\}//'; exit 1; }

case $ACTION in verifier | doublons | repeter | installer | revenir | restaurer) ;; *) aide ;; esac
[[ $SITE == /* ]] || stop "donnez le chemin complet du site, par exemple /home/moi/gestparc"
SITE=$(cd "$SITE" 2>/dev/null && pwd -P) || stop "dossier introuvable : $2"
[[ -f $SITE/artisan && -f $SITE/public/index.php && -f $SITE/.env ]] || stop "$SITE n'est pas le dossier de GEST'PARC (il doit contenir artisan, .env et public/index.php)"

version=$("$PHP" -r 'echo PHP_VERSION_ID;') || stop "PHP introuvable : $PHP"
((version >= 80401)) || stop "PHP $("$PHP" -r 'echo PHP_VERSION;') : il faut PHP 8.4.1 ou plus récent. Si le serveur en propose un, indiquez-le : PHP=/chemin/vers/php8.4 bash …"

CNF=$(mktemp); chmod 600 "$CNF"; trap 'rm -f "$CNF"' EXIT
"$PHP" "$NOUVEAU/deploiement/outils.php" cnf "$SITE" >"$CNF"
BASE=$("$PHP" "$NOUVEAU/deploiement/outils.php" valeur "$SITE" DB_DATABASE)
ADRESSE=$("$PHP" "$NOUVEAU/deploiement/outils.php" valeur "$SITE" APP_URL)
CLIENT=$(command -v mariadb || command -v mysql) || stop "commande mysql introuvable"
DUMP=$(command -v mariadb-dump || command -v mysqldump) || stop "commande mysqldump introuvable"
sql() { "$CLIENT" --defaults-extra-file="$CNF" "$@"; }

# artisan de la nouvelle version, avec les réglages du site
artisan() { (cd "$NOUVEAU" && "$PHP" artisan "$@"); }

preparer_env() {
    cp -p "$SITE/.env" "$NOUVEAU/.env"
    rm -f "$NOUVEAU"/bootstrap/cache/*.php
}

sauver_base() { # fichier
    local options=(--defaults-extra-file="$CNF" --single-transaction --triggers --no-tablespaces)
    (umask 077; "$DUMP" "${options[@]}" "$BASE" >"$1") || return 1
    tail -n 1 "$1" | grep -q 'Dump completed' || return 1
    [[ $(grep -c '^CREATE TABLE' "$1") -eq $(sql -N -e "select count(*) from information_schema.tables where table_schema='$BASE' and table_type='BASE TABLE'") ]]
}

restaurer_base() { # fichier : vide la base, puis recharge la sauvegarde
    local tables
    tail -n 1 "$1" | grep -q 'Dump completed' || { echo "Sauvegarde incomplète : $1" >&2; return 1; }
    tables=$(sql -N -e "select concat('drop table \`', table_name, '\`;') from information_schema.tables where table_schema='$BASE' and table_type='BASE TABLE'")
    { echo 'set foreign_key_checks=0;'; echo "$tables"; } | sql "$BASE" && sql "$BASE" <"$1"
}

fermer() { printf '{"except":[],"redirect":null,"retry":60,"refresh":null,"secret":null,"status":503,"template":null}' >"$1/storage/framework/down"; }
ouvrir() { rm -f "$1/storage/framework/down" "$1/storage/framework/maintenance.php"; }

verifier() {
    local pb=0 web libre
    dire "Contrôle de $SITE (rien n'est modifié)"
    echo "  OK       PHP $("$PHP" -r 'echo PHP_VERSION;') en ligne de commande"
    "$PHP" "$NOUVEAU/deploiement/outils.php" controle "$SITE" || pb=1

    web=$(curl -sI --max-time 20 "$ADRESSE/login" 2>/dev/null | tr -d '\r' | sed -n 's#^[Xx]-[Pp]owered-[Bb]y: PHP/##p' || true)
    if [[ -z $web ]]; then echo "  À VOIR   version PHP du site web inconnue : vérifiez chez votre hébergeur qu'elle est en 8.4 ou plus"
    elif [[ $(printf '%s\n8.4.1\n' "$web" | sort -V | head -1) != 8.4.1 ]]; then echo "  BLOQUANT le site web tourne en PHP $web : passez-le en PHP 8.4 chez votre hébergeur"; pb=1
    else echo "  OK       PHP $web pour le site web"; fi

    [[ $(stat -c %d "$NOUVEAU") == $(stat -c %d "$(dirname "$SITE")") ]] && echo "  OK       nouvelle version sur le même disque" || { echo "  BLOQUANT décompressez la nouvelle version dans $(dirname "$SITE")"; pb=1; }
    [[ -w $(dirname "$SITE") && -w $SITE/storage/framework ]] && echo "  OK       droits d'écriture" || { echo "  BLOQUANT ce compte ne peut pas écrire dans $(dirname "$SITE") ou $SITE/storage"; pb=1; }
    libre=$(df -Pm "$(dirname "$SITE")" | awk 'NR==2{print $4}')
    ((libre > 1000)) && echo "  OK       $libre Mo libres" || { echo "  BLOQUANT seulement $libre Mo libres : il en faut 1000"; pb=1; }
    return $pb
}

repeter() {
    local copie=$1 fichier
    [[ $copie =~ ^[A-Za-z0-9_]+$ && $copie != "$BASE" ]] || stop "donnez le nom d'une autre base, vide"
    [[ $(sql -N -e "select count(*) from information_schema.tables where table_schema='$copie'") == 0 ]] || stop "la base $copie n'est pas vide"
    sql "$copie" -e 'select 1' >/dev/null || stop "l'utilisateur du site n'a pas accès à la base $copie"
    mkdir -p "$SAUVEGARDES"; chmod 700 "$SAUVEGARDES"
    fichier=$SAUVEGARDES/repetition-$(date +%F-%H%M%S).sql
    dire "Copie de la base dans $copie"
    sauver_base "$fichier" || stop "la copie de la base a échoué"
    sql "$copie" <"$fichier"
    preparer_env
    dire "Mise à jour de la copie"
    DB_DATABASE=$copie artisan migrate --force || stop "la mise à jour échoue sur la copie. Votre site n'a pas été touché : envoyez le message ci-dessus."
    dire "Moyennes de bulletins qui changeraient"
    DB_DATABASE=$copie artisan bulletins:recalculer
    dire "Répétition réussie. Le site n'a pas été touché. Vous pouvez vider la base $copie."
}

installer() {
    local jour ancien fichier etape=preparation reponse proprietaire neuf=$NOUVEAU
    verifier || stop "corrigez les points BLOQUANT ci-dessus, puis relancez"
    jour=$(date +%F-%H%M%S)
    ancien=$SITE.ancien-$jour
    fichier=$SAUVEGARDES/base-$jour.sql
    read -r -p $'\nLe site sera fermé quelques minutes. Tapez INSTALLER pour continuer : ' reponse
    [[ $reponse == INSTALLER ]] || stop "rien n'a été fait"
    mkdir -p "$SAUVEGARDES"; chmod 700 "$SAUVEGARDES"

    annuler() {
        trap - ERR INT TERM
        echo "La mise à jour a échoué à l'étape « $etape ». Retour à l'ancienne version…" >&2
        case $etape in
            base) restaurer_base "$fichier" || stop "LA BASE N'A PAS PU ÊTRE REMISE. Le site reste fermé. Sauvegarde : $fichier" ;;
            bascule) [[ -d $ancien ]] && { [[ ! -e $SITE ]] || mv "$SITE" "$neuf"; mv "$ancien" "$SITE"; }
                restaurer_base "$fichier" || stop "LA BASE N'A PAS PU ÊTRE REMISE. Le site reste fermé. Sauvegarde : $fichier" ;;
        esac
        ouvrir "$SITE"
        stop "ancienne version rétablie, site rouvert. Sauvegarde : $fichier"
    }
    trap annuler ERR INT TERM

    dire "Fermeture du site et sauvegarde"
    fermer "$SITE"
    sauver_base "$fichier"
    echo "Sauvegarde : $fichier"

    dire "Reprise des réglages, photos et fichiers"
    preparer_env
    rm -rf "${NOUVEAU:?}/storage"
    cp -a "$SITE/storage" "$NOUVEAU/storage"
    mkdir -p "$NOUVEAU"/storage/app/private/cours "$NOUVEAU"/storage/app/public "$NOUVEAU"/storage/framework/{cache/data,sessions,views} "$NOUVEAU"/storage/logs
    find "$NOUVEAU/storage/framework/views" -name '*.php' -delete
    # Fichiers ajoutés sur le serveur (vidéos, validation du certificat…) ; le .htaccess du serveur est gardé, il peut choisir la version de PHP.
    (cd "$SITE/public" && find . -mindepth 1 -maxdepth 1 ! -name build ! -name storage ! -name index.php ! -name .user.ini -exec cp -an {} "$NOUVEAU/public/" \;)
    cp -p "$SITE/public/.htaccess" "$NOUVEAU/public/.htaccess" 2>/dev/null || true
    ln -sfn ../storage/app/public "$NOUVEAU/public/storage"
    proprietaire=$(stat -c %U:%G "$SITE/artisan")
    if [[ $(id -u) == 0 ]]; then
        chown -R "$proprietaire" "$NOUVEAU"
        chown -R --reference="$SITE/storage" "$NOUVEAU/storage"
        chown -R --reference="$SITE/bootstrap/cache" "$NOUVEAU/bootstrap/cache"
    fi
    chmod --reference="$SITE/bootstrap/cache" "$NOUVEAU/bootstrap/cache" 2>/dev/null || true
    chmod --reference="$SITE/storage/framework" "$NOUVEAU/storage/app/private" "$NOUVEAU/storage/app/private/cours" 2>/dev/null || true
    if command -v chcon >/dev/null && [[ $(stat -c %C "$SITE" 2>/dev/null) == *:* ]]; then
        chcon -R --reference="$SITE/artisan" "$NOUVEAU" 2>/dev/null || true
        chcon -R --reference="$SITE/storage/framework" "$NOUVEAU/storage" "$NOUVEAU/bootstrap/cache" 2>/dev/null || true
    fi

    etape=base
    dire "Mise à jour de la base"
    artisan migrate --force

    etape=bascule
    dire "Mise en place de la nouvelle version"
    cd "$(dirname "$SITE")"
    mv "$SITE" "$ancien"
    mv "$NOUVEAU" "$SITE"
    NOUVEAU=$SITE
    artisan optimize:clear >/dev/null
    [[ $(id -u) != 0 ]] || chown -R --reference="$ancien/storage" "$SITE/storage"
    printf '%s\n%s\n' "$ancien" "$fichier" >"$SAUVEGARDES/derniere-installation"
    trap - ERR INT TERM
    ouvrir "$SITE"

    dire "Vérification de l'adresse publique"
    reponse=$(curl -s -o /dev/null --max-time 30 -w '%{http_code}' "$ADRESSE/login" || true)
    if [[ $reponse == 200 ]]; then echo "$ADRESSE/login répond normalement."
    else echo "ATTENTION : $ADRESSE/login répond « $reponse ». Regardez $SITE/storage/logs/laravel.log, ou revenez en arrière : bash $SITE/deploiement/installer.sh revenir $SITE"; fi
    dire "Terminé. Ancienne version gardée : $ancien"
    echo "Suite : mots de passe, super administrateur et tâche planifiée (voir le guide)."
}

revenir() {
    local ancien fichier reponse echec
    [[ -f $SAUVEGARDES/derniere-installation ]] || stop "aucune installation à annuler"
    { read -r ancien; read -r fichier; } <"$SAUVEGARDES/derniere-installation"
    [[ -d $ancien && -f $fichier && $ancien == "$SITE".ancien-* ]] || stop "ancienne version ou sauvegarde introuvable : $ancien, $fichier"
    echo "Tout ce qui a été saisi depuis l'installation (notes, paiements, absences…) disparaîtra du site."
    read -r -p "Tapez REVENIR pour continuer : " reponse
    [[ $reponse == REVENIR ]] || stop "rien n'a été fait"
    fermer "$SITE"
    echec=$SAUVEGARDES/base-avant-retour-$(date +%F-%H%M%S).sql
    sauver_base "$echec" || { ouvrir "$SITE"; stop "la base actuelle n'a pas pu être sauvegardée : rien n'a été changé"; }
    restaurer_base "$fichier" || stop "LA BASE N'A PAS PU ÊTRE REMISE. Le site reste fermé. Sauvegardes : $fichier et $echec"
    cd "$(dirname "$SITE")"
    mv "$SITE" "$SITE.retiree-$(date +%F-%H%M%S)"
    mv "$ancien" "$SITE"
    ouvrir "$SITE"
    rm -f "$SAUVEGARDES/derniere-installation"
    dire "Ancienne version et ancienne base rétablies. Les données saisies entre-temps sont dans $echec"
}

restaurer() {
    local jour=$1 dossier source base reponse marque partie
    dossier=${QUOTIDIENNES:-$("$PHP" -r '$e = json_decode((string) @file_get_contents($argv[1]), true); echo isset($e["dossier"]) ? dirname($e["dossier"]) : "";' "$SITE/storage/app/etat-sauvegarde.json")}
    dossier=${dossier:-$SAUVEGARDES/quotidiennes}
    [[ -d $dossier ]] || stop "dossier des sauvegardes introuvable : $dossier (indiquez-le : QUOTIDIENNES=/chemin bash …)"
    if [[ -z $jour ]]; then
        dire "Sauvegardes disponibles dans $dossier"
        (cd "$dossier" && ls -d ????-??-?? 2>/dev/null) || echo "aucune"
        return
    fi
    source=$dossier/$jour
    [[ $jour =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ && -f $source/base.sql.gz ]] || stop "pas de sauvegarde pour le jour $jour dans $dossier"
    gzip -t "$source/base.sql.gz" || stop "la sauvegarde du $jour est abîmée : rien n'a été changé"
    echo "Tout ce qui a été saisi depuis le $jour (notes, paiements, absences…) disparaîtra du site."
    read -r -p "Tapez RESTAURER pour continuer : " reponse
    [[ $reponse == RESTAURER ]] || stop "rien n'a été fait"
    marque=avant-restauration-$(date +%F-%H%M%S)
    mkdir -p "$SAUVEGARDES"; chmod 700 "$SAUVEGARDES"
    fermer "$SITE"
    sauver_base "$SAUVEGARDES/base-$marque.sql" || { ouvrir "$SITE"; stop "la base actuelle n'a pas pu être sauvegardée : rien n'a été changé"; }
    base=$SAUVEGARDES/.restauration.sql
    (umask 077; gzip -dc "$source/base.sql.gz" >"$base")
    if ! restaurer_base "$base"; then
        rm -f "$base"
        restaurer_base "$SAUVEGARDES/base-$marque.sql" || stop "LA BASE N'A PAS PU ÊTRE REMISE. Le site reste fermé. Sauvegarde : $SAUVEGARDES/base-$marque.sql"
        ouvrir "$SITE"; stop "la sauvegarde du $jour n'a pas pu être chargée : la base actuelle a été remise"
    fi
    rm -f "$base"
    for partie in public private; do
        [[ -d $source/fichiers/$partie ]] || continue
        cp -r --preserve=timestamps "$source/fichiers/$partie" "$SITE/storage/app/$partie.nouveau"
        chmod -R u+rwX,go+rX "$SITE/storage/app/$partie.nouveau"
        [[ $(id -u) != 0 ]] || chown -R --reference="$SITE/storage/app" "$SITE/storage/app/$partie.nouveau"
        [[ ! -e $SITE/storage/app/$partie ]] || mv "$SITE/storage/app/$partie" "$SITE/storage/app/$partie.$marque"
        mv "$SITE/storage/app/$partie.nouveau" "$SITE/storage/app/$partie"
    done
    ouvrir "$SITE"
    dire "Sauvegarde du $jour remise en place"
    echo "L'état d'avant est gardé : $SAUVEGARDES/base-$marque.sql et $SITE/storage/app/*.$marque"
}

case $ACTION in
    verifier) if verifier; then dire "Tout est prêt."; else stop "corrigez les points BLOQUANT ci-dessus"; fi ;;
    doublons) preparer_env; shift 2; gardes=(); for n in "$@"; do gardes+=("--garder=$n"); done; artisan inscriptions:doublons "${gardes[@]}" ;;
    repeter) repeter "${3:-}" ;;
    installer) [[ $NOUVEAU != "$SITE" ]] || stop "lancez ce script depuis le dossier de la nouvelle version, pas depuis le site"; installer ;;
    revenir) revenir ;;
    restaurer) restaurer "${3:-}" ;;
esac
