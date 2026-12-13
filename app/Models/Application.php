<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    use HasFactory;

    // same order as the enum in the migration, the frontend shows them in this order too
    public const STATUSES = ['wishlist', 'applied', 'interview', 'offer', 'rejected', 'accepted'];

    protected $fillable = [
        'user_id', 'company_id', 'position', 'status',
        'location', 'salary', 'link', 'applied_date', 'notes',
    ];

    protected $casts = ['applied_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ApplicationEvent::class)->latest(); // newest first, that's how the timeline is shown
    }
}
