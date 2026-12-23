<?php

namespace App\Entity;

use App\Repository\ContractRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ContractRepository::class)]
class Contract
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_ENDED = 'ended';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'contracts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Unit $unit = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Person $tenant = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Person $tenant2 = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    private ?string $rentAmount = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    private ?string $mediaAdvance = null;

    #[ORM\Column]
    #[Assert\Range(min: 1, max: 28)]
    private int $dueDay = 10;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\PositiveOrZero]
    private ?string $depositAmount = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $depositPaidAt = null;

    #[ORM\Column(length: 16)]
    private string $status = self::STATUS_ACTIVE;

    /** @var Collection<int, PaymentMonth> */
    #[ORM\OneToMany(mappedBy: 'contract', targetEntity: PaymentMonth::class, orphanRemoval: true)]
    private Collection $paymentMonths;

    public function __construct()
    {
        $this->paymentMonths = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUnit(): ?Unit
    {
        return $this->unit;
    }

    public function setUnit(?Unit $unit): static
    {
        $this->unit = $unit;

        return $this;
    }

    public function getTenant(): ?Person
    {
        return $this->tenant;
    }

    public function setTenant(?Person $tenant): static
    {
        $this->tenant = $tenant;

        return $this;
    }

    public function getTenant2(): ?Person
    {
        return $this->tenant2;
    }

    public function setTenant2(?Person $tenant2): static
    {
        $this->tenant2 = $tenant2;

        return $this;
    }

    /** @return list<Person> */
    public function getTenants(): array
    {
        return array_values(array_filter([$this->tenant, $this->tenant2]));
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(?\DateTimeImmutable $startDate): static
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(?\DateTimeImmutable $endDate): static
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getRentAmount(): ?string
    {
        return $this->rentAmount;
    }

    public function setRentAmount(?string $rentAmount): static
    {
        $this->rentAmount = $rentAmount;

        return $this;
    }

    public function getMediaAdvance(): ?string
    {
        return $this->mediaAdvance;
    }

    public function setMediaAdvance(?string $mediaAdvance): static
    {
        $this->mediaAdvance = $mediaAdvance;

        return $this;
    }

    public function getDueDay(): int
    {
        return $this->dueDay;
    }

    public function setDueDay(int $dueDay): static
    {
        $this->dueDay = $dueDay;

        return $this;
    }

    public function getDepositAmount(): ?string
    {
        return $this->depositAmount;
    }

    public function setDepositAmount(?string $depositAmount): static
    {
        $this->depositAmount = $depositAmount;

        return $this;
    }

    public function getDepositPaidAt(): ?\DateTimeImmutable
    {
        return $this->depositPaidAt;
    }

    public function setDepositPaidAt(?\DateTimeImmutable $depositPaidAt): static
    {
        $this->depositPaidAt = $depositPaidAt;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** @return Collection<int, PaymentMonth> */
    public function getPaymentMonths(): Collection
    {
        return $this->paymentMonths;
    }

    public function expectedMonthly(): string
    {
        $total = (float) ($this->rentAmount ?? 0) + (float) ($this->mediaAdvance ?? 0);

        return number_format($total, 2, '.', '');
    }

    public function tenantLabel(): string
    {
        $names = array_map(static fn (Person $person) => $person->getDisplayName(), $this->getTenants());

        return $names !== [] ? implode(', ', $names) : 'No tenant';
    }
}
