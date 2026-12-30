<?php

declare(strict_types=1);

namespace Ladybug\Laravel\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['password', 'recovery_codes'];

    protected $casts = ['born_at' => 'immutable_date', 'settings' => 'array'];

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
