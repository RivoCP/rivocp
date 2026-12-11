<?php

namespace App\Http\Controllers;

use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Automatic Mail Client Configuration endpoints:
 * - Thunderbird / K-9 / FairEmail: GET /mail/config-v1.1.xml?emailaddress=user@domain.tld
 * - Microsoft Outlook: POST|GET /autodiscover/autodiscover.xml
 * - Apple iOS / macOS Mail: GET /mail/apple-profile/{domain}.mobileconfig
 */
class MailAutoconfigController extends Controller
{
    public function thunderbird(Request $request): Response
    {
        $email = trim((string) $request->query('emailaddress', ''));
        $domain = str_contains($email, '@') ? strtolower(substr(strrchr($email, '@'), 1)) : strtolower($request->getHost());
        $domain = $this->sanitizeDomain($domain);
        $mailHost = $this->resolveMailHost($domain);

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<clientConfig version="1.1">
  <emailProvider id="{$domain}">
    <domain>{$domain}</domain>
    <displayName>{$domain} Mail</displayName>
    <displayShortName>{$domain}</displayShortName>
    <incomingServer type="imap">
      <hostname>{$mailHost}</hostname>
      <port>993</port>
      <socketType>SSL</socketType>
      <authentication>password-cleartext</authentication>
      <username>%EMAILADDRESS%</username>
    </incomingServer>
    <outgoingServer type="smtp">
      <hostname>{$mailHost}</hostname>
      <port>465</port>
      <socketType>SSL</socketType>
      <authentication>password-cleartext</authentication>
      <username>%EMAILADDRESS%</username>
    </outgoingServer>
  </emailProvider>
</clientConfig>
XML;

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function outlook(Request $request): Response
    {
        return $this->autodiscover($request);
    }

    public function autodiscover(Request $request): Response
    {
        $body = (string) $request->getContent();
        $email = '';
        if (preg_match('/<EMailAddress>([^<]+)<\/EMailAddress>/i', $body, $m)) {
            $email = trim($m[1]);
        }
        $domain = str_contains($email, '@') ? strtolower(substr(strrchr($email, '@'), 1)) : strtolower($request->getHost());
        $domain = $this->sanitizeDomain($domain);
        $mailHost = $this->resolveMailHost($domain);
        $safeEmail = htmlspecialchars($email !== '' ? $email : 'user@' . $domain, ENT_XML1);

        $xml = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<Autodiscover xmlns="http://schemas.microsoft.com/exchange/autodiscover/responseschema/2006">
  <Response xmlns="http://schemas.microsoft.com/exchange/autodiscover/outlook/responseschema/2006a">
    <Account>
      <AccountType>email</AccountType>
      <Action>settings</Action>
      <Protocol>
        <Type>IMAP</Type>
        <Server>{$mailHost}</Server>
        <Port>993</Port>
        <DomainRequired>off</DomainRequired>
        <LoginName>{$safeEmail}</LoginName>
        <SPA>off</SPA>
        <SSL>on</SSL>
        <AuthRequired>on</AuthRequired>
      </Protocol>
      <Protocol>
        <Type>SMTP</Type>
        <Server>{$mailHost}</Server>
        <Port>465</Port>
        <DomainRequired>off</DomainRequired>
        <LoginName>{$safeEmail}</LoginName>
        <SPA>off</SPA>
        <SSL>on</SSL>
        <AuthRequired>on</AuthRequired>
        <UsePOPAuth>on</UsePOPAuth>
      </Protocol>
    </Account>
  </Response>
</Autodiscover>
XML;

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function appleProfile(string $domain, Request $request): Response
    {
        $domain = $this->sanitizeDomain($domain);
        $mailHost = $this->resolveMailHost($domain);
        $email = trim((string) $request->query('email', 'user@' . $domain));
        $safeEmail = htmlspecialchars($email, ENT_XML1);
        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();

        $plist = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
  <key>PayloadContent</key>
  <array>
    <dict>
      <key>EmailAccountDescription</key>
      <string>{$domain} Mail</string>
      <key>EmailAccountType</key>
      <string>EmailTypeIMAP</string>
      <key>EmailAddress</key>
      <string>{$safeEmail}</string>
      <key>IncomingMailServerAuthentication</key>
      <string>EmailAuthPassword</string>
      <key>IncomingMailServerHostName</key>
      <string>{$mailHost}</string>
      <key>IncomingMailServerPortNumber</key>
      <integer>993</integer>
      <key>IncomingMailServerUseSSL</key>
      <true/>
      <key>IncomingMailServerUsername</key>
      <string>{$safeEmail}</string>
      <key>OutgoingMailServerAuthentication</key>
      <string>EmailAuthPassword</string>
      <key>OutgoingMailServerHostName</key>
      <string>{$mailHost}</string>
      <key>OutgoingMailServerPortNumber</key>
      <integer>465</integer>
      <key>OutgoingMailServerUseSSL</key>
      <true/>
      <key>OutgoingMailServerUsername</key>
      <string>{$safeEmail}</string>
      <key>PayloadDescription</key>
      <string>IMAP/SMTP Mail-Konfiguration für {$domain}</string>
      <key>PayloadDisplayName</key>
      <string>{$domain} Mail</string>
      <key>PayloadIdentifier</key>
      <string>com.rivocp.mail.{$domain}.account</string>
      <key>PayloadType</key>
      <string>com.apple.mail.managed</string>
      <key>PayloadUUID</key>
      <string>{$uuid1}</string>
      <key>PayloadVersion</key>
      <integer>1</integer>
    </dict>
  </array>
  <key>PayloadDisplayName</key>
  <string>{$domain} E-Mail Profil</string>
  <key>PayloadIdentifier</key>
  <string>com.rivocp.mail.{$domain}</string>
  <key>PayloadType</key>
  <string>Configuration</string>
  <key>PayloadUUID</key>
  <string>{$uuid2}</string>
  <key>PayloadVersion</key>
  <integer>1</integer>
</dict>
</plist>
XML;

        return response($plist, 200, [
            'Content-Type' => 'application/x-apple-aspen-config; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$domain}.mobileconfig\"",
        ]);
    }

    private function sanitizeDomain(string $domain): string
    {
        $clean = preg_replace('/[^a-z0-9.-]/', '', strtolower($domain)) ?: 'example.org';
        $clean = preg_replace('/^(autoconfig|autodiscover)\./', '', $clean) ?: $clean;

        return $clean;
    }

    private function resolveMailHost(string $domain): string
    {
        try {
            $srv = Server::query()->where('mail_server', 1)->first() ?? Server::query()->first();
            if ($srv && ! empty($srv->server_name)) {
                return preg_replace('/[^a-z0-9.-]/', '', strtolower((string) $srv->server_name)) ?: ('mail.' . $domain);
            }
        } catch (\Throwable) {
            // fallback
        }

        return 'mail.' . $domain;
    }
}
