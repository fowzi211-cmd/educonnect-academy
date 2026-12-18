<?php

namespace App\Livewire\Auth;

use App\Livewire\Actions\Logout;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** First sign-in with a password someone else gave you: choose your own before going on. */
#[Layout('layouts.guest')]
class ChangeTemporaryPassword extends Component
{
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount()
    {
        if (! Auth::user()->must_change_password) {
            return $this->redirect(route('dashboard'), navigate: true);
        }
    }

    public function save()
    {
        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed', 'different:current_password'],
        ]);

        $user = Auth::user();
        $user->forceFill(['password' => Hash::make($validated['password']), 'must_change_password' => false, 'temp_password_expires_at' => null])->save();
        AuditLog::record('user.password_changed_by_self', subject: $user);

        return $this->redirect(route('dashboard'), navigate: true);
    }

    public function logout(Logout $logout)
    {
        $logout();

        return $this->redirect('/', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.change-temporary-password');
    }
}