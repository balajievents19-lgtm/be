<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class InquiryCaptchaTest extends TestCase
{
    use RefreshDatabase;

    public function test_inquiry_is_rejected_without_the_security_check_when_enabled(): void
    {
        config(['captcha.inquiry_enabled' => true]);

        $this->postJson('/api/contact', [
            'name' => 'Test User',
            'mobile' => '9876543210',
            'email' => 'test@example.com',
            'message' => 'Looking for wedding planning help.',
            'website' => '',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['captcha_answer']);
    }

    public function test_inquiry_accepts_a_correct_security_check(): void
    {
        config(['captcha.inquiry_enabled' => true]);

        $challenge = $this->getJson('/api/captcha')->assertOk()->json('data');
        $this->assertTrue($challenge['enabled']);
        $this->assertSame('challenge', $challenge['provider']);

        $answer = Cache::get('inquiry-captcha:'.$challenge['challenge_id']);

        $this->postJson('/api/contact', [
            'name' => 'Test User',
            'mobile' => '9876543210',
            'email' => 'captcha@example.com',
            'message' => 'Looking for wedding planning help.',
            'website' => '',
            'captcha_id' => $challenge['challenge_id'],
            'captcha_answer' => (string) $answer,
        ])->assertCreated();
    }
}
