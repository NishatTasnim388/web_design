<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One file the customer added to an order (PDF, Word, text or a picture).
 * The file is private: it is opened only through AttachmentController, which checks who is asking.
 */
class OrderAttachment extends Model
{
    /** Allowed file types (checked by StoreOrderRequest). */
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'webp'];

    /** At most 5 files per order, each at most 10 MB. */
    public const MAX_FILES = 5;
    public const MAX_SIZE_KB = 10240;

    /** Screenshots of a change request: pictures only. */
    public const SCREENSHOT_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /** The files of one task: at most 5, same types and size as the order files. */
    public const TASK_MAX_FILES = 5;

    protected $fillable = ['order_id', 'revision_request_id', 'task_id', 'uploaded_by', 'original_name', 'path', 'mime_type', 'size'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type == 'application/pdf';
    }

    /** Pictures and PDFs open in the browser; Word and text files are downloaded. */
    public function opensInBrowser(): bool
    {
        return $this->isImage() || $this->isPdf();
    }

    /** e.g. "245 KB" or "1.4 MB" */
    public function sizeLabel(): string
    {
        if ($this->size >= 1024 * 1024) {
            return round($this->size / 1024 / 1024, 1).' MB';
        }

        return max(1, round($this->size / 1024)).' KB';
    }
}
