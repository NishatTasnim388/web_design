<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A message from the Contact page (sent by a visitor, read by the admin). */
class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'message', 'is_read'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean'];
    }
}
