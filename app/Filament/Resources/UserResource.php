<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Concerns\AdminOnly;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use DomainException;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UserResource extends Resource
{
    use AdminOnly;

    // Admin boleh menghapus akun lain (hapus lunak: IsDeleted = 1), tetapi tidak akun sendiri.
    // Akun yang sudah punya kendaraan atau booking ditolak oleh DefaultFieldsServiceProvider.
    // Karena Admin tidak bisa menghapus atau menurunkan dirinya sendiri, selalu ada minimal satu Admin.
    public static function canDelete(Model $record): bool
    {
        return static::isAdminUser() && $record->getKey() !== auth()->id();
    }

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Pengguna';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(100),
                Forms\Components\TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('phone')
                    ->label('Telepon')
                    ->tel()
                    ->regex('/^[0-9+\-\s]+$/')
                    ->validationMessages(['regex' => 'Telepon hanya boleh berisi angka, spasi, tanda + dan -.'])
                    ->maxLength(20),
                Forms\Components\Select::make('role')
                    ->label('Peran')
                    ->options(UserRole::class)
                    ->default(UserRole::Staff)
                    ->required()
                    ->selectablePlaceholder(false)
                    // Admin tidak bisa mengubah peran dirinya sendiri (cegah terkunci).
                    ->disabled(fn (?User $record) => $record?->id === auth()->id())
                    ->dehydrated(),
                // Di-hash otomatis oleh cast "hashed" pada model User.
                Forms\Components\TextInput::make('password')
                    ->label('Kata sandi')
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Kosongkan jika tidak diganti.' : null),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label('Email')->searchable(),
                Tables\Columns\TextColumn::make('phone')->label('Telepon')->placeholder('-')->searchable(),
                Tables\Columns\TextColumn::make('role')->label('Peran')->badge(),
                Tables\Columns\TextColumn::make('bookings_count')->label('Booking')->counts('bookings')->sortable(),
                Tables\Columns\TextColumn::make('CreatedDate')->label('Dibuat')->dateTime('d M Y')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')->label('Peran')->options(UserRole::class),
            ])
            ->defaultSort('CreatedDate', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('hapus')
                    ->label('Hapus')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Hapus pengguna')
                    ->modalDescription('Akun tidak bisa login lagi dan disembunyikan dari daftar. Pengguna yang sudah punya kendaraan atau booking tidak bisa dihapus.')
                    ->visible(fn (User $record) => static::canDelete($record))
                    ->action(function (User $record): void {
                        if ($record->getKey() === auth()->id()) {
                            Notification::make()->title('Anda tidak bisa menghapus akun sendiri.')->danger()->send();

                            return;
                        }

                        try {
                            $record->delete();

                            Notification::make()->title('Pengguna dihapus.')->success()->send();
                        } catch (DomainException $e) {
                            Notification::make()
                                ->title('Pengguna tidak bisa dihapus')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
