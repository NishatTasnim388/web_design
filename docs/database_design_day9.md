# Database Design: Normalization and Table Structure

Web Design Company Management System. This text goes with the ER Diagram (page 16 of `er_dfd_day9.drawio`) and can be used in Chapter 4 (Analysis) or Chapter 7 (Designing).

---

## 1. Data Fields Collected

Before normalization, all the data the system needs about one order was written down in a single record, as it is handled today in chat messages:

| Group | Fields |
|---|---|
| Customer | customer name, email, phone, password |
| Service | service name, service description |
| Order | requirements, reference links, budget idea, price, deadline, order status, rejection reason, preview link, delivery link, portfolio permission |
| Payments (repeating) | payment type, amount, payment status, transaction ID, paid at |
| Tasks (repeating) | task title, description, due date, task status, correction note, team member name, team member email, team member skill |
| Submissions (repeating, per task) | note, work link, submitted at |
| Revisions (repeating) | revision comments, revision status |
| Portfolio | title, description, image, live link |
| AI assistant | conversation messages, summary |

## 2. Unnormalized Form (UNF)

```
ORDER_RECORD ( order_id, customer_name, customer_email, customer_phone, service_name,
               service_description, requirements, price, deadline, status, ...,
               { payment_type, amount, payment_status, transaction_id },
               { task_title, due_date, task_status, member_name, member_email,
                 { note, work_link, submitted_at } },
               { revision_comments, revision_status } )
```

The record has **repeating groups** (shown in `{ }`): one order has many payments, many tasks, many revisions, and each task has many submissions. It cannot be stored in a flat table.

## 3. First Normal Form (1NF)

**Rule:** every field holds one atomic value, and there are no repeating groups.

Each repeating group is moved to its own table, with the key of the parent record added:

```
ORDER      ( order_id, customer_name, customer_email, customer_phone, service_name,
             service_description, requirements, reference_links, budget_idea, price,
             deadline, status, rejection_reason, preview_link, delivery_link,
             portfolio_permission )
PAYMENT    ( order_id, transaction_id, payment_type, amount, payment_status, paid_at )
ORDER_TASK ( order_id, task_no, task_title, description, due_date, task_status,
             correction_note, member_email, member_name, member_skill )
SUBMISSION ( order_id, task_no, submitted_at, note, work_link )
REVISION   ( order_id, revision_no, comments, revision_status )
```

## 4. Second Normal Form (2NF)

**Rule:** the table is in 1NF, and every non-key field depends on the **whole** primary key, not only part of it.

- In `ORDER_TASK`, the key is (order_id, task_no). `member_name` and `member_skill` depend only on `member_email`, not on the order and task. They are not part of the task.
- The project title and start date depend only on `order_id`, not on the task. A separate **PROJECT** table is created.
- Every table gets a single surrogate key (`id`) so that no table has a composite key.

```
PROJECT    ( project_id, order_id, title, start_date )
TASK       ( task_id, project_id, member_email, title, description, due_date,
             status, correction_note )
SUBMISSION ( submission_id, task_id, note, work_link, submitted_at )
PAYMENT    ( payment_id, order_id, type, amount, status, transaction_id, paid_at )
REVISION   ( revision_id, order_id, comments, status )
```

## 5. Third Normal Form (3NF)

**Rule:** the table is in 2NF, and no non-key field depends on another non-key field (no transitive dependency).

- In `ORDER`, `customer_name`, `customer_email` and `customer_phone` depend on the customer, not on the order (order_id → customer → name). Customer data moves to a **USERS** table, and the order keeps only `customer_id`.
- In `ORDER`, `service_description` depends on `service_name`. Service data moves to a **SERVICES** table, and the order keeps only `service_id`.
- In `TASK`, `member_name` and `member_skill` depend on the team member. They move to **USERS** (team members are users with role `team_member`), and the task keeps only `assigned_to`.
- Portfolio and AI conversation data move to their own tables, linked by `order_id`.

Customers, admins and team members share the same fields (name, email, password), so they are kept in one **USERS** table with a `role` column.

**Final tables in 3NF:** users, services, orders, ai_conversations, payments, projects, tasks, task_submissions, revision_requests, portfolio_items.

