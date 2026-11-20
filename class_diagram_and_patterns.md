# Class Diagram and Software Analysis Patterns

Web Design Company Management System. This text goes with the Class Diagram (page 15 of `swimlane_class_day8.drawio`) and can be used in Chapter 4 (Analysis) or Chapter 7 (Designing).

---

## 1. Classes and Attributes

| Class | Main attributes | Main operations |
|---|---|---|
| **User** | id, name, email, phone, password (hashed), role (customer / admin / team_member), status (active / inactive), skill | register(), login(), logout(), deactivate() |
| **Service** | id, name, description, is_active | listActive() |
| **Order** | id, customer_id, service_id, requirements, reference_links, price, deadline, status, rejection_reason, preview_link, delivery_link, portfolio_permission | submit(), approve(), reject(), accept(), cancel(), sendPreview(), approvePreview(), deliver() |
| **AIConversation** | id, customer_id, order_id, messages, summary | addMessage(), summarise() |
| **Payment** | id, order_id, type (advance / final), amount, status (Pending / Paid / Failed), transaction_id, paid_at | initiate(), verify(), markPaid(), markFailed() |
| **Project** | id, order_id, title, start_date | createTask(), isReadyForPreview() |
| **Task** | id, project_id, assigned_to, title, description, due_date, status, correction_note | assign(), updateProgress(), approve(), requestCorrection() |
| **Submission** | id, task_id, submitted_by, note, work_link, submitted_at | create() |
| **RevisionRequest** | id, order_id, comments, status (Open / Resolved) | resolve() |
| **PortfolioItem** | id, order_id, title, description, image, live_link | publish() |

**Order status values:** Pending, Offered, Accepted, Advance Paid, Preview Sent, Preview Approved, Fully Paid, Completed, Rejected, Cancelled.

**Task status values:** To Do, In Progress, Submitted, Correction Needed, Approved.

## 2. Relationships

| Relationship | Multiplicity | Meaning |
|---|---|---|
| User *places* Order | 1 to 0..* | A customer can place many orders; each order belongs to one customer. |
| Service *is ordered as* Order | 1 to 0..* | Each order is for one service. |
| AIConversation *helps prepare* Order | 0..1 to 0..1 | An order may have one saved AI conversation. |
| Order *has* Payment | 1 to 0..* | An order has the advance and final payments, plus any failed attempts. |
| Order *becomes* Project (composition) | 1 to 0..1 | A project is created only after the advance payment; it cannot exist without its order. |
| Project *contains* Task (composition) | 1 to 1..* | A project is divided into one or more tasks. |
| User *is assigned* Task | 1 to 0..* | Each task is assigned to one team member at a time. |
| Task *has* Submission | 1 to 0..* | A task can be submitted again after a correction. |
| Order *receives* RevisionRequest | 1 to 0..* | The customer can request revisions more than once. |
| Order *shown as* PortfolioItem | 1 to 0..1 | Only with the customer's permission. |

A single **User** class is used for all three account types, with a `role` attribute, because they share the same login data and differ only in what they are allowed to do.

---

## 3. Software Analysis Patterns

### 3.1 Model–View–Controller (MVC)
The system is one Laravel application that follows MVC. **Models** (User, Order, Payment, Task, ...) hold the data and business rules, **Controllers** receive the browser's requests and check the rules, and the **Views** are Laravel Blade templates that build the HTML pages. This keeps the business logic separate from the user interface.

### 3.2 Client–Server and Layered Architecture
The system is split into layers: the web browser, the Laravel application (routes, controllers and Blade views on the server), and the MySQL database. Each layer talks only to the next one, as the swim-lane diagrams show. The browser never accesses the database directly.

### 3.3 Party and Role
One User (the party) can have one of several roles: customer, admin or team member. Access to features is decided by the role through middleware. This pattern avoids three separate user tables and makes it easy to add a new role later.

### 3.4 State Machine (State Pattern)
An Order and a Task move through fixed states, and only certain changes are allowed. For example, an order can go from *Offered* to *Accepted*, but never from *Pending* straight to *Completed*. Each operation (approve, accept, deliver) first checks the current state. This enforces the business rules: no work before the advance, no delivery before full payment.

### 3.5 Transaction Record
Every payment attempt is saved as its own Payment record with a type, amount, status and gateway transaction ID, instead of only changing a field on the order. This keeps a full history, makes failed attempts visible, and prevents the same transaction from being confirmed twice.

### 3.6 Adapter (Gateway Wrapper)
The payment gateway and the AI service are external systems. Each is called through one wrapper class (for example `PaymentGatewayService` and `AiAssistantService`) with simple methods such as `createSession()`, `validate()` and `chat()`. The rest of the code does not depend on SSLCOMMERZ or a particular AI provider, so the bKash/Nagad simulation or another AI model can be swapped in, and both can be replaced with fakes in tests.

### 3.7 Service Layer
Business actions that touch several models, such as "verify payment and update order status", are written in service classes instead of inside controllers. Controllers stay small, and the same logic can be reused and tested.
