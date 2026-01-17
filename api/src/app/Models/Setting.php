<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Setting stores key/value pairs for site configuration.  It is
 * designed to hold things like Google Analytics IDs and feature
 * toggles.  Settings are not timestamped by default.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['key', 'value'];
}