<?php

namespace App\Livewire\Center;

use App\Models\AuditLog;
use App\Models\Center;
use App\Models\User;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The people of one center. A center administrator can add people, make them
 * lecturers, remove them, and send a password link. They cannot change a person's
 * name, email or password: the account is shared with any other center the person
 * belongs to.
 */
#[Layout('layouts.app')]
class Members extends Component
{
    use WithPagination;

    public string $search = '';

    public string $name = '';

    public string $email = '';

    public bool $asLecturer = false;

    public ?string $status = null;

    public ?int $bioFor = null;

    public string $bio = '';

    public function mount(): void
    {
        $this->center();
    }

    private function center(): Center
    {
        $id = CenterContext::restrictedId();
        abort_unless($id, 403);

        return Center::findOrFail($id);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function add(CenterService $centers): void
    {
        $center = $this->center();
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $centers->addMember($center, $validated['name'], $validated['email'], $this->asLecturer);

        // The same answer whether the account was new or already existed elsewhere.
        $this->status = __('Added to the center.');
        $this->reset(['name', 'email', 'asLecturer']);
    }

    private function membership(int $userId): object
    {
        return DB::table('center_user')->where('center_id', $this->center()->id)->where('user_id', $userId)->firstOrFail();
    }

    public function toggleLecturer(int $userId, CenterService $centers): void
    {
        $member = $this->membership($userId);

        // The administrator can make only themselves a lecturer; other administrators stay as they are.
        abort_if($member->is_admin && $userId !== Auth::id(), 403);

        $centers->setLecturer($this->center(), User::findOrFail($userId), ! $member->is_lecturer);
    }

    public function editBio(int $userId): void
    {
        $member = $this->membership($userId);
        abort_unless($member->is_lecturer, 404);

        $this->bioFor = $userId;
        $this->bio = (string) $member->bio;
    }

    public function saveBio(): void
    {
        $this->validate(['bio' => ['nullable', 'string', 'max:1500']]);

        $member = $this->membership((int) $this->bioFor);
        abort_unless($member->is_lecturer, 404);

        DB::table('center_user')->where('id', $member->id)->update(['bio' => $this->bio !== '' ? $this->bio : null]);
        $this->reset(['bioFor', 'bio']);
        $this->status = __('Saved.');
    }

    public function remove(int $userId): void
    {
        $member = $this->membership($userId);
        abort_if($member->is_admin, 403);

        DB::table('center_user')->where('id', $member->id)->delete();
        AuditLog::record('center.member_removed', subject: $this->center(), new: ['user_id' => $userId]);
    }

    public function sendLink(int $userId): void
    {
        $this->membership($userId);

        Password::sendResetLink(['email' => User::findOrFail($userId)->email]);
        $this->status = __('A link to set a password was emailed.');
    }

    public function render()
    {
        $center = $this->center();

        $members = $center->members()
            ->when($this->search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('users.name', 'like', "%{$this->search}%")->orWhere('users.email', 'like', "%{$this->search}%")))
            ->orderBy('users.name')
            ->paginate(20);

        return view('livewire.center.members', ['center' => $center, 'members' => $members]);
    }
}