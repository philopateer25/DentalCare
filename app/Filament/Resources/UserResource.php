<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UserResource extends Resource
{
    use \App\Filament\Concerns\TranslatesResourceLabels;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Staff & HR Management';

    protected static ?string $navigationLabel = 'User Accounts';

    protected static ?string $modelLabel = 'User Account';

    protected static ?string $pluralModelLabel = 'User Accounts';

    protected static ?int $navigationSort = 2;

    /** Roles that grant cross-tenant / platform-wide authority. */
    public const PLATFORM_ROLES = ['developer', 'super_admin'];

    public static function actorMayAssignPlatformRoles(): bool
    {
        $authUser = auth()->user();

        return $authUser !== null && $authUser->hasAnyRole(self::PLATFORM_ROLES);
    }

    /**
     * @param  array<int|string>  $roleIds
     */
    public static function containsForbiddenRole(array $roleIds): bool
    {
        if ($roleIds === [] || static::actorMayAssignPlatformRoles()) {
            return false;
        }

        return \Spatie\Permission\Models\Role::query()
            ->whereIn('id', $roleIds)
            ->whereIn('name', self::PLATFORM_ROLES)
            ->exists();
    }

    /**
     * Defense in depth after the relationship sync: strip platform roles a
     * non-platform actor managed to attach through any path.
     */
    public static function enforceAssignableRoles(User $record): void
    {
        if (static::actorMayAssignPlatformRoles()) {
            return;
        }

        if ($record->hasAnyRole(self::PLATFORM_ROLES)) {
            foreach (self::PLATFORM_ROLES as $role) {
                $record->removeRole($role);
            }

            abort(403, 'You are not allowed to assign platform roles.');
        }
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user && !$user->hasRole('developer')) {
            $query->where('practice_id', $user->practice_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('User Account Information'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->tel()
                            ->maxLength(50),
                        Forms\Components\Select::make('roles')
                            ->relationship('roles', 'name', function (Builder $query) {
                                if (! static::actorMayAssignPlatformRoles()) {
                                    $query->whereNotIn('name', self::PLATFORM_ROLES);
                                }
                            })
                            ->multiple()
                            ->preload()
                            ->required()
                            // Hiding options is not enforcement: reject submitted platform-role IDs server-side.
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (static::containsForbiddenRole((array) $value)) {
                                    $fail('You are not allowed to assign platform roles.');
                                }
                            }),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('roles.name')
                    ->badge()
                    ->color('info')
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('roles')
                    ->relationship('roles', 'name'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
