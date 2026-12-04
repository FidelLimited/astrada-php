<?php

declare(strict_types=1);

// Written by scripts/enums.py from api-spec's enum table; do not edit.

namespace Astrada\Enums;

/**
 * Who the bank login belongs to. `cardholder`: a page for one person, such as an employee, who links their own bank login. `admin`: the company. Omitted, the link is a company link, as with `admin`, which is how every link behaved before this field existed.
 *
 * The link's owner decides which cards its accounts can join: two bank accounts can count as the same card only when their links have the same owner. Cardholder links sent with the same `cardholderKey` share an owner, a cardholder link without a key is its own owner, and every company link has the company as its owner, so a cardholder link never joins a company link's card.
 *
 * Values the API may add later are not listed: compare with tryFrom(), which gives
 * null for a value newer than this SDK.
 */
enum BankLinkPersona: string
{
    case ADMIN = 'admin';
    case CARDHOLDER = 'cardholder';
}
