<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

/**
 * Admin overrides for config('ra.*') values (site identity, grievance timelines, audit status…).
 * Blank fields fall back to the .env value. Every change is audited via the Setting model.
 */
class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'System';

    protected static string $view = 'filament.pages.settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    private const SECTIONS = [
        'Research Analyst identity' => [
            'name' => ['Registered name', 'text'],
            'brand' => ['Brand name', 'text'],
            'type' => ['RA type (Individual / Non-Individual)', 'text'],
            'sebi_reg_no' => ['SEBI registration no.', 'text'],
            'bse_enlistment_no' => ['BSE enlistment no.', 'text'],
            'reg_validity' => ['Registration validity', 'text'],
            'office_address' => ['Registered office address', 'textarea'],
            'gstin' => ['GSTIN (blank = not registered)', 'text'],
        ],
        'Contact' => [
            'email' => ['Public email', 'email'],
            'phone' => ['Public phone', 'text'],
            'whatsapp' => ['WhatsApp number (digits with country code, e.g. 9198…)', 'text'],
            'telegram_url' => ['Telegram URL', 'url'],
            'cefcom_info_url' => ['CeFCoM payment URL', 'url'],
        ],
        'Compliance & grievance' => [
            'compliance_officer.name' => ['Compliance officer name', 'text'],
            'compliance_officer.email' => ['Compliance officer email', 'email'],
            'compliance_officer.phone' => ['Compliance officer phone', 'text'],
            'grievance_officer.name' => ['Grievance officer name', 'text'],
            'grievance_officer.email' => ['Grievance email', 'email'],
            'grievance.acknowledge_within_days' => ['Acknowledge complaints within (days)', 'number'],
            'grievance.resolve_within_days' => ['Resolve complaints within (days)', 'number'],
            'audit_status' => ['Annual compliance audit status (shown on website)', 'textarea'],
            'recommendation_disclosure_note' => ['Extra line in every recommendation\'s disclosure footer', 'textarea'],
        ],
        'About the analyst' => [
            'analyst.qualifications' => ['Qualifications', 'text'],
            'analyst.experience' => ['Experience', 'text'],
            'analyst.bio' => ['Short bio', 'textarea'],
            'analyst.photo_url' => ['Photo URL (blank = placeholder)', 'url'],
        ],
        'Social links' => [
            'social.x' => ['X (Twitter)', 'url'],
            'social.linkedin' => ['LinkedIn', 'url'],
            'social.youtube' => ['YouTube', 'url'],
            'social.instagram' => ['Instagram', 'url'],
        ],
    ];

    public function mount(): void
    {
        $values = [];
        foreach ($this->keys() as $key) {
            $values[$this->field($key)] = ra_setting($key);
        }
        $this->form->fill($values);
    }

    public function form(Form $form): Form
    {
        $sections = [];
        foreach (self::SECTIONS as $title => $fields) {
            $components = [];
            foreach ($fields as $key => [$label, $type]) {
                $name = $this->field($key);
                $default = (string) config('ra.'.$key);
                $c = match ($type) {
                    'textarea' => Forms\Components\Textarea::make($name)->rows(2)->maxLength(2000)->columnSpanFull(),
                    'number' => Forms\Components\TextInput::make($name)->numeric()->integer()->minValue(1)->maxValue(90),
                    'email' => Forms\Components\TextInput::make($name)->email()->maxLength(150),
                    'url' => Forms\Components\TextInput::make($name)->url()->maxLength(500),
                    default => Forms\Components\TextInput::make($name)->maxLength(255),
                };
                $components[] = $c->label($label)->placeholder($default)->helperText($default !== '' ? 'Default from .env: '.str($default)->limit(60) : null);
            }
            $sections[] = Forms\Components\Section::make($title)->columns(2)->collapsible()->schema($components);
        }

        return $form->schema($sections)->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        DB::transaction(function () use ($state) {
            foreach ($this->keys() as $key) {
                $value = trim((string) ($state[$this->field($key)] ?? ''));
                $envDefault = (string) config('ra.'.$key);

                if ($value === '' || $value === $envDefault) {
                    Setting::where('key', $key)->get()->each->delete(); // fall back to .env (audited delete)
                } else {
                    Setting::updateOrCreate(['key' => $key], ['value' => $value]);
                }
            }
        });

        Notification::make()->title('Settings saved')->success()->send();
    }

    /** @return list<string> */
    private function keys(): array
    {
        return array_values(array_intersect(
            array_merge(...array_map('array_keys', array_values(self::SECTIONS))),
            config('ra.editable', []),
        ));
    }

    /** Dots aren't allowed in Livewire state keys. */
    private function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }
}
