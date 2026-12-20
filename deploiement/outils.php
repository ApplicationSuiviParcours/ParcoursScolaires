<?php
// Aide du script d'installation. Usage : php outils.php <cnf|valeur|controle> <dossier du .env> [...]
[, $action, $site] = $argv;
require dirname(__DIR__) . '/vendor/autoload.php';

$env = Dotenv\Dotenv::parse(file_get_contents("$site/.env"));
$lire = fn (string $cle, string $defaut = '') => $env[$cle] ?? $defaut;

if ($action === 'valeur') {
    exit($lire($argv[3]));
}

if ($action === 'cnf') {
    $protege = fn (string $v) => '"' . addcslashes($v, "\\\"") . '"';
    echo "[client]\nuser=", $protege($lire('DB_USERNAME')), "\npassword=", $protege($lire('DB_PASSWORD')), "\n";
    echo $lire('DB_SOCKET') !== '' ? 'socket=' . $protege($lire('DB_SOCKET')) . "\n" : 'host=' . $protege($lire('DB_HOST', '127.0.0.1')) . "\nport=" . $lire('DB_PORT', '3306') . "\n";
    exit;
}

$erreurs = 0;
$bon = fn (string $t) => print("  OK       $t\n");
$avis = fn (string $t) => print("  À VOIR   $t\n");
$non = function (string $t) use (&$erreurs) { $erreurs++; echo "  BLOQUANT $t\n"; };

$manque = array_filter(['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'gd', 'iconv', 'mbstring', 'openssl', 'pdo_mysql', 'session', 'simplexml', 'tokenizer', 'xml', 'xmlreader', 'xmlwriter', 'zip', 'zlib'], fn ($e) => !extension_loaded($e));
$manque ? $non('Extensions PHP à activer : ' . implode(', ', $manque)) : $bon('Extensions PHP');

$lire('APP_KEY') !== '' ? $bon('Clé de l\'application présente') : $non('APP_KEY est vide dans .env');
$lire('APP_ENV') === 'production' ? $bon('APP_ENV=production') : $avis("APP_ENV vaut « {$lire('APP_ENV')} » : mettez production dans .env");
in_array(strtolower($lire('APP_DEBUG', 'false')), ['false', '0', ''], true) ? $bon('Affichage des erreurs techniques coupé') : $non('APP_DEBUG=true montre vos mots de passe en cas d\'erreur : mettez false dans .env');
str_starts_with($lire('APP_URL'), 'https://') ? $bon("Adresse {$lire('APP_URL')}") : $avis("APP_URL vaut « {$lire('APP_URL')} » : mettez l'adresse https du site, sinon les liens des e-mails seront faux");
$lire('DB_CONNECTION', 'mysql') === 'mysql' ? null : $non("Base « {$lire('DB_CONNECTION')} » : ce script ne gère que MySQL et MariaDB");
$avis("E-mails : envoi « {$lire('MAIL_MAILER', 'smtp')} » par {$lire('MAIL_HOST', '(non réglé)')}");

try {
    $dsn = 'mysql:dbname=' . $lire('DB_DATABASE') . ';charset=utf8mb4;' . ($lire('DB_SOCKET') !== '' ? "unix_socket={$lire('DB_SOCKET')}" : "host={$lire('DB_HOST', '127.0.0.1')};port={$lire('DB_PORT', '3306')}");
    $bdd = new PDO($dsn, $lire('DB_USERNAME'), $lire('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $version = $bdd->query('select version()')->fetchColumn();
    $minimum = str_contains(strtolower($version), 'mariadb') ? '10.3' : '8.0';
    version_compare($version, $minimum, '>=') ? $bon("Base de données $version") : $non("Base de données $version : il faut au moins $minimum");
    $compte = fn (string $sql) => (int) $bdd->query($sql)->fetchColumn();
    $bon('Élèves : ' . $compte('select count(*) from eleves') . ', comptes : ' . $compte('select count(*) from users') . ', bulletins : ' . $compte('select count(*) from bulletins'));

    $doubles = $compte("select count(*) from (select eleve_id from inscriptions where statut in ('1','inscrit','active') group by eleve_id, annee_scolaire_id having count(*) > 1) d");
    $doubles ? $non("$doubles élève(s) inscrit(s) deux fois la même année : lancez « installer.sh doublons »") : $bon('Aucune inscription en double');
} catch (PDOException $e) {
    $non('Base de données : ' . $e->getMessage());
}

exit($erreurs ? 1 : 0);
