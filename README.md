# 🏋️ HB FITNESS

### Train Smart. Eat Well. Reuse More.

**Academic Year:** 2026–2027  
**Institution:** ESPRIT School of Engineering – Tunisia  
**Project Type:** Integrated Project (PIDEV)  
**Technologies:** PHP, MySQL, HTML5, CSS3, JavaScript, Bootstrap 5  
**Architecture:** MVC (Model–View–Controller)  
**Status:** Under Development — Integration & Testing

---

## 📌 1. Project Overview

**HB Fitness** is a web platform designed to promote a healthy, active, and sustainable lifestyle.

The application aims to bring several fitness-related services together in one place, including workout programs, healthy nutrition, fitness articles, coaching sessions, events, and a marketplace for second-hand sports equipment.

Our main objectives are to:

- Encourage healthy lifestyles and physical activity.
- Provide accessible fitness information.
- Support personalized training and healthy nutrition.
- Build an interactive fitness community.
- Promote sustainability through the reuse of sports equipment.

**Our vision:** Make fitness smarter, more accessible, and more sustainable.

---

## 🎯 2. Project Objectives

The platform is designed to provide:

- Secure account management and authentication.
- Different access permissions for Admin, User, and Coach.
- Fitness articles and community discussions.
- Workout plans and exercises.
- Healthy recipes and nutritional information.
- Fitness events and coaching sessions.
- Buying and selling of second-hand sports equipment.
- Responsive Front Office and Back Office interfaces.

---

## 🧩 3. Project Modules

HB Fitness is organized into six main functional modules, supported by a shared User Management system.

### Module 1 — Blog Management

**Responsible: Abdulrahman**

The Blog Management module allows users to explore fitness articles, share opinions, and interact with the fitness community.

#### Main Entities

**Article**

- `id` — Primary Key
- `title`
- `content`
- `published_at`
- `author_id` — Foreign Key
- `recipe_id` — Optional future relationship

**Comment**

- `id` — Primary Key
- `content`
- `created_at`
- `article_id` — Foreign Key
- `user_id` — Foreign Key

**Relationship:**

One Article can contain multiple Comments.

`Article (1) → (N) Comment`

#### Front Office Features

- Browse fitness articles.
- Read complete articles.
- Display article authors.
- View comments.
- Add comments.
- Edit personal comments.
- Delete personal comments.
- View comment history.

#### Back Office Features

- Create articles.
- View and manage articles.
- Update articles.
- Delete articles.
- Moderate comments.
- View Blog statistics.

#### Technical Features

- PHP Object-Oriented Programming.
- MVC architecture.
- Complete Article CRUD.
- Complete Comment CRUD.
- PDO prepared statements.
- SQL JOIN queries.
- Input validation.
- CSRF protection.
- Role-based access control.
- Comment ownership verification.

**Current Status:** All 16 advanced Blog enhancements (Featured Articles, Categories & Tags, Likes/Bookmarks/Views, Threaded & Pinned Comments, Personalized Recommendations, Draft/Scheduled Publishing, Preview, Cover Images, Moderation Queue, Analytics, Soft Delete Trash, CSV & Printable Reports, Safe Markdown Toolbar, Verified Coach Badges, Interactive Blocks) plus Profile Blog Activity (Liked, Saved, and Coach/Admin My Articles) are integrated into `main` with non-destructive `BlogSchemaInitializer`.

---

### Module 2 — Nutrition & Healthy Recipes

**Responsible: Meriem**

This module focuses on healthy nutrition and meal preparation. Members can browse healthy recipes with calories and macronutrients, while admins and coaches publish and manage them. Preparation steps are shared as files (video, image or PDF).

#### Main Entities

**Recipe** (`recipes`)

- `id` — Primary Key
- `title`, `description`
- `category` — attribute (Breakfast, Lunch, Dinner, Snacks, Smoothies, High Protein)
- `author_id` — Foreign Key → `users.id`
- `prep_minutes`, `servings`
- `calories`, `protein_g`, `carbs_g`, `fat_g`
- `created_at`, `updated_at`

