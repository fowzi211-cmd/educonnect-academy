<?php

namespace App\Livewire\Student;

use App\Models\Center;
use App\Services\Centers\CenterService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** One account, many centers: a signed-in student adds another center with its code. */
#[Layout('layouts.app')]
class JoinCenter extends Component
{
    public string $code = '';

    public ?string $joinedName = null;

    public function join(CenterService $centers): void
    {
        $this->validate(['code' => ['required', 'string', 'max:20']]);
        $this->joinedName = null;

        $center = Center::findByCodeThrottled($this->code, 'code');

        if (! $center) {
            $this->addError('code', __('This center code is not valid.'));

            return;
        }

        $centers->joinByCode(Auth::user(), $this->code);
        $this->joinedName = $center->name;
        $this->reset('code');
    }

    public function render()
    {
        return view('livewire.student.join-center', [
            'centers' => Auth::user()->centers()->where('is_mother', false)->orderBy('name')->get(),
        ]);
    }
}