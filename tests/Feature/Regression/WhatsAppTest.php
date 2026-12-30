<?php

namespace Tests\Feature\Regression;

use App\Support\WhatsApp;
use Tests\Support\StoreTestCase;

/** The number of the chat button. */
class WhatsAppTest extends StoreTestCase
{
    public function test_a_number_becomes_a_link_to_a_chat(): void
    {
        foreach (['+92 300 1234567', '0092-300-1234567', '(92) 300.1234567', 'https://wa.me/923001234567', 'https://api.whatsapp.com/send?text=hi&phone=%2B923001234567'] as $text) {
            $this->assertSame('https://wa.me/923001234567', WhatsApp::url($text), $text);
        }
        foreach (['0300 1234567', '12345', 'call me', 'https://chat.whatsapp.com/AbC123', 'https://evil.test/923001234567', str_repeat('9', 16), 'javascript:alert(1)'] as $text) {
            $this->assertNull(WhatsApp::url($text), $text);
        }
    }

    public function test_the_button_is_there_with_a_number_only(): void
    {
        $this->shop('/')->assertDontSee('data-whatsapp-chat', false);
        $save = fn ($text) => $this->asOwner()->put($this->url('admin/settings/whatsapp'), ['whatsapp' => $text]);
        $save('0300 1234567')->assertSessionHasErrors('whatsapp');
        $save('+92 300 1234567')->assertSessionHasNoErrors();
        $this->get($this->url('admin/settings'))->assertOk()->assertSee('value="+923001234567"', false);
        $this->shop('/')->assertSee('href="https://wa.me/923001234567" target="_blank" rel="noopener" data-whatsapp-chat', false);

        $this->tenant->update(['whatsapp_url' => 'https://chat.whatsapp.com/AbC123']);
        $save('https://chat.whatsapp.com/AbC123')->assertSessionHasNoErrors();
        $this->shop('/')->assertDontSee('data-whatsapp-chat', false)->assertSee('chat.whatsapp.com/AbC123');
        $save('')->assertSessionHasNoErrors();
        $this->assertNull($this->tenant->fresh()->whatsapp_url);
        // Saving the look of the store leaves it alone.
        $save('+923001234567');
        $this->put($this->url('admin/appearance'), ['facebook_url' => '']);
        $this->assertSame('https://wa.me/923001234567', $this->tenant->fresh()->whatsapp_url);
    }
}
