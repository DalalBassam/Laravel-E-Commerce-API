<?php

namespace App\Filament\AdminPanel\Resources\Orders;

use App\Filament\AdminPanel\Resources\Orders\Pages\ListOrders;
use App\Filament\AdminPanel\Resources\Orders\Pages\ViewOrder;
use App\Filament\AdminPanel\Resources\Orders\Schemas\OrderInfolist;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use App\Models\Order;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;

use Filament\Actions\Action;
use Filament\Actions\ViewAction;


class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    protected static ?string $recordTitleAttribute = 'Order';
    protected static ?string $navigationLabel = 'Orders';
    protected static ?string $modelLabel = 'Order';
    protected static ?string $pluralModelLabel = 'Orders';



    public static function infolist(Schema $schema): Schema
    {
        return OrderInfolist::configure($schema);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                SelectColumn::make('status')
                    ->label('Status')
                    ->options([
                        'pending'     => 'Pending',
                        'placed'      => 'Placed',
                        'confirmed'   => 'Confirmed',
                        'shipped'     => 'Shipped',
                        'cancelled'   => 'Cancelled',
                        'forDelivery' => 'For Delivery',
                        'delivered'   => 'Delivered',
                        'completed'   => 'Completed',
                    ])
                    ->sortable(),

                TextColumn::make('total_price')
                    ->label('Total Price')
                    ->suffix(' JOD')
                    ->sortable(),

                TextColumn::make('address.city.name')
                    ->label('City'),

                TextColumn::make('address.phone')
                    ->label('Phone'),
            ])
            ->actions([
                Action::make('viewProducts')
                    ->label('View Products')
                    ->color('info')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn(Order $record) => "Products for Order #{$record->id}")
                    ->modalContent(fn(Order $record) => view(
                        'filament.modals.order-products',
                        ['order' => $record->load('items.product')]
                    ))
                    ->modalSubmitAction(false),

                ViewAction::make()
                    ->label('View Order')
                    ->color('danger'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view'  => ViewOrder::route('/{record}'),
        ];
    }
}
