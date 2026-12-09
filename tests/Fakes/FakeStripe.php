<?php

namespace Tests\Fakes;

use Stripe\Price;
use Stripe\Product;
use Stripe\StripeClient;

/**
 * In-memory stand-in for the Stripe products/prices API, recording calls.
 */
class FakeStripe extends StripeClient
{
    /** Stored products / prices by id (not named products/prices: those are the services). */
    public array $productStore = [];

    public array $priceStore = [];

    public array $calls = [];

    public int $seq = 0;

    public function __construct()
    {
        parent::__construct('sk_test_fake');
    }

    public function __get($name)
    {
        $fake = $this;

        return match ($name) {
            'products' => new class($fake)
            {
                public function __construct(private FakeStripe $s) {}

                public function create(array $p)
                {
                    $id = 'prod_'.(++$this->s->seq);
                    $this->s->productStore[$id] = $p + ['id' => $id, 'active' => true];
                    $this->s->calls[] = ['products.create', $p];

                    return Product::constructFrom($this->s->productStore[$id]);
                }

                public function update(string $id, array $p)
                {
                    $this->s->productStore[$id] = array_merge($this->s->productStore[$id] ?? ['id' => $id], $p);
                    $this->s->calls[] = ['products.update', $id, $p];

                    return Product::constructFrom($this->s->productStore[$id]);
                }
            },
            'prices' => new class($fake)
            {
                public function __construct(private FakeStripe $s) {}

                public function create(array $p)
                {
                    $id = 'price_'.(++$this->s->seq);
                    $this->s->priceStore[$id] = $p + ['id' => $id];
                    $this->s->calls[] = ['prices.create', $p];

                    return Price::constructFrom($this->s->priceStore[$id]);
                }

                public function retrieve(string $id)
                {
                    return Price::constructFrom($this->s->priceStore[$id]);
                }

                public function update(string $id, array $p)
                {
                    $this->s->priceStore[$id] = array_merge($this->s->priceStore[$id], $p);
                    $this->s->calls[] = ['prices.update', $id, $p];

                    return Price::constructFrom($this->s->priceStore[$id]);
                }
            },
            default => parent::__get($name),
        };
    }
}
