<?php

namespace App\Enums;

enum UserRole: string
{
    case Buyer = 'buyer';
    case Seller = 'seller';
    case Admin = 'admin';

    /**
     * The roles a visitor may choose when signing up.
     *
     * @return list<self>
     */
    public static function selfAssignable(): array
    {
        return [self::Buyer, self::Seller];
    }

    /**
     * The name of the route for this role's dashboard.
     */
    public function dashboardRoute(): string
    {
        return $this->value.'.dashboard';
    }
}
