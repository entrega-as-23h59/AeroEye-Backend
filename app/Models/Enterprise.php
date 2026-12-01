<?php

namespace App\Models;

use Database\Factories\EnterpriseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enterprise extends Model
{
    /** @use HasFactory<EnterpriseFactory> */
    use HasFactory, SoftDeletes;

    //protected $table = 'enterprises';

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'logo_path',
        'description'
    ];
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function factories(): HasMany
    {
        return $this->hasMany(Factory::class);
    }

}
