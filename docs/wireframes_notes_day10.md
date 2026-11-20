# Wireframes and DFD Level 2: Notes

Web Design Company Management System. These notes go with `wireframes_day10.drawio` (pages 22–26) and `dfd_level2_day10.drawio` (pages 19–21). They can be used in Chapter 7 (Designing).

---

## 1. Wireframes

The wireframes are low-fidelity: black and white boxes that show the layout and content of each page, not the final colours or images. Each screen is drawn at desktop width. The final design will be built with Tailwind CSS and will also work on mobile.

### 1.1 Navigation bars

| Role | Menu |
|---|---|
| Visitor | Home, Services, Portfolio, Contact, Login, Register |
| Customer | Home, Place Order, My Orders, Profile, Logout |
| Admin | Dashboard, Orders, Team, Projects, Logout |
| Team Member | My Tasks, Logout |

### 1.2 Screens

| Page | Screen | Main elements | Requirement |
|---|---|---|---|
| 22 | Home | Hero with Place Order button, service cards, recent work, footer | FR-1.1 |
| 22 | Services | Service cards with "Order this service" | FR-1.1 |
| 22 | Portfolio | Project images with title and live link | FR-1.1, FR-9.2 |
| 22 | Contact | Company details and map | FR-1.1 |
| 23 | Login | Email, password, error area, link to Register | FR-2.1 |
| 23 | Register | Name, email, phone, password, confirm password | FR-2.1 |
| 23 | Place Order | Service, requirements, reference links, budget idea; AI assistant panel with AI notice | FR-3.1, FR-10 |
| 23 | Offer | Price, deadline, 30% advance, Accept and Pay, Decline | FR-3.3, FR-4.1 |
| 24 | My Orders | Order list with status and View button | FR-8.1 |
| 24 | Order Details | Progress steps, payments, preview with Approve / Request Revision, deliverables | FR-7.2, FR-8.2, FR-9.1 |
| 24 | Payment Result | Success details or failure message with Try Again | FR-4.3 |
| 25 | Admin Dashboard | Counts of new orders, projects, payments, tasks to review; recent orders | FR-6.6 |
| 25 | Orders List | Status filter, search, Review button | FR-3.2 |
| 25 | Order Review | Order details, AI conversation, price, deadline, Send Offer, rejection reason, Reject | FR-3.2, FR-10.6 |
| 25 | Team Members | Member list with Deactivate, Add Team Member form | FR-5.1 |
| 26 | Project and Tasks | Task list with status, Add Task form, Send Preview, Deliver | FR-6.1, FR-6.2, FR-7.1, FR-9.1 |
| 26 | Submission Review | Task details, note and work link, Approve, correction note | FR-6.5 |
| 26 | My Tasks (Team Member) | Only the member's own tasks | FR-6.3 |
| 26 | Task Detail (Team Member) | Correction note, status and progress update, note and work link, Submit Work | FR-6.3, FR-6.4 |

### 1.3 Design rules followed

- Every page has the same top navigation bar for its role, so users always know where they are.
- Buttons that change data (Accept, Pay, Reject, Deliver) are large and clearly labelled.
- Buttons appear only when their rule allows them, for example Deliver only after full payment and Send Preview only after all tasks are approved.
- Error messages appear next to the field or in a fixed message area.
- The AI assistant panel tells the customer it is an AI and that the admin sets the price.

### 1.4 Supervisor review

Show the wireframes to the supervisor and write down any changes they ask for here:

| Screen | Change requested | Done |
|---|---|---|
| | | |
| | | |

---

## 2. DFD Level 2

Level 2 breaks three Level 1 processes into smaller steps. The notation is the same as Level 1 (Gane–Sarson; `*` marks a duplicate entity or store).

### 2.1 Process 2.0 Manage Orders (page 19)

| No. | Sub-process | Input | Output / store |
|---|---|---|---|
| 2.1 | Assist with AI (optional) | Customer's description, AI questions and suggestions | Pre-filled form data; D8 AI Conversations |
| 2.2 | Receive Order | Order details, D3 Services | New order 'Pending' in D2 Orders |
| 2.3 | Review Order | Admin decision, price, deadline; D2 Orders | Offer or rejection reason |
| 2.4 | Send Offer or Rejection | Offer or reason | Shown to the customer; D2 status 'Offered' or 'Rejected' |
| 2.5 | Record Customer Response | Accept or decline | D2 status 'Accepted' or 'Cancelled' |

### 2.2 Process 3.0 Process Payments (page 20)

| No. | Sub-process | Input | Output / store |
|---|---|---|---|
| 3.1 | Calculate Amount | Pay request; price and status from D2 | Amount (30% or 70%) |
| 3.2 | Create Payment Session | Amount; payment page URL from the gateway | Payment 'Pending' in D4; customer redirected |
| 3.3 | Receive Gateway Result | Transaction result from the gateway | Transaction ID and amount |
| 3.4 | Verify Transaction | Gateway validation response; existing payment in D4 | Verified result (duplicates are ignored) |
| 3.5 | Update Payment and Order | Verified result | D4 'Paid' or 'Failed'; D2 'Advance Paid' or 'Fully Paid'; result to customer |

### 2.3 Process 4.0 Manage Projects and Tasks (page 21)

| No. | Sub-process | Input | Output / store |
|---|---|---|---|
| 4.1 | Create Project and Tasks | Admin details; order 'Advance Paid' from D2 | D5 Projects; D6 Tasks 'To Do' |
| 4.2 | Assign Task | Selected member; active members from D1 | assigned_to saved in D6 |
| 4.3 | Show Assigned Tasks | Team member request; D6 | Only that member's tasks |
| 4.4 | Receive Submission | Progress, note, work link | D7 Task Submissions; D6 'Submitted' |
| 4.5 | Review Submission | Admin decision and correction note; D7 | D6 'Approved' or 'Correction Needed'; note to the team member |
