# Use Case Descriptions

Web Design Company Management System. Each description matches one use case in the use case diagram.

Format: **Actor**, **Precondition** (what must be true before), **Main flow** (main steps), **Alternative flow** (errors or other paths), **Postcondition** (the result).

---

## Visitor

### UC-01: View services
- **Actor:** Visitor (also Customer)
- **Precondition:** None. No account is needed.
- **Main flow:**
  1. The visitor opens the website.
  2. The visitor opens the Services page.
  3. The system shows the list of services with a short description of each.
- **Alternative flow:** If no service is added yet, the system shows "No services available".
- **Postcondition:** The visitor knows which services the company offers.

### UC-02: View portfolio
- **Actor:** Visitor (also Customer)
- **Precondition:** None. No account is needed.
- **Main flow:**
  1. The visitor opens the Portfolio page.
  2. The system shows the finished projects that the admin has published.
  3. The visitor opens one project to see its details and link.
- **Alternative flow:** If no project is published yet, the system shows an empty message.
- **Postcondition:** The visitor has seen the company's previous work.

---

## Customer

### UC-03: Register
- **Actor:** Customer
- **Precondition:** The user does not have an account.
- **Main flow:**
  1. The user opens the Register page.
  2. The user enters name, email, phone and password.
  3. The system validates the data.
  4. The system creates a customer account and logs the user in.
- **Alternative flow:**
  - 3a. A required field is empty or the format is wrong: the system shows the error and the user corrects it.
  - 3b. The email is already registered: the system asks the user to log in instead.
- **Postcondition:** A new customer account exists with the role Customer.

### UC-04: Login / Logout
- **Actor:** Customer, Admin, Team Member
- **Precondition:** The user has an active account.
- **Main flow:**
  1. The user enters email and password.
  2. The system checks the details and the account status.
  3. The system creates a login token and opens the dashboard for the user's role.
  4. When the user clicks Logout, the system deletes the token and returns to the Home page.
- **Alternative flow:**
  - 2a. Wrong email or password: the system shows an error message.
  - 2b. The team member account is deactivated: the system blocks the login.
- **Postcondition:** The user is logged in and can only use the features of their role, or is logged out.

### UC-05: Place order
- **Actor:** Customer
- **Precondition:** The customer is logged in.
- **Main flow:**
  1. The customer clicks Place Order.
  2. The customer selects a service and fills in the project details (requirements, pages, reference sites, notes).
  3. The customer submits the order.
  4. The system validates the form and saves the order with status Pending.
  5. The order appears in My Orders.
- **Alternative flow:**
  - 1a. The user is not logged in: the system sends them to the login page and back.
  - 2a. The customer chooses to use the AI assistant (see UC-06).
  - 4a. The form has errors: the system shows them and the customer corrects the form.
- **Postcondition:** A new order with status Pending is waiting for the admin's review.

### UC-06: Get AI help with order (extends Place order)
- **Actor:** Customer
- **Precondition:** The customer is logged in and is on the Place Order page.
- **Main flow:**
  1. The customer starts the AI assistant.
  2. The customer describes the required website in plain language.
  3. The assistant asks follow-up questions (number of products, online payment, delivery, pages, budget idea, timeline).
  4. The customer answers until the assistant has enough information.
  5. The assistant suggests a service and a list of likely features, without any price.
  6. The system fills the order form with the summary, and the customer can edit it.
- **Alternative flow:**
  - The AI service is unavailable or the message limit is reached: the system shows a message and the customer fills the form manually.
- **Postcondition:** The order form is pre-filled. The conversation is saved with the order when it is submitted.

### UC-07: Accept proposal (price and deadline)
- **Actor:** Customer
- **Precondition:** The admin has approved the order and set a price and deadline.
- **Main flow:**
  1. The customer opens the order and sees the proposed price, deadline and the 30% advance amount.
  2. The customer clicks Accept.
  3. The system marks the proposal as accepted and asks for the advance payment.
- **Alternative flow:**
  - 2a. The customer declines: the order is closed and no payment is requested.
- **Postcondition:** The proposal is accepted and the order is ready for the advance payment.

### UC-08: Make payment (30% advance / 70% final)
- **Actor:** Customer
- **Precondition:**
  - Advance: the customer has accepted the proposal.
  - Final: the customer has approved the preview.
- **Main flow:**
  1. The customer clicks Pay.
  2. The system calculates the amount (30% or 70% of the price) and sends the customer to the SSLCOMMERZ sandbox.
  3. The customer completes the test payment.
  4. The gateway returns the result, and the system verifies it on the backend.
  5. The system saves the payment type, amount, status and transaction ID, and updates the order.
- **Alternative flow:**
  - 3a. The payment fails or is cancelled: the system records it as Failed and the customer can try again.
  - 4a. Verification fails: the system does not mark the payment as successful.
- **Postcondition:** The payment is recorded. After the advance, the admin can create the project. After the final payment, the admin can deliver.

### UC-09: Track progress
- **Actor:** Customer
- **Precondition:** The customer is logged in and has at least one order.
- **Main flow:**
  1. The customer opens My Orders.
  2. The customer opens an order.
  3. The system shows the order status, payments and project progress.
- **Alternative flow:** None.
- **Postcondition:** The customer knows the current stage of the project.

### UC-10: Review preview (approve / request revision)
- **Actor:** Customer
- **Precondition:** The admin has sent a preview of the completed project.
- **Main flow:**
  1. The customer opens the preview link.
  2. The customer clicks Approve.
  3. The system marks the preview as approved and asks for the final 70% payment.
