<?php

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\Mapping\OneToMany;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
class Order
{
    public const string STATUS_PROCESSING = 'processing';
    public const string STATUS_COMPLETED = 'completed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(length: 100)]
    private ?string $state = null;

    #[ORM\Column]
    private ?int $totalPrice = null;

    /**
     * @var Collection<int, OrderGood>
     */
    #[OneToMany(targetEntity: OrderGood::class, mappedBy: 'order')]
    private Collection $orderGoods;

    public function __construct()
    {
        $this->orderGoods = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getState(): ?string
    {
        return $this->state;
    }

    public function setState(string $state): static
    {
        $this->state = $state;

        return $this;
    }

    public function getTotalPrice(): ?int
    {
        return $this->totalPrice;
    }

    public function setTotalPrice(int $totalPrice): static
    {
        $this->totalPrice = $totalPrice;

        return $this;
    }

    /**
     * @return Collection<int, OrderGood>
     */
    public function getOrderGoods(): Collection
    {
        return $this->orderGoods;
    }

    public function addOrderGood(OrderGood $orderGood): static
    {
        if (!$this->orderGoods->contains($orderGood)) {
            $orderGood->setOrder($this);
            $this->orderGoods[] = $orderGood;
        }

        return $this;
    }
}
