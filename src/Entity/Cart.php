<?php
namespace App\Entity;

use App\Repository\CartRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=CartRepository::class)
 * @ORM\Table(name="panier")
 */
class Cart
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id = null;

    /**
     * @ORM\ManyToOne(targetEntity=User::class)
     */
    private ?User $user = null;

    /**
     * @ORM\OneToMany(targetEntity=CartItem::class, mappedBy="cart", cascade={"persist", "remove"})
     */
    private Collection $items;

    public function __construct() { $this->items = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): self { $this->user = $user; return $this; }
    public function getItems(): Collection { return $this->items; }
    public function addItem(CartItem $item): self { if (!$this->items->contains($item)) { $this->items->add($item); $item->setCart($this); } return $this; }
    public function removeItem(CartItem $item): self { if ($this->items->removeElement($item)) { if ($item->getCart() === $this) { $item->setCart(null); } } return $this; }
}
