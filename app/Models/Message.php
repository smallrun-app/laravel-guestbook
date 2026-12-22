<?php

namespace App\Models;

use App\Visitor;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'user_name', 'body'];

    public function canBeDeletedBy(?Visitor $visitor): bool
    {
        return $visitor !== null && ($visitor->id === $this->user_id || $visitor->isAdmin());
    }
}