**Step** (`recipe_steps`)

- `id` — Primary Key
- `recipe_id` — Foreign Key → `recipes.id`
- `file` — uploaded video, image or PDF

**Relationships:**

`Recipe (1) → (N) Step`  
`User (1) → (N) Recipe`

#### Front Office Features

- Browse healthy recipes.
- View calories and macronutrients (protein, carbs, fat) per serving.
- Filter recipes by category.
- Search recipes by title, description or category.
- Follow the preparation steps as videos, images or documents.

#### Back Office Features

- Create, edit and delete recipes (Admin: all recipes, Coach: own recipes).
- Upload and remove step files (mp4, webm, jpg, png, webp, gif, pdf; 20 MB maximum per file).
- View recipe statistics.

#### Technical Features

- PHP Object-Oriented Programming and MVC architecture (`RecipeRepository`, `RecipeController`).
- PDO prepared statements and SQL JOIN queries (recipe + author).
- Database transactions when saving a recipe together with its step files.
- Secure file upload: extension and real file type checks, size limit and random file names.
- Input validation, CSRF protection and role-based access control.
- Ownership checks: a coach can only edit or delete their own recipes.

**Current Status:** Implemented and merged into `main`. Shared authentication is used (`users.id`). Cross-module integration testing remains in progress.

---

### Module 3 — Workout Programs

**Responsible: Sofiane**

This module helps users discover workout programs based on their fitness goals.

**Main Entities:**

- WorkoutPlan
- Exercise

**Planned Features:**

- Browse workout programs.
- View exercises.
- Filter plans by difficulty and goal.
- Access exercise instructions.
- Manage training programs.

**Status:** Team module — integration pending verification.

---

### Module 4 — Events & Sponsors

**Responsible: Mouadh**

This module manages fitness-related activities and sponsorships.

**Main Entities:**

- Sponsor
- Event
- EventRegistration

**Planned Features:**

- Browse fitness events.
- Register for events.
- View event information.
- Manage event registrations.
- Manage sponsors.

**Status:** Team module — integration pending verification.

---

### Module 5 — Sports Equipment Marketplace

**Responsible: Ali**

The Marketplace promotes sustainability by allowing users to buy and sell second-hand sports equipment.

**Main Entities:**

- EquipmentCategory
- Listing
- MarketOrder

**Features Present in the Current Source:**

- Equipment listings.
- Equipment categories.
- Product search and filtering.
- Marketplace orders.
- Public listing reviews; signed-in users can submit or update one review per listing.
- Marketplace administration interfaces.
- API endpoints.

**Current Status:** Implementation present. Shared database integration and security verification remain necessary.

---

### Module 6 — Coaching Sessions

**Responsible: Hanine**

This module supports fitness coaching activities.

**Main Entities:**

- TrainingSession
- Booking

**Planned Features:**

- Browse coaching sessions.
- Book training sessions.
- View personal bookings.
- Manage coaching sessions.
- Manage session participants.

**Status:** Team module — integration pending verification.

---

## 👥 4. User Management

User Management is a shared component used across the HB Fitness platform.

### Main Entities

- User
- Role
- UserStatus

### Features

- User registration.
- Secure login and logout.
- User CRUD operations.
- User profile management.
- Role management.
- Account status management.
- PHP session handling.
- Access control and authorization.

### User Roles

| Role  | Permissions                                                                |
| ----- | -------------------------------------------------------------------------- |
| Admin | Manage users, content, and authorized Back Office operations               |
| User  | Access Front Office features and manage personal content                   |
| Coach | Access permitted coaching functions and publish authorized fitness content |

### Authentication

The application uses:

- Email and password authentication.
- PHP sessions.
- Password hashing and verification.
- Role-based access restrictions.

**Current Status:** Implementation present, with integrated authorization testing still required.

