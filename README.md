# 🧠 BrainBox
### Smart Quiz & Assessment System

<p align="center">
  **Learn. Test. Track. Improve.**
</p>

<p align="center">
  A modern quiz and assessment platform designed to simplify exam management, evaluate student performance, and deliver a seamless testing experience.
</p>

<p align="center">
  <a href="https://github.com/fedaaamahmoud/BrainBox-Smart-Quiz-Assessment-System">
    <img src="https://img.shields.io/badge/GitHub-Repository-black?logo=github" />
  </a>
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" />
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white" />
  <img src="https://img.shields.io/badge/Database-MySQL-4479A1?logo=mysql&logoColor=white" />
  <img src="https://img.shields.io/badge/API-RESTful-6DB33F" />
</p>

---

## ✨ About BrainBox

**BrainBox** is a web-based quiz and assessment system built to make online testing more organized, interactive, and efficient.

The platform provides dedicated experiences for both administrators and students. Administrators can create and manage quizzes, organize questions, and monitor platform activity, while students can take timed assessments, submit answers, and track their performance through detailed results and attempt history.

More than just a quiz application, BrainBox focuses on making the entire assessment process structured, secure, and easy to manage.

---

## 🚀 Key Features

### 🔐 Authentication & Authorization
- User registration and login.
- Secure authentication using Laravel Sanctum.
- Role-based access control.
- Separate permissions for Admins and Students.
- Protected API endpoints.

### 👨‍💻 Admin Dashboard
- Overview of platform statistics.
- Manage quizzes and their configurations.
- Create, update, view, and delete quizzes.
- Manage questions and answer options.
- Control quiz publication status.
- Configure exam duration and maximum attempts.
- Set passing percentages and question shuffling.

### 🎓 Student Dashboard
- View available published quizzes.
- Start and participate in assessments.
- Take timed quizzes.
- Save answers during an attempt.
- Submit assessments and receive automatically calculated results.
- View previous attempts and performance history.

### 📝 Quiz & Question Management
- Support for multiple question formats:
  - Multiple Choice Questions (MCQ).
  - True / False.
  - Multiple Select.
- Configurable question points and positions.
- Correct answer validation.
- Automatic answer evaluation.
- Question order randomization.

### ⏱️ Assessment Management
- Timed quiz attempts.
- Attempt limits.
- Automatic scoring.
- Pass/fail evaluation.
- Automatic expiration of overdue attempts.
- Secure attempt ownership and access validation.

---

## 🛠️ Tech Stack

| Technology | Purpose |
|---|---|
| PHP 8.4 | Backend Programming |
| Laravel 13 | Backend Framework |
| MySQL | Database |
| Laravel Sanctum | API Authentication |
| RESTful API | Application Communication |
| Swagger UI | Interactive API Documentation |
| HTML5 | Frontend Structure |
| CSS3 | Styling |
| JavaScript | Frontend Interactivity |
| Bootstrap | Responsive UI |
| Blade | Laravel Templating |
| Postman | API Testing |

---

## 🏗️ System Architecture

BrainBox follows an API-driven architecture where Laravel handles the core business logic, authentication, validation, database operations, and assessment processing.

The frontend communicates with the backend through RESTful API endpoints.

```text
                 BrainBox
                    |
          ---------------------
          |                   |
      Admin Panel        Student Panel
          |                   |
          -------- API --------
                    |
             Laravel Backend
                    |
          ---------------------
          |         |         |
      Auth       Quiz      Attempt
      Module   Management  Management
          |         |         |
          ---------------------
                    |
                MySQL DB
```

---

## 🔄 How It Works

1. **Authentication:** Users log in and access features based on their roles.
2. **Quiz Creation:** Admins create quizzes and configure their settings.
3. **Question Management:** Admins add questions, answer options, points, and correct answers.
4. **Assessment:** Students select an available quiz and start a timed attempt.
5. **Answer Submission:** Students save their answers and submit the attempt.
6. **Evaluation:** The system automatically calculates scores and determines whether the student passed.
7. **Performance Tracking:** Students can review their results and previous attempts.

---

## 🔒 Security & Validation

Security is an essential part of BrainBox's backend implementation.

- Sanctum token-based authentication.
- Role-based authorization.
- Request validation.
- Protected administrative operations.
- Students can only access their own attempts.
- Correct answers are protected from unauthorized student access.
- Attempt status and submission rules are enforced.
- Automated tests cover important security and business logic scenarios.

---

## 🧪 Testing

The project includes automated tests covering:

- Authentication and authorization.
- Quiz management.
- Question management.
- Attempt creation and submission.
- Automatic scoring.
- Dashboard statistics.
- Service-layer security.

**Latest test results:**

- 42 Tests Passed
- 137 Assertions
- 0 Failures

Run the test suite using:

```bash
php artisan test
```

---

## ⚙️ Installation & Setup

### 1. Clone the Repository

```bash
git clone https://github.com/fedaaamahmoud/BrainBox-Smart-Quiz-Assessment-System.git
cd BrainBox-Smart-Quiz-Assessment-System
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
cp .env.example .env
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Run Migrations

```bash
php artisan migrate
```

### 6. Start the Development Server

```bash
php artisan serve
```

Open the application at:

```text
http://127.0.0.1:8000
```

---

## 📡 API Overview

BrainBox provides RESTful API endpoints organized around the main application modules.

| Module | Main Operations |
|---|---|
| Authentication | Register, Login, Logout, Current User |
| Dashboards | Admin Dashboard, Student Dashboard |
| Quizzes | List, Create, View, Update, Delete |
| Questions | List, Create, View, Update, Delete |
| Attempts | Start, View, Save Answers, Submit |
| Student History | View Previous Attempts |

All protected endpoints require a valid Sanctum Bearer Token.

### API Documentation – Swagger UI

BrainBox integrates Swagger UI to provide interactive RESTful API documentation.

It allows developers to:
- Explore available API endpoints.
- Review request parameters and response structures.
- Test API requests directly from the browser.
- Authorize protected endpoints using Sanctum Bearer Tokens.

**Access Swagger UI locally:**

http://127.0.0.1:8000/api/documentation

**Generate API Documentation:**

```bash
php artisan l5-swagger:generate

---

## 🎯 Project Goals

BrainBox was developed to demonstrate practical backend engineering skills through a complete assessment platform, with particular attention to:

- RESTful API design.
- Authentication and role-based access control.
- Database relationships and data management.
- Business logic and automatic evaluation.
- Secure assessment workflows.
- Automated testing.
- Frontend and backend integration.
- API documentation.

---

## 👩‍💻 Developer

**Backend Development & System Integration**

Designed and developed the backend functionality, API endpoints, authentication and authorization mechanisms, quiz and question management, assessment workflow, automatic scoring, and testing.

---

<p align="center">
  <strong>BrainBox — Turn Knowledge Into Progress. 🧠</strong>
</p>