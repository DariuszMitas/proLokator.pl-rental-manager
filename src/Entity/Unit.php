<?php

namespace App\Entity;

use App\Repository\UnitRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UnitRepository::class)]
class Unit
{
    public const TYPES = [
        'apartment' => 'Apartment',
        'room' => 'Room',
        'house' => 'House',
        'cellar' => 'Cellar',
        'garage' => 'Garage',
        'parking' => 'Parking space',
        'other' => 'Other',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 8)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 8)]
    private string $code = '';

    #[ORM\Column(length: 190)]
    #[Assert\NotBlank]
    private string $name = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(length: 32)]
    private string $type = 'apartment';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Person $owner = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Person $proxy = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $archivedAt = null;

    /** @var Collection<int, Contract> */
    #[ORM\OneToMany(mappedBy: 'unit', targetEntity: Contract::class)]
    private Collection $contracts;

    /** @var Collection<int, Document> */
    #[ORM\OneToMany(mappedBy: 'unit', targetEntity: Document::class)]
    private Collection $documents;

    public function __construct()
    {
        $this->contracts = new ArrayCollection();
        $this->documents = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address !== '' ? $address : null;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city !== '' ? $city : null;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getTypeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getOwner(): ?Person
    {
        return $this->owner;
    }

    public function setOwner(?Person $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    public function getProxy(): ?Person
    {
        return $this->proxy;
    }

    public function setProxy(?Person $proxy): static
    {
        $this->proxy = $proxy;

        return $this;
    }

    public function getArchivedAt(): ?\DateTimeImmutable
    {
        return $this->archivedAt;
    }

    public function setArchivedAt(?\DateTimeImmutable $archivedAt): static
    {
        $this->archivedAt = $archivedAt;

        return $this;
    }

    public function isArchived(): bool
    {
        return $this->archivedAt !== null;
    }

    /** @return Collection<int, Contract> */
    public function getContracts(): Collection
    {
        return $this->contracts;
    }

    public function getCurrentContract(): ?Contract
    {
        foreach ($this->contracts as $contract) {
            if ($contract->getStatus() === Contract::STATUS_ACTIVE) {
                return $contract;
            }
        }

        return null;
    }

    /** @return Collection<int, Document> */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
