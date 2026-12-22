<?php

namespace App\Filament\AdminPanel\Resources\Orders\Pages;

use App\Enums\OrderStatusEnum;
use App\Filament\AdminPanel\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Forms\Components\Select;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function resolveRecord($key): \Illuminate\Database\Eloquent\Model
    {
        return static::getModel()::query()
            ->with(['address.city', 'items.product.images'])
            ->findOrFail($key);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('updateStatus')
                ->label('Update Status')
                ->color('primary')
                ->form([
                    Select::make('status')
                        ->label('Status')
                        ->options(
                            collect(OrderStatusEnum::cases())
                                ->mapWithKeys(fn(OrderStatusEnum $case) => [$case->value => $case->value])
                                ->toArray()
                        )
                        ->default(fn() => $this->record->status)
                        ->required(),
                ])
                ->action(function (array $data) {
                    $this->record->update(['status' => $data['status']]);
                    Notification::make()
                        ->title('Status updated successfully')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Order Information')
                ->schema([
                    TextEntry::make('id')
                        ->label('Order ID'),
                    TextEntry::make('status')
                        ->label('Status')
                        ->formatStateUsing(fn($state) => OrderStatusEnum::from($state)->value)
                        ->badge()
                        ->color(fn($state) => match ($state) {
                            'pending'     => 'warning',
                            'confirmed'   => 'info',
                            'shipped'     => 'primary',
                            'delivered'   => 'success',
                            'completed'   => 'success',
                            'cancelled'   => 'danger',
                            default       => 'gray',
                        }),
                    TextEntry::make('total_price')
                        ->label('Total (with delivery)')
                        ->suffix(' JOD'),
                    TextEntry::make('delivery_fee')
                        ->label('Delivery Fee')
                        ->suffix(' JOD'),
                    TextEntry::make('payment_method')
                        ->label('Payment Method'),
                    TextEntry::make('created_at')
                        ->label('Created At')
                        ->dateTime(),
                    TextEntry::make('notes')
                        ->label('Notes')
                        ->placeholder('No notes'),
                ])->columns(2),

            Section::make('Address')
                ->schema([
                    TextEntry::make('address.firstName')
                        ->label('Recipient Name')
                        ->state(fn($record) => trim(
                            ($record->address?->firstName ?? '') . ' ' . ($record->address?->lastName ?? '')
                        )),
                    TextEntry::make('address.city.name')
                        ->label('City'),
                    TextEntry::make('address.phone')
                        ->label('Phone'),
                    TextEntry::make('address.address')
                        ->label('Address'),
                ])->columns(2),

            Section::make('Products')
                ->schema([
                    RepeatableEntry::make('items')
                        ->label('')
                        ->schema([
                            ImageEntry::make('product.main_image')
                                ->label('Image')
                                ->state(function ($record) {
                                    $mainImage = $record->product?->images?->firstWhere('is_main', true);
                                    return $mainImage?->path
                                        ? route('private.image', ['path' => $mainImage->path])
                                        : null;
                                })
                                ->height(80)
                                ->width(80)
                                ->placeholder('No image'),
                            TextEntry::make('product.name')
                                ->label('Product'),
                            TextEntry::make('quantity')
                                ->label('Quantity'),
                            TextEntry::make('price')
                                ->label('Price')
                                ->suffix(' JOD'),
                        ])->columns(5),
                ]),
        ]);
    }
}
