<?php

namespace Tests\Feature;

use RivoCP\Web\Services\VhostConfigFormatter;
use Tests\TestCase;

class VhostConfigFormatterTest extends TestCase
{
    public function test_formats_messy_nginx_conf_custom_cleanly(): void
    {
        $messy = <<<'NGINX'



server {
    listen 443 ssl;



        server_name drloki.fun;
  # Comment with { brace } inside
location / {
proxy_pass http://127.0.0.1:8088;
        add_header X-Test "{keep-braces}";


}
    location ~* \.(css|js)$ {
expires 30d;
    }
}



NGINX;

        $formatted = VhostConfigFormatter::formatNginx($messy);

        $this->assertStringNotContainsString("\n\n\n", $formatted);
        $this->assertStringContainsString("server {\n    listen 443 ssl;\n", $formatted);
        $this->assertStringContainsString("    location / {\n        proxy_pass http://127.0.0.1:8088;\n        add_header X-Test \"{keep-braces}\";\n    }\n", $formatted);
        $this->assertStringContainsString("    location ~* \\.(css|js)\$ {\n        expires 30d;\n    }\n}", $formatted);
    }

    public function test_formats_messy_apache_conf_custom_cleanly(): void
    {
        $messy = <<<'APACHE'


<VirtualHost *:8088>
ServerName drloki.fun



<Directory /var/www/drloki.fun/web>
    AllowOverride All
Require all granted
<IfModule mod_security2.c>
SecRuleEngine On
</IfModule>
</Directory>
</VirtualHost>


APACHE;

        $formatted = VhostConfigFormatter::formatApache($messy);

        $this->assertStringNotContainsString("\n\n\n", $formatted);
        $this->assertStringContainsString("<VirtualHost *:8088>\n    ServerName drloki.fun\n", $formatted);
        $this->assertStringContainsString("    <Directory /var/www/drloki.fun/web>\n        AllowOverride All\n        Require all granted\n\n        <IfModule mod_security2.c>\n            SecRuleEngine On\n        </IfModule>\n    </Directory>\n</VirtualHost>\n", $formatted);
    }
}
