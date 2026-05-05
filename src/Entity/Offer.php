<?php
namespace App\Entity;

use App\Repository\OfferRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass=OfferRepository::class)
 * @ORM\Table(name="offre")
 */
class Offer
{
    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $title;

    /**
     * @ORM\Column(type="text")
     */
    private $description;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $priceDisplay;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $subDisplay;

    /**
     * @ORM\Column(type="string", length=50)
     */
    private $icon;

    /**
     * @ORM\Column(type="string", length=50)
     */
    private $theme;

    /**
     * @ORM\Column(type="string", length=100)
     */
    private $buttonText;

    public function getId(): ?int { return $this->id; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(string $description): self { $this->description = $description; return $this; }

    public function getPriceDisplay(): ?string { return $this->priceDisplay; }
    public function setPriceDisplay(string $priceDisplay): self { $this->priceDisplay = $priceDisplay; return $this; }

    public function getSubDisplay(): ?string { return $this->subDisplay; }
    public function setSubDisplay(?string $subDisplay): self { $this->subDisplay = $subDisplay; return $this; }

    public function getIcon(): ?string { return $this->icon; }
    public function setIcon(string $icon): self { $this->icon = $icon; return $this; }

    public function getTheme(): ?string { return $this->theme; }
    public function setTheme(string $theme): self { $this->theme = $theme; return $this; }

    public function getButtonText(): ?string { return $this->buttonText; }
    public function setButtonText(string $buttonText): self { $this->buttonText = $buttonText; return $this; }
}

