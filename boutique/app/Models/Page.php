<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'title',
        'content',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Contenu prêt à afficher aux clientes : masque les passages non renseignés
     * (« [À compléter …] »), les titres de section devenus vides et les phrases
     * de travail du type « Ce document doit être relu et validé par la cliente ».
     */
    public function displayContent(): string
    {
        $lines = preg_split('/\R/u', (string) $this->content) ?: [];
        $kept = [];

        foreach ($lines as $line) {
            // Phrase de travail (document à valider) : jamais visible côté cliente.
            if (preg_match('/(doit être relu et validé|projet à relire et valider|à relire et valider par la cliente)/iu', $line)) {
                continue;
            }

            if (preg_match('/\[À compléter[^\]]*\]/iu', $line)) {
                $trimmed = trim($line);

                // Puce dont la réponse est manquante : on masque toute la puce.
                if (str_starts_with($trimmed, '- ')) {
                    continue;
                }

                // Sinon on retire uniquement la ou les phrases incomplètes et on garde
                // les informations réellement renseignées présentes sur la même ligne.
                $sentences = preg_split('/(?<=[.!?])\s+/u', $trimmed) ?: [];
                $keptSentences = [];
                foreach ($sentences as $sentence) {
                    if (! preg_match('/\[À compléter[^\]]*\]/iu', $sentence)) {
                        $keptSentences[] = $sentence;
                        continue;
                    }
                    $cleaned = trim((string) preg_replace('/\s*\[À compléter[^\]]*\]\.?/iu', '', $sentence));
                    // On ignore un libellé resté sans valeur (ex. « Téléphone : »).
                    if ($cleaned !== '' && ! preg_match('/[:\-–—]\s*$/u', $cleaned) && preg_match('/[A-Za-zÀ-ÿ]{2,}/u', $cleaned)) {
                        $keptSentences[] = $cleaned;
                    }
                }

                $line = implode(' ', $keptSentences);
                if (trim($line) === '') {
                    continue;
                }
            }

            $kept[] = $line;
        }

        // Supprime les lignes vides multiples, puis les titres de section sans contenu.
        $collapsed = [];
        foreach ($kept as $line) {
            if (trim($line) === '' && (end($collapsed) === '' || $collapsed === [])) {
                continue;
            }
            $collapsed[] = trim($line) === '' ? '' : $line;
        }
        while ($collapsed !== [] && end($collapsed) === '') {
            array_pop($collapsed);
        }

        $isHeading = fn (string $line): bool => (bool) preg_match('/^(?:\d+\.\s+)?[A-ZÀÂÄÉÈÊËÎÏÔÖÙÛÜÇŒ0-9\'’()\- ]{3,}$/u', trim($line))
            && (bool) preg_match('/[A-ZÀ-ÖØ-Þ]{2,}/u', trim($line));

        $final = [];
        $count = count($collapsed);
        foreach ($collapsed as $index => $line) {
            if ($isHeading($line)) {
                $next = $collapsed[$index + 1] ?? null;
                if ($next === null || $next === '' || $isHeading($next)) {
                    continue;
                }
            }
            $final[] = $line;
        }

        return trim(implode("\n", $final));
    }

    /**
     * Questions fréquentes structurées par thème, à partir du contenu texte de la page FAQ
     * (thèmes en majuscules, questions en puces « - Question ? Réponse »).
     *
     * @return list<array{title: string, items: list<array{question: string, answer: string}>}>
     */
    public function faqSections(): array
    {
        $sections = [];
        $currentIndex = null;

        foreach (preg_split('/\R/u', $this->displayContent()) ?: [] as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            if (preg_match('/^[A-ZÀÂÄÉÈÊËÎÏÔÖÙÛÜÇŒ][A-ZÀÂÄÉÈÊËÎÏÔÖÙÛÜÇŒ\'’()\- ]{2,}$/u', $trimmed)) {
                $sections[] = ['title' => $trimmed, 'items' => []];
                $currentIndex = count($sections) - 1;
                continue;
            }

            if ($currentIndex === null || ! str_starts_with($trimmed, '- ')) {
                continue;
            }

            $text = trim(substr($trimmed, 2));
            if ($text === '') {
                continue;
            }

            $question = $text;
            $answer = '';
            $position = mb_strpos($text, '?');
            if ($position !== false) {
                $question = trim(mb_substr($text, 0, $position + 1));
                $answer = trim(mb_substr($text, $position + 1));
            }

            // Une question sans réponse (ou un texte sans question) n'apparaît pas côté cliente.
            if ($answer === '') {
                continue;
            }

            $sections[$currentIndex]['items'][] = [
                'question' => $question,
                'answer' => $answer,
            ];
        }

        return array_values(array_filter(
            $sections,
            fn (array $section): bool => $section['title'] !== '' && $section['items'] !== []
        ));
    }
}
