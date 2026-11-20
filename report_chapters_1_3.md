# Web Design Company Management System

Practicum Report: Chapters 1–3

> Text in **[square brackets]** is information only you can fill in (company name, dates, names). Replace it before submitting.

---

# Chapter 1: Introduction

## 1.1 Background

Small and medium web design companies receive website orders from many customers at the same time. Each order goes through several steps: agreeing on the price and deadline, collecting payments, dividing the work among designers and developers, reviewing the work, getting the customer's approval and finally delivering the website.

In many companies these steps are handled through phone calls, messaging apps and personal notes. This works for a few orders, but as the number of customers grows, it becomes hard to know which order is at which stage, who is working on which task and which payments have been received.

This practicum project builds a web-based system that manages one complete order-to-delivery workflow for **[Company Name]**, a web design company in **[City]**.

## 1.2 Problem Statement

At present, website orders, advance and final payments, task work and customer reviews are handled by chat and phone, so nothing is tracked in one place. As a result:

- the admin cannot see the status of every order and task at a glance;
- customers do not know how far their project has progressed;
- payments are hard to match with orders, and work sometimes starts before the advance is paid;
- review comments and revision requests get lost, so corrections are missed;
- final files can be handed over before the full payment is received.

## 1.3 Motivation

The company needs one place where the customer, the admin and the team members can all see the same order, the same tasks and the same payment status. A system that enforces the business rules, for example "no work before the advance payment" and "no delivery before the full payment", reduces mistakes and saves time for everyone.

For the student, the project is a chance to build a complete full-stack application with Laravel (Blade pages), a MySQL database, role-based access control and a payment gateway, following a real software engineering process.

## 1.4 Objectives

### 1.4.1 Broad Objective

To develop a web-based management system that runs one complete order-to-delivery workflow for a web design company, from the customer's order to the final delivery, with role-based access for customers, the admin and team members.

### 1.4.2 Specific Objectives

1. To build a public website where visitors can view the company's services and portfolio without an account.
2. To provide secure registration and login with role-based access control for Customer, Admin and Team Member.
3. To let customers place orders online and let the admin approve or reject them and propose a price and deadline that the customer must accept.
4. To integrate the SSLCOMMERZ sandbox for a 30% advance and a 70% final payment, verified on the backend.
5. To let the admin manage team members, create projects and tasks, and assign each task to one team member.
6. To let team members update task progress and submit work with a note and a link, and let the admin approve the work or request corrections.
7. To let customers track progress, review a preview, approve it or request revisions, and receive the final delivery only after full payment.
8. To test the complete workflow and the payment rules, and to document the system for future maintenance.

## 1.5 Scope

The system manages a customer's website order from the first request to the final delivery. A customer places an order, the admin approves it, and the customer pays an advance. Team members then complete their assigned tasks, the customer reviews the result, and the admin delivers the project after the final payment.

The goal is a single, fully working order-to-delivery workflow, not a complete business-management platform. Features such as payroll, internal chat, a blog and real-money payments are outside the scope (see Section 3.9).

## 1.6 Expected Outcome

At the end of the practicum, the complete workflow will run end to end with one customer account, one admin account and several team-member accounts:

Order → Admin Approval → 30% Advance Payment → Task Assignment → Work Submission → Admin Review → Customer Approval → 70% Final Payment → Delivery

Success is measured by a fully working end-to-end process rather than by the number of features.

## 1.7 Report Organisation

- **Chapter 1** introduces the project, the problem and the objectives.
- **Chapter 2** gives an overview of the organisation where the practicum took place.
- **Chapter 3** describes how the requirements were collected, written and prioritised.
- **Chapter 4** presents the analysis with the use case, activity and other UML diagrams.
- **Chapter 5** covers project management and risk analysis.
- **Chapter 6** presents project planning with function points, the Gantt chart and the accounts table.
- **Chapter 7** describes the system design.
- **Chapter 8** covers system quality and testing.
- **Chapter 9** discusses ethical considerations.
- **Chapter 10** concludes the report with limitations and the future plan.

---

# Chapter 2: Organization Overview

## 2.1 About the Organization

**[Company Name]** is a web design and development company located in **[address / city]**. It was founded in **[year]** and currently has about **[number]** employees. The company builds websites for small businesses, shops, institutions and individuals.

## 2.2 Mission and Vision

