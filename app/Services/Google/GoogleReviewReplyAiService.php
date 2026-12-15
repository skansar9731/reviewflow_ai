<?php

namespace App\Services\Google;

use App\Models\Business;
use App\Models\GoogleReview;
use App\Models\GoogleReviewReply;
use App\Services\AI\AiConfigurationService;
use App\Services\AI\AiExceptionClassifier;
use App\Services\AI\AiProviderException;
use App\Services\AI\ParsesJsonSuggestions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleReviewReplyAiService
{
    use ParsesJsonSuggestions;

    public function __construct(private readonly AiConfigurationService $aiConfig)
    {
    }

    /**
     * Generate up to 3 reply suggestions for a Google review.
     *
     * @return array{
     *     suggestions: list<array{style: string, text: string}>,
     *     source_type: string,
     *     provider: string,
     *     used_fallback: bool
     * }
     */
    public function generateSuggestions(
        Business $business,
        GoogleReview $review,
        string $language = 'English',
        string $replyStyle = 'Professional',
    ): array {
        $language = in_array($language, GoogleReviewReply::LANGUAGES, true) ? $language : 'English';
        $replyStyle = in_array($replyStyle, GoogleReviewReply::STYLES, true) ? $replyStyle : 'Professional';

        $providers = $this->aiConfig->providerAttemptOrder();

        foreach ($providers as $driver) {
            $start = microtime(true);
            $modelId = $this->aiConfig->modelId($driver);

            try {
                $suggestions = $driver === 'gemini'
                    ? $this->generateWithGemini($business, $review, $language, $replyStyle, $modelId)
                    : $this->generateWithOpenAi($business, $review, $language, $replyStyle, $modelId);

                $this->aiConfig->recordLog(
                    $driver,
                    $modelId,
                    'google_reply',
                    true,
                    null,
                    (int) round((microtime(true) - $start) * 1000)
                );

                return [
                    'suggestions' => $suggestions,
                    'source_type' => GoogleReviewReply::SOURCE_AI,
                    'provider' => $driver,
                    'used_fallback' => false,
                ];
            } catch (Throwable $e) {
                $classified = AiExceptionClassifier::classifyThrowable($e);

                $this->aiConfig->recordLog(
                    $driver,
                    $modelId,
                    'google_reply',
                    false,
                    $classified['category'],
                    (int) round((microtime(true) - $start) * 1000)
                );

                Log::warning('Google review reply AI generation failed.', [
                    'business_id' => $business->getKey(),
                    'google_review_id' => $review->getKey(),
                    'driver' => $driver,
                    'category' => $classified['category'],
                ]);

                if (! $classified['recoverable']) {
                    break;
                }
            }
        }

        return [
            'suggestions' => $this->generateTemplateSuggestions($business, $review, $language, $replyStyle),
            'source_type' => GoogleReviewReply::SOURCE_TEMPLATE,
            'provider' => 'template',
            'used_fallback' => true,
        ];
    }

    /**
     * @return list<array{style: string, text: string}>
     */
    protected function generateWithGemini(
        Business $business,
        GoogleReview $review,
        string $language,
        string $replyStyle,
        string $model,
    ): array {
        $apiKey = $this->aiConfig->apiKey('gemini');
        $timeout = $this->aiConfig->timeout();

        if (! $apiKey) {
            throw new AiProviderException('GEMINI_API_KEY is missing.', AiExceptionClassifier::CAT_AUTH, true);
        }

        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
            urlencode($model)
        );

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post($endpoint, [
                'contents' => [[
                    'parts' => [['text' => $this->buildPrompt($business, $review, $language, $replyStyle)]],
                ]],
                'generationConfig' => [
                    'temperature' => 0.7,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (! $response->successful()) {
            $classified = AiExceptionClassifier::classifyHttpFailure(
                $response->status(),
                (string) (data_get($response->json(), 'error.message') ?? '')
            );

            throw new AiProviderException(
                $classified['safe_message'],
                $classified['category'],
                $classified['recoverable'],
                $classified['mark_deprecated']
            );
        }

        $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');

        return $this->parseSuggestionsJson($rawText);
    }

    /**
     * @return list<array{style: string, text: string}>
     */
    protected function generateWithOpenAi(
        Business $business,
        GoogleReview $review,
        string $language,
        string $replyStyle,
        string $model,
    ): array {
        $apiKey = $this->aiConfig->apiKey('openai');
        $baseUrl = $this->aiConfig->openaiBaseUrl();
        $timeout = $this->aiConfig->timeout();

        if (! $apiKey) {
            throw new AiProviderException('OPENAI_API_KEY is missing.', AiExceptionClassifier::CAT_AUTH, true);
        }

        $response = Http::timeout($timeout)
            ->withToken($apiKey)
            ->acceptJson()
            ->post($baseUrl . '/chat/completions', [
                'model' => $model,
                'temperature' => 0.7,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'You draft polite, authentic Google Business Profile owner replies. Return valid JSON only.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $this->buildPrompt($business, $review, $language, $replyStyle),
                    ],
                ],
            ]);

        if (! $response->successful()) {
            $classified = AiExceptionClassifier::classifyHttpFailure(
                $response->status(),
                (string) (data_get($response->json(), 'error.message') ?? '')
            );

            throw new AiProviderException(
                $classified['safe_message'],
                $classified['category'],
                $classified['recoverable'],
                $classified['mark_deprecated']
            );
        }

        $rawText = (string) data_get($response->json(), 'choices.0.message.content', '');

        return $this->parseSuggestionsJson($rawText);
    }

    protected function buildPrompt(
        Business $business,
        GoogleReview $review,
        string $language,
        string $replyStyle,
    ): string {
        $rating = $review->star_rating ? "{$review->star_rating}/5 stars" : 'Rating not provided';
        $comment = trim((string) $review->comment);
        $commentText = $comment !== '' ? $comment : '(Customer left a star rating without written comment)';
        $category = $business->category ? " ({$business->category})" : '';

        return <<<PROMPT
Generate 3 distinct, respectful owner reply options for a Google Business Profile review.

Business Name: {$business->name}{$category}
Reply Language: {$language}
Reply Style: {$replyStyle}
Review Rating: {$rating}
Customer Review Text: "{$commentText}"

Strict Rules:
- Write entirely in {$language}.
- Match the {$replyStyle} tone.
- Acknowledge the actual rating and points mentioned in the review (or thank them warmly for the rating if no text was written).
- If the rating is low (1-3 stars) or mentions an issue, respond calmly, respectfully, and empathetically without being defensive or argumentative, and invite them to connect directly with the team to resolve it.
- NEVER invent facts, staff names, or details not in the review.
- NEVER promise discounts, refunds, gifts, or compensation.
- Keep each reply concise (2 to 4 sentences), natural, and non-repetitive across the 3 options.

Return ONLY JSON matching this schema:
{
  "suggestions": [
    {"style": "{$replyStyle} Option 1", "text": "..."},
    {"style": "{$replyStyle} Option 2", "text": "..."},
    {"style": "{$replyStyle} Option 3", "text": "..."}
  ]
}
PROMPT;
    }

    /**
     * @return list<array{style: string, text: string}>
     */
    protected function generateTemplateSuggestions(
        Business $business,
        GoogleReview $review,
        string $language,
        string $replyStyle,
    ): array {
        $rating = (int) ($review->star_rating ?? 5);
        $hasComment = trim((string) $review->comment) !== '';
        $name = $business->name;

        if ($language === 'Hindi') {
            if ($rating <= 3) {
                return [
                    ['style' => "{$replyStyle} Option 1", 'text' => "{$name} के साथ अपना अनुभव साझा करने के लिए धन्यवाद। हमें खेद है कि आपका अनुभव अपेक्षा के अनुरूप नहीं रहा। कृपया हमसे सीधे संपर्क करें ताकि हम आपकी बात समझकर सुधार कर सकें।"],
                    ['style' => "{$replyStyle} Option 2", 'text' => "आपकी ईमानदार प्रतिक्रिया के लिए धन्यवाद। {$name} में हम सेवा की गुणवत्ता को गंभीरता से लेते हैं। यदि आप हमें अपने अनुभव के बारे में थोड़ा और बता सकें, तो हमें सहायता करने में खुशी होगी।"],
                    ['style' => "{$replyStyle} Option 3", 'text' => "आपकी समीक्षा के लिए आभार। हमें यह जानकर दुख हुआ कि आपकी उम्मीदें पूरी नहीं हुईं। हम अपनी सेवा बेहतर बनाने के लिए प्रतिबद्ध हैं और आपसे सीधे जुड़ने का अनुरोध करते हैं।"],
                ];
            }

            $detail = $hasComment ? 'आपके सुंदर शब्दों और सकारात्मक प्रतिक्रिया के लिए' : 'आपकी रेटिंग और समर्थन के लिए';

            return [
                ['style' => "{$replyStyle} Option 1", 'text' => "{$detail} बहुत-बहुत धन्यवाद! {$name} में हम हमेशा अपने ग्राहकों को बेहतरीन अनुभव देने का प्रयास करते हैं। आपसे फिर से मिलने की उम्मीद है।"],
                ['style' => "{$replyStyle} Option 2", 'text' => "{$name} की ओर से हार्दिक धन्यवाद। यह जानकर बहुत खुशी हुई कि आपको हमारी सेवा पसंद आई। आपके विश्वास के लिए आभार!"],
                ['style' => "{$replyStyle} Option 3", 'text' => "आपकी सराहना के लिए धन्यवाद! {$name} की पूरी टीम आपके समर्थन की सराहना करती है। भविष्य में भी आपकी सेवा करने के लिए तत्पर हैं।"],
            ];
        }

        if ($language === 'Marathi') {
            if ($rating <= 3) {
                return [
                    ['style' => "{$replyStyle} Option 1", 'text' => "{$name} सोबत तुमचा अनुभव शेअर केल्याबद्दल धन्यवाद. तुमचा अनुभव अपेक्षेप्रमाणे नसल्याबद्दल आम्हाला दिलगीर आहोत. कृपया आमच्याशी थेट संपर्क साधा जेणेकरून आम्ही तुमची समस्या समजू शकू."],
                    ['style' => "{$replyStyle} Option 2", 'text' => "तुमच्या प्रामाणिक अभिप्रायाबद्दल आभार. {$name} मध्ये आम्ही प्रत्येक अभिप्रायाचा आदर करतो आणि सेवा सुधारण्यासाठी सतत प्रयत्नशील आहोत."],
                    ['style' => "{$replyStyle} Option 3", 'text' => "तुमच्या प्रतिक्रियेबद्दल धन्यवाद. तुम्हाला आलेल्या अडचणीबद्दल आम्हाला खेद आहे. आम्ही अधिक चांगली सेवा देण्यासाठी कटिबद्ध आहोत."],
                ];
            }

            $detail = $hasComment ? 'तुमच्या सकारात्मक शब्दांबद्दल आणि अभिप्रायाबद्दल' : 'तुमच्या रेटिंगबद्दल आणि पाठिंब्याबद्दल';

            return [
                ['style' => "{$replyStyle} Option 1", 'text' => "{$detail} मनःपूर्वक धन्यवाद! {$name} मध्ये तुम्हाला उत्तम अनुभव देता आला याचा आम्हाला खूप आनंद आहे. पुन्हा भेट देण्याची अपेक्षा आहे."],
                ['style' => "{$replyStyle} Option 2", 'text' => "{$name} कडून खूप खूप आभार! तुमचा विश्वास आणि प्रतिसाद आमच्यासाठी अत्यंत महत्त्वाचा आहे."],
                ['style' => "{$replyStyle} Option 3", 'text' => "तुमच्या कौतुकाबद्दल धन्यवाद! {$name} ची टीम नेहमीच उत्तम सेवा देण्यासाठी तत्पर आहे. पुन्हा स्वागत आहे."],
            ];
        }

        if ($rating <= 3) {
            return [
                ['style' => "{$replyStyle} Option 1", 'text' => "Thank you for sharing your feedback with {$name}. We are sorry to hear that your experience fell short of expectations. Please reach out to our team directly so we can listen and address your concerns."],
                ['style' => "{$replyStyle} Option 2", 'text' => "We appreciate you taking the time to leave this review for {$name}. Your feedback helps us improve, and we would welcome the opportunity to connect with you directly to learn more."],
                ['style' => "{$replyStyle} Option 3", 'text' => "Thank you for letting us know about your visit to {$name}. We take all feedback seriously and are committed to improving our service. Please feel free to contact us directly."],
            ];
        }

        $ack = $hasComment
            ? 'Thank you so much for your kind words and thoughtful review!'
            : 'Thank you so much for taking the time to rate us!';

        return [
            ['style' => "{$replyStyle} Option 1", 'text' => "{$ack} Our team at {$name} truly appreciates your support, and we look forward to welcoming you again."],
            ['style' => "{$replyStyle} Option 2", 'text' => "We are grateful for your feedback and glad you had a great experience with {$name}. Thank you for choosing us!"],
            ['style' => "{$replyStyle} Option 3", 'text' => "Thank you for supporting {$name}! Feedback like yours motivates our team every day, and we hope to see you again soon."],
        ];
    }
}
