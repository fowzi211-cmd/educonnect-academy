<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Center;
use App\Models\Course;
use App\Services\Centers\CenterService;
use App\Support\CenterContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Centers extends Component
{
    public string $name = '';

    public string $adminName = '';

    public string $adminEmail = '';

    public ?int $editingId = null;

    public string $editingName = '';

    public function create(CenterService $centers): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'adminName' => ['required', 'string', 'max:255'],
            'adminEmail' => ['required', 'email', 'max:255'],
        ]);

        $centers->createCenter($validated['name'], $validated['adminName'], $validated['adminEmail']);

        $this->reset(['name', 'adminName', 'adminEmail']);
    }

    public function startEdit(int $id): void
    {
        $this->editingId = $id;
        $this->editingName = Center::findOrFail($id)->name;
    }

    public function saveEdit(): void
    {
        $this->validate(['editingName' => ['required', 'string', 'max:255']]);

        $center = Center::findOrFail($this->editingId);
        $center->update(['name' => $this->editingName]);
        AuditLog::record('center.renamed', subject: $center, new: ['name' => $this->editingName]);

        $this->editingId = null;
    }

    public function toggleActive(int $id): void
    {
        $center = Center::findOrFail($id);
        abort_if($center->is_mother, 403);

        $center->update(['is_active' => ! $center->is_active]);
        AuditLog::record($center->is_active ? 'center.activated' : 'center.deactivated', subject: $center);
    }

    public function newCode(int $id): void
    {
        $center = Center::findOrFail($id);
        $center->update(['join_code' => Center::newJoinCode()]);
        AuditLog::record('center.code_changed', subject: $center);
    }

    /** Work inside a center as its administrator, until leaving it. */
    public function enter(int $id): void
    {
        $center = Center::findOrFail($id);
        abort_if($center->is_mother, 403);

        session([CenterContext::SESSION_KEY => $center->id]);
        CenterContext::flush();
        AuditLog::record('center.entered', subject: $center);

        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render(\App\Services\Centers\CenterStatement $statements)
    {
        $centers = Center::orderByDesc('is_mother')->orderBy('name')->get();
        $balances = $centers->mapWithKeys(fn ($c) => [$c->id => $c->is_mother ? [] : $statements->balance($c)]);
        $courseCounts = Course::withoutGlobalScopes()->selectRaw('center_id, count(*) as total')->groupBy('center_id')->pluck('total', 'center_id');
        $memberCounts = \Illuminate\Support\Facades\DB::table('center_user')->selectRaw('center_id, count(*) as total')->groupBy('center_id')->pluck('total', 'center_id');

        return view('livewire.admin.centers', compact('centers', 'courseCounts', 'memberCounts', 'balances', 'statements'));
    }
}