- **Mission:** **[Write the company's mission, or ask your supervisor. Example: "To help local businesses go online with affordable, modern and reliable websites."]**
- **Vision:** **[Write the company's vision. Example: "To become a trusted digital partner for small and medium businesses in Bangladesh."]**

## 2.3 Services

The company offers the following services: **[keep the ones that are true and add others]**

- Business and portfolio websites
- E-commerce websites with online payment
- Website redesign
- Landing pages
- UI/UX design
- Website maintenance and support

## 2.4 Organisational Structure

**[Draw or describe the real structure. A typical structure is given below.]**

| Position | Responsibility |
|---|---|
| **[Managing Director / CEO]** | Overall management and business decisions |
| Project Manager (Admin) | Talks with customers, sets prices and deadlines, assigns and reviews work |
| UI/UX Designer | Designs layouts and prototypes, for example in Figma |
| Frontend Developer | Builds the user interface |
| Backend Developer | Builds the server, database and integrations |
| **[Other roles]** | **[...]** |

In the system, the Project Manager is the **Admin**, and designers and developers are **Team Members**.

## 2.5 Current Working Process

At present the company handles orders as follows:

1. A customer contacts the company by phone, Facebook page or messaging app.
2. The manager discusses the requirements and tells the customer a price and a deadline in the chat.
3. The customer sends the advance by mobile banking or bank transfer, and the manager notes it manually.
4. The manager divides the work and tells team members their tasks through chat.
5. Team members send their work links in chat, and the manager checks them.
6. The manager sends a preview link to the customer, and feedback comes back through chat.
7. After the final payment, the website is delivered.

**[Adjust these steps to match what your supervisor told you on Day 1.]**

## 2.6 Problems in the Current Process

- Order details, prices and agreements are scattered across chat messages.
- No single view shows the status of all orders and tasks.
- Payments are recorded manually and are hard to match with orders.
- Team members' work and the manager's feedback get lost in long chats.
- Customers have to ask repeatedly about the progress of their project.

These problems are the reason for the project described in this report.

## 2.7 My Role in the Organisation

During the practicum I worked as a **[Software Developer Intern]** under the supervision of **[Supervisor Name, Designation]**, from **[start date]** to **[end date]**. My responsibilities were to collect the requirements, design the system, develop the Laravel application and its Blade pages, test the workflow and document the project.

---

# Chapter 3: Requirement Engineering

## 3.1 Requirement Engineering Process

Requirement engineering is the process of finding out, writing, checking and managing what a system must do. In this project it was done in four steps:

1. **Elicitation:** collecting the requirements from the stakeholders.
2. **Analysis:** removing conflicts and unclear points, and deciding priorities.
3. **Specification:** writing the requirements in a numbered and clear form.
4. **Validation:** checking the requirements with the supervisor and correcting them.

## 3.2 Stakeholders

| Stakeholder | Interest in the system |
|---|---|
| Company management / supervisor | Wants all orders, payments and work tracked in one place |
| Admin (project manager) | Reviews orders, sets prices, manages team and work |
| Customer | Wants to order easily, pay safely and follow the progress |
| Team member | Wants a clear list of tasks and an easy way to submit work |
| Visitor | Wants to see the services and previous work before ordering |
| Student developer | Builds and documents the system |

## 3.3 Requirement Elicitation Techniques

- **Interviews:** meetings with the company supervisor about the services and how website orders are handled today.
- **Document study:** reading the Requirements Specification of the project.
- **Observation:** looking at how orders, payments and tasks are currently handled through chat and phone.
- **Study of similar systems:** looking at three or four similar web design company websites and their service and portfolio pages.

## 3.4 Users and Roles

| User | Account | Responsibilities |
|---|---|---|
| Visitor | No account required | Browses the public website, services and portfolio |
| Customer | Self-registered | Places orders, makes payments, tracks progress, reviews work and receives the final delivery |
| Admin | System account | Reviews orders, sets prices and deadlines, manages team members, assigns tasks, reviews work and delivers projects |
| Team Member | Created by the admin | Works on assigned tasks, updates progress and submits work for review |

## 3.5 User Requirements

### 3.5.1 Visitor
The visitor must be able to:
- UR-V1: View services, company information and previous projects without creating an account.

### 3.5.2 Customer
The customer must be able to:
- UR-C1: Register, log in and place an order describing the required website.
- UR-C2: Optionally describe the required website in plain language and get help from an AI assistant to choose a service and fill in the order form.
- UR-C3: Review the admin's proposed price and deadline before agreeing to the order.
- UR-C4: Pay an advance on acceptance and pay the remaining balance after approving the work.
- UR-C5: Track the progress of the project.
- UR-C6: Preview the completed website and either approve it or request changes.
- UR-C7: Receive the final deliverables once full payment is complete.

### 3.5.3 Admin
The admin must be able to:
- UR-A1: Review incoming orders, approve or reject them, and set prices and deadlines.
- UR-A2: Add and manage team-member accounts as employees join or leave.
- UR-A3: Divide projects into tasks and assign each task to a specific team member.
- UR-A4: Monitor progress, review submitted work and request corrections.
- UR-A5: Send completed projects to customers for review and deliver them after final payment.
- UR-A6: Showcase a delivered project in the public portfolio when the customer grants permission (optional).

### 3.5.4 Team Member
The team member must be able to:
- UR-T1: View only the tasks assigned to them and update their progress.
- UR-T2: Submit a completed task with a short note and a link to the work.

## 3.6 Software Requirements

| Component | Technology |
|---|---|
| Frontend | Laravel Blade templates with Tailwind CSS (built with Vite) |
| Backend | Laravel 12 (MVC) with session-based authentication and role-based access control |
| Database | MySQL |
| Development tools | VS Code, Git and GitHub, PHPUnit, Figma and a web browser |
| Payment testing | SSLCOMMERZ sandbox; clearly labelled bKash and Nagad simulation where the sandbox does not support them |
| AI service | An LLM API called only from the Laravel backend (for the AI Order Assistant) |

## 3.7 Functional Requirements

### FR-1 Public Website
- FR-1.1 The system shall display Home, Services, Portfolio and Contact pages to visitors.

### FR-2 Authentication and Access Control
- FR-2.1 The system shall allow customers to register and all account holders to log in and log out.
- FR-2.2 The system shall restrict access to features and data according to the user's role.

### FR-3 Order Management
- FR-3.1 The system shall allow a logged-in customer to place an order with service and project details.
- FR-3.2 The system shall allow the admin to view, approve or reject an order and enter a proposed price and deadline.
- FR-3.3 The system shall allow the customer to accept the proposed price and deadline before any payment is requested.

### FR-4 Payment Processing
- FR-4.1 The system shall request and record a 30% advance payment after the customer accepts the offer.
- FR-4.2 The system shall request and record the remaining 70% payment after the customer approves the preview.
- FR-4.3 The system shall store the payment type, amount, status and transaction reference for both payments.
- FR-4.4 The system shall verify gateway payment results on the backend before treating a payment as successful.

### FR-5 Team Management
- FR-5.1 The system shall allow the admin to add, view and deactivate team-member accounts.

### FR-6 Project and Task Management
- FR-6.1 The system shall allow the admin to create a project and its tasks once the advance payment is confirmed.
- FR-6.2 The system shall allow the admin to assign each task to one team member.
- FR-6.3 The system shall display each team member's assigned tasks and allow progress updates.
- FR-6.4 The system shall allow a team member to submit a task with a short note and an external work link.
- FR-6.5 The system shall record who submitted each task and allow the admin to approve it or request corrections.
- FR-6.6 The system shall show the admin the status of all project tasks.

### FR-7 Review and Revision
- FR-7.1 The system shall allow the admin to send a project preview to the customer after reviewing the team's work.
- FR-7.2 The system shall allow the customer to approve the preview or request revisions with comments.
- FR-7.3 The system shall allow the admin to assign correction tasks when the customer requests revisions.

### FR-8 Customer Dashboard
- FR-8.1 The system shall display the customer's own orders, project information and payment status.
- FR-8.2 The system shall show customers a simplified view of project progress.

### FR-9 Delivery and Portfolio
- FR-9.1 The system shall permit final delivery only after full payment has been confirmed.
- FR-9.2 The system may allow the admin to add a delivered project to the portfolio with the customer's permission.

### FR-10 AI Order Assistant
- FR-10.1 The system shall allow a logged-in customer to start the AI Order Assistant from the Place Order page.
- FR-10.2 The system shall let the customer describe the required website in plain language, and the assistant shall ask follow-up questions (such as number of products, online payment, delivery system, number of pages, budget idea and timeline) until it has enough information.
- FR-10.3 The assistant shall suggest the most suitable service and a list of likely required features.
- FR-10.4 The system shall pre-fill the Order Form with the assistant's summary, and the customer shall be able to edit every field before submitting.
- FR-10.5 The assistant shall not quote prices or deadlines and shall not submit an order on the customer's behalf.
- FR-10.6 The system shall save the conversation and summary with the order and show them to the admin during order review.
- FR-10.7 The customer shall always be able to place an order without using the assistant.

## 3.8 Non-Functional Requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-1 | Usability | The system shall be easy to use on both mobile and desktop. |
| NFR-2 | Security | Passwords shall be hashed, protected pages shall require login, and users shall see only the data their role allows. |
| NFR-3 | Security | The AI service API key shall be stored only on the server and never sent to the browser. |
| NFR-4 | Reliability | Inputs and payments shall be validated on the server, with no duplicate payment confirmations. |
| NFR-5 | Reliability | The AI's response shall be validated on the server; if the AI service is unavailable, the normal order form shall still work. Each customer shall have a message limit for the assistant. |
| NFR-6 | Privacy | The customer shall be told that the assistant is an AI and that their description is sent to an external AI service. |
| NFR-7 | Maintainability | Code shall be well organised and include setup instructions. |
| NFR-8 | Testability | The main workflow and payment rules shall be tested. |

## 3.9 Business Rules

### 3.9.1 Orders and Pricing
- BR-1 Customers must register or log in before placing an order.
- BR-2 The admin sets the price and deadline, and the customer must accept both before making any payment.
- BR-3 The AI assistant only helps prepare the order; the customer submits it, and only the admin sets the price and deadline.

### 3.9.2 Work and Review
- BR-4 Work begins only after a successful 30% advance payment.
- BR-5 Each task is assigned to one team member at a time; a project may have many tasks and team members.
- BR-6 Team members carry out the actual work outside the system, for example in VS Code, GitHub or Figma, and submit a note and link as evidence.
- BR-7 Submitting a task does not approve it; the admin must review every submission.
- BR-8 Customer revision requests are routed to the admin, who assigns the required corrections.

### 3.9.3 Payment and Delivery
- BR-9 The customer must approve the preview before paying the final 70%.
- BR-10 Final project files or delivery access are released only after full payment has been verified.
- BR-11 Only approved projects with the customer's permission may be added to the public portfolio.

## 3.10 Out of Scope

The following features are excluded from this practicum:
- Blog and support ticket system
- Super-admin role or a multi-level employee hierarchy
- Attendance, salary, payroll and HR management
- Internal chat or a full project-management board
- GitHub API integration, source-code hosting or an online code editor
- Domain or hosting sales and automatic deployment
- Advanced analytics and detailed invoicing
- Real-money production payments
- AI-based price estimation or automatic order approval

## 3.11 Requirement Prioritisation (MoSCoW)

**Must have** means the system fails without it, **Should have** is important but the workflow still works without it, **Could have** is added if time allows, and **Won't have** is out of scope for this practicum.

| Priority | Requirements |
|---|---|
| **Must have** | FR-1.1; FR-2.1–2.2; FR-3.1–3.3; FR-4.1–4.4; FR-5.1; FR-6.1–6.5; FR-7.1–7.2; FR-9.1; NFR-2, NFR-4 |
| **Should have** | FR-6.6; FR-7.3; FR-8.1–8.2; FR-10.1–10.7; NFR-1, NFR-3, NFR-5–NFR-8 |
| **Could have** | FR-9.2 (portfolio); bKash and Nagad simulation |
| **Won't have** | Everything listed in Section 3.10 |

## 3.12 Process Model: Agile / Incremental

### 3.12.1 Chosen Model

The project follows an **Agile / Incremental** process model. The system is built in increments of about one week. Each increment adds one working part of the workflow, is tested, and is shown to the supervisor before the next one starts.

### 3.12.2 Reasons for Choosing This Model

1. **The workflow is naturally divided into stages.** The eleven stages can be built and tested one after another, with each stage depending on the one before it.
2. **Working software early.** A working part of the system is ready every week, so progress is visible and problems are found early.
3. **Regular supervisor feedback.** The supervisor sees each increment and can ask for changes while they are still cheap to make.
4. **Requirements can change.** New ideas, such as the AI Order Assistant, can be added to a later increment without redesigning the whole system.
5. **Lower risk.** The payment integration gets its own increment and is tested on its own before the later modules depend on it.
6. **Fits a fixed 12-week timeline.** Must-have features are built first. If time runs short, only Could-have features are dropped.

The Waterfall model was not chosen because it needs all requirements fixed at the start and produces working software only near the end, which is risky in a 12-week practicum with weekly feedback.

### 3.12.3 Increments

| Week | Increment | Result |
|---|---|---|
| 1–2 | Requirements, analysis and design | Requirements, all UML diagrams, database and UI design |
| 3 | Increment 1: Setup, database, authentication, public website | Login with roles; public pages work |
| 4 | Increment 2: Order management and proposal | Customer orders; admin approves and sets price |
| 5 | Increment 3: Payment processing | 30% and 70% payments through SSLCOMMERZ sandbox |
| 6 | Increment 4: Team, projects and tasks | Team members, projects, task assignment and submission |
| 7 | Increment 5: Review, revision and delivery | Internal review, customer preview, delivery |
| 8 | Increment 6: Dashboard, portfolio, AI assistant, integration | Full end-to-end workflow |
| 9 | Testing | Workflow and payment rules tested |
| 10–12 | Code review, documentation and final demonstration | Clean code, report and submission |

## 3.13 Requirement Validation

The requirements were validated by:
- reviewing them with the company supervisor and correcting the points mentioned;
- checking that every stage of the core workflow is covered by at least one functional requirement;
- drawing the use case diagram and the workflow flow chart (Chapter 4) and checking them against the requirements.
