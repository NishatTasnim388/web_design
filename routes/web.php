<?php

use App\Http\Controllers\Web\Admin\DeliveryController as AdminDeliveryController;
use App\Http\Controllers\Web\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Web\Customer\DemoPaymentController as CustomerDemoPaymentController;
use App\Http\Controllers\Web\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Web\Admin\PortfolioController as AdminPortfolioController;
use App\Http\Controllers\Web\Admin\PreviewController as AdminPreviewController;
use App\Http\Controllers\Web\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Web\Admin\RevisionController as AdminRevisionController;
use App\Http\Controllers\Web\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Web\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Web\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Web\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\Web\Admin\TaskReviewController as AdminTaskReviewController;
use App\Http\Controllers\Web\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\Web\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Web\Admin\TaskDraftController;
use App\Http\Controllers\Web\AlertController;
use App\Http\Controllers\Web\AttachmentController;
use App\Http\Controllers\Web\ContactController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Web\Customer\AssistantController as CustomerAssistantController;
use App\Http\Controllers\Web\Customer\ChangeRequestController as CustomerChangeRequestController;
use App\Http\Controllers\Web\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\Web\Customer\PreviewController as CustomerPreviewController;
use App\Http\Controllers\Web\Customer\ReviewController as CustomerReviewController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\OrderMessageController;
use App\Http\Controllers\Web\WorkUpdateCommentController;
use App\Http\Controllers\Web\Customer\WorkUpdateController as CustomerWorkUpdateController;
use App\Http\Controllers\Web\Admin\WorkUpdateController as AdminWorkUpdateController;
use App\Http\Controllers\Web\Admin\TaskListController as AdminTaskListController;
use App\Http\Controllers\Web\Customer\WorkController as CustomerWorkController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\ReceiptController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\Team\TaskController as TeamTaskController;
use Illuminate\Support\Facades\Route;

/*
| Website pages (Blade). Each route opens one page.
| ->name('home') gives the route a name, so a page can link to it with route('home').
*/

// 1. Public website: anyone can open these
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/portfolio', [PageController::class, 'portfolio'])->name('portfolio');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
// The contact form: at most 5 messages per minute from one computer (stops spam)
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

// 2. Login and Register: only for visitors who are NOT logged in ("guest").
//    A logged-in user who opens /login is sent to his or her own start page.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');

    // Forgot password: ask for a link, then choose a new password
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');

    // "throttle:10,1" = at most 10 tries per minute (stops password guessing)
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/admin/login', [AuthController::class, 'adminLogin']);
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');
        Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
    });
});

