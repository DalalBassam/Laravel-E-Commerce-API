<?php

namespace App\Filament\AdminPanel\Resources\Orders\Tables;

use App\Models\Order;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;

class OrdersTable
{
    public static function configure(Table $table): Table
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
}