---

## 6. Table Structure

Laravel conventions are used: `id` as the primary key, `created_at` / `updated_at` timestamps, and foreign keys named `<table>_id`.

### 6.1 users
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment |
| name | VARCHAR(100) | NOT NULL |
| email | VARCHAR(150) | NOT NULL, UNIQUE |
| phone | VARCHAR(20) | NOT NULL |
| password | VARCHAR(255) | NOT NULL (bcrypt hash) |
| role | ENUM('customer','admin','team_member') | NOT NULL, default 'customer' |
| status | ENUM('active','inactive') | NOT NULL, default 'active' |
| skill | VARCHAR(100) | NULL (team members only) |
| created_at, updated_at | TIMESTAMP | |

### 6.2 services
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(100) | NOT NULL |
| description | TEXT | NOT NULL |
| is_active | BOOLEAN | NOT NULL, default TRUE |
| created_at, updated_at | TIMESTAMP | |

### 6.3 orders
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| customer_id | BIGINT UNSIGNED | FK → users.id, NOT NULL |
| service_id | BIGINT UNSIGNED | FK → services.id, NOT NULL |
| requirements | TEXT | NOT NULL |
| reference_links | TEXT | NULL |
| budget_idea | VARCHAR(100) | NULL |
| price | DECIMAL(10,2) | NULL until the admin approves; CHECK price > 0 |
| deadline | DATE | NULL until the admin approves |
| status | ENUM('Pending','Offered','Accepted','Advance Paid','Preview Sent','Preview Approved','Fully Paid','Completed','Rejected','Cancelled') | NOT NULL, default 'Pending' |
| rejection_reason | TEXT | NULL |
| preview_link | VARCHAR(255) | NULL |
| delivery_link | VARCHAR(255) | NULL |
| portfolio_permission | BOOLEAN | NOT NULL, default FALSE |
| created_at, updated_at | TIMESTAMP | |

### 6.4 ai_conversations
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| customer_id | BIGINT UNSIGNED | FK → users.id, NOT NULL |
| order_id | BIGINT UNSIGNED | FK → orders.id, NULL (set when the order is submitted) |
| messages | JSON | NOT NULL |
| summary | TEXT | NULL |
| created_at, updated_at | TIMESTAMP | |

### 6.5 payments
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL |
| type | ENUM('advance','final') | NOT NULL |
| amount | DECIMAL(10,2) | NOT NULL, CHECK amount > 0 |
| status | ENUM('Pending','Paid','Failed') | NOT NULL, default 'Pending' |
| transaction_id | VARCHAR(100) | NOT NULL, UNIQUE (stops duplicate confirmation) |
| gateway_response | JSON | NULL |
| paid_at | TIMESTAMP | NULL |
| created_at, updated_at | TIMESTAMP | |

### 6.6 projects
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL, UNIQUE (one project per order) |
| title | VARCHAR(150) | NOT NULL |
| start_date | DATE | NOT NULL |
| created_at, updated_at | TIMESTAMP | |

### 6.7 tasks
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| project_id | BIGINT UNSIGNED | FK → projects.id, NOT NULL, ON DELETE CASCADE |
| assigned_to | BIGINT UNSIGNED | FK → users.id (role team_member), NOT NULL |
| title | VARCHAR(150) | NOT NULL |
| description | TEXT | NOT NULL |
| due_date | DATE | NOT NULL |
| status | ENUM('To Do','In Progress','Submitted','Correction Needed','Approved') | NOT NULL, default 'To Do' |
| progress | TINYINT UNSIGNED | NOT NULL, default 0, CHECK 0–100 |
| correction_note | TEXT | NULL |
| created_at, updated_at | TIMESTAMP | |

### 6.8 task_submissions
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| task_id | BIGINT UNSIGNED | FK → tasks.id, NOT NULL, ON DELETE CASCADE |
| submitted_by | BIGINT UNSIGNED | FK → users.id, NOT NULL |
| note | TEXT | NOT NULL |
| work_link | VARCHAR(255) | NOT NULL (valid URL) |
| submitted_at | TIMESTAMP | NOT NULL |

