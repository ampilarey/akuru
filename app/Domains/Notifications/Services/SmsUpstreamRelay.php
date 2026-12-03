<?php

namespace App\Domains\Notifications\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The SMS relay API's outbound calls to the upstream provider (moved from
 * SmsApiController, NEXT_WORK_PLAN H3; unchanged). Kept apart from
 * SmsGatewayService on purpose: the relay hands the upstream's reply back
 * as it came, where the gateway service reshapes it for the app's senders.
 */
class SmsUpstreamRelay
{
    /** Whether the upstream answers its health address. */
    public function healthy(string $upstream): bool
    {
        return Http::timeout(5)->get($upstream.'/health')->successful();
    }

    /** @param  array{to: string, message: string, sender_id: string, type: string}  $fields */
    public function send(string $upstream, string $key, array $fields): Response
    {
        return Http::timeout(30)
            ->withHeaders([
                'X-API-Key' => $key,
                'Authorization' => 'Bearer '.$key,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
            ->post(rtrim($upstream, '/').'/sms/send', $fields);
    }
}
