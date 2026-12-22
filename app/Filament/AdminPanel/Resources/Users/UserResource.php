<?php

namespace App\Filament\AdminPanel\Resources\Users;

use App\Filament\AdminPanel\Resources\Users\Pages\CreateUser;
use App\Filament\AdminPanel\Resources\Users\Pages\EditUser;
use App\Filament\AdminPanel\Resources\Users\Pages\ListUsers;
use App\Filament\AdminPanel\Resources\Users\Pages\ViewUser;
use App\Filament\AdminPanel\Resources\Users\Schemas\UserForm;
use App\Filament\AdminPanel\Resources\Users\Schemas\UserInfolist;
use App\Filament\AdminPanel\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'yes';

 

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'view' => ViewUser::route('/{record}'),
        ];
    }
}
