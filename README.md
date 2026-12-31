
# SkillSwap – Backend API

SkillSwap is a mutual, non-monetary skill exchange platform. This repository contains the backend application that provides the API used by the SkillSwap frontend.

The backend manages users, skills, reciprocal exchange requests, notifications, conversations, attachments, and administrative operations.

## Live API

- **Base URL:** https://skillswap-backend-y7if.onrender.com/api

## Repository

- **GitHub:** https://github.com/Tasneem-Farid/SkillSwap-backend

## Main Features

- **Authentication:** User registration, login, logout, and authenticated access.
- **Profile Management:** Retrieve and update user profile information.
- **Skill Management:** Create, retrieve, update, and delete skill listings.
- **Exchange Requests:** Create reciprocal skill exchange requests and manage their status.
- **Notifications:** Retrieve, read, and delete notifications.
- **Messaging:** Send and retrieve messages within exchange conversations.
- **Attachments:** Download files shared within conversations.
- **Reports:** Submit reports about inappropriate skill listings.
- **Administration:** Access administrative dashboard and manage submitted reports.
- **Skill Search Assistant:** Provide an API endpoint for skill search assistance.
- **Access Control:** Protect authenticated routes and restrict administrative operations.

## Technology Stack

- **PHP 8.3**
- **Laravel 13**
- **Laravel Sanctum** – API authentication
- **Composer** – Dependency management
- **MySQL / Supported Laravel Database**
- **Docker** – Containerized deployment

## Project Structure

The backend follows Laravel's application structure.

```text
app/
├── Http/
│   ├── Controllers/
│   └── Middleware/

database/
├── migrations/
└── seeders/

routes/
└── api.php

config/
```

## Getting Started

### Prerequisites

- PHP 8.3 or later
- Composer
- A database supported by Laravel
- Required PHP extensions

### Installation

Clone the repository:

```bash
git clone https://github.com/Tasneem-Farid/SkillSwap-backend.git

cd SkillSwap-backend
```

Install dependencies:

```bash
composer install
```

Create the environment configuration file:

```bash
cp .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

Configure your database connection and application settings in the `.env` file.

Run database migrations:

```bash
php artisan migrate
```

Start the development server:

```bash
php artisan serve
```

The API will be available at:

```text
http://127.0.0.1:8000/api
```

## API Overview

The API routes are defined in `routes/api.php`.

| Module | Main Endpoints | Description |
|---|---|---|
| Authentication | `/register`, `/login`, `/logout`, `/user` | User authentication |
| Profiles | `/profile` | Profile management |
| Skills | `/skills` | Skill management |
| Exchange Requests | `/exchange-requests` | Manage skill exchange requests |
| Notifications | `/notifications` | Notification management |
| Messages | `/exchange-requests/{id}/messages` | Conversation messaging |
| Attachments | `/attachments/{id}/download` | Download attachments |
| Reports | `/reports` | Submit skill reports |
| Administration | `/admin/dashboard`, `/admin/reports` | Administrative operations |
| Chatbot | `/chatbot/search` | Skill search assistance |

Most application endpoints require authentication through Laravel Sanctum. Administrative endpoints additionally require administrator access.

## Database Structure

The database schema is managed through Laravel migrations.

Main application tables:

- `users`
- `skills`
- `exchange_requests`
- `notifications`
- `messages`
- `attachments`
- `reports`

To apply migrations:

```bash
php artisan migrate
```

For production deployment:

```bash
php artisan migrate --force
```

## Deployment

The backend is deployed on Render using Docker.

The repository includes a `Dockerfile` that:

- Installs PHP dependencies.
- Configures the required PHP extensions.
- Prepares Laravel storage permissions.
- Runs database migrations when the service starts.
- Starts the Laravel application server.

Deployment environment variables should be configured through the hosting provider's dashboard.

## Security

- Keep environment files and credentials private.
- Never commit `.env` files or secret keys.
- Use HTTPS for production API communication.
- Protect administrative routes with appropriate access control.
- Keep sensitive configuration values out of frontend code and public documentation.

## Project Principle

SkillSwap is based on **reciprocal skill exchange**. Users offer a skill in return for learning another skill.

The platform does not include payments or monetary transactions.

## License

The project currently uses Laravel's MIT package metadata. A repository-level license file should be reviewed or added to formally specify the project's distribution terms.
