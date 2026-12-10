<?php

namespace App\Data;

final readonly class DonneesResidenceData
{
    private function __construct(
        private ?string $nom,
        private ?string $destination,
        private ?string $description,
        private ?int $indicePopularite,
        private ?string $prix,
        private ?string $prixPromo,
        private bool $prixPromoFourni,
    ) {}

    /** @param array<string, mixed> $donnees */
    public static function depuisDonneesValidees(array $donnees): self
    {
        return new self(
            nom: $donnees['nom'] ?? null,
            destination: $donnees['destination'] ?? null,
            description: $donnees['description'] ?? null,
            indicePopularite: isset($donnees['indice_popularite']) ? (int) $donnees['indice_popularite'] : null,
            prix: isset($donnees['prix']) ? (string) $donnees['prix'] : null,
            prixPromo: isset($donnees['prix_promo']) ? (string) $donnees['prix_promo'] : null,
            prixPromoFourni: array_key_exists('prix_promo', $donnees),
        );
    }

    /** @return array<string, string|int|null> */
    public function attributs(): array
    {
        $attributs = array_filter([
            'nom' => $this->nom,
            'destination' => $this->destination,
            'description' => $this->description,
            'indice_popularite' => $this->indicePopularite,
            'prix' => $this->prix,
        ], static fn (string|int|null $valeur): bool => $valeur !== null);

        if ($this->prixPromoFourni) {
            $attributs['prix_promo'] = $this->prixPromo;
        }

        return $attributs;
    }
}
