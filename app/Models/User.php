<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Cashier\Billable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable, Billable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'avatar',
        'google_id',
        'facebook_id',
        'role',
        'is_verified',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'is_verified' => 'boolean'];

    public function isAdmin(): bool { return $this->role === 'admin'; }

    public function isWorker(): bool { return $this->role === 'worker'; }

    public function isClient(): bool { return $this->role === 'client'; }

    public function workerProfile() { return $this->hasOne(WorkerProfile::class); }

    public function jobs() { return $this->hasMany(Job::class,'client_id'); }

    public function bookingsAsClient(){ return $this->hasMany(Booking::class,'client_id'); }

    public function bookingsAsWorker(){ return $this->hasMany(Booking::class,'worker_id'); }

    public function reviewsGiven()  { return $this->hasMany(Review::class,'reviewer_id'); }

    public function sentMessages()  { return $this->hasMany(Message::class,'sender_id'); }
}
