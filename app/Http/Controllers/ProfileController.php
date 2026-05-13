<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\NotificationPreference;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'preferences' => $request->user()->notificationPreferences ?? NotificationPreference::where('user_id', $request->user()->id)->get(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, AuditService $auditService): RedirectResponse
    {
        $user = $request->user();
        $oldValues = $user->only(['name', 'email', 'username', 'phone', 'avatar_path']);
        $validated = $request->validated();

        $user->fill(collect($validated)->only(['name', 'email', 'username', 'phone'])->all());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->hasFile('avatar')) {
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        foreach ($request->input('notification_preferences', []) as $category => $settings) {
            NotificationPreference::updateOrCreate(
                ['user_id' => $user->id, 'category' => $category],
                [
                    'in_app_enabled' => (bool) ($settings['in_app_enabled'] ?? false),
                    'email_enabled' => (bool) ($settings['email_enabled'] ?? false),
                    'sms_enabled' => (bool) ($settings['sms_enabled'] ?? false),
                ]
            );
        }

        $auditService->record('users', 'user_updated', $user, $user, $oldValues, $user->only(array_keys($oldValues)), request: $request);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
