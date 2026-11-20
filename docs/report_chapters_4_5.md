# Web Design Company Management System

Practicum Report: Chapters 4–5

> **How to add the figures:** open each `.drawio` file in draw.io, go to the page named in the table, and use **File → Export as → PNG** (zoom 100–200%, "Selection only" off, transparent background off). Insert the image where it says **[Insert Figure ...]** and keep the caption below the image.

---

# Chapter 4: Analysis

## 4.1 Introduction

This chapter analyses the system with UML and structured-analysis diagrams. The use case diagram shows *who* uses the system and *what* they can do. The workflow flow chart shows the order life cycle. The activity and swim-lane diagrams show *how* each main task is carried out and *which part* of the system does each step. The data flow diagrams show how data moves between users, processes and data stores. The class diagram shows the main objects of the system and their relationships.

## 4.2 Use Case Modelling

### 4.2.1 Actors

| Actor | Description |
|---|---|
| Visitor | Any person who opens the website without logging in. |
| Customer | A registered user who places and pays for website orders. |
| Admin | The company manager who reviews orders, manages the team and delivers projects. |
| Team Member | A designer or developer, added by the admin, who works on assigned tasks. |

The payment gateway and the AI service are external systems used by the system. They are not shown as actors, because they do not start any use case themselves.

### 4.2.2 Use Case Diagram

**[Insert Figure 4.1: `usecase_diagram.drawio`]**

*Figure 4.1: Use case diagram of the Web Design Company Management System*

The diagram has 22 use cases. The visitor can view services and the portfolio. The customer can register, log in, place an order, accept the proposal, pay, track progress, review the preview and receive the delivery. The admin reviews orders, manages team members, creates projects and tasks, assigns tasks, reviews work, sends the preview, delivers the project and can add it to the portfolio. The team member views assigned tasks, updates progress and submits work. "Get AI help with order" **extends** "Place order", because the customer may use it but does not have to.

### 4.2.3 Use Case Descriptions

Each use case is described with its actor, precondition, main flow, alternative flow and postcondition.

**[Paste the 22 descriptions from `use_case_descriptions.md` here, or place them in an appendix and keep the summary table below.]**

| ID | Use case | Actor |
|---|---|---|
| UC-01 | View services | Visitor, Customer |
| UC-02 | View portfolio | Visitor, Customer |
| UC-03 | Register | Customer |
| UC-04 | Login / Logout | Customer, Admin, Team Member |
| UC-05 | Place order | Customer |
| UC-06 | Get AI help with order (extends UC-05) | Customer |
| UC-07 | Accept proposal (price and deadline) | Customer |
| UC-08 | Make payment (30% advance / 70% final) | Customer |
| UC-09 | Track progress | Customer |
| UC-10 | Review preview (approve / request revision) | Customer |
| UC-11 | Receive delivery | Customer |
| UC-12 | Review order (approve / reject, set price and deadline) | Admin |
| UC-13 | Manage team members | Admin |
| UC-14 | Create project and tasks | Admin |
| UC-15 | Assign tasks | Admin |
| UC-16 | Monitor and review work | Admin |
| UC-17 | Send preview to customer | Admin |
| UC-18 | Deliver project | Admin |
| UC-19 | Add to portfolio (optional) | Admin |
| UC-20 | View assigned tasks | Team Member |
| UC-21 | Update progress | Team Member |
| UC-22 | Submit work (note + link) | Team Member |

## 4.3 Core Workflow

**[Insert Figure 4.2: `workflow_flowchart.drawio`]**

*Figure 4.2: Flow chart of the eleven-stage order-to-delivery workflow*

Every order passes through eleven stages: Browse, Order, Proposal, Advance Payment, Planning, Development, Internal Review, Customer Review, Final Payment, Delivery and Portfolio (optional). The chart shows the two review loops: corrections requested by the admin at the internal review, and revisions requested by the customer at the customer review, both return the work to Development. The order ends early if the customer declines the offer.

## 4.4 Activity Diagrams

Activity diagrams show the steps, decisions and loops inside one task. A filled circle is the start, a circled dot is the end, rounded boxes are actions, diamonds are decisions or merges, and the text in square brackets is the condition for each path.

