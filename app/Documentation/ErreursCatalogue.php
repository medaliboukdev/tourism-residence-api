<?php

namespace App\Documentation;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Header;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\RouteInfo;

final class ErreursCatalogue implements OperationTransformer
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $route = $routeInfo->route;
        if (! $route->named('api.residences.*')) {
            return;
        }

        foreach ($operation->responses ?? [] as $index => $entry) {
            $response = $entry instanceof Reference ? $entry->resolve() : $entry;
            if (! in_array($response->code, [404, 422, 429], true)) {
                continue;
            }

            // Les réponses référencées sont partagées entre plusieurs routes.
            $response = clone $response;
            $media = clone $response->getMediaType('application/json');
            $media->schema = Schema::fromType($media->schema->type->clone());
            $fields = $media->schema->type->properties;
            $fields['message']->setDescription('Résumé de l’erreur. Les messages générés par Laravel peuvent être en anglais.');

            if ($response->code === 404) {
                $message = match (true) {
                    $route->named('api.residences.hebergements.photos.destroy') => 'Photo introuvable pour cet hébergement.',
                    $route->named('api.residences.hebergements.update', 'api.residences.hebergements.destroy') => 'Hébergement introuvable pour cette résidence.',
                    default => 'Résidence introuvable.',
                };
                $response->setDescription('Ressource introuvable. Vérifiez les identifiants et les liens entre les ressources de l’URL.');
                $media->setExample(['message' => $message]);
            } elseif ($response->code === 422) {
                [$field, $message] = match (true) {
                    $route->named('api.residences.index') => ['per_page', 'Le nombre de résidences par page ne peut pas dépasser 100.'],
                    $route->named('api.residences.hebergements.*') => ['capacite_maximale', 'La capacité maximale doit être au moins égale à 1.'],
                    default => ['prix', 'Le prix doit être supérieur ou égal à 0.'],
                };
                $response->setDescription('Données invalides. Corrigez les champs indiqués dans `errors` avant de renvoyer la requête.');
                $fields['errors']->setDescription('Liste des erreurs de validation regroupées par nom de champ.');
                $media->setExample(['message' => $message, 'errors' => [$field => [$message]]]);
            } else {
                $response->setDescription('Quota de 60 requêtes par minute et par adresse IP dépassé. La liste et le détail partagent ce quota.');
                $response->addHeader('Retry-After', new Header(
                    description: 'Nombre de secondes à attendre avant de réessayer.',
                    schema: Schema::fromType(new IntegerType),
                    example: 30,
                ));
                $media->setExample(['message' => 'Trop de requêtes.']);
            }

            $operation->responses[$index] = $response->addContent('application/json', $media);
        }
    }
}
