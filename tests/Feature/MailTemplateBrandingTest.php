<?php

namespace Tests\Feature;

use Illuminate\Notifications\Messages\MailMessage;
use Tests\TestCase;

class MailTemplateBrandingTest extends TestCase
{
    public function test_default_mail_template_uses_storytime_brand(): void
    {
        $message = (new MailMessage)
            ->greeting('Hello!')
            ->line('Welcome to Storytime.')
            ->action('Open Storytime', 'https://example.com');

        $html = (string) $message->render();

        $this->assertStringContainsString('#f53003', $html);
        $this->assertStringContainsString('#f53003', $html);
        $this->assertStringContainsString('Instrument Sans', $html);
        $this->assertStringContainsString('Open Storytime', $html);
        $this->assertStringNotContainsString('laravel.com/img/notification-logo.png', $html);
        $this->assertStringNotContainsString('#3869d4', $html);
    }
}