---

## 💻 5. Technologies Used

### Frontend

- HTML5
- CSS3
- JavaScript
- Bootstrap 5
- Flexbox
- CSS Grid
- Responsive Web Design

### Backend

- PHP 8+
- PHP Object-Oriented Programming
- PHP Data Objects (PDO)
- MVC Architecture

### Database

- MySQL / MariaDB
- SQL CRUD operations
- SQL JOIN queries
- Primary Keys
- Foreign Keys
- Relational Database Design

### Development Tools

- XAMPP
- phpMyAdmin
- Visual Studio Code / Antigravity
- Git
- GitHub
- GitHub Projects

---

## 🏗️ 6. MVC Architecture

The project follows the **Model–View–Controller (MVC)** architectural pattern.

### Model

Represents the application entities and their attributes.

Examples:

- User
- Article
- Comment
- Role
- UserStatus

### View

Responsible for displaying the user interface.

Includes:

- HTML pages.
- Forms.
- Tables.
- Front Office templates.
- Back Office templates.
- Reusable PHP layouts.

### Controller

Responsible for:

- Processing requests.
- Business logic.
- CRUD operations.
- SQL queries using PDO.
- Input validation.
- Authentication and authorization.
- Connecting Models and Views.

### Main Project Structure

```text
HB-Fitness/
│
├── Controllers/
│   ├── Blog/
│   │   ├── ArticleController.php
│   │   ├── CommentController.php
│   │   └── BlogAuthAdapter.php
│   │
│   ├── AuthController.php
│   ├── UserController.php
│   ├── RoleController.php
│   ├── RecipeController.php
│   ├── PageController.php
│   └── ApiController.php
│
├── Models/
│   ├── Blog/
│   │   ├── Article.php
│   │   └── Comment.php
│   │
│   ├── User.php
│   ├── Role.php
│   ├── UserStatus.php
│   ├── RecipeRepository.php
│   └── MarketplaceRepository.php
│
├── Views/
│   ├── Frontoffice/
│   │   ├── forgotPassword.php
│   │   ├── resetPassword.php
│   │   ├── profile.php
│   │   ├── blog/
│   │   └── nutrition/
│   │
│   ├── Backoffice/
│   │   ├── profile.php
│   │   ├── editProfile.php
│   │   ├── blog/
│   │   └── nutrition/
│   │
│   ├── front/
│   ├── admin/
│   ├── includes/
│   ├── assets/
│   ├── layout.php
│   └── layout_admin.php
│
├── config/
│   └── database.php
│
├── index.php
├── api.php
├── db.php
├── composer.json
├── composer.lock
├── blog.sql
├── hbfitess.sql
├── marketplace_setup.sql
├── nutrition_setup.sql
├── seed_nutrition_demo.php
└── README.md
```

This structure represents the reviewed project snapshot and may evolve during integration.

---

## 🗄️ 7. Database Design

The platform uses relational databases with MySQL.

### Blog Relationships

**Article and Comment**

`articles.id → comments.article_id`

**User and Article**

`users.id → articles.author_id`

**User and Comment**

`users.id → comments.user_id`

### Nutrition Relationships

**User and Recipe**

`users.id → recipes.author_id`

**Recipe and Step**

`recipes.id → recipe_steps.recipe_id`

### SQL JOIN

SQL JOIN queries are used to:

- Retrieve articles with their authors.
- Display comments with their authors.
- Retrieve comments related to a specific article.
- Display article comment counts.
- Retrieve recipes with their author.
- Connect related entities across tables.

### Current SQL Files

| File                    | Description                                                                                  |
| ----------------------- | -------------------------------------------------------------------------------------------- |
| `hbfitess.sql`          | Shared User Management schema, including password reset tokens                               |
| `blog.sql`              | Blog Article and Comment schema                                                              |
| `marketplace_setup.sql` | Marketplace schema                                                                           |
| `nutrition_setup.sql`   | Nutrition schema: recipes and steps (the tables are also created automatically on first use) |

