<?php

namespace Tests\Feature;

use App\Models\IspconfigUser;
use App\Services\TotpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TotpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('sys_user', function (Blueprint $table) {
            $table->increments('userid');
            $table->string('username', 64);
            $table->string('passwort', 255)->default('');
            $table->string('typ', 16)->default('admin');
            $table->integer('active')->default(1);
            $table->string('otp_type', 32)->default('none');
            $table->text('otp_data')->nullable();
            $table->text('otp_recovery')->nullable();
            $table->integer('otp_attempts')->default(0);
        });
    }

    public function test_totp_enable_verify_and_single_use_recovery_code(): void
    {
        $user = new IspconfigUser();
        $user->forceFill(['username' => 'admin', 'typ' => 'admin', 'active' => 1])->save();

        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $recoveryCodes = $totp->enableForUser($user, $secret);

        $this->assertCount(8, $recoveryCodes);
        $this->assertSame('totp', $user->otp_type);
        $this->assertStringNotContainsString($secret, (string) $user->otp_data); // encrypted at rest

        // Valid TOTP code passes
        $validCode = (new Google2FA())->getCurrentOtp($secret);
        $this->assertTrue($totp->verifyForUser($user, $validCode));
        $this->assertFalse($totp->verifyForUser($user, '000000'));

        // Recovery code works ONCE, then is invalidated
        $firstRecovery = $recoveryCodes[0];
        $this->assertTrue($totp->verifyForUser($user, $firstRecovery));
        $user->refresh();
        $this->assertFalse($totp->verifyForUser($user, $firstRecovery));

        // Disable cleans state
        $totp->disableForUser($user);
        $this->assertSame('none', $user->otp_type);
    }
}
