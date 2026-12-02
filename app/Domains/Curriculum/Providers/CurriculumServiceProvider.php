<?php

namespace App\Domains\Curriculum\Providers;

use App\Domains\Curriculum\Contracts\WordWriter;
use App\Domains\Curriculum\Contracts\WritingAssistant;
use App\Domains\Curriculum\Documents\DocxWriter;
use App\Domains\Curriculum\Listeners\GrantEntitlementOnPaymentConfirmed;
use App\Domains\Curriculum\Listeners\RevokeEntitlementOnPaymentRefunded;
use App\Domains\Curriculum\Services\ClaudeAssistant;
use App\Domains\Curriculum\Services\GeminiAssistant;
use App\Domains\Curriculum\Services\NullAssistant;
use App\Domains\Curriculum\Services\StandInAssistant;
use App\Domains\Curriculum\Support\AssistantSettings;
use App\Domains\Finance\Events\PaymentConfirmed;
use App\Domains\Finance\Events\PaymentRefunded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Akuru Curriculum (CURRICULUM_BUILD_SPEC): the Word writer behind its
 * contract (S4, ADR-048), and the writing assistant behind its own (S7,
 * ADR-052): the null one unless the master switch is on and the chosen
 * provider has a key.
 */
class CurriculumServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WordWriter::class, DocxWriter::class);
        $this->app->bind(WritingAssistant::class, function (): WritingAssistant {
            // A local walk's stand-in: never on any other site.
            if (AssistantSettings::on() && config('curriculum.assistant.stand_in') && $this->app->environment(['local', 'testing'])) {
                return new StandInAssistant;
            }
            $provider = AssistantSettings::provider();
            $key = $provider === 'none' ? '' : AssistantSettings::key($provider);
            if (! AssistantSettings::on() || $key === '') {
                return new NullAssistant;
            }
            $model = (string) config('curriculum.assistant.models.'.$provider);

            return $provider === 'claude'
                ? new ClaudeAssistant($key, $model, (int) config('curriculum.assistant.max_tokens', 16000))
                : new GeminiAssistant($key, $model);
        });
    }

    public function boot(): void
    {
        // S10: a course-year or top-up is paid on the bank's verified webhook only (rule 12).
        Event::listen(PaymentConfirmed::class, GrantEntitlementOnPaymentConfirmed::class);
        Event::listen(PaymentRefunded::class, RevokeEntitlementOnPaymentRefunded::class);
    }
}
