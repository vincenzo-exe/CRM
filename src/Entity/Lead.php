<?php

namespace App\Entity;

use App\Enum\LeadSource;
use App\Enum\LeadStatus;
use App\Repository\LeadRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LeadRepository::class)]
#[ORM\Index(columns: ['status'], name: 'IDX_LEAD_STATUS')]
class Lead
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank(message: 'Le nom du prospect est obligatoire.')]
    #[Assert\Length(max: 160, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $name = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email(message: 'Saisissez une adresse e-mail valide.')]
    #[Assert\Length(max: 180, maxMessage: 'L’adresse e-mail ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $email = null;

    #[ORM\Column(length: 40, nullable: true)]
    #[Assert\Length(max: 40, maxMessage: 'Le téléphone ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $phone = null;

    #[ORM\Column(length: 160, nullable: true)]
    #[Assert\Length(max: 160, maxMessage: 'Le nom de l’entreprise ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $company = null;

    #[ORM\Column(length: 32, enumType: LeadSource::class)]
    private LeadSource $source = LeadSource::OTHER;

    #[ORM\Column(length: 24, enumType: LeadStatus::class)]
    private LeadStatus $status = LeadStatus::NEW;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(inversedBy: 'leads')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Le prospect doit être affecté à un utilisateur.')]
    private ?User $owner = null;

    /** @var Collection<int, Interaction> */
    #[ORM\OneToMany(mappedBy: 'lead', targetEntity: Interaction::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['interactionDate' => 'DESC'])]
    private Collection $interactions;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->interactions = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = trim($name); return $this; }
    public function getEmail(): ?string { return $this->email; }
    public function setEmail(?string $email): static { $this->email = $email !== null ? trim($email) : null; return $this; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): static { $this->phone = $phone !== null ? trim($phone) : null; return $this; }
    public function getCompany(): ?string { return $this->company; }
    public function setCompany(?string $company): static { $this->company = $company !== null ? trim($company) : null; return $this; }
    public function getSource(): LeadSource { return $this->source; }
    public function setSource(LeadSource $source): static { $this->source = $source; return $this; }
    public function getStatus(): LeadStatus { return $this->status; }
    public function setStatus(LeadStatus $status): static { $this->status = $status; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getOwner(): ?User { return $this->owner; }
    public function setOwner(?User $owner): static { $this->owner = $owner; return $this; }

    /** @return Collection<int, Interaction> */
    public function getInteractions(): Collection { return $this->interactions; }

    public function addInteraction(Interaction $interaction): static
    {
        if (!$this->interactions->contains($interaction)) {
            $this->interactions->add($interaction);
            $interaction->setLead($this);
        }
        return $this;
    }

    public function removeInteraction(Interaction $interaction): static
    {
        if ($this->interactions->removeElement($interaction) && $interaction->getLead() === $this) {
            $interaction->setLead(null);
        }
        return $this;
    }
}
