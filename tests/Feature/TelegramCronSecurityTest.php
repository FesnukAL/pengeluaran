<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class TelegramCronSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_cron_menolak_akses_jika_kunci_env_kosong(): void
    {
        Config::set('services.telegram.cron_key', null);

        $this->getJson('/api/telegram-cron')->assertStatus(401);
        $this->getJson('/api/telegram-cron?key=')->assertStatus(401);
        $this->getJson('/api/telegram-cron?key=albar-cron-secret')->assertStatus(401);
    }

    public function test_cron_menolak_akses_jika_kunci_env_spasi_saja(): void
    {
        Config::set('services.telegram.cron_key', '   ');

        $this->getJson('/api/telegram-cron?key=' . urlencode('   '))->assertStatus(401);
    }

    public function test_cron_menolak_kunci_salah_dan_kunci_lama_yang_bocor(): void
    {
        Config::set('services.telegram.cron_key', 'kunci-pengujian-rahasia-xyz');

        $this->getJson('/api/telegram-cron')->assertStatus(401);
        $this->getJson('/api/telegram-cron?key=albar-cron-secret')->assertStatus(401);
        $this->getJson('/api/telegram-cron?key=salah')->assertStatus(401);
        $this->getJson('/api/telegram-cron?key[]=invalid-array')->assertStatus(401);
    }

    public function test_cron_mengizinkan_akses_dengan_kunci_yang_sesuai(): void
    {
        Config::set('services.telegram.cron_key', 'kunci-pengujian-rahasia-xyz');

        $response = $this->getJson('/api/telegram-cron?key=kunci-pengujian-rahasia-xyz&tipe=pengingat');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'tipe' => 'pengingat',
                'terkirim_ke_user' => 0,
            ]);
    }
}