**[Insert Figure 4.3: `activity_diagrams_day5.drawio`, page 1]**

*Figure 4.3: Activity diagram for user registration and login*

The user either registers or logs in. Invalid input and an email that is already registered return the user to the form. At login, a wrong password or a deactivated account shows an error. A successful login opens the dashboard for the user's role.

**[Insert Figure 4.4: `activity_diagrams_day5.drawio`, page 2]**

*Figure 4.4: Activity diagram for placing an order*

A user who is not logged in is sent to the login page first, and only customers can continue. The customer can describe the website to the AI assistant, which asks follow-up questions and pre-fills the order form, or fill in the form manually. A valid order is saved with the status *Pending*.

**[Insert Figure 4.5: `activity_diagrams_day5.drawio`, page 3]**

*Figure 4.5: Activity diagram for the admin reviewing an order*

The admin either rejects the order with a reason, or approves it by entering a price and deadline. The price must be greater than zero and the deadline must be in the future. A valid offer sets the status to *Offered*.

**[Insert Figure 4.6: `activity_diagrams_day5.drawio`, page 4]**

*Figure 4.6: Activity diagram for the admin adding a team member*

The admin enters the member's details. Invalid input or an existing email returns the admin to the form. A valid member is saved with a hashed password, the role *team member* and the status *active*.

**[Insert Figure 4.7: `activity_swimlane_day6.drawio`, page 5]**

*Figure 4.7: Activity diagram for accepting the offer and making payments*

The same flow handles the 30% advance and the 70% final payment. The customer is redirected to the SSLCOMMERZ sandbox. A failed or cancelled payment is recorded and can be retried. A successful result is verified on the backend; an invalid result is rejected and a repeated confirmation is ignored. The order then becomes *Advance Paid* or *Fully Paid*.

**[Insert Figure 4.8: `activity_swimlane_day6.drawio`, page 6]**

*Figure 4.8: Activity diagram for creating and assigning tasks, submitting work and reviewing it*

After the advance payment, the admin creates the project and its tasks and assigns each task to one team member. The team member works outside the system and submits a note and a link. The admin approves the task or requests a correction, which sends it back to the team member. When all tasks are approved, the project is ready for the preview.

**[Insert Figure 4.9: `activity_swimlane_day6.drawio`, page 7]**

*Figure 4.9: Activity diagram for the customer reviewing the preview and the final delivery*

The admin sends a preview link. If the customer requests a revision, correction tasks are assigned and a new preview is sent. After approval, the customer pays the final 70%. Delivery is blocked until the full payment is verified. The project can then be added to the portfolio if the customer allows it.

## 4.5 Swim-lane Diagrams

Swim-lane diagrams divide each activity into lanes, one for each person or part of the system: the user, the Blade pages in the browser, the Laravel application, the payment gateway and the database. They show where each step is carried out.

**[Insert Figure 4.10: `activity_swimlane_day6.drawio`, page 8]**

*Figure 4.10: Swim-lane diagram for user registration and login*

**[Insert Figure 4.11: `swimlane_day7.drawio`, page 9]**

*Figure 4.11: Swim-lane diagram for placing an order*

**[Insert Figure 4.12: `swimlane_day7.drawio`, page 10]**

*Figure 4.12: Swim-lane diagram for the admin reviewing an order*

**[Insert Figure 4.13: `swimlane_day7.drawio`, page 11]**

*Figure 4.13: Swim-lane diagram for payment, with the payment gateway as a separate lane*

**[Insert Figure 4.14: `swimlane_day7.drawio`, page 12]**

*Figure 4.14: Swim-lane diagram for task assignment, submission and admin review*

**[Insert Figure 4.15: `swimlane_class_day8.drawio`, page 13]**

*Figure 4.15: Swim-lane diagram for the admin adding and deactivating a team member*

**[Insert Figure 4.16: `swimlane_class_day8.drawio`, page 14]**

*Figure 4.16: Swim-lane diagram for the customer review and the final delivery*

The swim-lane diagrams follow the same paths as the activity diagrams. They also show that every rule is checked in the Laravel application on the server, not only in the browser: the user's role, the order status before payment, the validation of the gateway result, and full payment before delivery. The Blade pages only show the forms and the error messages that Laravel returns.

