<?php

class m0005_add_google_classroom_id_to_tasks
{
    public function up(PDO $pdo)
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        // Añadir columna google_classroom_id
        try {
            $pdo->exec("ALTER TABLE tasks ADD COLUMN google_classroom_id VARCHAR(255) NULL");
        } catch (PDOException $e) {
            // La columna ya existe
        }

        // Añadir columna google_course_id
        try {
            $pdo->exec("ALTER TABLE tasks ADD COLUMN google_course_id VARCHAR(255) NULL");
        } catch (PDOException $e) {
            // La columna ya existe
        }

        // Añadir columna google_course_name para mostrar de qué curso viene
        try {
            $pdo->exec("ALTER TABLE tasks ADD COLUMN google_course_name VARCHAR(255) NULL");
        } catch (PDOException $e) {
            // La columna ya existe
        }
    }

    public function down(PDO $pdo)
    {
        try {
            $pdo->exec("ALTER TABLE tasks DROP COLUMN google_classroom_id");
            $pdo->exec("ALTER TABLE tasks DROP COLUMN google_course_id");
            $pdo->exec("ALTER TABLE tasks DROP COLUMN google_course_name");
        } catch (PDOException $e) {
            // ignorar
        }
    }
}
