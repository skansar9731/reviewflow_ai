<?php

namespace App\Services\AI;

class TemplateFallbackProvider implements ReviewDraftProviderInterface
{
    /**
     * @return list<array{style: string, text: string}>
     */
    public function generate(ReviewDraftContext $context): array
    {
        $topicsText = $this->formatTopics($context->selectedTopics, $context->languageCode);
        $note = $context->customerNote ? trim($context->customerNote) : null;

        return match ($context->languageCode) {
            'hi' => $this->buildHindiSuggestions($context, $topicsText, $note),
            'mr' => $this->buildMarathiSuggestions($context, $topicsText, $note),
            default => $this->buildEnglishSuggestions($context, $topicsText, $note),
        };
    }

    /**
     * @return list<array{style: string, text: string}>
     */
    private function buildEnglishSuggestions(ReviewDraftContext $context, string $topicsText, ?string $note): array
    {
        $name = $context->businessName;
        $alt = $context->isRegeneration;

        $natural = $this->assemble(
            $alt
                ? "Sharing my recent experience with {$name}, particularly around {$topicsText}."
                : "I visited {$name} recently and wanted to share my experience regarding {$topicsText}.",
            $note,
            match ($context->tone) {
                'professional' => 'Overall, it was a straightforward experience worth noting.',
                'friendly' => 'Hope this honest feedback is helpful to others!',
                default => 'Sharing my genuine feedback from the visit.',
            }
        );

        $simple = $this->assemble(
            $alt
                ? "Visited {$name} and noticed {$topicsText}."
                : "My experience at {$name} centered on {$topicsText}.",
            $note,
            'Honest feedback based on my visit.'
        );

        $detailed = $this->assemble(
            $alt
                ? "During my recent time with {$name}, the key areas that stood out to me were {$topicsText}."
                : "I had a recent experience with {$name} where {$topicsText} stood out the most.",
            $note,
            match ($context->tone) {
                'professional' => 'I am sharing these specific observations so prospective customers have clear expectations.',
                'friendly' => 'Wanted to leave a few clear details here for anyone else considering them.',
                default => 'Leaving this detailed note so others know what to expect.',
            }
        );

        return [
            ['style' => 'Natural', 'text' => $natural],
            ['style' => 'Simple', 'text' => $simple],
            ['style' => 'Detailed', 'text' => $detailed],
        ];
    }

    /**
     * @return list<array{style: string, text: string}>
     */
    private function buildHindiSuggestions(ReviewDraftContext $context, string $topicsText, ?string $note): array
    {
        $name = $context->businessName;
        $alt = $context->isRegeneration;

        return [
            [
                'style' => 'Natural',
                'text' => $this->assemble(
                    $alt
                        ? "{$name} के साथ मेरा हालिया अनुभव {$topicsText} से जुड़ा रहा।"
                        : "मैंने हाल ही में {$name} का अनुभव किया और {$topicsText} के बारे में अपना अनुभव साझा कर रहा हूँ।",
                    $note,
                    'अपनी वास्तविक राय साझा कर रहा हूँ ताकि अन्य लोगों को मदद मिल सके।'
                ),
            ],
            [
                'style' => 'Simple',
                'text' => $this->assemble(
                    "{$name} में मेरा अनुभव {$topicsText} पर आधारित रहा।",
                    $note,
                    'मेरी ईमानदार प्रतिक्रिया।'
                ),
            ],
            [
                'style' => 'Detailed',
                'text' => $this->assemble(
                    "{$name} के साथ मेरे अनुभव में {$topicsText} मुख्य रूप से सामने आए।",
                    $note,
                    'कुल मिलाकर यह अनुभव साझा करने योग्य था ताकि दूसरों को सही जानकारी मिल सके।'
                ),
            ],
        ];
    }

    /**
     * @return list<array{style: string, text: string}>
     */
    private function buildMarathiSuggestions(ReviewDraftContext $context, string $topicsText, ?string $note): array
    {
        $name = $context->businessName;
        $alt = $context->isRegeneration;

        return [
            [
                'style' => 'Natural',
                'text' => $this->assemble(
                    $alt
                        ? "{$name} सोबतचा माझा अनुभव {$topicsText} यावर आधारित होता."
                        : "मी अलीकडेच {$name} ला भेट दिली आणि {$topicsText} याबद्दल माझा अनुभव शेअर करत आहे.",
                    $note,
                    'इतरांना मदत व्हावी म्हणून माझा प्रामाणिक अनुभव शेअर करत आहे.'
                ),
            ],
            [
                'style' => 'Simple',
                'text' => $this->assemble(
                    "{$name} मध्ये माझा अनुभव {$topicsText} बद्दल होता.",
                    $note,
                    'प्रामाणिक अभिप्राय.'
                ),
            ],
            [
                'style' => 'Detailed',
                'text' => $this->assemble(
                    "{$name} सोबतच्या माझ्या अनुभवात {$topicsText} हे मुद्दे विशेष लक्षात राहिले.",
                    $note,
                    'इतरांना योग्य माहिती मिळावी म्हणून हे सविस्तर मत मांडत आहे.'
                ),
            ],
        ];
    }

    private function assemble(string $opening, ?string $note, string $closing): string
    {
        $parts = [$opening];

        if ($note !== null && $note !== '') {
            $normalizedNote = rtrim($note, ".!। ") . '.';
            $parts[] = $normalizedNote;
        }

        $parts[] = $closing;

        return trim(implode(' ', $parts));
    }

    /**
     * @param  list<string>  $topics
     */
    private function formatTopics(array $topics, string $languageCode): string
    {
        $lowerTopics = array_map(
            fn (string $t) => $languageCode === 'en' ? mb_strtolower($t) : $t,
            $topics
        );

        if (count($lowerTopics) === 1) {
            return $lowerTopics[0];
        }

        $connector = match ($languageCode) {
            'hi' => ' और ',
            'mr' => ' आणि ',
            default => ' and ',
        };

        $last = array_pop($lowerTopics);

        return implode(', ', $lowerTopics) . $connector . $last;
    }
}