## 4.6 Data Flow Diagrams

The data flow diagrams use the Gane–Sarson notation: rounded boxes are processes, plain boxes are external entities, and open-ended boxes are data stores. A name marked with `*` is a duplicate drawn to avoid long crossing lines.

**[Insert Figure 4.17: `er_dfd_day9.drawio`, page 17]**

*Figure 4.17: Data flow diagram Level 0 (context diagram)*

The context diagram shows the whole system as one process and the data it exchanges with six external entities: Visitor, Customer, Admin, Team Member, Payment Gateway and AI Service.

**[Insert Figure 4.18: `er_dfd_day9.drawio`, page 18]**

*Figure 4.18: Data flow diagram Level 1*

Level 1 divides the system into six processes:

| No. | Process | Data stores |
|---|---|---|
| 1.0 | Manage Accounts | D1 Users |
| 2.0 | Manage Orders | D2 Orders, D3 Services, D8 AI Conversations |
| 3.0 | Process Payments | D4 Payments, D2 Orders |
| 4.0 | Manage Projects and Tasks | D5 Projects, D6 Tasks, D7 Task Submissions |
| 5.0 | Review and Deliver | D2 Orders, D9 Revision Requests, D10 Portfolio Items |
| 6.0 | Show Public Website | D3 Services, D10 Portfolio Items |

**[Insert Figure 4.19: `dfd_level2_day10.drawio`, page 19]**

*Figure 4.19: Data flow diagram Level 2 for process 2.0 Manage Orders*

**[Insert Figure 4.20: `dfd_level2_day10.drawio`, page 20]**

*Figure 4.20: Data flow diagram Level 2 for process 3.0 Process Payments*

**[Insert Figure 4.21: `dfd_level2_day10.drawio`, page 21]**

*Figure 4.21: Data flow diagram Level 2 for process 4.0 Manage Projects and Tasks*

Level 2 shows the three processes with the most rules in more detail. Process 2.0 is split into AI assistance, receiving the order, review, sending the offer or rejection, and recording the customer's response. Process 3.0 is split into calculating the amount, creating the gateway session, receiving the result, verifying the transaction (including the duplicate check) and updating the payment and order. Process 4.0 is split into creating the project and tasks, assigning them, showing each member's tasks, receiving submissions and reviewing them.

## 4.7 Class Diagram

**[Insert Figure 4.22: `swimlane_class_day8.drawio`, page 15]**

*Figure 4.22: Class diagram of the system*

The class diagram has ten classes: User, Service, Order, AIConversation, Payment, Project, Task, Submission, RevisionRequest and PortfolioItem. One User class is used for all three account types, with a `role` attribute. An Order *becomes* a Project, and a Project *contains* Tasks; both are compositions, because a project cannot exist without its order and a task cannot exist without its project. An order can have many payments (the advance, the final payment and any failed attempts) and many revision requests.

## 4.8 Software Analysis Patterns

**[Paste section 3 of `class_diagram_and_patterns.md` here: MVC, Client–Server and Layered Architecture, Party and Role, State Machine, Transaction Record, Adapter, Service Layer.]**

## 4.9 Summary

The analysis shows that the whole system is built around one order and its status. Every diagram uses the same order statuses (Pending, Offered, Accepted, Advance Paid, Preview Sent, Preview Approved, Fully Paid, Completed, Rejected and Cancelled) and the same task statuses (To Do, In Progress, Submitted, Correction Needed and Approved). These statuses and the checks between them are the base for the database and interface design in Chapter 7.

> **Note:** the ER diagram, normalization, table structure (`database_design_day9.md`) and wireframes (`wireframes_day10.drawio`, `wireframes_notes_day10.md`) belong to **Chapter 7 (Designing)**, which the plan schedules for the Week 3 off-days.

---

# Chapter 5: Project Management

## 5.1 Introduction

Project management covers how the work was planned, how risks were found and how they were controlled. The project follows the Agile/Incremental process model described in Chapter 3: one increment of the workflow is built, tested and shown to the supervisor each week. This chapter focuses on risk management, using four steps: **identify** the risks, **analyse** how likely and how serious each one is, **plan** how to respond, and **monitor** them during the project with an RMMM plan.

