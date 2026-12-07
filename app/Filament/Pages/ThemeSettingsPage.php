<?php

namespace App\Filament\Pages;

use App\Services\Modules\ModuleManager;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ThemeSettingsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-swatch';

    protected static ?string $navigationGroup = 'Storefront CMS';

    protected static ?string $navigationLabel = 'Theme & Branding';

    protected static ?string $slug = 'theme-settings';

    protected static ?string $title = 'Theme Tokens & Brand Settings';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.theme-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $m = app(ModuleManager::class);
        $this->form->fill([
            'primary_container' => $m->getSetting('theme.primary_container', '#000000'),
            'brand_maroon' => $m->getSetting('theme.brand_maroon', '#840000'),
            'brand_crimson' => $m->getSetting('theme.brand_crimson', '#BD0000'),
            'accent_red' => $m->getSetting('theme.accent_red', '#FF0000'),
            'surface_low' => $m->getSetting('theme.surface_low', '#F5F5F5'),
            'dark_studio' => $m->getSetting('theme.dark_studio', '#080808'),
            'font_heading' => $m->getSetting('theme.font_heading', 'Outfit'),
            'font_script' => $m->getSetting('theme.font_script', 'Satisfy'),
            'font_body' => $m->getSetting('theme.font_body', 'Inter'),
            'brand_name' => $m->getSetting('brand.name', 'ZAPITEES'),
            'brand_tagline' => $m->getSetting('brand.tagline', 'TELL YOUR STORY'),
            'brand_email' => $m->getSetting('brand.email', 'helpdesk@zapitees.com'),
            'brand_phone' => $m->getSetting('brand.phone', '+91 98043 49061'),
            'brand_address' => $m->getSetting('brand.address', 'Narayan Apartment, Santoshpur, Bidhannagar, Kolkata'),
            'shipping_summary' => $m->getSetting('policy.shipping_summary', ''),
            'return_summary' => $m->getSetting('policy.return_summary', ''),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Zapitees Theme Palette (Live CSS Variables)')
                    ->description('Updates apply storefront-wide immediately without rebuilding CSS or touching code.')
                    ->columns(3)
                    ->schema([
                        ColorPicker::make('primary_container')->label('Primary Dark (#000000)')->required(),
                        ColorPicker::make('brand_maroon')->label('Brand Maroon (#840000)')->required(),
                        ColorPicker::make('brand_crimson')->label('Brand Crimson (#BD0000)')->required(),
                        ColorPicker::make('accent_red')->label('Accent Red (#FF0000)')->required(),
                        ColorPicker::make('surface_low')->label('Card Surface (#F5F5F5)')->required(),
                        ColorPicker::make('dark_studio')->label('Studio Rack Wall (#080808)')->required(),
                        Select::make('font_heading')->options(['Outfit' => 'Outfit', 'Plus Jakarta Sans' => 'Plus Jakarta Sans', 'Syne' => 'Syne']),
                        Select::make('font_script')->options(['Satisfy' => 'Satisfy', 'Pacifico' => 'Pacifico', 'Caveat' => 'Caveat']),
                        Select::make('font_body')->options(['Inter' => 'Inter', 'Public Sans' => 'Public Sans', 'DM Sans' => 'DM Sans']),
                    ]),

                Section::make('Brand Identity & Policies')
                    ->columns(2)
                    ->schema([
                        TextInput::make('brand_name')->required(),
                        TextInput::make('brand_tagline')->required(),
                        TextInput::make('brand_email')->email()->required(),
                        TextInput::make('brand_phone')->required(),
                        TextInput::make('brand_address')->columnSpanFull()->required(),
                        Textarea::make('shipping_summary')->rows(3),
                        Textarea::make('return_summary')->rows(3),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $m = app(ModuleManager::class);

        $map = [
            'primary_container' => ['theme.primary_container', 'theme'],
            'brand_maroon' => ['theme.brand_maroon', 'theme'],
            'brand_crimson' => ['theme.brand_crimson', 'theme'],
            'accent_red' => ['theme.accent_red', 'theme'],
            'surface_low' => ['theme.surface_low', 'theme'],
            'dark_studio' => ['theme.dark_studio', 'theme'],
            'font_heading' => ['theme.font_heading', 'theme'],
            'font_script' => ['theme.font_script', 'theme'],
            'font_body' => ['theme.font_body', 'theme'],
            'brand_name' => ['brand.name', 'brand'],
            'brand_tagline' => ['brand.tagline', 'brand'],
            'brand_email' => ['brand.email', 'brand'],
            'brand_phone' => ['brand.phone', 'brand'],
            'brand_address' => ['brand.address', 'brand'],
            'shipping_summary' => ['policy.shipping_summary', 'policy'],
            'return_summary' => ['policy.return_summary', 'policy'],
        ];

        foreach ($map as $field => [$settingKey, $group]) {
            $m->setSetting($settingKey, $state[$field] ?? '', $group);
        }

        Notification::make()->title('Theme & Brand Settings Updated')->success()->send();
    }
}
