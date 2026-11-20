# Objectives, MoSCoW Prioritisation and Process Model

Web Design Company Management System

---

## 1. Problem Statement

The company receives website orders through chat and phone. Prices, deadlines, payments, task assignments, work reviews and customer feedback are spread across messages, calls and personal notes, so nothing is tracked in one place. As a result:

- the admin cannot see the status of every order and task at a glance;
- customers do not know how far their project has progressed;
- payments are hard to match with orders, and work sometimes starts before the advance is paid;
- review comments and revision requests get lost, so corrections are missed;
- final files can be handed over before the full payment is received.

---

## 2. Objectives

### 2.1 Broad Objective

To develop a web-based management system that runs one complete order-to-delivery workflow for a web design company, from the customer's order to the final delivery, with role-based access for customers, the admin and team members.

### 2.2 Specific Objectives

1. To build a public website where visitors can view the company's services and portfolio without an account.
2. To provide secure registration and login with role-based access control for Customer, Admin and Team Member.
3. To let customers place orders online and let the admin approve or reject them and propose a price and deadline that the customer must accept.
4. To integrate the SSLCOMMERZ sandbox for a 30% advance and a 70% final payment, verified on the backend.
5. To let the admin manage team members, create projects and tasks, and assign each task to one team member.
6. To let team members update task progress and submit work with a note and a link, and let the admin approve the work or request corrections.
7. To let customers track progress, review a preview, approve it or request revisions, and receive the final delivery only after full payment.
8. To test the complete workflow and the payment rules, and to document the system for future maintenance.

---

## 3. MoSCoW Prioritisation

The MoSCoW method sorts the requirements into four groups: **Must have** (the system fails without it), **Should have** (important but the workflow still works without it), **Could have** (nice to have if time allows) and **Won't have** (out of scope for this practicum).

### 3.1 Must Have

| ID | Requirement | Spec ref. |
|---|---|---|
| M1 | Public pages: Home, Services, Portfolio and Contact | 6.1 |
| M2 | Customer registration, login and logout for all account holders | 6.2 |
| M3 | Role-based access control; users see only the data their role allows | 6.2, 7 |
| M4 | Customer places an order with service and project details | 6.3 |
| M5 | Admin views, approves or rejects an order and sets the price and deadline | 6.3 |
| M6 | Customer accepts the proposed price and deadline before any payment | 6.3, 8.1 |
| M7 | 30% advance payment through the SSLCOMMERZ sandbox, verified on the backend | 6.4 |
| M8 | 70% final payment after the customer approves the preview | 6.4, 8.3 |
| M9 | Payment records with type, amount, status and transaction reference; no duplicate confirmation | 6.4, 7 |
| M10 | Admin adds, views and deactivates team-member accounts | 6.5 |
| M11 | Admin creates a project and tasks after the advance payment, and assigns each task to one team member | 6.6, 8.2 |
| M12 | Team member views only their own tasks and updates progress | 6.6 |
| M13 | Team member submits a task with a note and a work link; the admin approves it or requests corrections | 6.6 |
| M14 | Admin sends a preview; the customer approves it or requests revisions with comments | 6.7 |
| M15 | Final delivery is allowed only after full payment is confirmed | 6.9, 8.3 |
| M16 | Password hashing and server-side validation of all inputs | 7 |

### 3.2 Should Have

| ID | Requirement | Spec ref. |
|---|---|---|
| S1 | Customer dashboard with own orders, project information and payment status | 6.8 |
| S2 | Simplified progress view of the project for the customer | 6.8 |
| S3 | Admin view of the status of all project tasks | 6.6 |
| S4 | Admin assigns correction tasks when the customer requests revisions | 6.7 |
| S5 | AI Order Assistant that helps the customer describe the website and fill in the order form | 6.10 |
| S6 | Responsive design for mobile and desktop | 7 |
| S7 | Automated tests for the main workflow and payment rules | 7 |

### 3.3 Could Have

| ID | Requirement | Spec ref. |
|---|---|---|
| C1 | Admin adds a delivered project to the public portfolio with the customer's permission | 6.9 |
| C2 | Clearly labelled bKash and Nagad simulation where the sandbox does not support them | 5 |
| C3 | Simple admin dashboard with counts of orders, payments and tasks | — |
| C4 | Email notification when the order status changes | — |

### 3.4 Won't Have (this practicum)

| ID | Feature | Spec ref. |
|---|---|---|
| W1 | Blog and support ticket system | 9 |
| W2 | Super-admin role or a multi-level employee hierarchy | 9 |
| W3 | Attendance, salary, payroll and HR management | 9 |
| W4 | Internal chat or a full project-management board | 9 |
| W5 | GitHub API integration, source-code hosting or an online code editor | 9 |
| W6 | Domain or hosting sales and automatic deployment | 9 |
| W7 | Advanced analytics and detailed invoicing | 9 |
| W8 | Real-money production payments | 9 |
| W9 | AI-based price estimation or automatic order approval | 9 |

---

## 4. Process Model: Agile / Incremental

### 4.1 Chosen Model

The project follows an **Agile / Incremental** process model. The system is built in small increments of about one week. Each increment adds one working part of the workflow, is tested, and is shown to the supervisor before the next one starts.

### 4.2 Why This Model Was Chosen

1. **The workflow is naturally divided into stages.** The eleven stages (order, proposal, payment, tasks, review, delivery) can be built and tested one after another, with each stage depending on the one before it.
2. **Working software early.** A working part of the system is ready every week, so progress is visible and problems are found early instead of at the end.
3. **Regular supervisor feedback.** The supervisor sees each increment and can ask for changes while they are still cheap to make.
4. **Requirements can change.** New ideas, such as the AI Order Assistant, can be added to a later increment without redesigning the whole system.
5. **Lower risk.** The hardest part, payment integration, gets its own increment and is tested on its own before the later modules depend on it.
6. **Fits a fixed 12-week timeline.** Must-have features are built first. If time runs short, only Could-have features are dropped, and the core workflow is still complete.

### 4.3 Why Not Waterfall

The Waterfall model needs all requirements fixed at the start and produces working software only near the end. In a 12-week practicum with weekly supervisor feedback this is risky: a misunderstanding found late would be expensive to fix, and there would be nothing to demonstrate until the final weeks.

### 4.4 Increments

| Week | Increment | Result |
|---|---|---|
| 1 | Scoping and requirements | Requirements, use case diagram, workflow flow chart |
| 2 | Analysis and design | All UML diagrams, ER diagram, database and UI design |
| 3 | Increment 1: Setup, database, authentication, public website | Login with roles; public pages work |
| 4 | Increment 2: Order management and proposal | Customer orders; admin approves and sets price |
| 5 | Increment 3: Payment processing | 30% and 70% payments through SSLCOMMERZ sandbox |
| 6 | Increment 4: Team, projects and tasks | Team members, projects, task assignment and submission |
| 7 | Increment 5: Review, revision and delivery | Internal review, customer preview, delivery |
| 8 | Increment 6: Dashboard, portfolio, AI assistant, integration | Full end-to-end workflow |
| 9 | Testing and quality assurance | Workflow and payment rules tested |
| 10–11 | Code review, refactoring and documentation | Clean code and technical documents |
| 12 | Final verification and demonstration | Submitted system and report |
