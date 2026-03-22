<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\AuthService;

class ForgotPasswordController extends Controller
{
    public function __construct(private AuthService $authService)
    {
    }

    public function __invoke(ForgotPasswordRequest $request)
    {
        $this->authService->sendResetLink($request->validated('email'));

        return response()->json([
            'message' => 'Password reset link sent to your email.',
        ]);
    }
}
