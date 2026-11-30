<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class CurrentUserController extends Controller
{
    /**
     * Get the current authenticated user (cahier des charges).
     *
     * Entrée : le cookie de session. Le middleware auth a déjà vérifié
     * qu'une personne est connectée.
     */
    public function __invoke(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
