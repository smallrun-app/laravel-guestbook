<?php

namespace App;

use Illuminate\Http\Request;

/**
 * The signed-in person. SmallRun signs people in and sends who they are in
 * request headers, which a client cannot set.
 */
readonly class Visitor
{
    public function __construct(public string $id, public string $name) {}

    /** Null for a visitor who has not signed in. */
    public static function from(Request $request): ?self
    {
        $id = (string) $request->header('X-SmallRun-User-Id');

        if ($id === '') {
            return null;
        }

        return new self($id, $request->header('X-SmallRun-User-Name') ?: 'No name');
    }

    public function isAdmin(): bool
    {
        return $this->id === config('app.admin_user_id');
    }
}
