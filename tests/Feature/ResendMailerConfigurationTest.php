<?php

namespace Tests\Feature;

use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResendMailerConfigurationTest extends TestCase
{
    public function test_resend_mailer_resolves_with_a_configured_key_without_sending(): void
    {
        config(['services.resend.key' => 're_local_test_key_not_a_credential']);

        $transport = Mail::mailer('resend')->getSymfonyTransport();

        $this->assertInstanceOf(ResendTransport::class, $transport);
    }
}
