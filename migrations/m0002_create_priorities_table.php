<?php

class m0002_create_priorities_table
{
    public function up(PDO $pdo)
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $sql = "CREATE TABLE IF NOT EXISTS priorities (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nombre VARCHAR(50) NOT NULL,
                dias_minimos INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            );";
        } else {
            $sql = "CREATE TABLE IF NOT EXISTS priorities (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(50) NOT NULL,
                dias_minimos INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=INNODB;";
        }

        $pdo->exec($sql);

        // Insertar prioridades base
        $stmt = $pdo->query("SELECT COUNT(*) FROM priorities");
        $count = $stmt->fetchColumn();

        if ($count == 0) {
            $pdo->exec("INSERT INTO priorities (nombre, dias_minimos) VALUES 
                ('Crítica', 0),
                ('Alta', 1),
                ('Media', 4),
                ('Baja', 8)
            ;");
        }
    }

    public function down(PDO $pdo)
    {
        $pdo->exec("DROP TABLE IF EXISTS priorities;");
    }
}
