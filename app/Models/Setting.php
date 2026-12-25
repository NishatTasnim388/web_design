<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One company detail saved by the admin (key + value), e.g. phone = "+880 1711-482615".
 * The LoadCompanySettings middleware copies these over config('company.*') on every request,
 * so every page that shows config('company.phone') shows the new value without any change.
 */
class Setting extends Model
{
    /** The details the admin may change, with a label for the form. */
    public const FIELDS = [
        'tagline' => 'Short description (footer)',
        'address' => 'Address',
        'phone' => 'Phone',
        'email' => 'Email',
        'hours' => 'Opening hours',
    ];

    public $incrementing = false;
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];
}
