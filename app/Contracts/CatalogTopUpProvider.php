<?php

namespace App\Contracts;

interface CatalogTopUpProvider extends TopUpProvider
{
    public function providerKey(): string;

    /** @return array{login:string,plan:string,subscriptionActive:bool,planExpiresAt:mixed} */
    public function getProfile(): array;

    /** @return array{balance:string,currency:string} */
    public function getBalance(): array;

    /** @return list<array{category_id:string,name:string,note:string}> */
    public function getCategories(): array;

    /** @return array{category_id:string,name:string,offers:list<array{offer_id:string,name:string,price_usd:string}>,fields:list<array{key:string,label:string,type:string}>,skipped:int} */
    public function getOffers(string $categoryId): array;

    /** @return list<array{category_id:string,name:string,fields:list<array<string,string>>}> */
    public function getValidatableGames(): array;

    /** @param array<string,mixed> $fields @return array{valid:bool,player_name:?string,region:?string} */
    public function validatePlayer(string $categoryId, array $fields): array;
}
