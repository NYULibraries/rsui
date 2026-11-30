<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Services\ExternalApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function __construct(protected ExternalApiService $externalApiService) {}

    public function edit(): Response
    {
        return Inertia::render('settings/password', [
            'passwordMinLength' => PasswordUpdateRequest::minLength(),
        ]);
    }

    public function update(PasswordUpdateRequest $request): RedirectResponse
    {
        $result = $this->externalApiService->updateUserPassword(
            $request->only(['current_password', 'password', 'password_confirmation'])
        );

        if ($result['successful']) {
            return back()->with('success', 'Password updated successfully.');
        }

        if ($result['status'] === null) {
            return back()->withErrors([
                'password_update' => 'Unable to reach the resource service. Please try again later.',
            ]);
        }

        return back()->withErrors($this->mapUpstreamErrors($result['errors']));
    }

    /**
     * Assign RSBE validation messages to the form field they relate to.
     *
     * @param  list<string>  $upstreamErrors
     * @return array<string, list<string>>
     */
    private function mapUpstreamErrors(array $upstreamErrors): array
    {
        $fieldErrors = [];

        foreach ($upstreamErrors as $message) {
            if (Str::contains($message, 'current password validation', ignoreCase: true)) {
                $fieldErrors['current_password'][] = 'The provided password does not match your current password.';
            } elseif (Str::contains($message, ['at least', 'do not match'], ignoreCase: true)) {
                $fieldErrors['password'][] = Str::ucfirst($message).'.';
            } else {
                $fieldErrors['password_update'][] = Str::ucfirst($message).'.';
            }
        }

        return $fieldErrors ?: ['password_update' => ['The password could not be updated. Please try again.']];
    }
}
