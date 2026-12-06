# HB FITNESS — User Management & Blog Platform

> **Train smart. Reuse more.**
> Web Technologies 2A Integrated Project (ESPRIT School of Engineering, 2026–2027).
> Modules: **User Management & Authentication** + **Blog Management (Articles & Comments)**.

---

## Overview

**HB FITNESS** is a fitness community platform built following strict ESPRIT MVC guidelines with PDO prepared statements, CSRF protection, and role-based access control (`admin`, `coach`, `user`).

---

## Modules

### 1. User Management & Security Core
* **Backoffice Administration (`?action=admin_dashboard`)**: Complete user CRUD, role & account status management (`admin`, `coach`, `user` / `active`, `suspended`), and KPI overview.
* **Frontoffice Account Management**: Registration, email/password login, unified inline profile editor (`?action=profile`), and secure logout.
* **Security Standard**:
  * 100% PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).
  * `password_hash()` and `password_verify()`.
  * Cryptographic CSRF tokens on all POST mutations.
  * Hardened session cookies (`HttpOnly`, `SameSite=Lax`, strict mode) and 30-minute inactivity timeout.
  * HTTP security headers (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, CSP).

### 2. Blog Management (Articles & Comments)
* **Landing Page / Blog Home (`/` or `?action=home`)**: Displays live blog statistics and latest community articles.
* **Articles (`?action=articles`, `?action=article_details&id=...`)**: Public browsing and search; Coaches and Admins can publish, edit, and delete articles (Coaches manage their own articles only; Admins manage all).
* **Comments (`?action=create_comment`, `?action=my_comments`, `?action=admin_comments`)**: Authenticated users can comment and manage their own comments; Admins can moderate all comments.
* **Blog Backoffice (`?action=admin_blog_dashboard`, `?action=admin_articles`, `?action=admin_comments`)**: Admin-only article and comment management console.

---

## MVC Project Structure

```text
Blog-Model/
├── config/
│   └── database.php            # Singleton PDO connection (hbfitess_db)
├── Controllers/
│   ├── AuthController.php      # Authentication, CSRF, sessions, role guards
│   ├── UserController.php      # User CRUD & profile updates
│   ├── RoleController.php      # Roles & account statuses
│   └── Blog/
│       ├── BlogAuthAdapter.php # Shared-session auth adapter for Blog
│       ├── ArticleController.php
│       └── CommentController.php
├── Models/
│   ├── User.php
│   ├── Role.php
│   ├── UserStatus.php
│   └── Blog/
│       ├── Article.php
│       ├── Category.php
│       ├── Comment.php
│       └── Tag.php
├── Views/
│   ├── Frontoffice/            # login, register, profile, blog/*
│   ├── Backoffice/             # dashboard, users, roles, blog/*
│   ├── includes/               # head, navbar, sidebar, header, footer, scripts
│   ├── assets/                 # css/, js/, images/, uploads/
│   ├── layout.php              # Frontoffice master layout
│   └── layout_admin.php        # Backoffice master layout
├── index.php                   # Unified Front Controller & Router
└── hbfitess.sql                # Unified 15-table database schema (hbfitess_db)
```

---

## Setup & Installation with XAMPP

1. Place the project in your XAMPP web root:
   ```text
   C:\xampp\htdocs\Blog-Model\
   ```
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin/` and import:
   * `hbfitess.sql` — creates `hbfitess_db` with all 15 User Management and Blog tables plus required reference data.
   *(Also auto-bootstrapped via `config/database.php` + `config/SchemaInitializer.php` on first launch, including non-destructive upgrade for older 5-table databases.)*
4. Open the application in your browser:
   * **Landing Page (Blog Home):** `http://localhost/Blog-Model/`
   * **All Articles:** `http://localhost/Blog-Model/index.php?action=articles`
   * **Login:** `http://localhost/Blog-Model/index.php?action=login`
   * **Admin Dashboard (Admin only):** `http://localhost/Blog-Model/index.php?action=admin_dashboard`

---

## Academic Context

* **Institution**: Esprit School of Engineering – Tunisia
* **Course**: Web Technologies 2A (Projet Intégré 2026–2027)