**Important:** Database integration is still in progress. The final project must use a consistent shared user identity across modules.

---

## ⚙️ 8. Installation and Setup

### Prerequisites

Before running the application, install:

- XAMPP
- PHP 8+
- MySQL / MariaDB
- A modern web browser

### Step 1 — Download the Project

Clone the GitHub repository:

```bash
git clone https://github.com/abderralrhman/Esprit-PI-2A1-2026-HBFitness.git
```

### Step 2 — Place the Project in XAMPP

Move or clone the project into the XAMPP `htdocs` folder.

Example:

```text
C:\xampp\htdocs\fitness
```

### Step 3 — Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### Step 4 — Configure the Database

Open phpMyAdmin:

`http://localhost/phpmyadmin/`

For a fresh local installation:

1. Create or select the database `hbfitess_db`.
2. Import `hbfitess.sql`.
3. Import `blog.sql` into the compatible database.
4. Check database configuration in `config/database.php`.
5. Install PHP dependencies from the project directory:

   ```bash
   composer install
   ```

Do not import SQL over an existing database without a backup and schema review.

### AI Fitness Assistant

The signed-in assistant sends chat requests from PHP to the OpenAI Responses API. Keep its key in the Apache/PHP environment, outside the repository:

- `OPENAI_API_KEY` — required API key.
- `OPENAI_MODEL` — optional model name; defaults to `gpt-4.1-mini`.

Enable PHP's `curl` and `mbstring` extensions, then restart Apache after changing its environment. The chat keeps a short history in browser memory only and sends that history to OpenAI with each message. Avoid entering sensitive health or personal information. Use HTTPS in production.

### Passkey sign-in (Windows Hello)

Passkey sign-in is optional; the existing email-and-password login remains available. After a password sign-in, accounts without a passkey see an enrollment prompt with **Add passkey** and **Cancel** actions. The add action starts the authenticator directly without asking for a device name or password; passkeys can also be managed from the profile. Use a browser/device with WebAuthn support and serve the site over HTTPS in production. For local XAMPP testing, open the site consistently at `http://localhost/` (not a different hostname); the app derives the local RP ID and origin for `localhost` and `127.0.0.1`.

For production, configure these Apache/PHP environment variables outside the project:

- `HBFITESS_WEBAUTHN_RP_ID` — the exact host name, without scheme or port (for example, `fitness.example.com`).
- `HBFITESS_WEBAUTHN_ORIGIN` — the exact HTTPS origin, with any non-default port and no path (for example, `https://fitness.example.com`).

The origin must match the URL users visit. Keep HTTPS enabled, and do not use a parent RP ID or a broad origin. The application stores passkey credentials in `passkey_credentials`; fresh imports of `hbfitess.sql` include this table. On an existing installation, import only the reviewed `passkey_credentials` table definition from that file or allow the application database account to create the table on first use. Never import the full schema over an existing database without a backup and review.

The Marketplace uses a separate `hb_fitness` database configured in `db.php`. Import `marketplace_setup.sql` for its categories, listings, orders, and listing reviews; review existing data before importing over an existing database.

The Nutrition tables (`recipes`, `recipe_steps`) are created automatically the first time a recipe page is opened. `nutrition_setup.sql` contains the same schema if you prefer to import it manually. Uploaded step files are stored in the `uploads/recipes/` folder, which is created automatically.

### Step 5 — Run the Application

Open:

`http://localhost/Esprit-PI-2A1-2026-HBFitness/`

If your local project folder has a different name, adjust the URL accordingly.

### Optional — Load Demo Recipes

To fill the Nutrition module with sample recipes, open the following page once. It is local-only and requires an active admin or coach account:

`http://localhost/Esprit-PI-2A1-2026-HBFitness/seed_nutrition_demo.php`

Running it again is safe: recipes that already exist are skipped.

### Local Password Reset Demo

