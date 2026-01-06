<?php

namespace App\Entity;

use App\Repository\WarehouseRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WarehouseRepository::class)]
class Warehouse
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $code = null;

    #[ORM\Column]
    private ?int $sepidarId = null;

    /**
     * @var Collection<int, Counter>
     */
    #[ORM\OneToMany(targetEntity: Counter::class, mappedBy: 'warehouse')]
    private Collection $counters;

    public function __construct()
    {
        $this->counters = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getSepidarId(): ?int
    {
        return $this->sepidarId;
    }

    public function setSepidarId(int $sepidarId): static
    {
        $this->sepidarId = $sepidarId;

        return $this;
    }

    /**
     * @return Collection<int, Counter>
     */
    public function getCounters(): Collection
    {
        return $this->counters;
    }

    public function addCounter(Counter $counter): static
    {
        if (!$this->counters->contains($counter)) {
            $this->counters->add($counter);
            $counter->setWarehouse($this);
        }

        return $this;
    }

    public function removeCounter(Counter $counter): static
    {
        if ($this->counters->removeElement($counter)) {
            // set the owning side to null (unless already changed)
            if ($counter->getWarehouse() === $this) {
                $counter->setWarehouse(null);
            }
        }

        return $this;
    }
}
