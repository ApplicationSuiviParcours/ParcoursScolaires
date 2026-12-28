# Mettre GEST'PARC à jour sur le serveur

Ce guide s'adresse à la personne qui a accès au serveur de gestparc.itmaster-africa.com.
Prévoyez une heure, un soir ou un week-end. Le site n'est fermé que quelques minutes, à l'étape 5.

## Avant de commencer

**À savoir avant de choisir la date**

- Après la mise à jour :
  - les **élèves** entrent dans l'application **GEST'PARC Élèves** en scannant le QR code de leur carte scolaire, ou avec leur matricule et leur date de naissance (pas de mot de passe) ;
  - les **parents** entrent dans l'application **GEST'PARC Parents** avec leur numéro de téléphone et un mot de passe provisoire, à changer à la première connexion ;
  - les **enseignants** passent par le site, avec leur e-mail et un mot de passe provisoire.
- Le site ne sert plus qu'au personnel. Les **enseignants** s'y connectent avec leur **adresse e-mail** sur `/enseignant/login`, l'administration sur `/admin/login` (adresse à ne pas diffuser). Élèves et parents passent par leur application mobile ; les enseignants n'ont plus d'application.
- L'adresse principale (`/`) devient le **site de présentation** de GEST'PARC, avec la page « Demander une démo ».
- L'ancienne application mobile **ne pourra plus se connecter**. Les deux nouvelles (Élèves et Parents) doivent être prêtes à distribuer le même jour.
- Le site doit passer de PHP 8.3 à **PHP 8.4** (étape 1).

**Ce qu'il vous faut**

- un accès au serveur en ligne de commande (SSH, ou « Terminal » dans cPanel ou Plesk) ;
- le fichier `gestparc-….tar.gz` et son fichier `.sha256` ;
- une deuxième base de données **vide**, accessible au même utilisateur que la base du site, pour la répétition.

Dans les exemples, le site est dans `/home/moi/gestparc`. Remplacez par votre dossier : celui qui contient `artisan` et `.env`.

## 1. Passer en PHP 8.4

Dans le panneau de l'hébergeur (cPanel : « MultiPHP Manager » ; Plesk : « Paramètres PHP »), choisissez PHP 8.4 pour le site. Ouvrez ensuite le site pour vérifier qu'il s'affiche toujours. Si ce n'est pas le cas, remettez PHP 8.3 et refaites ce changement juste avant l'étape 5.

Réglez aussi `upload_max_filesize` à `20M` et `post_max_size` à `24M`, pour les cours en PDF.

Vérifiez la ligne de commande avec `php -v`. Si elle montre une version plus ancienne, cherchez PHP 8.4 à l'un de ces endroits :

| Serveur | Chemin |
|---|---|
| cPanel | `/opt/cpanel/ea-php84/root/usr/bin/php` |
| Plesk | `/opt/plesk/php/8.4/bin/php` |
| AlmaLinux avec le dépôt Remi | `/opt/remi/php84/root/usr/bin/php` |

Ajoutez alors ce chemin devant chaque commande d'installation : `PHP=/opt/cpanel/ea-php84/root/usr/bin/php bash …`

## 2. Envoyer la nouvelle version

Déposez les deux fichiers **à côté** du dossier du site (ici `/home/moi`), jamais dedans, puis :

```bash
cd /home/moi
sha256sum -c gestparc-*.tar.gz.sha256
tar -xzf gestparc-*.tar.gz
cd gestparc-20*/
```

La première commande doit répondre « OK » ou « Réussi ». Le site en ligne n'est pas touché.

## 3. Contrôler

```bash
bash deploiement/installer.sh verifier /home/moi/gestparc
```

Cette commande ne modifie rien. Corrigez chaque ligne `BLOQUANT`, puis relancez-la.

- **Réglages :** ils sont dans le fichier `.env` du site. Il faut `APP_ENV=production`, `APP_DEBUG=false` et `APP_URL=https://gestparc.itmaster-africa.com`. Ajoutez aussi :

