<?php

namespace App\dto;
class CartDetail
{
    public int|null $id;
    public string|null $title;
    public int $quantity;
    public int $totalQuantity;
    public int $totalAmount;

    public function getId(): int|null
    {
        return $this->id;
    }

    public function setId(int|null $id): void
    {
        $this->id = $id;
    }



    public function getTitle(): string|null
    {
        return $this->title;
    }

    public function setTitle(string|null $title): void
    {
        $this->title = $title;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function getTotalAmount(): int
    {
        return $this->totalAmount;
    }

    public function setTotalAmount(int $totalAmount): void
    {
        $this->totalAmount = $totalAmount;
    }

}
