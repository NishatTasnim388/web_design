# Requirements Specification: Web Design Company Management System

Version 2: the original specification (Oct 27, 2026, @Afridi) with the AI Order Assistant added. Every original requirement is kept unchanged. The new items are listed in Section 11.

## 1. Introduction

The system delivers one complete order-to-delivery workflow for a web design company.

### 1.1 Scope

The system manages a customer's website order from initial request to final delivery. A customer places an order, the admin approves it, and the customer pays an advance. Team members then complete assigned tasks, the customer reviews the result, and the admin delivers the project after final payment. The objective is a single, fully working order-to-delivery workflow rather than a complete business-management platform.

When placing an order, the customer may use an AI Order Assistant. The customer describes the required website in plain language, and the assistant asks follow-up questions, suggests a suitable service and fills in the order form. The assistant only helps the customer prepare the order. It does not set prices, approve orders or replace any step of the workflow.

## 2. Users and Roles

The system serves four user types, three of which log in with their own accounts.

| User | Account | Responsibilities |
|---|---|---|
| Visitor | No account required | Browses the public website, services, and portfolio. |
| Customer | Self-registered | Places orders (optionally with help from the AI Order Assistant), makes payments, tracks progress, reviews work, and receives the final delivery. |
| Admin | System account | Reviews orders (including the AI conversation summary, if any), sets prices and deadlines, manages team members, assigns tasks, reviews work, and delivers projects. |
| Team Member | Created by the admin | Works on assigned tasks, updates progress, and submits work for review. |

Customers register themselves, while team-member accounts are created and deactivated by the admin.

The AI Order Assistant is not a user. It is an external AI service that the Laravel backend calls on the customer's behalf.

## 3. Core Workflow

Every order moves through the same eleven stages, with two review loops for corrections and revisions.

1. **Browse.** The visitor views services and previous work.
2. **Order.** The customer registers or logs in and submits an order with project requirements. The customer may first use the AI Order Assistant to describe the website and pre-fill the order form, then checks and edits the form before submitting it.
3. **Proposal.** The admin reviews the order and proposes a price and deadline, which the customer accepts.
4. **Advance payment.** The customer pays a 30% advance through the test payment gateway.
5. **Planning.** The admin creates the project, divides it into tasks, and assigns each task to a team member.
6. **Development.** Team members work in their usual tools and update task progress in the system.
7. **Internal review.** Team members submit work links and notes; the admin approves the work or requests corrections.
8. **Customer review.** The admin sends a completed preview; the customer approves it or requests revisions.
9. **Final payment.** The customer pays the remaining 70% through the test payment gateway.
10. **Delivery.** The admin delivers the final website link or project files.
11. **Portfolio (optional).** With the customer's permission, the admin adds the finished project to the public portfolio.

Correction requests at stage 7 and revision requests at stage 8 return the affected work to stage 6.

## 4. User Requirements

User requirements state what each type of user must be able to accomplish with the system.

### 4.1 Visitor

The visitor must be able to:

- View services, company information, and previous projects without creating an account.

### 4.2 Customer

The customer must be able to:

- Register, log in, and place an order describing the required website.
- Optionally describe the required website in plain language to the AI Order Assistant, answer its questions, and receive a suggested service, a list of likely features and a pre-filled order form.
- Review the admin's proposed price and deadline before agreeing to the order.
- Pay an advance on acceptance and pay the remaining balance after approving the work.
- Track the progress of the project.
- Preview the completed website and either approve it or request changes.
- Receive the final deliverables once full payment is complete.

### 4.3 Admin

The admin must be able to:

- Review incoming orders, approve or reject them, and set prices and deadlines.
- See the AI conversation and summary attached to an order, if the customer used the assistant.
- Add and manage team-member accounts as employees join or leave.
- Divide projects into tasks and assign each task to a specific team member.
- Monitor progress, review submitted work, and request corrections.
- Send completed projects to customers for review and deliver them after final payment.
- Showcase a delivered project in the public portfolio when the customer grants permission. (Optional)

### 4.4 Team Member

The team member must be able to:

- View only the tasks assigned to them and update their progress.
- Submit a completed task with a short note and a link to the work.

## 5. Software Requirements

The system is built on the following technology stack and development tools.

| Component | Technology |
|---|---|
| Frontend | Laravel Blade templates with Tailwind CSS or a comparable styling framework |
| Backend | Laravel (MVC) with authentication and role-based access control |
| Database | MySQL |
| Development tools | VS Code, Git and GitHub, PHPUnit, and a web browser |
| Payment testing | SSLCOMMERZ sandbox or equivalent; clearly labelled bKash and Nagad simulation where the sandbox does not support them |
| AI service | A large language model API (for example Google Gemini, OpenAI or Anthropic Claude, free or trial tier), called only from the Laravel backend |

## 6. Functional Requirements

Functional requirements define the features the system shall provide, grouped by module.

### 6.1 Public Website

- The system shall display Home, Services, Portfolio, and Contact pages to visitors.

### 6.2 Authentication and Access Control

- The system shall allow customers to register and all account holders to log in and log out.
- The system shall restrict access to features and data according to the user's role.

### 6.3 Order Management

- The system shall allow a logged-in customer to place an order with service and project details.
- The system shall allow the admin to view, approve, or reject an order and enter a proposed price and deadline.
- The system shall allow the customer to accept the proposed price and deadline before any payment is requested.

### 6.4 Payment Processing

- The system shall request and record a 30% advance payment after the customer accepts the offer.
- The system shall request and record the remaining 70% payment after the customer approves the preview.
- The system shall store the payment type, amount, status, and transaction reference for both payments.
- The system shall verify gateway payment results on the backend before treating a payment as successful.

### 6.5 Team Management

