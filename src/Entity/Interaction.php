<?php

namespace App\Entity;

use App\Enum\InteractionType;
use App\Repository\InteractionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: InteractionRepository::class)]
class Interaction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, enumType: InteractionType::class)]
    private InteractionType $type = InteractionType::CALL;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'La description de l’échange est obligatoire.')]
    #[Assert\Length(max: 5000, maxMessage: 'La description ne peut pas dépasser {{ limit }} caractères.')]
    private string $description = '';

    #[ORM\Column]
    #[Assert\NotNull(message: 'La date de l’interaction est obligatoire.')]
    private \DateTimeImmutable $interactionDate;

    #[ORM\ManyToOne(inversedBy: 'interactions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Chaque échange doit être associé à un prospect.')]
    private ?Lead $lead = null;

    public function __construct()
    {
        $this->interactionDate = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getType(): InteractionType { return $this->type; }
    public function setType(InteractionType $type): static { $this->type = $type; return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = trim($description); return $this; }
    public function getInteractionDate(): \DateTimeImmutable { return $this->interactionDate; }
    public function setInteractionDate(\DateTimeImmutable $interactionDate): static { $this->interactionDate = $interactionDate; return $this; }
    public function getLead(): ?Lead { return $this->lead; }
    public function setLead(?Lead $lead): static { $this->lead = $lead; return $this; }
}
