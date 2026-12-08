<?php

namespace App\Livewire\Settings;

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Livewire\Component;

class DeleteUserForm extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Self-deletion is blocked server-side to protect audit and financial history (BR10 / T03).
     */
    public function deleteUser(Logout $logout): void
    {
        abort(403, 'Account self-deletion is disabled to preserve workspace audit and financial history.');
    }
}
