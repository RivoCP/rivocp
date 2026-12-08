<?php

namespace Tests\Feature;

use Tests\TestCase;

class MailAutoconfigTest extends TestCase
{
    public function test_thunderbird_autoconfig_returns_valid_xml(): void
    {
        $response = $this->get('/.well-known/autoconfig/mail/config-v1.1.xml?emailaddress=info@example.org');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $response->assertSee('<clientConfig version="1.1">', false);
        $response->assertSee('<domain>example.org</domain>', false);
        $response->assertSee('<port>993</port>', false);
        $response->assertSee('<port>465</port>', false);
        $response->assertSee('<port>587</port>', false);
    }

    public function test_thunderbird_legacy_path_returns_valid_xml(): void
    {
        $response = $this->get('/mail/config-v1.1.xml?emailaddress=test@example.net');

        $response->assertOk();
        $response->assertSee('<domain>example.net</domain>', false);
    }

    public function test_outlook_autodiscover_post_works_without_csrf(): void
    {
        $body = '<?xml version="1.0" encoding="utf-8"?>'
            . '<Autodiscover xmlns="http://schemas.microsoft.com/exchange/autodiscover/outlook/requestschema/2006">'
            . '<Request><EMailAddress>alice@example.org</EMailAddress></Request>'
            . '</Autodiscover>';

        $response = $this->call(
            'POST',
            '/autodiscover/autodiscover.xml',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/xml'],
            $body
        );

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=utf-8');
        $response->assertSee('<Type>IMAP</Type>', false);
        $response->assertSee('<Type>SMTP</Type>', false);
        $response->assertSee('<LoginName>alice@example.org</LoginName>', false);
    }

    public function test_apple_mobileconfig_returns_downloadable_plist(): void
    {
        $response = $this->get('/mail/apple-profile/example.org.mobileconfig');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/x-apple-aspen-config; charset=utf-8');
        $response->assertSee('com.apple.mail.managed', false);
        $response->assertSee('<string>example.org</string>', false);
        $response->assertSee('<integer>993</integer>', false);
        $response->assertSee('<integer>465</integer>', false);
    }
}
