<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Icons\Heroicon;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    protected static ?string $slug = 'settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'support_phone' => Setting::get('support_phone'),
            'whatsapp' => Setting::get('whatsapp'),
            'support_email' => Setting::get('support_email'),
            'app_store_url' => Setting::get('app_store_url'),
            'play_store_url' => Setting::get('play_store_url'),
            'terms_ar' => Setting::get('terms_ar'),
            'terms_en' => Setting::get('terms_en'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contact')->schema([
                    TextInput::make('support_phone')->tel()->maxLength(40),
                    TextInput::make('whatsapp')->maxLength(40)->helperText('Number used for the WhatsApp button'),
                    TextInput::make('support_email')->email()->maxLength(120),
                ])->columns(2),
                Section::make('App stores')->description('Badges stay hidden on the landing page until a URL is saved.')->schema([
                    TextInput::make('app_store_url')->label('App Store URL')->url()->maxLength(255),
                    TextInput::make('play_store_url')->label('Google Play URL')->url()->maxLength(255),
                ])->columns(2),
                Section::make('Terms and conditions')->schema([
                    Textarea::make('terms_ar')->label('Arabic')->rows(10)->columnSpanFull(),
                    Textarea::make('terms_en')->label('English')->rows(10)->columnSpanFull(),
                ]),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save')->submit('save'),
                    ])->alignment(Alignment::Start)->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        foreach ([
            'support_phone', 'whatsapp', 'support_email',
            'app_store_url', 'play_store_url', 'terms_ar', 'terms_en',
        ] as $key) {
            Setting::put($key, $data[$key] ?? '');
        }

        Notification::make()->title('Saved')->success()->send();
    }
}
