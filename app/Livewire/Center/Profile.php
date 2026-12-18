<?php

namespace App\Livewire\Center;

use App\Models\AuditLog;
use App\Models\Center;
use App\Services\Centers\CenterStatement;
use App\Support\CenterContext;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/** The center's public face (logo, description, sender name) and what it has agreed with the main center. */
#[Layout('layouts.app')]
class Profile extends Component
{
    use WithFileUploads;

    public string $description = '';

    public string $mailFromName = '';

    public string $brandColor = '';

    public $logo;

    public ?string $status = null;

    public function mount(): void
    {
        $center = $this->center();
        $this->description = (string) $center->description;
        $this->mailFromName = (string) $center->mail_from_name;
        $this->brandColor = (string) $center->brand_color;
    }

    private function center(): Center
    {
        $id = CenterContext::restrictedId();
        abort_unless($id, 403);

        return Center::findOrFail($id);
    }

    public function save(): void
    {
        $this->validate([
            'description' => ['nullable', 'string', 'max:2000'],
            'mailFromName' => ['nullable', 'string', 'max:100'],
            'brandColor' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $center = $this->center();
        $data = ['description' => $this->description ?: null, 'mail_from_name' => $this->mailFromName ?: null, 'brand_color' => $this->brandColor ?: null];

        if ($this->logo) {
            if ($center->logo_path) {
                Storage::disk('public')->delete($center->logo_path);
            }
            $data['logo_path'] = $this->logo->store('center-logos', 'public');
        }

        $center->update($data);
        $this->reset('logo');
        AuditLog::record('center.profile_changed', subject: $center);
        $this->status = __('Saved.');
    }

    public function removeLogo(): void
    {
        $center = $this->center();

        if ($center->logo_path) {
            Storage::disk('public')->delete($center->logo_path);
            $center->update(['logo_path' => null]);
        }
    }

    public function render(CenterStatement $statements)
    {
        $center = $this->center();

        return view('livewire.center.profile', [
            'center' => $center,
            'registerUrl' => route('register', ['code' => $center->join_code]),
            'termsLabel' => $statements->termsLabel($center),
            'licenseState' => $statements->licenseState($center),
            'balance' => $statements->balance($center),
            'period' => $statements->forPeriod($center, now()->startOfYear(), now()),
            'settlements' => $center->settlements()->latest('paid_on')->latest('id')->get(),
        ]);
    }
}