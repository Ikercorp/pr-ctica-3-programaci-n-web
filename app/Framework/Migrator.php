<?php

namespace App\Framework;

use PDO;
use PDOException;

class Migrator
{
    private $pdo;
    private $migrationsTable = 'migrations';

    public function __construct()
    {
        try {
            $this->pdo = Database::getInstance()->getConnection();
        } catch (PDOException $e) {
            echo "Error de conexión a la base de datos: " . $e->getMessage() . PHP_EOL;
            echo "Por favor verifica tu archivo .env y asegúrate de que la base de datos existe." . PHP_EOL;
            exit(1);
        }
    }

    public function init()
    {
        $this->createMigrationsTable();
        $appliedMigrations = $this->getAppliedMigrations();
        
        $migrationsDir = __DIR__ . '/../../migrations';
        if (!is_dir($migrationsDir)) {
            echo "Migrations directory not found." . PHP_EOL;
            return;
        }

        $files = scandir($migrationsDir);
        $toApplyMigrations = array_diff($files, $appliedMigrations);

        foreach ($toApplyMigrations as $migration) {
            if ($migration === '.' || $migration === '..') {
                continue;
            }

            require_once $migrationsDir . '/' . $migration;
            
            $className = pathinfo($migration, PATHINFO_FILENAME);
            
            echo "Applying migration: $migration" . PHP_EOL;
            
            $instance = new $className();
            $instance->up($this->pdo);

            $this->logMigration($migration);
            
            echo "Applied migration: $migration" . PHP_EOL;
        }

        if (empty($toApplyMigrations)) {
            echo "All migrations are applied." . PHP_EOL;
        }
    }

    public function createMigration($name)
    {
        $timestamp = date('Ymd_His');
        $fileName = "m{$timestamp}_{$name}.php";
        $className = "m{$timestamp}_{$name}";
        $filePath = __DIR__ . '/../../migrations/' . $fileName;

        $template = "<?php\n\nclass {$className}\n{\n    public function up(PDO \$pdo)\n    {\n        // \$pdo->exec(\"CREATE TABLE IF NOT EXISTS ...\");\n    }\n\n    public function down(PDO \$pdo)\n    {\n        // \$pdo->exec(\"DROP TABLE IF EXISTS ...\");\n    }\n}\n";

        if (file_put_contents($filePath, $template)) {
            echo "Migration created successfully: {$fileName}" . PHP_EOL;
        } else {
            echo "Failed to create migration file." . PHP_EOL;
        }
    }

    public function fresh()
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        echo "Dropping all tables..." . PHP_EOL;

        if ($driver === 'sqlite') {
            $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $this->pdo->exec("PRAGMA foreign_keys = OFF");
            
            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS \"$table\"");
                echo "Dropped table: $table" . PHP_EOL;
            }
            
            $this->pdo->exec("PRAGMA foreign_keys = ON");
            
        } elseif ($driver === 'mysql') {
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            $stmt = $this->pdo->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS `$table`");
                echo "Dropped table: $table" . PHP_EOL;
            }
            
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        }

        echo "All tables dropped." . PHP_EOL;
        
        $this->init();
    }

    public function drop()
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        echo "Destroying database..." . PHP_EOL;

        if ($driver === 'sqlite') {
            $dbPath = getenv('DB_DATABASE') ?: __DIR__ . '/../../database/database.sqlite';
            
            $this->pdo = null;
            unset($this->pdo);

            if (file_exists($dbPath)) {
                unlink($dbPath);
                echo "Database file deleted: $dbPath" . PHP_EOL;
            } else {
                echo "Database file not found: $dbPath" . PHP_EOL;
            }

        } elseif ($driver === 'mysql') {
            $stmt = $this->pdo->query("SELECT DATABASE()");
            $dbName = $stmt->fetchColumn();
            if ($dbName) {
                $this->pdo->exec("DROP DATABASE `$dbName`");
                echo "Database `$dbName` dropped." . PHP_EOL;
            }
        }
    }

    private function createMigrationsTable()
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        
        $idDef = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
        $engine = $driver === 'sqlite' ? '' : 'ENGINE=INNODB';

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS $this->migrationsTable (
            id $idDef,
            migration VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) $engine;");
    }

    private function getAppliedMigrations()
    {
        $statement = $this->pdo->prepare("SELECT migration FROM $this->migrationsTable");
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    private function logMigration($migration)
    {
        $statement = $this->pdo->prepare("INSERT INTO $this->migrationsTable (migration) VALUES (:migration)");
        $statement->execute(['migration' => $migration]);
    }
}
