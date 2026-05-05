<?php
namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=ProductRepository::class)
 * @ORM\Table(name="produit")
 */
class Product
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private ?int $id = null;

    /**
     * @ORM\Column(type="string", length=100)
     */
    private ?string $name = null;

    /**
     * @ORM\Column(type="text", nullable=true)
     */
    private ?string $description = null;

    /**
     * @ORM\Column(type="decimal", precision=10, scale=2)
     */
    private ?string $price = null;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private ?string $image = null;

    /**
     * @ORM\ManyToOne(targetEntity=Category::class, inversedBy="products")
     */
    private ?Category $category = null;

    /**
     * @ORM\ManyToMany(targetEntity=Ingredient::class)
     * @ORM\JoinTable(name="produit_ingredient")
     */
    private Collection $ingredients;

    public function __construct() { $this->ingredients = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $desc): self { $this->description = $desc; return $this; }
    public function getPrice(): ?string { return $this->price; }
    public function setPrice(string $price): self { $this->price = $price; return $this; }
    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): self { $this->image = $image; return $this; }
    public function getCategory(): ?Category { return $this->category; }
    public function setCategory(?Category $cat): self { $this->category = $cat; return $this; }
    public function getIngredients(): Collection { return $this->ingredients; }
    public function addIngredient(Ingredient $ing): self { if (!$this->ingredients->contains($ing)) { $this->ingredients->add($ing); } return $this; }
    public function removeIngredient(Ingredient $ing): self { $this->ingredients->removeElement($ing); return $this; }
}
