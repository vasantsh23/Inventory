<?php
/** Applies app/migrations/NNN_name.sql files once, in order. */
final class Migrator
{
    public static function migrate(): array
    {
        $pdo = Database::pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (version TEXT PRIMARY KEY, applied_at TEXT NOT NULL)');
        $done = $pdo->query('SELECT version FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $applied = [];
        $files = glob(__DIR__ . '/../migrations/*.sql');
        sort($files);
        foreach ($files as $file) {
            $version = basename($file, '.sql');
            if (in_array($version, $done, true)) {
                continue;
            }
            Database::transaction(function (PDO $pdo) use ($file, $version) {
                $pdo->exec(file_get_contents($file));
                $pdo->prepare('INSERT INTO migrations (version, applied_at) VALUES (?, ?)')->execute([$version, now()]);
            });
            $applied[] = $version;
        }
        return $applied;
    }
}