```ini
# Cookies envoyés seulement en https
SESSION_SECURE_COOKIE=true

# Site de présentation (un champ vide n'est pas affiché)
SITE_EMAIL=
SITE_TELEPHONE="06 705 4207 / 067746860"
SITE_WHATSAPP=067746860
SITE_INDICATIF=242
SITE_EDITEUR=
SITE_FORME_JURIDIQUE=
SITE_IMMATRICULATION=
SITE_ADRESSE=
SITE_RESPONSABLE_PUBLICATION=
SITE_HEBERGEUR=
SITE_LIEU_DONNEES=
```

  `SITE_EMAIL` reçoit les demandes de démo ; elles sont aussi listées dans l'espace super administrateur, page « Demandes de démo ».
- **Enseignants sans vraie adresse e-mail :** le contrôle les nomme. Après l'installation, corrigez leur fiche (Enseignants → Modifier) : l'adresse saisie devient leur identifiant sur le site.
- **Élèves inscrits deux fois :** affichez-les, choisissez la bonne classe de chacun avec l'école, puis donnez les numéros d'inscription à garder. Les autres sont désactivées, pas effacées.

```bash
bash deploiement/installer.sh doublons /home/moi/gestparc
bash deploiement/installer.sh doublons /home/moi/gestparc 1 11 21
```

## 4. Répéter sur une copie

```bash
bash deploiement/installer.sh repeter /home/moi/gestparc nom_de_la_base_vide
```

La mise à jour est essayée sur une copie des vraies données. Le site n'est pas touché. La commande montre aussi les moyennes de bulletins qui ne correspondent pas aux notes saisies.

Ne continuez que si elle finit par « Répétition réussie ».

## 5. Installer

```bash
bash deploiement/installer.sh installer /home/moi/gestparc
```

Le script ferme le site, sauvegarde la base dans `~/sauvegardes-gestparc`, reprend les photos et les réglages, met la base à jour, installe la nouvelle version et rouvre le site. **En cas d'échec, il remet tout seul l'ancienne version et l'ancienne base.**

L'ancien site est gardé dans un dossier `gestparc.ancien-…`. Supprimez-le après quelques semaines sans problème.

## 6. Juste après

```bash
cd /home/moi/gestparc
php artisan plateforme:super-admin
php artisan comptes:mots-de-passe-provisoires
```

1. La première commande crée le compte qui gère les écoles et les abonnements.
2. La seconde crée la liste des mots de passe provisoires des parents (identifiant : leur téléphone) et des enseignants (identifiant : leur e-mail) dans `storage/app/`. Distribuez-la, puis **supprimez ce fichier**. Chacun choisit son propre mot de passe à la première connexion. Les élèves n'en ont pas besoin. Vérifiez que chaque parent a un numéro de téléphone juste (8 chiffres au moins) et que chaque élève a sa date de naissance.
3. Connectez-vous en administrateur et complétez la fiche de l'école : nom, ville, pays, logo, préfixe des matricules.
4. Décidez avec l'école s'il faut corriger les anciens bulletins. Certains sont déjà publiés, leur moyenne et leur rang peuvent changer :

```bash
php artisan bulletins:recalculer               # montre seulement
php artisan bulletins:recalculer --appliquer   # corrige
```

5. Ajoutez la tâche planifiée (cPanel : « Tâches Cron »), toutes les minutes. Elle fait la **sauvegarde de chaque nuit**, envoie les e-mails de relance et les rappels, et publie les cours programmés. Sans elle, rien de tout cela ne se fait. Utilisez le même PHP 8.4 qu'à l'étape 1 :

```
* * * * * cd /home/moi/gestparc && php artisan schedule:run >/dev/null 2>&1
```

6. Faites tout de suite une première sauvegarde, pour vérifier qu'elle marche :

```bash
php artisan sauvegarde:creer
```

7. Publiez les deux applications mobiles, GEST'PARC Élèves et GEST'PARC Parents.

