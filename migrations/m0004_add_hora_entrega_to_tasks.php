<?php

class m0004_add_hora_entrega_to_tasks
{
    public function up(PDO $pdo)
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $pdo->exec("ALTER TABLE tasks ADD COLUMN hora_entrega TIME DEFAULT '23:59:00';");
        } else {
            $pdo->exec("ALTER TABLE tasks ADD COLUMN hora_entrega TIME DEFAULT '23:59:00' AFTER fecha_entrega;");
        }
    }

    public function down(PDO $pdo)
    {
        $pdo->exec("ALTER TABLE tasks DROP COLUMN hora_entrega;");
    }
}
