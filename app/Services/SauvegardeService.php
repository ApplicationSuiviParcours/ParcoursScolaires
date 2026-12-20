<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Copie quotidienne de la base et des fichiers (cours, logos, photos).
 * Un dossier par jour : base.sql.gz et fichiers/. Un fichier inchangé est un lien vers la copie de la veille :
 * trente jours de copies complètes prennent à peine plus de place qu'une seule.
 */
class SauvegardeService
{
    private const FICHIERS = ['public', 'private'];

    public function dossier(): string
    {
        if ($choisi = config('sauvegarde.dossier')) {
            return rtrim($choisi, '/');
        }

        $maison = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['dir'] ?? '') : (string) getenv('HOME');

        return $maison !== '' && $maison !== '/' && @is_writable($maison)
            ? "$maison/sauvegardes-gestparc/quotidiennes"
            : storage_path('app/sauvegardes');
    }

    /** @return array{date: string, dossier: string, taille: int, fichiers: int} */
    public function creer(): array
    {
        $racine = $this->dossier();
        $jour = "$racine/" . now()->format('Y-m-d');
        $travail = "$racine/.en-cours";

        if (!is_dir($racine) && !@mkdir($racine, 0700, true)) {
            throw new RuntimeException("Impossible de créer le dossier $racine");
        }

        chmod($racine, 0700);
        File::deleteDirectory($travail);
        mkdir($travail, 0700);

        try {
            $this->exporterBase("$travail/base.sql.gz");
            $fichiers = $this->copierFichiers("$travail/fichiers", $this->derniere($racine));
            File::deleteDirectory($jour);

            if (!rename($travail, $jour)) {
                throw new RuntimeException("Impossible d'enregistrer $jour");
            }
        } finally {
            File::deleteDirectory($travail);
        }

        $this->nettoyer($racine);

        return $this->noter(['date' => now()->toIso8601String(), 'dossier' => $jour, 'taille' => filesize("$jour/base.sql.gz"), 'fichiers' => $fichiers]);
    }

    public function noterEchec(string $erreur): void
    {
        $this->noter(['erreur' => $erreur, 'erreur_le' => now()->toIso8601String()] + ($this->lire() ?? []));
    }

    /** @return array{date: ?Carbon, dossier: ?string, erreur: ?string, a_jour: bool} */
    public function etat(): array
    {
        $etat = $this->lire() ?? [];
        $date = isset($etat['date']) ? Carbon::parse($etat['date']) : null;

        return [
            'date' => $date,
            'dossier' => $etat['dossier'] ?? null,
            'erreur' => $etat['erreur'] ?? null,
            'a_jour' => $date !== null && $date->gt(now()->subHours(36)) && empty($etat['erreur']),
        ];
    }

    private function exporterBase(string $destination): void
    {
        $base = DB::connection()->getConfig();

        if (!in_array($base['driver'], ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("Sauvegarde impossible pour une base {$base['driver']}");
        }

        $commande = config('sauvegarde.export') ?: (new ExecutableFinder())->find('mariadb-dump') ?? (new ExecutableFinder())->find('mysqldump');

        if (!$commande) {
            throw new RuntimeException('Commande mysqldump introuvable sur le serveur');
        }

        // Le mot de passe passe par un fichier privé, jamais par la ligne de commande.
        $acces = "$destination.cnf";
        $texte = fn ($v) => '"' . addcslashes((string) $v, "\\\"") . '"';
        touch($acces);
        chmod($acces, 0600);
        file_put_contents($acces, "[client]\nuser={$texte($base['username'])}\npassword={$texte($base['password'])}\n" . (empty($base['unix_socket'])
            ? "host={$texte($base['host'])}\nport={$base['port']}\n"
            : "socket={$texte($base['unix_socket'])}\n"));

        $gz = gzopen($destination, 'wb6');
        $fin = '';
        $tables = 0;

        try {
            $export = new Process([$commande, "--defaults-extra-file=$acces", '--single-transaction', '--triggers', '--no-tablespaces', $base['database']], timeout: 3600);
            $export->run(function ($type, $morceau) use ($gz, &$fin, &$tables) {
                if ($type === Process::OUT) {
                    if (gzwrite($gz, $morceau) !== strlen($morceau)) {
                        throw new RuntimeException('Écriture impossible : le disque est peut-être plein');
                    }

                    // Un « CREATE TABLE » peut être coupé entre deux morceaux : on garde la fin du précédent.
                    $tables += substr_count(substr($fin, -13) . $morceau, "\nCREATE TABLE ") - substr_count(substr($fin, -13), "\nCREATE TABLE ");
                    $fin = substr($fin . $morceau, -300);
                }
            });
        } finally {
            gzclose($gz);
            @unlink($acces);
        }

        if (!$export->isSuccessful()) {
            throw new RuntimeException('Export de la base refusé : ' . trim($export->getErrorOutput()));
        }

        $attendues = (int) DB::selectOne("select count(*) n from information_schema.tables where table_schema = ? and table_type = 'BASE TABLE'", [$base['database']])->n;

        if (!str_contains($fin, 'Dump completed') || $tables !== $attendues) {
            throw new RuntimeException("Export de la base incomplet : $tables table(s) sur $attendues");
        }
    }

    private function copierFichiers(string $destination, ?string $precedente): int
    {
        $nombre = 0;

        foreach (self::FICHIERS as $partie) {
            $source = storage_path("app/$partie");

            if (!is_dir($source)) {
                continue;
            }

            foreach (File::allFiles($source, true) as $fichier) {
                $relatif = "$partie/{$fichier->getRelativePathname()}";
                $cible = "$destination/$relatif";
                $veille = "$precedente/fichiers/$relatif";
                File::ensureDirectoryExists(dirname($cible), 0700);

                $inchange = $precedente && is_file($veille) && filesize($veille) === $fichier->getSize() && filemtime($veille) === $fichier->getMTime();

                if (!$inchange || !@link($veille, $cible)) {
                    if (!copy($fichier->getPathname(), $cible)) {
                        throw new RuntimeException("Copie impossible : $relatif");
                    }

                    touch($cible, $fichier->getMTime());
                }

                $nombre++;
            }
        }

        return $nombre;
    }

    /** @return list<string> dossiers de sauvegarde, du plus ancien au plus récent */
    private function liste(string $racine): array
    {
        return array_values(array_filter(glob("$racine/????-??-??", GLOB_ONLYDIR) ?: [], fn ($d) => preg_match('/\d{4}-\d\d-\d\d$/', $d)));
    }

    private function derniere(string $racine): ?string
    {
        return collect($this->liste($racine))->last();
    }

    private function nettoyer(string $racine): void
    {
        $limite = now()->subDays(max(1, config('sauvegarde.jours')))->format('Y-m-d');

        foreach ($this->liste($racine) as $dossier) {
            if (basename($dossier) < $limite) {
                File::deleteDirectory($dossier);
            }
        }
    }

    private function noter(array $etat): array
    {
        File::ensureDirectoryExists(storage_path('app'));
        file_put_contents(storage_path('app/etat-sauvegarde.json'), json_encode($etat, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $etat;
    }

    private function lire(): ?array
    {
        $fichier = storage_path('app/etat-sauvegarde.json');

        return is_file($fichier) ? json_decode((string) file_get_contents($fichier), true) : null;
    }
}