- The system shall allow the admin to add, view, and deactivate team-member accounts.

### 6.6 Project and Task Management

- The system shall allow the admin to create a project and its tasks once the advance payment is confirmed.
- The system shall allow the admin to assign each task to one team member.
- The system shall display each team member's assigned tasks and allow progress updates.
- The system shall allow a team member to submit a task with a short note and an external work link.
- The system shall record who submitted each task and allow the admin to approve it or request corrections.
- The system shall show the admin the status of all project tasks.

### 6.7 Review and Revision

- The system shall allow the admin to send a project preview to the customer after reviewing the team's work.
- The system shall allow the customer to approve the preview or request revisions with comments.
- The system shall allow the admin to assign correction tasks when the customer requests revisions.

### 6.8 Customer Dashboard

- The system shall display the customer's own orders, project information, and payment status.
- The system shall show customers a simplified view of project progress.

### 6.9 Delivery and Portfolio

- The system shall permit final delivery only after full payment has been confirmed.
- The system may allow the admin to add a delivered project to the portfolio with the customer's permission.

### 6.10 AI Order Assistant

- The system shall allow a logged-in customer to start the AI Order Assistant from the Place Order page.
- The system shall let the customer describe the required website in plain language, and the assistant shall ask follow-up questions (such as number of products, online payment, delivery system, number of pages, budget idea and timeline) until it has enough information.
- The assistant shall suggest the most suitable service and a list of likely required features.
- The system shall pre-fill the order form with the assistant's summary, and the customer shall be able to edit every field before submitting.
- The assistant shall not quote prices or deadlines and shall not submit an order on the customer's behalf.
- The system shall save the conversation and summary with the order and show them to the admin during order review.
- The customer shall always be able to place an order without using the assistant.

## 7. Non-Functional Requirements

Non-functional requirements define the quality standards the system must meet.

| Category | Requirement |
|---|---|
| Usability | The system shall be easy to use on both mobile and desktop. |
| Security | Passwords shall be hashed, protected pages shall require login, and users shall see only the data their role allows. |
| Security | The AI service API key shall be stored only on the server and never sent to the browser. |
| Reliability | Inputs and payments shall be validated on the server, with no duplicate payment confirmations. |
| Reliability | The AI's response shall be validated on the server. If the AI service is unavailable, the normal order form shall still work. Each customer shall have a message limit for the assistant. |
| Privacy | The customer shall be told that the assistant is an AI and that their description is sent to an external AI service. |
| Maintainability | Code shall be well organised and include setup instructions. |
| Testability | The main workflow and payment rules shall be tested. |

## 8. Business Rules

The following rules govern how orders, work, and payments progress through the system.

### 8.1 Orders and Pricing

- Customers must register or log in before placing an order.
- The admin sets the price and deadline, and the customer must accept both before making any payment.
- The AI Order Assistant only helps prepare the order. The customer submits it, and only the admin sets the price and deadline.

### 8.2 Work and Review

- Work begins only after a successful 30% advance payment.
- Each task is assigned to one team member at a time; a project may have many tasks and team members.
- Team members carry out the actual work outside the system, for example in VS Code, GitHub, or Figma, and submit a note and link as evidence.
- Submitting a task does not approve it; the admin must review every submission.
- Customer revision requests are routed to the admin, who assigns the required corrections.

### 8.3 Payment and Delivery

- The customer must approve the preview before paying the final 70%.
- Final project files or delivery access are released only after full payment has been verified.
- Only approved projects with the customer's permission may be added to the public portfolio.

## 9. Out of Scope

The following features are excluded from this practicum:

- Blog and support ticket system
- Super-admin role or a multi-level employee hierarchy
- Attendance, salary, payroll, and HR management
- Internal chat or a full project-management board (the AI Order Assistant is not internal chat: it only helps a customer prepare an order and does not connect users with each other)
- GitHub API integration, source-code hosting, or an online code editor
- Domain or hosting sales and automatic deployment
- Advanced analytics and detailed invoicing
- Real-money production payments
- AI-based price estimation, automatic order approval, or a general-purpose chatbot

## 10. Expected Final Demonstration

The final demonstration shall show the complete workflow running end to end, using one customer account, one admin account, and several team-member accounts.

Order → Admin Approval → 30% Advance Payment → Task Assignment → Work Submission → Admin Review → Customer Approval → 70% Final Payment → Delivery

In the Order step, the demonstration shall also show the customer using the AI Order Assistant to fill in the order form, and the admin seeing the AI summary during order review.

Success is measured by a fully working end-to-end process rather than the number of individual features.

## 11. Changes from Version 1

The AI Order Assistant was added, and the frontend technology was changed from React to Laravel Blade. All other text is the same as the original specification.

| Section | Change |
|---|---|
| 1.1 Scope | Added a paragraph describing the AI Order Assistant and its limits. |
| 2 Users and Roles | Customer and Admin responsibilities mention the assistant; a note says the AI service is not a user. |
| 3 Core Workflow | Stage 2 (Order) says the customer may use the assistant before submitting. |
| 4.2 Customer, 4.3 Admin | One new requirement each. |
| 5 Software Requirements | New row: AI service. |
| 6.10 | New module: AI Order Assistant (7 requirements). |
| 7 Non-Functional | Three new rows: API key security, AI reliability and fallback, privacy notice. |
| 8.1 Business Rules | One new rule: the assistant only helps prepare the order. |
| 9 Out of Scope | Clarified that the assistant is not internal chat; added AI price estimation, automatic approval and a general chatbot. |
| 10 Demonstration | The demo also shows the assistant in the Order step. |
| 5 Software Requirements | Frontend changed from React (Vite) to Laravel Blade, and Postman replaced by PHPUnit feature tests (November 2026). The supervisor must approve this change. |
