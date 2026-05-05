<?php
namespace App\Entity;

use App\Repository\CartItemRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=CartItemRepository::class)
 * @ORM\Table(name="ligne_panier")
 */
class CartItem
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id = null;

    /**
     * @ORM\ManyToOne(targetEntity=Cart::class, inversedBy="items")
     * @ORM\JoinColumn(nullable=false)
     */
    private ?Cart $cart = null;

    /**
     * @ORM\ManyToOne(targetEntity=Product::class)
     * @ORM\JoinColumn(nullable=false)
     */
    private ?Product $product = null;

    /**
     * @ORM\Column(type="integer")
     */
    private int $quantity = 1;

    /**
     * @ORM\ManyToMany(targetEntity=Ingredient::class)
     * @ORM\JoinTable(name="ligne_panier_ingredient")
     */
    private Collection $ingredients;

    public function __construct() { $this->ingredients = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getCart(): ?Cart { return $this->cart; }
    public function setCart(?Cart $cart): self { $this->cart = $cart; return $this; }
    public function getProduct(): ?Product { return $this->product; }
    public function setProduct(?Product $product): self { $this->product = $product; return $this; }
    public function getQuantity(): ?int { return $this->quantity; }
    public function setQuantity(int $quantity): self { $this->quantity = $quantity; return $this; }
    public function getIngredients(): Collection { return $this->ingredients; }
    public function addIngredient(Ingredient $ing): self { if (!$this->ingredients->contains($ing)) { $this->ingredients->add($ing); } return $this; }
    public function removeIngredient(Ingredient $ing): self { $this->ingredients->removeElement($ing); return $this; }
}
