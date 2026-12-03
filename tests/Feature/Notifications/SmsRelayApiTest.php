<?php

use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

/*
 * The SMS relay API (`/api/v2`): its responses, pinned before NEXT_WORK_PLAN
 * H3 moved its outbound calls behind a Notifications service, and held after.
 */
function smsRelayLive(): void
{
    app()['env'] = 'production';
    config(['services.sms.live' => true, 'services.sms_gateway.api_key' => 'relay-key',
        'services.sms_gateway.upstream_url' => 'https://upstream.test/', 'services.sms_gateway.upstream_api_key' => 'up-key']);
}

afterEach(fn () => app()['env'] = 'testing');

it('relays a send to the upstream with its key and fields, and returns the upstream reply as it came', function () {
    smsRelayLive();
    Http::fake(['upstream.test/sms/send' => Http::response(['success' => true, 'data' => ['id' => 'm-1', 'status' => 'queued']], 200)]);

    $this->postJson('/api/v2/sms/send', ['to' => '7771234', 'message' => 'Salaam', 'type' => 'otp'], ['X-API-Key' => 'relay-key'])
        ->assertStatus(200)->assertExactJson(['success' => true, 'data' => ['id' => 'm-1', 'status' => 'queued']]);
    Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://upstream.test/sms/send'
        && $r->header('X-API-Key') === ['up-key'] && $r->header('Authorization') === ['Bearer up-key']
        && $r['to'] === '7771234' && $r['message'] === 'Salaam' && $r['sender_id'] === 'AKURU' && $r['type'] === 'otp');
});

it('answers 422 with the upstream\'s message and code when the upstream refuses, and 503 without an upstream', function () {
    smsRelayLive();
    $reply = Http::response(['message' => 'Bad number', 'error_code' => 'BAD_TO'], 400);
    Http::fake(function () use (&$reply) {
        return $reply;
    });
    $this->postJson('/api/v2/sms/send', ['to' => '1', 'message' => 'x'], ['X-API-Key' => 'relay-key'])
        ->assertStatus(422)->assertExactJson(['success' => false, 'message' => 'Bad number', 'error_code' => 'BAD_TO']);

    $reply = Http::response('gateway down', 500);
    $this->postJson('/api/v2/sms/send', ['to' => '1', 'message' => 'x'], ['X-API-Key' => 'relay-key'])
        ->assertStatus(422)->assertExactJson(['success' => false, 'message' => 'gateway down', 'error_code' => 'UPSTREAM_FAILED']);

    config(['services.sms_gateway.upstream_url' => null]);
    $this->postJson('/api/v2/sms/send', ['to' => '1', 'message' => 'x'], ['X-API-Key' => 'relay-key'])
        ->assertStatus(503)->assertJson(['error_code' => 'UPSTREAM_NOT_CONFIGURED']);
    $this->postJson('/api/v2/sms/send', ['to' => '1', 'message' => 'x'], ['X-API-Key' => 'wrong'])->assertStatus(401);
});

it('reports health from the upstream: ok, or degraded with 503', function () {
    smsRelayLive();
    $reply = Http::response('', 200);
    Http::fake(function () use (&$reply) {
        return $reply;
    });
    $this->getJson('/api/v2/health')->assertStatus(200)->assertJson(['status' => 'ok', 'service' => 'sms']);
    Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://upstream.test//health');   // the configured address, as given, then /health

    $reply = Http::response('', 500);
    $this->getJson('/api/v2/health')->assertStatus(503)->assertJson(['status' => 'degraded']);
});
