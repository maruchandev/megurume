<?php

namespace App\Policies;

use App\Models\Restaurant;
use App\Models\User;

class RestaurantPolicy
{
    /**
     * 店舗の編集は、登録した社員だけが行える。
     * 管理者の編集は、管理者向け画面のPRで追加する。
     */
    public function update(User $user, Restaurant $restaurant): bool
    {
        return $user->role === 'employee' && $restaurant->created_by === $user->id;
    }

    public function delete(User $user, Restaurant $restaurant): bool
    {
        return $this->update($user, $restaurant);
    }
}
