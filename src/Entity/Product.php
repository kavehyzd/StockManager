<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_BARCODE', fields: ['barcode'])]
#[ORM\UniqueConstraint(name: 'UNIQ_SEPIDAR', fields: ['sepidarId'])]
#[UniqueEntity(fields: ['barcode'], message: 'این بارکد قبلاً ثبت شده است', ignoreNull: true)]
#[UniqueEntity(fields: ['sepidarId'], message: 'شناسه سپیدار باید یکتا باشد')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 300)]
    private ?string $name = null;

    #[ORM\Column(unique: true)]
    private ?int $sepidarId = null;

    /**
     * @var Collection<int, Counter>
     */
    #[ORM\OneToMany(targetEntity: Counter::class, mappedBy: 'product')]
    private Collection $counters;

    #[ORM\Column(length: 30, nullable: true, unique: true)]
    private ?string $barcode = null;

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
            $counter->setProduct($this);
        }

        return $this;
    }

    public function removeCounter(Counter $counter): static
    {
        if ($this->counters->removeElement($counter)) {
            // set the owning side to null (unless already changed)
            if ($counter->getProduct() === $this) {
                $counter->setProduct(null);
            }
        }

        return $this;
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(?string $barcode): static
    {
        $this->barcode = $barcode;

        return $this;
    }
}
