<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\SanitizeApiInput;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Unit test SanitizeApiInput — AB-89 / AB-30.
 * Tidak membutuhkan database.
 */
class SanitizeApiInputTest extends TestCase
{
    /**
     * Jalankan middleware dan kembalikan [response, request yang diterima controller].
     *
     * @param  array<string, mixed>  $payload
     * @return array{0: Response, 1: Request|null}
     */
    private function pass(string $method, string $uri, array $payload = []): array
    {
        $request = Request::create($uri, $method, [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], $method === 'GET' ? null : json_encode($payload));

        $received = null;
        $response = (new SanitizeApiInput)->handle($request, function (Request $req) use (&$received) {
            $received = $req;

            return response()->json(['ok' => true]);
        });

        return [$response, $received];
    }

    public static function xssProvider(): array
    {
        return [
            'script tag' => ['<script>alert(1)</script>Halo', 'Halo'],
            'script dengan atribut' => ['<script src="x.js"></script>Teks', 'Teks'],
            'img onerror' => ['<img src=x onerror=alert(1)>Foto', 'Foto'],
            'b tag dibuang, isi dipertahankan' => ['<b>Tebal</b>', 'Tebal'],
            'style tag' => ['<style>body{display:none}</style>Aman', 'Aman'],
            'teks biasa tidak berubah' => ['Selamat Ulang Tahun!', 'Selamat Ulang Tahun!'],
            'simbol matematika aman' => ['5 < 6 & 7 > 3', '5 < 6 & 7 > 3'],
        ];
    }

    #[Test]
    #[DataProvider('xssProvider')]
    public function clean_removes_html_but_keeps_plain_text(string $input, string $expected): void
    {
        $this->assertSame($expected, SanitizeApiInput::clean($input));
    }

    #[Test]
    public function it_sanitizes_nested_strings_in_json_body(): void
    {
        [$response, $req] = $this->pass('PATCH', '/api/client/session/decoration', [
            'decoration_data' => [
                'text' => '<script>alert(1)</script>Happy',
                'layers' => [['caption' => '<img src=x onerror=alert(1)>Cap', 'x' => 10]],
            ],
        ]);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('Happy', $req->input('decoration_data.text'));
        $this->assertSame('Cap', $req->input('decoration_data.layers.0.caption'));
        $this->assertSame(10, $req->input('decoration_data.layers.0.x'));
    }

    #[Test]
    public function it_does_not_touch_password_fields(): void
    {
        [, $req] = $this->pass('POST', '/api/auth/login', [
            'email' => 'a@b.com',
            'password' => 'p<a>ss<word',
        ]);

        $this->assertSame('p<a>ss<word', $req->input('password'));
    }

    #[Test]
    public function it_leaves_webhook_payload_untouched(): void
    {
        [, $req] = $this->pass('POST', '/api/webhooks/midtrans', [
            'order_id' => '<b>ORD-1</b>',
        ]);

        $this->assertSame('<b>ORD-1</b>', $req->input('order_id'));
    }

    #[Test]
    public function it_rejects_operator_keys_in_body(): void
    {
        [$response, $req] = $this->pass('POST', '/api/admin/presets', [
            'name' => ['$ne' => null],
        ]);

        $this->assertSame(400, $response->getStatusCode());
        $this->assertNull($req, 'Controller tidak boleh dijalankan.');
        $this->assertSame('INVALID_INPUT', $response->getData(true)['error']['code']);
    }

    #[Test]
    public function it_rejects_nested_operator_keys_in_body(): void
    {
        [$response] = $this->pass('PATCH', '/api/client/session/decoration', [
            'decoration_data' => ['layer' => ['$where' => 'sleep(1000)']],
        ]);

        $this->assertSame(400, $response->getStatusCode());
    }

    #[Test]
    public function it_rejects_array_values_in_query_string(): void
    {
        [$response, $req] = $this->pass('GET', '/api/admin/sessions?kiosk_id[$ne]=x');

        $this->assertSame(400, $response->getStatusCode());
        $this->assertNull($req);
    }

    #[Test]
    public function it_allows_plain_scalar_query_string(): void
    {
        [$response] = $this->pass('GET', '/api/admin/sessions?status=ACTIVE&per_page=10&search=a.*b');

        $this->assertSame(200, $response->getStatusCode());
    }
}