The password reset flow is local-only and sends messages to MailCatcher, not to real email addresses. Start MailCatcher with its SMTP service on `127.0.0.1:1025`, then open its inbox at `http://127.0.0.1:1080`. On the login page, select **Forgot password?**, enter an active account email, and follow the captured link. Reset links expire after 30 minutes and can be used once.

The SMTP host and port can be overridden with `HBFITESS_SMTP_HOST` and `HBFITESS_SMTP_PORT`. Password reset requests are unavailable to non-localhost connections.

---

## Module 4 — Events & Sponsors

The public Events page is `index.php?action=events`. Sign in as an active User Management account to register or cancel before an event starts. An administrator can open `index.php?action=admin_events` and `index.php?action=admin_sponsors` from the Backoffice sidebar.

### XAMPP development setup

1. Use PHP 8.1 or later with `pdo_mysql` and `mbstring`. Keep this snapshot in a separate XAMPP development copy.
2. Configure the Apache environment for that copy with `HBFITESS_DB_NAME=hbfitess_muadh_dev` and the matching `HBFITESS_DB_HOST`, `HBFITESS_DB_USER`, and `HBFITESS_DB_PASS`. Set credentials in local Apache configuration outside the project archive. Use a MySQL account with privileges only on `hbfitess_muadh_dev`. The existing connection fallback can attempt to run the team setup script if a connection fails. The scoped account prevents it from writing to the team schema.
3. Connect to `hbfitess_muadh_dev` with the same account in phpMyAdmin or the MySQL client and verify the schema. The development copy needs the plural `users`, `roles`, and `user_statuses` tables, as well as `sponsors`, `events`, and `event_registrations`. The team setup scripts explicitly select their own schemas. Use the existing development database for Module 4.
4. Confirm the definitions with these read-only queries. Verify that the Module 4 tables and `users` use InnoDB before testing concurrent operations, and confirm `uk_event_user` covers `(event_id, user_id)`. Compare existing columns and timestamp defaults with `MODULE4_DATABASE_VERIFICATION.txt`.
   ```sql
   SELECT DATABASE();
   SHOW CREATE TABLE hbfitess_muadh_dev.users;
   SHOW CREATE TABLE hbfitess_muadh_dev.roles;
   SHOW CREATE TABLE hbfitess_muadh_dev.user_statuses;
   SHOW CREATE TABLE hbfitess_muadh_dev.sponsors;
   SHOW CREATE TABLE hbfitess_muadh_dev.events;
   SHOW CREATE TABLE hbfitess_muadh_dev.event_registrations;
   ```
5. The included `module4_setup.sql` is a reference and optional fresh setup for the three Module 4 tables. Review it and obtain approval before executing schema changes. The existing development tables can be used directly once verified.

Event start times use Africa/Tunis. A capacity of zero closes registration. Sponsor logos are optional and use an existing asset path such as `Views/assets/images/hb-fitness-logo.svg`. Sponsors linked to events and events with registrations are protected from deletion. Registrations left behind by User Management account deletion still occupy a seat and appear as **Deleted account** in the admin participant list.

### Local verification

