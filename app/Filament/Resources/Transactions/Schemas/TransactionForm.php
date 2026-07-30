<?php

namespace App\Filament\Resources\Transactions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use App\Models\Item;

class TransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('user_id')
                    ->default(auth()->id()),
                Hidden::make('date')
                    ->default(now())->required(),
                Section::make('payment')
                    ->schema([
                        TextInput::make('pay_total')
                            ->label('Pay')
                            ->required()
                            ->numeric()
                            ->live(debounce: 500)
                            ->afterStateUpdated(function ($state, $set, $get) {
                                $total = array_sum(array_column($get('detail') ?? [], 'subtotal'));
                                $change = (float)$state - $total;
                                $set('Change', $change > 0 ? $change : 0);
                            })
                            ->suffix('Rp.')
                            ->inlineLabel(),
                        TextInput::make('Change')
                            ->label('Change')
                            ->disabled()
                            ->inlineLabel()
                            ->placeholder(function ($get) {
                                $total = array_sum(array_column($get('detail') ?? [], 'subtotal'));
                                $pay = (float) $get('pay_total');
                                $change = $pay - $total;
                                return $change > 0 ? $change : 0;
                            })
                            ->suffix('Rp.'),
                    ]),
                Section::make('Cart')
                    ->schema([
                        Repeater::make('detail')->hiddenLabel()->relationship()
                            ->schema([
                                Select::make('item_id')
                                    ->options(item::all()->pluck('name', 'id'))
                                    ->required()
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, $set, $get) {
                                        $item = Item::find($state);
                                        if ($item) {
                                            $set('subtotal', $item->price * $get('qty'));
                                        }
                                    }),
                                TextInput::make('qty')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->reactive()
                                    ->required()
                                    ->afterStateUpdated(function ($state, $set, $get) {
                                        $item = Item::find($get('item_id'));
                                        if ($item) {
                                            $set('subtotal', $item->price * $get('qty'));
                                        }
                                    }),

                                TextInput::make('subtotal')
                                    ->prefix('Rp.')
                                    ->numeric()
                                    ->readOnly()
                            ])->columns(3)->addActionLabel('Add Item')->live(),

                        TextInput::make('total')
                            ->numeric()
                            ->inlineLabel()
                            ->disabled()
                            ->dehydrated(true)
                            ->mutateDehydratedStateUsing(function ($get) {
                                return array_sum(array_column($get('detail') ?? [], 'subtotal'));
                            })
                            ->prefix('Rp.')
                            ->placeholder(function ($set, $get) {
                                $total = array_sum(array_column($get('detail') ?? [], 'subtotal'));
                                return $total;
                            }),
                    ])
            ]);
    }
}