**À vérifier :** la page d'accueil et une demande de démo ; la connexion d'un administrateur (`/admin/login`), d'un enseignant (`/enseignant/login`), d'un parent et d'un élève (application mobile) ; une photo d'élève ; un bulletin ; un PDF de cours.

## Éditeur de documents (OnlyOffice)

Le menu « Documents » marche sans OnlyOffice (envoi, téléchargement, versions). Pour modifier les fichiers Word et Excel dans GEST'PARC, il faut OnlyOffice Docs (édition Community, gratuite) sur un serveur qui accepte Docker (VPS) : prévoir au moins 4 Go de mémoire et 2 cœurs. Un hébergement mutualisé simple ne suffit pas.

1. Sur le VPS, lancer le conteneur avec un secret long et aléatoire (le même que dans `.env`) :

   ```
   docker run -d --name gestparc-onlyoffice --restart unless-stopped -p 127.0.0.1:8080:80 \
     -e JWT_ENABLED=true -e JWT_SECRET='LE_SECRET' -e JWT_HEADER=Authorization \
     -v onlyoffice-donnees:/var/www/onlyoffice/Data -v onlyoffice-journaux:/var/log/onlyoffice \
     onlyoffice/documentserver
   ```

2. Le rendre accessible en https sur une adresse à lui (ex. `docs.mon-domaine.com`) par le serveur web du VPS, en renvoyant vers `127.0.0.1:8080`.
3. Dans le `.env` de GEST'PARC :

   ```
   ONLYOFFICE_URL=https://docs.mon-domaine.com
   ONLYOFFICE_URL_INTERNE=https://docs.mon-domaine.com
   ONLYOFFICE_URL_APPLICATION=
   ONLYOFFICE_SECRET=LE_SECRET
   ```

   `ONLYOFFICE_URL_APPLICATION` reste vide si OnlyOffice joint GEST'PARC par son adresse publique.
4. Contrôler : `https://docs.mon-domaine.com/healthcheck` répond `true`, puis créer un document dans « Documents », l'ouvrir, taper un mot, fermer l'onglet : une dizaine de secondes plus tard, la fiche du document indique « version 2 ».

## Revenir en arrière

```bash
bash /home/moi/gestparc/deploiement/installer.sh revenir /home/moi/gestparc
```

L'ancienne version et l'ancienne base reviennent. **Tout ce qui a été saisi depuis l'installation disparaît du site**, mais reste dans une sauvegarde. Ne l'utilisez donc que dans les premières heures.

## Sauvegardes de chaque nuit

À 2 h, la base et les fichiers (cours, logos, photos) sont copiés dans `sauvegardes-gestparc/quotidiennes/`, dans le dossier personnel du compte. Elles sont gardées 30 jours. Le super administrateur voit la date de la dernière sauvegarde sur la page « Établissements » ; le message devient rouge si elle manque ou si elle échoue.

**Ces copies sont sur le même serveur que le site.** Une panne du disque emporterait tout. Téléchargez la plus récente au moins une fois par semaine sur un autre ordinateur ou un disque externe, et gardez-la en lieu sûr : elle contient les données des élèves.

Pour revenir à une sauvegarde :

```bash
bash deploiement/installer.sh restaurer /home/moi/gestparc               # liste les jours disponibles
bash deploiement/installer.sh restaurer /home/moi/gestparc 2026-12-31    # remet ce jour-là
```

L'état d'avant la restauration est gardé lui aussi. Réglages possibles dans `.env` : `SAUVEGARDES_DOSSIER` (un autre disque, par exemple), `SAUVEGARDES_JOURS`.

## En cas de problème

- **Page blanche ou erreur 500 :** lisez la fin de `storage/logs/laravel.log`. La cause la plus courante est un site resté en PHP 8.3.
- **L'ancienne version s'affiche encore :** redémarrez PHP depuis le panneau de l'hébergeur.
- **« Photo introuvable » :** vérifiez que `public/storage` existe ; sinon, lancez `php artisan storage:link`.