Run PHP lint from the project root in XAMPP PowerShell. Each file should report **No syntax errors detected**.

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & 'C:\xampp\php\php.exe' -l $_.FullName }
```

| Area                   | Checks against `hbfitess_muadh_dev`                                                                                                                                                                                                                                           |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Sponsor CRUD           | Create a sponsor, edit its details, and link an event. Confirm deletion is blocked while linked. Unlink it and confirm deletion succeeds. Try an invalid website and logo path.                                                                                               |
| Event CRUD             | Create future and past events, edit capacity and sponsor, and verify both public and admin displays. Check that an event with a registration cannot be deleted and capacity cannot be reduced below attendance.                                                               |
| Registration           | Use two separate active user sessions and a future event with one seat. Submit both registration forms at nearly the same time. Exactly one should succeed. Verify duplicate refusal, cancellation by the registered account, and cutoff when the event starts.               |
| Access and validation  | Verify guest browsing, sign-in requirements for registration and cancellation, and denial for suspended users and non-admins on restricted routes. Submit a form missing its CSRF token and verify a 403. Try a malformed date or negative capacity with JavaScript disabled. |
| Team-module regression | Sign in, open the profile and User Management pages as appropriate, and check existing navigation. Review the Marketplace links without submitting changes to any team database.                                                                                              |

---

## 🔗 9. Application Navigation

The shared PHP router uses `index.php`.

Examples of application routes in the reviewed source:

| Function               | Route                                                               |
| ---------------------- | ------------------------------------------------------------------- |
| Home                   | `?action=home`                                                      |
| Login                  | `?action=login`                                                     |
| Register               | `?action=register`                                                  |
| User Profile           | `?action=profile`                                                   |
| Legacy Dashboard       | `?action=dashboard` (redirects to the role-appropriate destination) |
| Admin Dashboard        | `?action=admin_dashboard`                                           |
| Admin Profile          | `?action=admin_profile`                                             |
| Forgot Password        | `?action=forgot_password`                                           |
| Reset Password         | `?action=reset_password&token=...`                                  |
| Blog                   | `?action=blog`                                                      |
| Articles               | `?action=articles`                                                  |
| Blog Admin             | `?action=admin_blog_dashboard`                                      |
| Manage Articles        | `?action=admin_articles`                                            |
| Manage Comments        | `?action=admin_comments`                                            |
| Marketplace            | `?action=store`                                                     |
| Recipes                | `?action=recipes`                                                   |
| Events                 | `?action=events`                                                    |
| Recipe Details         | `?action=recipe_details&id=...`                                     |
| Event Details          | `?action=event&id=...`                                              |
| Admin Events           | `?action=admin_events`                                              |
| Admin Sponsors         | `?action=admin_sponsors`                                            |
| Manage Recipes (Admin) | `?action=admin_recipes`                                             |
| Manage Recipes (Coach) | `?action=coach_recipes`                                             |

Some features require authentication or specific user permissions.

After login, Admins are sent to the Backoffice Dashboard; Users and Coaches are sent to their Profile. Coaches retain a dedicated **Manage Sessions** entry and a **Manage Recipes** entry, and the main Marketplace, Blog, Workouts, Recipes, and Sessions links remain available.

---

## 🔐 10. Security

HB Fitness applies web security practices taught during the PHP Security workshop.

The current implementation includes:

- PDO prepared statements.
- Password hashing and verification.
- PHP sessions.
- Role-based authorization.
- CSRF protections in Blog and Nutrition operations.
- Input validation.
- XSS output escaping.
- Ownership checks for articles, comments and recipes.

### Security Work in Progress

- Verify permission changes during active sessions.
- Test all three roles after module integration.
- Review Marketplace API authorization.
- Verify account suspension behavior.
- Complete cross-module security testing.

---

## ✅ 11. Development Progress

### Implemented in the Reviewed Source

- [x] Article Model and Comment Model.
- [x] Article CRUD using PHP PDO.
- [x] Comment CRUD using PHP PDO.
- [x] SQL JOIN queries.
- [x] Blog Front Office pages.
- [x] Blog Back Office pages.
- [x] Blog input validation.
- [x] Blog ownership checks.
- [x] User Management controllers and interfaces.
- [x] Marketplace source components.
- [x] Nutrition: recipe and step (file upload) CRUD with PDO, category filter, search and role checks.

### In Progress

- [ ] Integrate Blog authentication with shared User Management.
- [ ] Verify Admin, User, and Coach permissions.
- [ ] Unify database relationships across modules.
- [ ] Test shared Front Office and Back Office navigation.
- [ ] Review Marketplace security.
- [ ] Update integration documentation.

### Pending

- [ ] Complete end-to-end integration testing.
- [ ] Test user deletion with related content.
- [ ] Verify foreign-key constraints after database unification.
- [ ] Integrate and verify the remaining team modules.
- [ ] Perform final project validation.

Checked items indicate that source-code implementations were identified, not that every browser or database test has passed.

---

## 🧪 12. Testing

Testing includes the following areas:

| Test                     | Status                                                       |
| ------------------------ | ------------------------------------------------------------ |
| PHP Syntax               | Passed in reviewed snapshot                                  |
| Article CRUD             | Implemented — integrated testing pending                     |
| Comment CRUD             | Implemented — integrated testing pending                     |
| Recipe and Step CRUD     | Implemented — manually tested locally (admin, coach, public) |
| SQL JOIN                 | Implemented — runtime testing pending                        |
| User Authentication      | Integration testing pending                                  |
| Admin Authorization      | Further testing required                                     |
| Coach Authorization      | Further testing required                                     |
| User Authorization       | Further testing required                                     |
| Marketplace Security     | Review required                                              |
| Full Project Integration | In Progress                                                  |

The reviewed snapshot passed syntax checks for 53 PHP files.

Additional runtime tests are required before the final project validation.

---

## 🌍 13. Sustainable Development Goals

HB Fitness supports the following United Nations Sustainable Development Goals:

**SDG 3 — Good Health and Well-Being**

Encouraging fitness, healthy nutrition, and physical activity.

**SDG 10 — Reduced Inequalities**

Supporting accessible fitness information and services.

**SDG 12 — Responsible Consumption and Production**

Promoting the resale and reuse of sports equipment.

**SDG 13 — Climate Action**

Encouraging more sustainable consumption habits.

---

## 🤝 14. Team Members

| Team Member | Responsibility               |
| ----------- | ---------------------------- |
| Abdulrahman | Blog Management              |
| Meriem      | Nutrition & Recipes          |
| Sofiane     | Workout Programs             |
| Mouadh      | Events & Sponsors            |
| Ali         | Sports Equipment Marketplace |
| Hanine      | Coaching Sessions            |

User Management is a shared application component. Individual contributions are tracked through GitHub Issues, branches, and commits.

---

## 🔄 15. GitHub Collaboration

The team uses Git and GitHub to manage development.

### Workflow

1. Create a GitHub Issue for the assigned task.
2. Assign the issue to the responsible team member.
3. Create a dedicated Git branch.
4. Implement and test the feature.
5. Commit the changes.
6. Push the feature branch.
7. Open a Pull Request.
8. Review and integrate the changes.
9. Update the GitHub Project Board.

### Project Board Status

- **Todo** — Not started.
- **In Progress** — Currently being developed or tested.
- **Done** — Completed and verified according to the task's scope.

### Repository

[HB Fitness — GitHub Repository](https://github.com/abderralrhman/Esprit-PI-2A1-2026-HBFitness)

---

## 🚀 16. Future Improvements

Future development priorities include:

- Complete integration of all six modules.
- Unified authentication and database management.
- Improved security and authorization testing.
- Better integration between fitness content and nutrition (linking Blog articles to recipes).
- Enhanced user experience.
- Mobile-friendly improvements.
- Additional personalization features.

---

## 🎓 17. Academic Context

This project was developed as part of the integrated project curriculum at:

**ESPRIT School of Engineering — Tunisia**

**Academic Year: 2026–2027**

The project applies technical concepts learned throughout the academic year, including:

- HTML5
- CSS3
- JavaScript
- PHP Object-Oriented Programming
- MVC architecture
- PDO and CRUD
- SQL JOIN
- Database relationships
- Session Management
- Web Security
- Git and GitHub collaboration

---

## 🙏 18. Acknowledgments

We would like to thank our teachers and project supervisors at ESPRIT School of Engineering for their support, technical workshops, and valuable feedback.

---

### HB FITNESS

**Train Smart. Eat Well. Reuse More.**

_Building a healthier and more sustainable fitness community._
