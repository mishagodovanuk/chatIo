<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Requests\StoreMessageRequest;
use Tests\TestCase;

class StoreMessageRequestTest extends TestCase
{
    public function test_max_attachments_constant(): void
    {
        $this->assertSame(10, StoreMessageRequest::MAX_ATTACHMENTS);
    }

    public function test_rules_include_recipient_body_attachments(): void
    {
        $request = StoreMessageRequest::create('/', 'POST', []);
        $request->setContainer($this->app)->setRedirector($this->app['redirect']);
        $request->setUserResolver(fn () => (object) ['id' => 1]);

        $rules = $request->rules();

        $this->assertArrayHasKey('recipient_id', $rules);
        $this->assertArrayHasKey('body', $rules);
        $this->assertArrayHasKey('reply_to_id', $rules);
        $this->assertArrayHasKey('attachments', $rules);
        $this->assertContains('required', $rules['recipient_id']);
    }
}