## 5.2 Risk Identification

Risks were found by going through the requirements, the technology stack, the 12-week timeline and the work done in Weeks 1–2.

| ID | Risk | Category | Description |
|---|---|---|---|
| R1 | Payment gateway integration problems | Technical | The SSLCOMMERZ sandbox may be slow or unavailable, and its IPN cannot reach a localhost server, so payment results may not arrive. |
| R2 | Schedule delay | Project | Coding is planned for only six weeks (Weeks 3–8); any delay pushes back testing and documentation. |
| R3 | Scope creep | Project | New features (for example extra AI features, chat or invoices) may be added and take time from the core workflow. |
| R4 | Requirement changes | Business | The supervisor or the company may change rules, such as the payment split or the review steps, after development starts. |
| R5 | Learning curve | Technical / People | Laravel Blade, session login, role middleware and the gateway are new, so first versions may take longer. |
| R6 | Frontend–backend integration issues | Technical | A Blade form and its controller may use different field names, a form may miss its CSRF key, or a page may show data the controller did not send. The frontend was also changed from React to Blade during development, so the pages had to be rebuilt. |
| R7 | Security weaknesses | Technical | A user might access another user's order or task by changing an ID in the URL, or open an admin page or send an admin form without the admin role. |
| R8 | Wrong payment status | Technical | A payment could be confirmed twice or marked paid without backend verification, which breaks the payment rules. |
| R9 | AI service problems | Technical | The AI API may be unavailable, slow, costly or give unsuitable answers, and the API key could be exposed. |
| R10 | Data loss | Technical | The local database or code could be lost through a disk failure or a mistake. |
| R11 | Limited supervisor availability | Project | Feedback may be delayed, so problems are found later. |
| R12 | Hardware or software failure | Project | The laptop, XAMPP, Node or other tools may stop working. |

## 5.3 Risk Analysis

Each risk is given a **probability** (how likely it is) and an **impact** (how serious it would be). Impact uses four levels: 1 = negligible, 2 = marginal, 3 = critical, 4 = catastrophic. **Risk exposure** is probability × impact, and the table is sorted from the highest exposure to the lowest.

| Rank | ID | Risk | Probability | Impact | Exposure |
|---|---|---|---|---|---|
| 1 | R1 | Payment gateway integration problems | 60% | 4 (catastrophic) | 2.40 |
| 2 | R2 | Schedule delay | 50% | 4 (catastrophic) | 2.00 |
| 3 | R8 | Wrong payment status | 40% | 4 (catastrophic) | 1.60 |
| 4 | R7 | Security weaknesses | 40% | 3 (critical) | 1.20 |
| 5 | R6 | Frontend–backend integration issues | 50% | 2 (marginal) | 1.00 |
| 6 | R3 | Scope creep | 30% | 3 (critical) | 0.90 |
| 7 | R5 | Learning curve | 40% | 2 (marginal) | 0.80 |
| 8 | R4 | Requirement changes | 30% | 2 (marginal) | 0.60 |
| 9 | R9 | AI service problems | 30% | 2 (marginal) | 0.60 |
| 10 | R10 | Data loss | 10% | 4 (catastrophic) | 0.40 |
| 11 | R11 | Limited supervisor availability | 30% | 1 (negligible) | 0.30 |
| 12 | R12 | Hardware or software failure | 10% | 2 (marginal) | 0.20 |

The **AI service** has a marginal impact because it is a Should-Have feature: if it fails, customers can still fill in the order form manually. The **payment** risks have the highest impact because the core workflow cannot be completed without both payments.

## 5.4 Risk Planning

Each risk has a strategy: **avoid** (remove the cause), **mitigate** (lower the probability or impact), **transfer** (move the risk to someone else) or **accept** (live with it and have a backup plan).

