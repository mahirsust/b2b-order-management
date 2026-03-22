<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\AuthService;

class ResetPasswordController extends Controller
{
    public function __construct(private AuthService $authService)
    {
    }

    public function __invoke(ResetPasswordRequest $request)
    {
        $this->authService->resetPassword($request->validated());

        return response()->json([
            'message' => 'Password has been reset successfully.',
        ]);
    }
}
