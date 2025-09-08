<?php

namespace App\projection;
class ProductDetailQuantity
{
    public int|null $id;
    public string|null $title;
    public string|null $description;
    public string|null $distributor;
    public int|null $price;
    public int|null $quantity;
    public string|null $imageUrl;

    /**
     * @param int|null $id
     * @param string|null $title
     * @param string|null $description
     * @param string $distributor
     * @param int $price
     * @param int $quantity
     * @param string $imageUrl
     */
    public function __construct(?int $id, string|null $title, string|null $description, string|null $distributor, int|null $price, int|null $quantity, string|null $imageUrl)
    {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->distributor = $distributor;
        $this->price = $price;
        $this->quantity = $quantity;
        $this->imageUrl = $imageUrl;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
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

    public function getDescription(): string|null
    {
        return $this->description;
    }

    public function setDescription(string|null $description): void
    {
        $this->description = $description;
    }

    public function getDistributor(): string|null
    {
        return $this->distributor;
    }

    public function setDistributor(string|null $distributor): void
    {
        $this->distributor = $distributor;
    }

    public function getPrice(): int|null
    {
        return $this->price;
    }

    public function setPrice(int|null $price): void
    {
        $this->price = $price;
    }

    public function getQuantity(): int|null
    {
        return $this->quantity;
    }

    public function setQuantity(int|null $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function getImageUrl(): string|null
    {
        return $this->imageUrl;
    }

    public function setImageUrl(string|null $imageUrl): void
    {
        $this->imageUrl = $imageUrl;
    }




}
