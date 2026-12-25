<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LoginAttempt extends Model
{
    use HasFactory;

    protected $table = 'login_attempts';

    public $timestamps = false;

    protected $fillable = ['email', 'ip_address', 'user_agent', 'successful', 'reason', 'created_at'];

    protected function casts(): array
    {
        return ['successful' => 'boolean'];
    }

}