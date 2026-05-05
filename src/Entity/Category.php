<?php
namespace App\Entity;

use App\Repository\CategoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=CategoryRepository::class)
 * @ORM\Table(name="categorie")
 */
class Category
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
     * @ORM\Column(type="string", length=100, unique=true)
     */
    private ?string $slug = null;

    /**
     * @ORM\Column(type="string", length=10, nullable=true)
     */
    private ?string $icon = null;

    /**
     * @ORM\Column(type="integer")
     */
    private int $position = 0;

    /**
     * @ORM\OneToMany(targetEntity=Product::class, mappedBy="category")
     */
    private Collection $products;

    public function __construct() { $this->products = new ArrayCollection(); }
    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }
    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(string $slug): self { $this->slug = $slug; return $this; }
    public function getIcon(): ?string { return $this->icon; }
    public function setIcon(?string $icon): self { $this->icon = $icon; return $this; }
    public function getPosition(): ?int { return $this->position; }
    public function setPosition(int $position): self { $this->position = $position; return $this; }
    /** @return Collection<int, Product> */
    public function getProducts(): Collection { return $this->products; }
    public function addProduct(Product $product): self { if (!$this->products->contains($product)) { $this->products->add($product); $product->setCategory($this); } return $this; }
    public function removeProduct(Product $product): self { if ($this->products->removeElement($product)) { if ($product->getCategory() === $this) { $product->setCategory(null); } } return $this; }
    public function __toString(): string { return (string) $this->name; }
}