- **Alternative flow:**
  - 2a. The customer requests a revision and writes what to change: the system sends the project back to development.
- **Postcondition:** The preview is approved, or a revision request is saved and the work returns to development.

### UC-11: Receive delivery
- **Actor:** Customer
- **Precondition:** The final payment is complete and the admin has delivered the project.
- **Main flow:**
  1. The customer opens the order.
  2. The system shows the final website link or the project files.
  3. The customer opens or downloads the deliverables.
- **Alternative flow:** None.
- **Postcondition:** The customer has the final project. The order is Completed.

---

## Admin

### UC-12: Review order (approve / reject, set price and deadline)
- **Actor:** Admin
- **Precondition:** The admin is logged in and there is an order with status Pending.
- **Main flow:**
  1. The admin opens the list of new orders.
  2. The admin opens an order and reads the details (and the AI conversation, if any).
  3. The admin approves the order and enters the price and deadline.
  4. The system saves them and shows the proposal to the customer.
- **Alternative flow:**
  - 3a. The admin rejects the order and writes a reason: the system marks it Rejected and the customer can see the reason.
  - 3b. The price or deadline is missing or invalid: the system shows an error.
- **Postcondition:** The order is Approved with a proposal, or Rejected.

### UC-13: Manage team members
- **Actor:** Admin
- **Precondition:** The admin is logged in.
- **Main flow:**
  1. The admin opens the Team page.
  2. The admin adds a team member with name, email, phone, skill and a password.
  3. The system validates the data and creates the account with the role Team Member.
  4. The admin can view the list and deactivate a member who leaves.
- **Alternative flow:**
  - 3a. The email already exists or a field is invalid: the system shows an error.
- **Postcondition:** The team member can log in, or a deactivated member can no longer log in.

### UC-14: Create project and tasks
- **Actor:** Admin
- **Precondition:** The advance payment for the order is confirmed.
- **Main flow:**
  1. The admin opens the paid order and clicks Create Project.
  2. The system creates the project linked to the order.
  3. The admin adds tasks with a title, description and due date.
- **Alternative flow:**
  - 1a. The advance is not paid: the system does not allow the project to be created.
- **Postcondition:** A project with a list of tasks exists.

### UC-15: Assign tasks
- **Actor:** Admin
- **Precondition:** The project has tasks and there is at least one active team member.
- **Main flow:**
  1. The admin opens a task.
  2. The admin selects one active team member.
  3. The system saves the assignment.
- **Alternative flow:** None.
- **Postcondition:** The task appears in the team member's task list.

### UC-16: Monitor and review work (approve / request correction)
- **Actor:** Admin
- **Precondition:** A team member has submitted a task.
- **Main flow:**
  1. The admin opens the project and sees the progress of every task.
  2. The admin opens a submitted task and checks the note and work link.
  3. The admin approves the task.
- **Alternative flow:**
  - 3a. The admin requests a correction with a note: the task goes back to the team member.
- **Postcondition:** The task is approved, or it returns to development.

### UC-17: Send preview to customer
- **Actor:** Admin
- **Precondition:** All tasks of the project are approved.
- **Main flow:**
  1. The admin enters the preview link of the completed website.
  2. The admin clicks Send Preview.
  3. The system makes the preview visible to the customer.
- **Alternative flow:** None.
- **Postcondition:** The customer can review the preview (UC-10).

### UC-18: Deliver project
- **Actor:** Admin
- **Precondition:** The customer has approved the preview and the final payment is confirmed.
- **Main flow:**
  1. The admin opens the project.
  2. The admin adds the final website link or uploads the project files.
  3. The admin clicks Deliver.
  4. The system marks the order Completed and shows the deliverables to the customer.
- **Alternative flow:**
  - 3a. The final payment is not confirmed: the system blocks the delivery.
- **Postcondition:** The project is delivered and the order is Completed.

### UC-19: Add to portfolio (optional)
- **Actor:** Admin
- **Precondition:** The project is delivered and the customer has given permission.
- **Main flow:**
  1. The admin opens the delivered project and clicks Add to Portfolio.
  2. The admin enters a title, short description, image and link.
  3. The system publishes the project on the Portfolio page.
- **Alternative flow:**
  - The customer has not given permission: the option is not available.
- **Postcondition:** The project is visible on the public Portfolio page.

---

## Team Member

### UC-20: View assigned tasks
- **Actor:** Team Member
- **Precondition:** The team member is logged in.
- **Main flow:**
  1. The team member opens My Tasks.
  2. The system shows only the tasks assigned to this team member.
  3. The team member opens a task to see its details, due date and any correction note.
- **Alternative flow:** If no task is assigned, the system shows an empty message.
- **Postcondition:** The team member knows what work to do.

### UC-21: Update progress
- **Actor:** Team Member
- **Precondition:** The task is assigned to this team member.
- **Main flow:**
  1. The team member opens the task.
  2. The team member changes the status (for example To Do, In Progress) or progress percentage.
  3. The system saves the update, and the admin can see it.
- **Alternative flow:**
  - The task belongs to another team member: the system denies access.
- **Postcondition:** The task progress is updated.

### UC-22: Submit work (note + link)
- **Actor:** Team Member
- **Precondition:** The task is assigned to this team member and the work is finished.
- **Main flow:**
  1. The team member opens the task and clicks Submit.
  2. The team member enters a short note and the link to the work.
  3. The system validates the link and marks the task Submitted.
- **Alternative flow:**
  - 3a. The note or link is missing or invalid: the system shows an error.
- **Postcondition:** The task waits for the admin's review (UC-16).
