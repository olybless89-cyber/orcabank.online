<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SmartsuppChatScriptTest extends TestCase
{
    use DatabaseTransactions;

    private const KEY = '41e10865189442772e1c2a30ea2928c32b38e204';

    /** @test */
    public function landing_page_includes_smartsupp_script()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $this->assertStringContainsString(self::KEY, $response->getContent());
        $this->assertStringContainsString('smartsuppchat.com/loader.js', $response->getContent());
    }

    /** @test */
    public function all_layout_files_include_the_livechat_partial()
    {
        foreach (['app', 'auth', 'base', 'dash', 'dash2', 'guest', 'guest2', 'dashtransfer'] as $layout) {
            $blade = file_get_contents(resource_path("views/layouts/{$layout}.blade.php"));
            $this->assertStringContainsString('layouts.livechat', $blade, "Layout {$layout} missing livechat include");
        }

        // And the partial itself carries the Smartsupp loader.
        $partial = file_get_contents(resource_path('views/layouts/livechat.blade.php'));
        $this->assertStringContainsString(self::KEY, $partial);
        $this->assertStringContainsString('smartsuppchat.com/loader.js', $partial);
    }

    /** @test */
    public function auth_layout_includes_smartsupp_script()
    {
        $settings = \App\Models\Settings::where('id', 1)->first();
        $html = view('layouts.auth', ['settings' => $settings])->render();
        $this->assertStringContainsString(self::KEY, $html);
    }

    /** @test */
    public function chat_is_tagged_with_the_signed_in_customer()
    {
        $user = User::factory()->create([
            'name' => 'Chat Privacy',
            'email' => 'chat-privacy@example.com',
        ]);

        $this->actingAs($user);
        $html = view('layouts.livechat', [
            'settings' => \App\Models\Settings::where('id', 1)->first(),
        ])->render();

        $this->assertStringContainsString("smartsupp('email', \"chat-privacy@example.com\")", $html);
        $this->assertStringContainsString("smartsupp('name', \"Chat Privacy\")", $html);
    }

    /** @test */
    public function chat_state_is_wiped_when_the_account_changes()
    {
        $partial = file_get_contents(resource_path('views/layouts/livechat.blade.php'));

        $this->assertStringContainsString('orca_chat_account', $partial);
        $this->assertStringContainsString('indexOf(\'smartsupp\')', $partial);
        $this->assertStringContainsString('indexOf(\'logout\')', $partial);

        $guest = view('layouts.livechat', [
            'settings' => \App\Models\Settings::where('id', 1)->first(),
        ])->render();
        $this->assertStringContainsString('var current = null;', $guest);
    }
}