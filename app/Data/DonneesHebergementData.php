<?php

namespace App\Data;

final readonly class DonneesHebergementData
{
    /** @param list<string>|null $urlsPhotos */
    private function __construct(
        private ?string $nom,
        private ?string $type,
        private ?int $stock,
        private ?int $capaciteMaximale,
        public ?array $urlsPhotos,
    ) {}

    /** @param array<string, mixed> $donnees */
    public static function depuisDonneesValidees(array $donnees): self
    {
        return new self(
            nom: $donnees['nom'] ?? null,
            type: $donnees['type'] ?? null,
            stock: isset($donnees['stock']) ? (int) $donnees['stock'] : null,
            capaciteMaximale: isset($donnees['capacite_maximale']) ? (int) $donnees['capacite_maximale'] : null,
            urlsPhotos: $donnees['urls_photos'] ?? null,
        );
    }

    /** @return array<string, string|int> */
    public function attributs(): array
    {
        return array_filter([
            'nom' => $this->nom,
            'type' => $this->type,
            'stock' => $this->stock,
            'capacite_maximale' => $this->capaciteMaximale,
        ], static fn (string|int|null $valeur): bool => $valeur !== null);
    }
}