// 3. Logged in ("auth"): a visitor is sent to the Login page first.
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // My profile (every role): own name, phone and password
    // Notifications of the admin and the customer
    Route::get('/notifications', [AlertController::class, 'index'])->name('notifications');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Files attached to an order: admin, the order's customer, or a team member with a task on it
    // (AttachmentController checks who is asking; anyone else gets 404).
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');

    // Messages inside an order (OrderMessageController checks who may write)
    Route::post('/orders/{order}/messages', [OrderMessageController::class, 'store'])->middleware('throttle:30,1')->name('orders.messages.store');

    // Replies below a work update (WorkUpdateCommentController checks who may write)
    Route::post('/work-updates/{workUpdate}/comments', [WorkUpdateCommentController::class, 'store'])->middleware('throttle:30,1')->name('work-updates.comments.store');

    // Receipt of a paid payment (ReceiptController: the order's customer or the admin)
    Route::get('/orders/{order}/invoice', [ReceiptController::class, 'invoice'])->name('orders.invoice');
    Route::get('/payments/{payment}/receipt', [ReceiptController::class, 'show'])->name('payments.receipt');

    // Customer area: only role "customer"
    Route::middleware('role:customer')->group(function () {
        Route::get('/customer', [DashboardController::class, 'customer'])->name('customer.dashboard');

        // "new" must come before "{order}", otherwise Laravel would look for an order with id "new".
        // AI Order Assistant (optional help to prepare an order)
        Route::get('/customer/assistant', [CustomerAssistantController::class, 'show'])->name('customer.assistant');
        Route::post('/customer/assistant', [CustomerAssistantController::class, 'send'])->name('customer.assistant.send');
        Route::post('/customer/assistant/use', [CustomerAssistantController::class, 'use'])->name('customer.assistant.use');

        // Work to check (from every order) and My Projects (progress of every running website)
        Route::get('/customer/work', [CustomerWorkController::class, 'checks'])->name('customer.work.index');
        Route::get('/customer/projects', [CustomerWorkController::class, 'projects'])->name('customer.projects.index');

        Route::get('/customer/orders', [CustomerOrderController::class, 'index'])->name('customer.orders.index');
        Route::get('/customer/orders/new', [CustomerOrderController::class, 'create'])->name('customer.orders.create');
        Route::post('/customer/orders', [CustomerOrderController::class, 'store'])->name('customer.orders.store');
        Route::get('/customer/orders/{order}', [CustomerOrderController::class, 'show'])->name('customer.orders.show');
        Route::post('/customer/orders/{order}/accept', [CustomerOrderController::class, 'accept'])->name('customer.orders.accept');
        Route::post('/customer/orders/{order}/decline', [CustomerOrderController::class, 'decline'])->name('customer.orders.decline');
        Route::post('/customer/orders/{order}/pay-advance', [CustomerPaymentController::class, 'advance'])->name('customer.orders.pay-advance');
        // Demo payment page (a labelled simulation, no money; only when PAYMENT_DEMO=true)
        Route::get('/customer/payments/{payment}/demo', [CustomerDemoPaymentController::class, 'show'])->name('customer.payments.demo');
        Route::post('/customer/payments/{payment}/demo/pay', [CustomerDemoPaymentController::class, 'pay'])->name('customer.payments.demo.pay');
        Route::post('/customer/payments/{payment}/demo/cancel', [CustomerDemoPaymentController::class, 'cancel'])->name('customer.payments.demo.cancel');
        // 70% final payment, only after the customer approves the preview
        Route::post('/customer/orders/{order}/pay-final', [CustomerPaymentController::class, 'finalPayment'])->name('customer.orders.pay-final');

        // Customer review of the preview (plan Day 33): approve it, or ask for revisions
        Route::get('/customer/orders/{order}/preview', [CustomerPreviewController::class, 'show'])->name('customer.orders.preview');
        Route::post('/customer/orders/{order}/approve-preview', [CustomerPreviewController::class, 'approve'])->name('customer.orders.approve-preview');
        Route::post('/customer/orders/{order}/request-revision', [CustomerPreviewController::class, 'requestRevision'])->name('customer.orders.request-revision');
        // Report a bug or ask for a change, with screenshots (any time after the work started)
        Route::post('/customer/orders/{order}/changes', [CustomerChangeRequestController::class, 'store'])->name('customer.orders.changes.store');
        // Rate the delivered website (once)
        Route::post('/customer/orders/{order}/review', [CustomerReviewController::class, 'store'])->name('customer.orders.review');
        // Answer a piece of work the admin showed: "Looks good" or "Changes needed"
        Route::post('/customer/work-updates/{workUpdate}/answer', [CustomerWorkUpdateController::class, 'answer'])->name('customer.work-updates.answer');
    });

    // Admin area: only role "admin"
    Route::middleware('role:admin')->group(function () {
        // Draft list of tasks for a project (template or AI)
        Route::get('/admin/projects/{project}/suggest-tasks', [TaskDraftController::class, 'create'])->name('admin.tasks.suggest');
        Route::post('/admin/projects/{project}/suggest-tasks', [TaskDraftController::class, 'store'])->name('admin.tasks.suggest.store');

        Route::get('/admin', [DashboardController::class, 'admin'])->name('admin.dashboard');

        Route::get('/admin/orders', [AdminOrderController::class, 'index'])->name('admin.orders.index');
        Route::get('/admin/orders/{order}', [AdminOrderController::class, 'show'])->name('admin.orders.show');
        Route::post('/admin/orders/{order}/approve', [AdminOrderController::class, 'approve'])->name('admin.orders.approve');
        Route::post('/admin/orders/{order}/reject', [AdminOrderController::class, 'reject'])->name('admin.orders.reject');
        // DELETE: an HTML form can only send POST, so the form adds @method('DELETE').
        Route::delete('/admin/orders/{order}', [AdminOrderController::class, 'destroy'])->name('admin.orders.destroy');

        Route::get('/admin/reports', [AdminReportController::class, 'index'])->name('admin.reports');

        // Confirm a payment that the customer made by hand (cash)
        Route::post('/admin/payments/{payment}/confirm', [AdminPaymentController::class, 'confirmCash'])->name('admin.payments.confirm');

        // Messages from the Contact page
        Route::get('/admin/messages', [AdminContactMessageController::class, 'index'])->name('admin.messages.index');
        Route::post('/admin/messages/{message}/read', [AdminContactMessageController::class, 'toggle'])->name('admin.messages.toggle');
        Route::delete('/admin/messages/{message}', [AdminContactMessageController::class, 'destroy'])->name('admin.messages.destroy');

        // Services and company details (the admin edits them; no need to change the code)
        Route::get('/admin/services', [AdminServiceController::class, 'index'])->name('admin.services.index');
        Route::get('/admin/services/new', [AdminServiceController::class, 'create'])->name('admin.services.create');
        Route::post('/admin/services', [AdminServiceController::class, 'store'])->name('admin.services.store');
        Route::get('/admin/services/{service}/edit', [AdminServiceController::class, 'edit'])->name('admin.services.edit');
        Route::put('/admin/services/{service}', [AdminServiceController::class, 'update'])->name('admin.services.update');
        Route::post('/admin/services/{service}/toggle', [AdminServiceController::class, 'toggle'])->name('admin.services.toggle');
        Route::get('/admin/settings', [AdminSettingController::class, 'edit'])->name('admin.settings.edit');
        Route::post('/admin/settings', [AdminSettingController::class, 'update'])->name('admin.settings.update');

        // Team members (plan Day 26-27)
        Route::get('/admin/team', [AdminTeamController::class, 'index'])->name('admin.team.index');
        Route::post('/admin/team', [AdminTeamController::class, 'store'])->name('admin.team.store');
        Route::get('/admin/team/{user}', [AdminTeamController::class, 'show'])->name('admin.team.show');
        Route::put('/admin/team/{user}', [AdminTeamController::class, 'update'])->name('admin.team.update');
        Route::post('/admin/team/{user}/deactivate', [AdminTeamController::class, 'deactivate'])->name('admin.team.deactivate');
        Route::post('/admin/team/{user}/activate', [AdminTeamController::class, 'activate'])->name('admin.team.activate');

        // Projects and tasks (plan Day 28-29)
        Route::get('/admin/projects', [AdminProjectController::class, 'index'])->name('admin.projects.index');
        Route::post('/admin/orders/{order}/project', [AdminProjectController::class, 'store'])->name('admin.projects.store');
        Route::get('/admin/projects/{project}', [AdminProjectController::class, 'show'])->name('admin.projects.show');
        Route::post('/admin/projects/{project}/tasks', [AdminTaskController::class, 'store'])->name('admin.tasks.store');
        // All tasks of all projects in one place, with "New task" (choose the project in the form)
        Route::get('/admin/tasks', [AdminTaskListController::class, 'index'])->name('admin.tasks.index');
        Route::post('/admin/tasks', [AdminTaskListController::class, 'store'])->name('admin.tasks.store-any');
        Route::get('/admin/tasks/{task}/edit', [AdminTaskController::class, 'edit'])->name('admin.tasks.edit');
        Route::put('/admin/tasks/{task}', [AdminTaskController::class, 'update'])->name('admin.tasks.update');
        Route::delete('/admin/tasks/{task}', [AdminTaskController::class, 'destroy'])->name('admin.tasks.destroy');
        Route::post('/admin/tasks/{task}/add-work', [AdminTaskController::class, 'addWork'])->name('admin.tasks.add-work');

        // Internal review of submitted work (plan Day 32)
        Route::post('/admin/tasks/{task}/approve', [AdminTaskReviewController::class, 'approve'])->name('admin.tasks.approve');
        Route::post('/admin/tasks/{task}/corrections', [AdminTaskReviewController::class, 'requestCorrections'])->name('admin.tasks.corrections');

        // Show finished work of a task to the customer, and send the customer's changes to the team member
        Route::post('/admin/tasks/{task}/share', [AdminWorkUpdateController::class, 'store'])->name('admin.tasks.share');
        Route::post('/admin/work-updates/{workUpdate}/forward', [AdminWorkUpdateController::class, 'forward'])->name('admin.work-updates.forward');

        // Send the preview to the customer (Day 33), customer revisions and correction tasks (Day 34)
        Route::post('/admin/projects/{project}/send-preview', [AdminPreviewController::class, 'send'])->name('admin.projects.send-preview');
        Route::get('/admin/revisions', [AdminRevisionController::class, 'index'])->name('admin.revisions.index');
        Route::post('/admin/revisions/{revisionRequest}/task', [AdminRevisionController::class, 'storeTask'])->name('admin.revisions.task');
        Route::post('/admin/revisions/{revisionRequest}/resolve', [AdminRevisionController::class, 'resolve'])->name('admin.revisions.resolve');

        // Add a delivered project to the public portfolio, only with the customer's permission (Day 38)
        Route::get('/admin/portfolio', [AdminPortfolioController::class, 'index'])->name('admin.portfolio.index');
        Route::post('/admin/orders/{order}/portfolio', [AdminPortfolioController::class, 'store'])->name('admin.portfolio.store');

        // Delivery of the final website, only after full payment (Day 35)
        Route::post('/admin/orders/{order}/deliver', [AdminDeliveryController::class, 'store'])->name('admin.orders.deliver');
    });

    // Team member area: only role "team_member" (plan Day 30)
    Route::middleware('role:team_member')->group(function () {
        Route::get('/team', [TeamTaskController::class, 'index'])->name('team.dashboard');
        Route::get('/team/tasks/{task}', [TeamTaskController::class, 'show'])->name('team.tasks.show');
        Route::post('/team/tasks/{task}/progress', [TeamTaskController::class, 'updateProgress'])->name('team.tasks.progress');
        // Hand in the finished work: a short note and a link (plan Day 31)
        Route::post('/team/tasks/{task}/submit', [TeamTaskController::class, 'submit'])->name('team.tasks.submit');
    });
});