### 6.9 revision_requests
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL |
| comments | TEXT | NOT NULL |
| status | ENUM('Open','Resolved') | NOT NULL, default 'Open' |
| created_at, updated_at | TIMESTAMP | |

### 6.10 portfolio_items
| Column | Data type | Constraints |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| order_id | BIGINT UNSIGNED | FK → orders.id, NOT NULL, UNIQUE |
| title | VARCHAR(150) | NOT NULL |
| description | TEXT | NOT NULL |
| image | VARCHAR(255) | NOT NULL |
| live_link | VARCHAR(255) | NULL |
| published_at | TIMESTAMP | NOT NULL |

Laravel also creates its own tables (`sessions` for the logged-in users, `migrations`, `password_reset_tokens`, `cache` and `jobs`). They are not part of the business data, so they are not shown in the ER diagram.

---

## 7. Relationships (ER Diagram)

| Parent | Child | Cardinality | Foreign key |
|---|---|---|---|
| users | orders | 1 to 0..* | orders.customer_id |
| services | orders | 1 to 0..* | orders.service_id |
| users | ai_conversations | 1 to 0..* | ai_conversations.customer_id |
| orders | ai_conversations | 0..1 to 0..1 | ai_conversations.order_id |
| orders | payments | 1 to 0..* | payments.order_id |
| orders | revision_requests | 1 to 0..* | revision_requests.order_id |
| orders | portfolio_items | 1 to 0..1 | portfolio_items.order_id |
| orders | projects | 1 to 0..1 | projects.order_id |
| projects | tasks | 1 to 1..* | tasks.project_id |
| users | tasks | 1 to 0..* | tasks.assigned_to |
| tasks | task_submissions | 1 to 0..* | task_submissions.task_id |
| users | task_submissions | 1 to 0..* | task_submissions.submitted_by |

---

## 8. Data Flow Diagrams (pages 17 and 18)

**Level 0 (Context Diagram)** shows the whole system as one process (0) and the six external entities that exchange data with it: Visitor, Customer, Admin, Team Member, Payment Gateway and AI Service.

**Level 1** breaks the system into six processes:

| No. | Process | Data stores used |
|---|---|---|
| 1.0 | Manage Accounts | D1 Users |
| 2.0 | Manage Orders | D2 Orders, D3 Services, D8 AI Conversations |
| 3.0 | Process Payments | D4 Payments, D2 Orders |
| 4.0 | Manage Projects and Tasks | D5 Projects, D6 Tasks, D7 Task Submissions |
| 5.0 | Review and Deliver | D2 Orders, D9 Revision Requests, D10 Portfolio Items |
| 6.0 | Show Public Website | D3 Services, D10 Portfolio Items |

Notation (Gane–Sarson): rounded boxes are processes, plain boxes are external entities, and open-ended boxes are data stores. A name marked with `*` is a duplicate of an entity or store drawn elsewhere on the same page, used to avoid long crossing lines. On a two-way arrow, the text before `/` flows towards the process and the text after `/` flows back.

---

## 9. Changes after this design (Week 7 and later)

Checked against the code in the Day 50 review (`docs/code_review_day50_project_modules.md`).

| Table | Change | Why |
|---|---|---|
| task_submissions | Added `reviewed_by` (FK to users, NULL), `reviewed_at` (TIMESTAMP, NULL), `review_result` (VARCHAR, NULL: `Approved` or `Correction Needed`). Migration `2026_12_06_000001`. | The admin's review of each submission is saved: who, when and the result (plan Day 32). So `users` 1 to 0..* `task_submissions` now also through `reviewed_by`. |
| tasks | `progress` has no database CHECK. The range 0 to 100 is checked by the form request (`UpdateTaskProgressRequest`) and set to 0 or 100 by the code. | Laravel has no portable CHECK; every write path is validated. |
| (new table) | `order_attachments` (files a customer attaches to an order). Migration `2026_12_04_000001`. Also `services.demo_url` (migration `2026_12_04_000002`). | The Place Order form accepts files, and the Services page shows live demos. |
| (removed) | `personal_access_tokens` table dropped (migration `2026_11_19_000001`). | The website uses session login, not API tokens. |
