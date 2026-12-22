<?php

namespace App\Filament\AdminPanel\Resources\Products\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        if (!$get('slug')) {
                            $set('slug', Str::slug($state));
                        }
                    }),

                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->dehydrated(),

                RichEditor::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),

                TextInput::make('quantity')
                    ->numeric()
                    ->default(0),

                Select::make('category_id')
                    ->relationship('category', 'name')
                    ->required(),

                TextInput::make('max_quantity')
                    ->required()
                    ->numeric()
                    ->default(0),

                Repeater::make('images')     
                    ->relationship('images')
                    ->schema([
                        FileUpload::make('path')
                            ->image()
                            ->directory('products')
                            ->label('image product')
                            ->required(),

                        Toggle::make('is_main')
                            ->label('Main Image')
                            ->default(false)
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if ($state) {
                                    $items = $get('../../images');
                                    foreach ($items as $key => $item) {
                                        $set("../../images.{$key}.is_main", false);
                                    }
                                    $set('is_main', true);
                                }
                            }),
                    ])
                    ->columns(2)
                    ->label('Product Images')
                    ->columnSpanFull(),
            ]);
    }
}
