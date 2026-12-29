<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function store(RegisterRequest $request): Response
    {
        $user = User::create($request->safe()->only('name', 'username', 'email', 'password'));

        event(new Registered($user));
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return response()->noContent(201);
    }
}
