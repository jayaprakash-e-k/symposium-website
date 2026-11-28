<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * The signed-in user (routes using this sit behind the auth middleware).
     */
    protected function currentUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /**
     * The signed-in participant (routes using this sit behind the participant middleware).
     */
    protected function currentParticipant(Request $request): Participant
    {
        $participant = $this->currentUser($request)->participant;
        abort_if($participant === null, 403);

        return $participant;
    }
}
