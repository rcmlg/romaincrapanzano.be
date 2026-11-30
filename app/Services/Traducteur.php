<?php

namespace App\Services;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use RuntimeException;

class Traducteur
{
    public const LANGUES = ['nl' => 'néerlandais (Belgique)', 'de' => 'allemand', 'en' => 'anglais (britannique)'];

    public const CHAMPS = ['accroche', 'description', 'role'];

    protected const CONSIGNES = <<<'TXT'
        Tu traduis les fiches du portfolio belge « Crapanzano Martin », qui présente des projets
        professionnels et personnels. Crapanzano Martin est un projet de holding, pas encore une société.
        Le ton est direct, à la première personne, accessible, sans jargon ni superlatif.

        Règles :
        - Garde le sens et le ton ; adapte les expressions plutôt que de les traduire mot à mot.
        - N'ajoute aucune information, aucun chiffre et aucune promesse absents du texte français.
        - Ne traduis pas les noms propres : projets, marques, clients, technologies, villes.
        - Conserve les paragraphes : ils sont séparés par une ligne vide.
        - Néerlandais : usage de Belgique. Anglais : britannique.
        - Les nombres et les dates restent identiques.
        - Un champ source vide donne un champ traduit vide.
        TXT;

    public function __construct(protected ?Client $client = null) {}

    public function disponible(): bool
    {
        return filled(config('traduction.cle'));
    }

    public function traduire(array $source): array
    {
        if (! $this->disponible()) {
            throw new RuntimeException('Traduction indisponible : ANTHROPIC_API_KEY manquante dans .env.');
        }

        $source = array_map(fn ($v) => (string) $v, array_intersect_key($source, array_flip(self::CHAMPS)));

        $champs = array_fill_keys(self::CHAMPS, ['type' => 'string']);
        $langue = ['type' => 'object', 'properties' => $champs, 'required' => self::CHAMPS, 'additionalProperties' => false];

        try {
            $message = $this->client()->beta->messages->create(
                model: config('traduction.modele'),
                maxTokens: 16000,
                betas: ['server-side-fallback-2026-07-01'],
                fallbacks: 'default',
                system: self::CONSIGNES,
                messages: [[
                    'role' => 'user',
                    'content' => "Traduis ces champs en néerlandais (nl), allemand (de) et anglais (en) :\n\n"
                        .json_encode($source, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                ]],
                outputConfig: [
                    'effort' => 'medium',
                    'format' => [
                        'type' => 'json_schema',
                        'schema' => [
                            'type' => 'object',
                            'properties' => array_fill_keys(array_keys(self::LANGUES), $langue),
                            'required' => array_keys(self::LANGUES),
                            'additionalProperties' => false,
                        ],
                    ],
                ],
            );
        } catch (RateLimitException $e) {
            throw new RuntimeException('Trop de traductions d\'affilée : réessaie dans une minute.', previous: $e);
        } catch (AuthenticationException $e) {
            throw new RuntimeException('Clé ANTHROPIC_API_KEY refusée : vérifie-la dans .env.', previous: $e);
        } catch (APIException $e) {
            throw new RuntimeException('La traduction a échoué : '.$e->getMessage(), previous: $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('Le modèle a refusé de traduire ce texte.');
        }

        if ($message->stopReason === 'max_tokens') {
            throw new RuntimeException('Texte trop long pour être traduit en une fois.');
        }

        foreach ($message->content as $bloc) {
            if ($bloc->type === 'text') {
                $donnees = json_decode($bloc->text, true);

                if (is_array($donnees)) {
                    return array_intersect_key($donnees, self::LANGUES);
                }
            }
        }

        throw new RuntimeException('Réponse de traduction illisible.');
    }

    protected function client(): Client
    {
        return $this->client ??= new Client(apiKey: config('traduction.cle'));
    }
}
