<?php
namespace App\Entity;

use App\Repository\OrderItemRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=OrderItemRepository::class)
 * @ORM\Table(name="ligne_commande")
 */
class OrderItem
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id = null;

    /**
     * @ORM\ManyToOne(targetEntity=Order::class, inversedBy="items")
     * @ORM\JoinColumn(name="order_ref_id", nullable=false)
     */
    private ?Order $orderRef = null;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private string $productName = '';

    /**
     * @ORM\Column(type="string", length=500, nullable=true)
     */
    private ?string $productImage = null;

    /**
     * @ORM\Column(type="float")
     */
    private float $unitPrice = 0.0;

    /**
     * @ORM\Column(type="integer")
     */
    private int $quantity = 1;

    /**
     * @ORM\Column(type="json", nullable=true)
     */
    private ?array $extras = null;

    /**
     * @ORM\Column(type="json", nullable=true)
     */
    private ?array $removed = null;

    public function getId(): ?int { return $this->id; }

    public function getOrderRef(): ?Order { return $this->orderRef; }
    public function setOrderRef(?Order $order): self { $this->orderRef = $order; return $this; }
    public function setOrder(?Order $order): self { $this->orderRef = $order; return $this; }

    public function getProductName(): string { return $this->productName; }
    public function setProductName(string $name): self { $this->productName = $name; return $this; }

    public function getProductImage(): ?string { return $this->productImage; }
    public function setProductImage(?string $image): self { $this->productImage = $image; return $this; }

    public function getUnitPrice(): float { return $this->unitPrice; }
    public function setUnitPrice(float $price): self { $this->unitPrice = $price; return $this; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $qty): self { $this->quantity = $qty; return $this; }

    public function getExtras(): ?array { return $this->extras; }
    public function setExtras(?array $extras): self { $this->extras = $extras; return $this; }

    public function getRemoved(): ?array { return $this->removed; }
    public function setRemoved(?array $removed): self { $this->removed = $removed; return $this; }

    public function getLineTotal(): float
    {
        $extrasPrice = 0.0;
        if ($this->extras) {
            foreach ($this->extras as $extra) {
                $extrasPrice += (float)($extra['price'] ?? 0);
            }
        }
        return ($this->unitPrice + $extrasPrice) * $this->quantity;
    }
}
