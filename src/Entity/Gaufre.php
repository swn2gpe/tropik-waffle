<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass="App\Repository\GaufreRepository")
 * @ORM\Table(name="gaufre")
 */
class Gaufre
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private int $id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private string $name;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private string $image;

    /**
     * @ORM\Column(type="float")
     */
    private float $rating;

    /**
     * @ORM\Column(type="text")
     */
    private string $description;

    /**
     * @ORM\Column(type="string", length=100)
     */
    private string $delivery;

    /**
     * @ORM\Column(type="string", length=100)
     */
    private string $time;

    /**
     * @ORM\Column(type="string", length=20)
     */
    private string $price;

    /**
     * @ORM\Column(type="string", length=50)
     */
    private string $category;

    /**
     * @ORM\ManyToOne(targetEntity=Category::class)
     * @ORM\JoinColumn(nullable=true)
     */
    private ?Category $mainCategory = null;

    // ---- Getters & Setters ----

    public function getId(): int { return $this->id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): self { $this->name = $name; return $this; }

    public function getImage(): string { return $this->image; }
    public function setImage(string $image): self { $this->image = $image; return $this; }

    public function getRating(): float { return $this->rating; }
    public function setRating(float $rating): self { $this->rating = $rating; return $this; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }

    public function getDelivery(): string { return $this->delivery; }
    public function setDelivery(string $delivery): self { $this->delivery = $delivery; return $this; }

    public function getTime(): string { return $this->time; }
    public function setTime(string $time): self { $this->time = $time; return $this; }

    public function getPrice(): string { return $this->price; }
    public function setPrice(string $price): self { $this->price = $price; return $this; }

    public function getCategory(): string { return $this->category; }
    public function setCategory(string $category): self { $this->category = $category; return $this; }

    public function getMainCategory(): ?Category { return $this->mainCategory; }
    public function setMainCategory(?Category $cat): self { $this->mainCategory = $cat; return $this; }
}
