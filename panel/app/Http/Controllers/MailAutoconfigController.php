<?php

namespace App\Http\Controllers;

use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves standard Mail Client Auto-Configuration endpoints:
 * - Mozilla Thunderbird / K-9 Mail / Evolution: /.well-known/autoconfig/mail/config-v1.1.xml
 * - Microsoft Outlook / Windows Mail: /autodiscover/autodiscover.xml
 * - Apple iOS / macOS Mail: /mail/apple-profile/{domain}.mobileconfig
 */
class MailAutoconfigController extends Controller
{
    public function thunderbird(Request $request): Response
    {
        $email = strtolower(trim((string) $request->query('emailaddress', '')));
        $domain = str_contains($email, '@')
            ? substr($email, strpos($email, '@') + 1)
            : $this->extractDomainFromHost($request->getHost());

        $mailHost = $this->resolveMailHost($domain);
        $safeDomain = htmlspecialchars($domain, ENT_XML1, 'UTF-8');
        $safeMailHost = htmlspecialchars($mailHost, ENT_XML1, 'UTF-8');

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<clientConfig version="1.1">
  <emailProvider id="{$safeDomain}">
    <domain>{$safeDomain}</domain>
    <displayName>{$safeDomain} Mail</displayName>
    <displayShortName>{$safeDomain}</displayShortName>
    <incomingServer type="imap">
      <hostname>{$safeMailHost}</hostname>
      <port>993</port>
      <socketType>SSL</socketType>
      <authentication>password-cleartext</authentication>
      <username>%EMAILADDRESS%</username>
    </incomingServer>
    <incomingServer type="pop3">
      <hostname>{$safeMailHost}</hostname>
      <port>995</port>
      <socketType>SSL</socketType>
      <authentication>password-cleartext</authentication>
      <username>%EMAILADDRESS%</username>
    </incomingServer>
    <outgoingServer type="smtp">
      <hostname>{$safeMailHost}</hostname>
      <port>465</port>
      <socketType>SSL</socketType>
      <authentication>password-cleartext</authentication>
      <username>%EMAILADDRESS%</username>
    </outgoingServer>
    <outgoingServer type="smtp">
      <hostname>{$safeMailHost}</hostname>
      <port>587</port>
      <socketType>STARTTLS</socketType>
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
        $rawBody = (string) $request->getContent();
        $email = '';
        if (preg_match('/<EMailAddress>\s*([^<\s]+@[^<\s]+)\s*<\/EMailAddress>/i', $rawBody, $m)) {
            $email = strtolower(trim($m[1]));
        }

        $domain = str_contains($email, '@')
            ? substr($email, strpos($email, '@') + 1)
            : $this->extractDomainFromHost($request->getHost());

        $mailHost = $this->resolveMailHost($domain);
        $safeEmail = htmlspecialchars($email, ENT_XML1, 'UTF-8');
        $safeMailHost = htmlspecialchars($mailHost, ENT_XML1, 'UTF-8');

        $xml = <<<XML
<?xml version="1.0" encoding="utf-8"?>
<Autodiscover xmlns="http://schemas.microsoft.com/exchange/autodiscover/responseschema/2006">
  <Response xmlns="http://schemas.microsoft.com/exchange/autodiscover/outlook/responseschema/2006a">
    <Account>
      <AccountType>email</AccountType>
      <Action>settings</Action>
      <Protocol>
        <Type>IMAP</Type>
        <Server>{$safeMailHost}</Server>
        <Port>993</Port>
        <DomainRequired>off</DomainRequired>
        <LoginName>{$safeEmail}</LoginName>
        <SPA>off</SPA>
        <SSL>on</SSL>
        <AuthRequired>on</AuthRequired>
      </Protocol>
      <Protocol>
        <Type>SMTP</Type>
        <Server>{$safeMailHost}</Server>
        <Port>465</Port>
        <DomainRequired>off</DomainRequired>
        <LoginName>{$safeEmail}</LoginName>
        <SPA>off</SPA>
        <SSL>on</SSL>
        <AuthRequired>on</AuthRequired>
      </Protocol>
    </Account>
  </Response>
</Autodiscover>
XML;

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function appleProfile(string $domain): Response
    {
        $cleanDomain = strtolower(preg_replace('/[^a-z0-9.-]/', '', $domain) ?: 'example.com');
        $mailHost = $this->resolveMailHost($cleanDomain);
        $uuid1 = strtoupper(sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(16384, 20479), mt_rand(32768, 49151), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535)));
        $uuid2 = strtoupper(sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(16384, 20479), mt_rand(32768, 49151), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535)));

        $safeDomain = htmlspecialchars($cleanDomain, ENT_XML1, 'UTF-8');
        $safeMailHost = htmlspecialchars($mailHost, ENT_XML1, 'UTF-8');

        $plist = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
  <key>PayloadContent</key>
  <array>
    <dict>
      <key>EmailAccountDescription</key><string>{$safeDomain}</string>
      <key>EmailAccountType</key><string>EmailTypeIMAP</string>
      <key>IncomingMailServerAuthentication</key><string>EmailAuthPassword</string>
      <key>IncomingMailServerHostName</key><string>{$safeMailHost}</string>
      <key>IncomingMailServerPortNumber</key><integer>993</integer>
      <key>IncomingMailServerUseSSL</key><true/>
      <key>OutgoingMailServerAuthentication</key><string>EmailAuthPassword</string>
      <key>OutgoingMailServerHostName</key><string>{$safeMailHost}</string>
      <key>OutgoingMailServerPortNumber</key><integer>465</integer>
      <key>OutgoingMailServerUseSSL</key><true/>
      <key>PayloadIdentifier</key><string>dev.rivocp.mail.{$safeDomain}.account</string>
      <key>PayloadType</key><string>com.apple.mail.managed</string>
      <key>PayloadUUID</key><string>{$uuid1}</string>
      <key>PayloadVersion</key><integer>1</integer>
    </dict>
  </array>
  <key>PayloadDisplayName</key><string>{$safeDomain} E-Mail</string>
  <key>PayloadIdentifier</key><string>dev.rivocp.mail.{$safeDomain}</string>
  <key>PayloadType</key><string>Configuration</string>
  <key>PayloadUUID</key><string>{$uuid2}</string>
  <key>PayloadVersion</key><integer>1</integer>
</dict>
</plist>
XML;

        return response($plist, 200, [
            'Content-Type' => 'application/x-apple-aspen-config; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$cleanDomain}.mobileconfig\"",
        ]);
    }

    private function extractDomainFromHost(string $host): string
    {
        $clean = strtolower(trim($host));
        $clean = preg_replace('/^(autoconfig|autodiscover|mail|web)\./', '', $clean) ?: $clean;

        return $clean !== '' ? $clean : 'example.com';
    }

    private function resolveMailHost(string $domain): string
    {
        try {
            $srv = Server::query()->where('mail_server', 1)->orderBy('server_id')->value('server_name');
            if (is_string($srv) && trim($srv) !== '') {
                return strtolower(trim($srv));
            }
        } catch (\Throwable) {
            // Fall through
        }

        return 'mail.' . $domain;
    }
}
