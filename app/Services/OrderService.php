<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Order;
use App\Models\OrderAttachment;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The work on orders that is not about pages or forms (plan Day 54).
 * The controllers only check the request and choose the page; this class does the job.
 *
 *   place()        save a new order and its attached files
 *   attachFiles()  save uploaded files for an order (or for one change request of it)
 *   delete()       remove a closed order, its unpaid payments and its files
 */
class OrderService
{
    /**
     * Save a new Pending order for this customer.
     * $data has service_id, requirements, reference_links and budget_idea (already checked by StoreOrderRequest).
     * $files is the list of uploaded files (can be empty).
     */
    public function place(User $customer, array $data, array $files): Order
    {
        $order = new Order();
        $order->customer_id = $customer->id; // always the logged-in customer, never from the form
        $order->service_id = $data['service_id'];
        $order->requirements = $data['requirements'] ?? ''; // empty when the customer sent only a file
        $order->reference_links = $data['reference_links'] ?? null;
        $order->budget_idea = $data['budget_idea'] ?? null;
        $order->status = Order::PENDING;     // every new order starts as Pending
        $order->save();
        // Price and deadline stay empty: only the admin sets them (business rule 8.1).

        $this->attachFiles($order, $customer, $files);

        Alert::sendToAdmins('New order #'.$order->id.' from '.$customer->name.'.', route('admin.orders.show', $order, false));

        return $order;
    }

    /**
     * Save the uploaded files in the private folder of the order (random safe file names).
     * $revisionRequestId is set for the screenshots of a change request, empty for the files of the order itself.
     */
    public function attachFiles(Order $order, User $uploader, array $files, ?int $revisionRequestId = null, ?int $taskId = null): void
    {
        foreach ($files as $file) {
            $attachment = new OrderAttachment();
            $attachment->order_id = $order->id;
            $attachment->revision_request_id = $revisionRequestId;
            $attachment->task_id = $taskId; // set when the admin attaches the file to a task
            $attachment->uploaded_by = $uploader->id;
            $attachment->original_name = $file->getClientOriginalName();
            $attachment->path = $file->store('order-attachments/'.$order->id, 'local');
            $attachment->mime_type = $file->getMimeType(); // what the file really is (read from its content)
            $attachment->size = $file->getSize();
            $attachment->save();
        }
    }

    /**
     * Files a team member hands in with a submission. $adminOnly = true: the customer can never open them.
     */
    public function attachWorkFiles(Order $order, User $uploader, array $files, Task $task, TaskSubmission $submission, bool $adminOnly): void
    {
        foreach ($files as $file) {
            OrderAttachment::create([
                'order_id' => $order->id,
                'task_id' => $task->id,
                'task_submission_id' => $submission->id,
                'admin_only' => $adminOnly,
                'uploaded_by' => $uploader->id,
                'original_name' => $file->getClientOriginalName(),
                'path' => $file->store('order-attachments/'.$order->id, 'local'),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }

    /**
     * Delete an order with its unpaid payment attempts and its files (both or neither in the database).
     * The caller has already checked that the order may be deleted.
     */
    public function delete(Order $order): void
    {
        $orderId = $order->id;

        DB::beginTransaction();
        try {
            $order->payments()->delete();
            $order->messages()->delete();
            $order->revisionRequests()->delete();
            $order->delete();   // the AI conversation (if any) keeps its text; its order_id becomes NULL
            DB::commit();       // the attachment rows go with the order (cascade)
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        // The files are removed only after the database part worked.
        Storage::disk('local')->deleteDirectory('order-attachments/'.$orderId);
    }
}
