# Submission Platform

This project is a web application designed to manage and track bulk submissions of applications to various channel partners. It allows users to upload submission data, which is then processed and logged in the system. The frontend provides a real-time view of the status of these submissions.

The application is built with a **Laravel** backend and a **Vue.js** frontend.

---

## Core Features

*   **User Management:** Different roles for users (e.g., admin, staff).
*   **Bulk Submissions:** Ability to submit a large number of applications in a single batch.
*   **Status Tracking:** View the status of each individual application (`new`, `verified`, `rejected`, `approved`).

---

## Getting Started

The application can be easily set up and run using Docker Compose.

1.  **Build and Run Containers:**
    Navigate to the root directory of the project and run:
    ```bash
    docker-compose up --build -d
    ```
    This command will build the Docker images for the backend and frontend, and start the services in detached mode.

2.  **Initialize Backend (Laravel):**
    Once the containers are running, you need to set up the Laravel backend:
    *   Copy the environment file:
        ```bash
        cp backend/.env.example backend/.env
        ```
    *   Generate an application key:
        ```bash
        docker-compose exec backend php artisan key:generate
        ```
    *   Run database migrations and seeders:
        ```bash
        docker-compose exec backend php artisan migrate:fresh --seed
        ```

3.  **Set Permissions (if needed):**

    If you encounter permission denied errors for the `storage/logs/laravel.log` file, it's likely due to the Docker container running as a different user than the one that created the files on the host machine. To fix this, you can run the following commands from the root directory of the project:

    ```bash
    docker-compose exec backend chown -R www-data:www-data storage bootstrap/cache
    docker-compose exec backend chmod -R 775 storage bootstrap/cache
    ```

    These commands change the ownership of the `storage` and `bootstrap/cache` directories within the `backend` container to `www-data` (the user PHP-FPM runs as) and set the appropriate read/write permissions.


4.  **Access the Application:**
    *   **Backend API:** `http://localhost:8000`
    *   **Frontend Application:** `http://localhost:8080`

---

---

## Login Credentials

The database is seeded with the following default users. You can use these credentials to log in and test the application.

| Role  | Email               | Password   |
| :---- | :------------------ | :--------- |
| Admin | `admin@example.com` | `password` |
| Staff | `staff@example.com` | `password` |
