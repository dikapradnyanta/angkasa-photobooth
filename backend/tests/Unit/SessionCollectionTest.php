<?php

namespace Tests\Unit;

use App\Models\Session;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SessionCollectionTest extends TestCase
{
    #[Test]
    public function session_uses_photo_sessions_collection(): void
    {
        $this->assertSame('photo_sessions', (new Session)->getTable());
    }
}