| ID | Strategy | Planned response |
|---|---|---|
| R1 | Mitigate | Build and test the payment module early, in Week 5. Verify every payment with the SSLCOMMERZ validation API from the success URL, so the result does not depend only on the IPN. Use a tunnel such as ngrok when the IPN must be tested. Keep a clearly labelled simulation as a fallback. |
| R2 | Mitigate | Follow the weekly plan; build Must-Have features first; track progress every day in the Daily Evaluation form; use the review days in Weeks 10–11 as buffer. |
| R3 | Avoid | Keep to the MoSCoW list and the out-of-scope list. Add a new feature only if the supervisor agrees and the core workflow already works end to end. |
| R4 | Mitigate | Get the requirements and diagrams approved in Weeks 1–2. Keep business rules (percentages, statuses) in one place in the code so they are easy to change. |
| R5 | Mitigate | Learn each tool just before its increment, using the official Laravel and Blade documentation, and build small test examples first. |
| R6 | Mitigate | Keep the frontend and backend in one Laravel project (Blade), so no API, token or CORS setup is needed; use the same field names in the form, the FormRequest and the model; add `@csrf` to every form; cover each page with a feature test. |
| R7 | Mitigate | Use role middleware on every protected route; check ownership in the controller or a policy (an order belongs to its customer, a task to its member); validate all input with FormRequest classes; test with users of other roles. |
| R8 | Avoid | Mark a payment as paid only after backend validation; make `transaction_id` unique; check the current order status before every change; write tests for these rules. |
| R9 | Accept / Mitigate | Keep the API key only in the Laravel `.env` file; limit the number of messages per customer; validate the AI reply on the server; show a message and keep the manual form available if the AI fails. |
| R10 | Avoid | Push code to GitHub at the end of every working day; export the database regularly; keep seed files so test data can be rebuilt. |
| R11 | Mitigate | Book a fixed weekly review time with the supervisor and send a short written update with screenshots. |
| R12 | Accept | Keep the project on GitHub and write setup instructions, so the work can continue on another computer. |

## 5.5 RMMM Plan

RMMM stands for **Risk Mitigation, Monitoring and Management**. Mitigation is what is done in advance to reduce the risk, monitoring is how the risk is watched during the project, and management is what is done if the risk actually happens. The plan below covers the six highest risks.

### R1: Payment gateway integration problems
- **Mitigation:** Start the payment module in Week 5 with the sandbox credentials; verify results with the validation API; keep the gateway code in one service class.
- **Monitoring:** Test a full sandbox payment after every change to the payment code; log every gateway request and response.
- **Management:** If the sandbox is down, continue with the clearly labelled simulation so the rest of the workflow can be built and tested, and switch back when the sandbox works again.

### R2: Schedule delay
- **Mitigation:** Build in the order of the workflow and finish Must-Have features first.
- **Monitoring:** Compare the work done with the daily plan at the end of every day and every week.
- **Management:** Move unfinished work to the off-days or the review days; drop Could-Have features (C1–C4) before touching Must-Have features; tell the supervisor early.

### R8: Wrong payment status
- **Mitigation:** Backend verification, unique transaction IDs and status checks before every change.
- **Monitoring:** Automated tests for the payment rules; check the payments table after each test payment.
- **Management:** If a wrong status is found, fix the record using the gateway transaction report, find the cause, and add a test that covers the case.

### R7: Security weaknesses
- **Mitigation:** Middleware, ownership checks, FormRequest validation and hashed passwords.
- **Monitoring:** Feature tests (PHPUnit) open each page and send each form as a user of the wrong role and with another user's IDs.
- **Management:** Fix the endpoint at once, add a test for it, and check similar endpoints for the same mistake.

### R6: Frontend–backend integration issues
- **Mitigation:** One Laravel project with Blade pages; the same field names in the form, the FormRequest and the model; `@csrf` in every form.
- **Monitoring:** Open each page in the browser after every change and check the Laravel log (`storage/logs/laravel.log`).
- **Management:** Read the validation errors and the Laravel log, fix the mismatch in the Blade view or the controller, and add a feature test that covers the page.

### R3: Scope creep
- **Mitigation:** Follow the MoSCoW and out-of-scope lists.
- **Monitoring:** Before starting any new item, check whether it is in the plan.
- **Management:** Write new ideas in the Future Plan section of Chapter 10 instead of building them now.

## 5.6 Summary

Twelve risks were identified. The highest are the payment gateway integration, the schedule and the correctness of payment status, because the core workflow depends on them. Each risk has a planned response, and the six highest have a full RMMM plan. The risk table will be checked every week and updated when a risk changes or a new one appears.
