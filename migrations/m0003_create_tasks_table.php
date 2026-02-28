<?php

class m0003_create_tasks_table
{
    public function up(PDO $pdo)
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $sql = "CREATE TABLE IF NOT EXISTS tasks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                titulo VARCHAR(255) NOT NULL,
                descripcion TEXT,
                fecha_entrega DATE NOT NULL,
                estado VARCHAR(20) DEFAULT 'pendiente',
                priority_id INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (priority_id) REFERENCES priorities(id)
            );";
        } else {
            $sql = "CREATE TABLE IF NOT EXISTS tasks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                titulo VARCHAR(255) NOT NULL,
                descripcion TEXT,
                fecha_entrega DATE NOT NULL,
                estado VARCHAR(20) DEFAULT 'pendiente',
                priority_id INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (priority_id) REFERENCES priorities(id)
            ) ENGINE=INNODB;";
        }

        $pdo->exec($sql);
    }

    public function down(PDO $pdo)
    {
        $pdo->exec("DROP TABLE IF EXISTS tasks;");
    }
}
