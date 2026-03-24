<?php

namespace App\Entity;

use App\Repository\OrderItemRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass="App\Repository\OrderItemRepository")
 * @ORM\Table(name="commande_item")
 */
class OrderItem
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private int $id;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\Order", inversedBy="items")
     * @ORM\JoinColumn(nullable=false)
     */
    private Order $order;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private string $productName;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $productImage = null;

    /**
     * @ORM\Column(type="float")
     */
    private float $unitPrice;

    /**
     * @ORM\Column(type="integer")
     */
    private int $quantity;

    /**
     * Options/personnalisations ajoutées (JSON : [{name, price}])
     * @ORM\Column(type="json", nullable=true)
     */
    private ?array $extras = null;

    /**
     * Options/ingrédients retirés
     * @ORM\Column(type="json", nullable=true)
     */
    private ?array $removed = null;

    public function getId(): int { return $this->id; }

    public function getOrder(): Order { return $this->order; }
    public function setOrder(Order $order): self { $this->order = $order; return $this; }

    public function getProductName(): string { return $this->productName; }
    public function setProductName(string $name): self { $this->productName = $name; return $this; }

    public function getProductImage(): ?string { return $this->productImage; }
    public function setProductImage(?string $img): self { $this->productImage = $img; return $this; }

    public function getUnitPrice(): float { return $this->unitPrice; }
    public function setUnitPrice(float $price): self { $this->unitPrice = $price; return $this; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $qty): self { $this->quantity = $qty; return $this; }

    public function getExtras(): ?array { return $this->extras; }
    public function setExtras(?array $extras): self { $this->extras = $extras; return $this; }

    public function getRemoved(): ?array { return $this->removed; }
    public function setRemoved(?array $removed): self { $this->removed = $removed; return $this; }

    /** Prix total de cette ligne (unit * qty + prix des extras) */
    public function getLineTotal(): float
    {
        $extrasTotal = 0.0;
        if ($this->extras) {
            foreach ($this->extras as $extra) {
                $extrasTotal += (float)($extra['price'] ?? 0);
            }
        }
        return ($this->unitPrice + $extrasTotal) * $this->quantity;
    }
}
