<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use function Illuminate\Log\log;

class WebhookTest extends TestCase
{
    // use RefreshDatabase;
    /**
     * A basic feature test example.
     */
    public function test_github_webhook_is_processed()
    {
        try {
            $project = Project::where('deleted_at', null)->orderBy('id', 'desc')->first();
            $payload = [
                'event_type' => 'push',
                'ref' => 'refs/heads/main',
                'commits' => [
                    [
                        'id' => 'abc123',
                        'message' => 'Deploy hotfix for payment processing',
                        'author' => [
                            'name' => 'Jane Dev',
                            'email' => 'jane@example.com',
                        ],
                        'timestamp' => '2024-01-15T10:30:00Z',
                    ],
                ],
                'repository' => [
                    'full_name' => 'acme/payment-service',
                ],
                'sender' => [
                    'login' => 'janedev',
                    'email' => 'jane@example.com',
                ],
            ];

            $response = $this->postJson(
                "/api/webhooks/{$project->uuid}/github",
                $payload
            );
        } catch (\Exception $e) {
            log('Error processing GitHub webhook: ' . $e->getMessage());
            throw $e; // rethrow to fail the test
        }
        $response->assertStatus(200);
    }

    public function test_stripe_webhook_is_processed()
    {
        $project = Project::where('deleted_at', null)->orderBy('id', 'desc')->first();

        $payload = [
            'event_type' => 'payment_intent.payment_failed',
            'id' => 'pi_3abc123',
            'amount' => 5000,
            'currency' => 'usd',
            'customer' => [
                'id' => 'cus_xyz',
                'email' => 'customer@example.com',
            ],
            'last_payment_error' => [
                'code' => 'card_declined',
                'message' => 'Your card was declined.',
            ],
            'metadata' => [
                'order_id' => 'ORD-12345',
            ],
        ];

        $response = $this->postJson(
            "/api/webhooks/{$project->uuid}/stripe",
            $payload
        );
        $response->assertStatus(200);
    }

    public function test_monitoring_alert_webhook()
    {
        $project = Project::where('deleted_at', null)->orderBy('id', 'desc')->first();

        $payload = [
            'event_type' => 'alert.triggered',
            'alert_id' => 'mon-789',
            'severity' => 'critical',
            'service' => 'api-gateway',
            'message' => 'Response time exceeded 5s threshold',
            'metric_value' => 7.2,
            'threshold' => 5.0,
            'triggered_at' => '2024-01-15T10:30:00Z',
            'contact' => [
                'email' => 'ops-team@example.com',
                'external_id' => 'ops-team',
            ],
        ];

        $response = $this->postJson(
            "/api/webhooks/{$project->uuid}/monitoring",
            $payload
        );

        // dd($response);

        $response->assertStatus(200);
    }
}
