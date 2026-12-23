<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Instance;
use App\Models\MessageLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class XoftApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_admin_can_sign_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertRedirect('/login');

        $this->post('/login', [
            'username' => 'smartxoftapi',
            'password' => 'wrongpass',
        ])->assertSessionHasErrors('username');

        $this->post('/login', [
            'username' => 'smartxoftapi',
            'password' => 'xodtapi12345',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
    }

    public function test_dashboard_loads_and_instance_can_be_created(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::where('username', 'smartxoftapi')->firstOrFail();

        $response = $this->actingAs($user)->get('/');
        $response->assertStatus(200);
        $response->assertSee('XoftAPI Console');

        $store = $this->actingAs($user)->post('/instances', [
            'name' => 'Smartxoft Sales',
            'daily_limit' => 150,
        ]);

        $instance = Instance::first();
        $this->assertNotNull($instance);
        $this->assertSame('Smartxoft Sales', $instance->name);
        $this->assertSame(150, $instance->daily_limit);

        $store->assertRedirect(route('instances.show', $instance));
    }

    public function test_api_send_returns_instant_success_and_queues_with_staggered_delay(): void
    {
        Queue::fake();

        Instance::create([
            'instance_code' => '7100999001',
            'name' => 'Test WA',
            'api_token' => 'secret-token-123',
            'status' => 'authorized',
            'daily_limit' => 200,
        ]);

        $res1 = $this->postJson('/api/v1/instance/7100999001/sendMessage/secret-token-123', [
            'chatId' => '919876543210',
            'message' => 'Hello 1',
        ]);

        $res2 = $this->postJson('/api/v1/instance/7100999001/sendMessage/secret-token-123', [
            'chatId' => '919876543211',
            'message' => 'Hello 2',
        ]);

        $res1->assertOk()->assertJson(['status' => 'success', 'message' => 'Message sent successfully']);
        $res2->assertOk()->assertJson(['status' => 'success', 'message' => 'Message sent successfully']);

        $logs = MessageLog::orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame('queued', $logs[0]->status);
        $this->assertSame('queued', $logs[1]->status);

        // First message goes immediately (within 2s of creation); second waits 5-15s
        $this->assertLessThanOrEqual(2, $logs[0]->created_at->diffInSeconds($logs[0]->scheduled_at));

        $gapSeconds = $logs[0]->scheduled_at->diffInSeconds($logs[1]->scheduled_at);
        $this->assertGreaterThanOrEqual(5, $gapSeconds);
        $this->assertLessThanOrEqual(15, $gapSeconds);

        Queue::assertPushed(SendWhatsAppMessageJob::class, 2);
    }

    public function test_send_job_delivers_via_engine_and_marks_sent(): void
    {
        Http::fake([
            '*/instances/7100999003/send' => Http::response([
                'success' => true,
                'idMessage' => 'BAE599112233',
            ], 200),
        ]);

        $instance = Instance::create([
            'instance_code' => '7100999003',
            'name' => 'Delivery Test',
            'api_token' => 'token-333',
            'status' => 'authorized',
        ]);

        $log = MessageLog::create([
            'instance_id' => $instance->id,
            'recipient_phone' => '919876543210',
            'message' => 'Hi there',
            'status' => 'queued',
        ]);

        (new SendWhatsAppMessageJob($log->id))->handle(app(\App\Services\WhatsAppEngineService::class));

        $log->refresh();
        $this->assertSame('sent', $log->status);
        $this->assertSame('BAE599112233', $log->external_message_id);
        $this->assertNotNull($log->sent_at);
    }

    public function test_api_rejects_invalid_token(): void
    {
        Instance::create([
            'instance_code' => '7100999002',
            'name' => 'Auth Check',
            'api_token' => 'real-token',
            'status' => 'authorized',
        ]);

        $res = $this->postJson('/api/v1/instance/7100999002/sendMessage/wrong-token', [
            'chatId' => '919876543210',
            'message' => 'Test',
        ]);

        $res->assertStatus(401);
    }

    public function test_deleting_instance_succeeds_even_if_engine_logout_times_out(): void
    {
        Http::fake([
            '*/instances/7100692486/logout' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out');
            },
        ]);

        $this->seed(DatabaseSeeder::class);
        $user = User::where('username', 'smartxoftapi')->firstOrFail();

        $instance = Instance::create([
            'instance_code' => '7100692486',
            'name' => 'Timeout Delete Test',
            'api_token' => 'token-del-123',
            'status' => 'qr',
        ]);

        $res = $this->actingAs($user)->delete("/instances/{$instance->id}");
        $res->assertRedirect(route('instances.index'));
        $this->assertDatabaseMissing('instances', ['id' => $instance->id]);
    }

    public function test_api_send_file_by_url_queues_and_delivers_pdf(): void
    {
        Queue::fake();
        Http::fake([
            '*/instances/7100999004/send' => Http::response([
                'success' => true,
                'idMessage' => 'BAE_PDF_URL_1',
            ], 200),
        ]);

        $instance = Instance::create([
            'instance_code' => '7100999004',
            'name' => 'PDF URL Test',
            'api_token' => 'pdf-url-token',
            'status' => 'authorized',
        ]);

        $res = $this->postJson('/api/v1/instance/7100999004/sendFileByUrl/pdf-url-token', [
            'chatId' => '919876543210',
            'urlFile' => 'https://example.com/invoice.pdf',
            'fileName' => 'invoice.pdf',
            'caption' => 'Your invoice PDF',
        ]);

        $res->assertOk()->assertJson(['status' => 'success', 'message' => 'File sent successfully']);

        $log = MessageLog::firstOrFail();
        $this->assertSame('https://example.com/invoice.pdf', $log->media_url);
        $this->assertSame('invoice.pdf', $log->media_name);
        $this->assertSame('Your invoice PDF', $log->message);

        (new SendWhatsAppMessageJob($log->id))->handle(app(\App\Services\WhatsAppEngineService::class));

        $log->refresh();
        $this->assertSame('sent', $log->status);
        $this->assertSame('BAE_PDF_URL_1', $log->external_message_id);

        Http::assertSent(function ($request) {
            return $request['fileUrl'] === 'https://example.com/invoice.pdf'
                && $request['fileName'] === 'invoice.pdf'
                && $request['message'] === 'Your invoice PDF';
        });
    }

    public function test_api_and_dashboard_send_uploaded_pdf_and_cleans_up_temp_file(): void
    {
        Storage::fake('local');
        Queue::fake();
        Http::fake([
            '*/instances/7100999005/send' => Http::response([
                'success' => true,
                'idMessage' => 'BAE_PDF_UP_1',
            ], 200),
        ]);

        $this->seed(DatabaseSeeder::class);
        $user = User::where('username', 'smartxoftapi')->firstOrFail();

        $instance = Instance::create([
            'instance_code' => '7100999005',
            'name' => 'PDF Upload Test',
            'api_token' => 'pdf-upload-token',
            'status' => 'authorized',
        ]);

        // 1. Test external API multipart upload
        $apiPdf = UploadedFile::fake()->createWithContent('order-101.pdf', '%PDF-1.4 sample content');
        $apiRes = $this->post('/api/v1/instance/7100999005/sendFileByUpload/pdf-upload-token', [
            'chatId' => '919876543210',
            'file' => $apiPdf,
            'caption' => 'Order Receipt',
        ]);
        $apiRes->assertOk()->assertJson(['status' => 'success', 'message' => 'File sent successfully']);

        $apiLog = MessageLog::firstOrFail();
        $this->assertNotNull($apiLog->media_path);
        Storage::disk('local')->assertExists($apiLog->media_path);

        // 2. Test dashboard upload form
        $dashPdf = UploadedFile::fake()->createWithContent('brochure.pdf', '%PDF-1.4 brochure content');
        $dashRes = $this->actingAs($user)->post("/instances/{$instance->id}/test-send", [
            'phones' => '919876543211',
            'message' => '',
            'file' => $dashPdf,
        ]);
        $dashRes->assertRedirect();

        // Execute job for apiLog and confirm base64 payload + temp file cleanup
        (new SendWhatsAppMessageJob($apiLog->id))->handle(app(\App\Services\WhatsAppEngineService::class));

        $apiLog->refresh();
        $this->assertSame('sent', $apiLog->status);
        Storage::disk('local')->assertMissing($apiLog->media_path);

        Http::assertSent(function ($request) {
            return ! empty($request['fileBase64'])
                && $request['fileName'] === 'order-101.pdf'
                && $request['mimeType'] === 'application/pdf';
        });
    }
}
