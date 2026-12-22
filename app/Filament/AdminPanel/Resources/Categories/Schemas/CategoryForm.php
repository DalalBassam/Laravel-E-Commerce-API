<?php

namespace App\Filament\AdminPanel\Resources\Categories\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('description')
                    ->nullable(),
                FileUpload::make('image')
                    ->image(),
                TextInput::make('slug')
                    ->required(),
            ]);
    }
}
