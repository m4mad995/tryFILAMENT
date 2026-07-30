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
                    ->suffix('$')
                    ->inlineLabel(),
                    TextInput::make('Change')
                    ->label('Change')
                    ->disabled()
                    ->inlineLabel()
                    ->suffix('Rp.'),
                ]),
                Section::make('Cart')
                ->schema([
                    Repeater::make('detail')->hiddenLabel()->relationship()
                    ->schema([
                        Select::make('item_id')
                        ->options(Item::all()->pluck('name', 'id'))
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(function ($state, $set, $get){
                            $item = Item::find($state);
                            if($item){
                                $set('subtotal', $item->price * $get('qty'));
                            }
                        }),
                    TextInput::make('qty')
                    ->numeric()
                    ->default(1)
                    ->minValue(1)
                    ->reactive()
                    ->required()
                    ->afterStateUpdated(function ($state, $set, $get){
                        $item = Item::find($get('item_id'));
                        if($item){
                            $set('subtotal', $item->price * $get('qty'));
                        }
                        
                    }),
                    TextInput::make('subtotal')
                    ->prefix('Rp.')
                    ->numeric()
                    ->readOnly()
                    ])->columns(3)->addActionLabel('Add Item')->live(),
                    // ->afterStateUpdated(function ($state, $set, $get){
                    //     $total = collect($get('detail'))->sum('subtotal');
                    //     $set('total', $total);
                    
                    TextInput::make('total')
                    ->numeric()
                    ->inlineLabel()
                    ->disabled()
                    ->prefix('Rp.')
                    ->placeholder(function ($set, $get){
                        $total = array_sum(array_column($get('detail') ?? [], 'subtotal'));
                        $set('total', $total);
                    })
                ]) 
            ]);
    }
}