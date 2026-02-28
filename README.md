# Gestión de Tareas y Prioridades Dinámicas

> Práctica 3 — Programación Web  
> Facultad de Ingeniería — Universidad Autónoma de Campeche  
> Profesor: Mtro. Juan Antonio Chuc Méndez

## Descripción

Aplicación web desarrollada en PHP que implementa un sistema de **gestión de tareas** con un mecanismo de **prioridades dinámicas**. La prioridad de cada tarea **no es asignada manualmente** por el usuario, sino que se **calcula automáticamente** conforme se acerca la fecha de entrega.

Además, cuenta con integración con la **API de Google Classroom** mediante OAuth2 para importar tareas pendientes de Google y sincronizarlas automáticamente en el sistema local.

### Lógica Automática de Prioridades

| Días Restantes | Prioridad | Indicador |
| -------------- | --------- | --------- |
| > 7 días       | Baja      | 🟢        |
| 4 – 7 días     | Media     | 🟡        |
| 1 – 3 días     | Alta      | 🟠        |
| ≤ 0 días       | Crítica   | 🔴        |

Las prioridades se **recalculan cada vez que se listan las tareas**, asegurando que siempre reflejen la situación actual de los días restantes.

## Arquitectura y Tecnologías

El proyecto utiliza un **Mini Laravel Framework** creado desde cero con **Clean Architecture** (Domain, Application, Infrastructure).


#### Dependencias Externas Requeridas
Este proyecto requiere instalar librerías externas para la integración con Google:
```bash
composer install
```

## Configuración e Instalación

### 1. Variables de Entorno (`.env`)
Debes copiar el archivo `.env.example` y nombrarlo `.env`. Este archivo contendrá las credenciales de tu base de datos y tus credenciales de **Google OAuth**.

```env
# Base de datos
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gestion_tareas
DB_USERNAME=root
DB_PASSWORD=

# Google API Credentials (De Google Cloud Console)
GOOGLE_CLIENT_ID=tu-client-id
GOOGLE_CLIENT_SECRET=tu-client-secret
GOOGLE_REDIRECT_URI=http://localhost:8001/api/google/callback
```

### 2. Base de Datos
- **Crear** base de datos llamada `gestion_tareas`.
- **Ejecutar migraciones** escribiendo en la terminal:
    ```bash
    php artisan migrate
    ```

### 3. Iniciar Servidor
```bash
php -S localhost:8001
```

## Integración Google Classroom

Al hacer click en **Conectar con Google Classroom**.
Al autorizar el sistema:
1. Podrán **Sincronizar tareas**: Descargará únicamente las tareas vigentes y las agregará a la lista con su fecha u hora de entrega oficial. Si la fecha ya venció o la tarea ya fue calificada en Classroom, se ignorará por completo para no saturar el panel.
2. Si se marca como completada una tarea directamente en Classroom, la siguiente vez que sincronice desde la App, la tarea se eliminará de las pendientes locales automáticamente.
3. Al **Desconectar** o presionar **Eliminar Importadas**, el sistema limpia la base de datos de manera automática eliminando las tareas traídas desde Classroom.

## Entidades de Base de Datos Principales

- **`users`**: Administra cuentas de usuario con JWT y contraseñas cifradas.
- **`priorities`**: Almacena las reglas de los umbrales de prioridad (Baja, Media, Alta, Crítica).
- **`tasks`**: Tabla principal. Contiene `fecha_entrega`, `hora_entrega`, `estado` y los vínculos `google_classroom_id` y `google_course_name` para la sincronización con la API de Google.
