<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    /** Tab cepat: Semua, Admin, Staff, Pelanggan. */
    public function getTabs(): array
    {
        $tabs = ['semua' => Tab::make('Semua')->badge(User::count())];

        foreach ([UserRole::Admin, UserRole::Staff, UserRole::Customer] as $role) {
            $tabs[$role->value] = Tab::make($role->getLabel())
                ->badge(User::where('role', $role)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('role', $role));
        }

        return $tabs;
    }
}
