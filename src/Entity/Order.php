<?php
namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass="App\Repository\OrderRepository")
 * @ORM\Table(name="commande")
 */
class Order
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private int $id;

    /**
     * @ORM\ManyToOne(targetEntity="App\Entity\User")
     * @ORM\JoinColumn(nullable=true, onDelete="SET NULL")
     */
    private ?User $user = null;

    /**
     * @ORM\Column(type="string", length=50)
     */
    private string $status = 'En attente';

    /**
     * Mode : sur-place | emporter
     * @ORM\Column(type="string", length=50)
     */
    private string $mode = 'emporter';

    /**
     * @ORM\Column(type="float")
     */
    private float $total = 0.0;

    /**
     * @ORM\Column(type="float")
     */
    private float $deliveryFee = 0.99;

    /**
     * @ORM\Column(type="string", length=30, nullable=true)
     */
    private ?string $promoCode = null;

    /**
     * @ORM\Column(type="float")
     */
    private float $discount = 0.0;

    /**
     * @ORM\Column(type="boolean")
     */
    private bool $isPaid = false;

    /**
     * @ORM\Column(type="string", length=500, nullable=true)
     */
    private ?string $deliveryAddress = null;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $customerNote = null;

    /**
     * @ORM\Column(type="datetime")
     */
    private \DateTimeInterface $createdAt;

    /**
     * @ORM\OneToMany(targetEntity="App\Entity\OrderItem", mappedBy="orderRef", cascade={"persist", "remove"})
     */
    private Collection $items;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->items     = new ArrayCollection();
    }

    public function getId(): int { return $this->id; }

    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): self { $this->user = $user; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }

    public function getMode(): string { return $this->mode; }
    public function setMode(string $mode): self { $this->mode = $mode; return $this; }

    public function getTotal(): float { return $this->total; }
    public function setTotal(float $total): self { $this->total = $total; return $this; }

    public function getDeliveryFee(): float { return $this->deliveryFee; }
    public function setDeliveryFee(float $fee): self { $this->deliveryFee = $fee; return $this; }

    public function getPromoCode(): ?string { return $this->promoCode; }
    public function setPromoCode(?string $code): self { $this->promoCode = $code; return $this; }

    public function getDiscount(): float { return $this->discount; }
    public function setDiscount(float $discount): self { $this->discount = $discount; return $this; }

    public function getIsPaid(): bool { return $this->isPaid; }
    public function setIsPaid(bool $paid): self { $this->isPaid = $paid; return $this; }

    public function getDeliveryAddress(): ?string { return $this->deliveryAddress; }
    public function setDeliveryAddress(?string $addr): self { $this->deliveryAddress = $addr; return $this; }

    public function getCustomerNote(): ?string { return $this->customerNote; }
    public function setCustomerNote(?string $note): self { $this->customerNote = $note; return $this; }

    public function getCreatedAt(): \DateTimeInterface { return $this->createdAt; }

    /** @return Collection<int, OrderItem> */
    public function getItems(): Collection { return $this->items; }

    public function addItem(OrderItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items[] = $item;
            $item->setOrder($this);
        }
        return $this;
    }
}
