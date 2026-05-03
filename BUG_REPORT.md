| Field | Description |
| ------------------- | -------------------------------------------------------------------------- | **Ticket** | AH-101 |
| **Root Cause** |
The MetricsAggregator class lacks project-level scoping
getDailyAlertCount queries ALL notifications for a date across ALL projects
getHourlyBreakdown(string $date) queries ALL notifications for a date across ALL projects
Cached value is not project specified as well, so second project might retrieve first project's cached data

DigestScheduler::getDigestStats() missing projectId passing |
| **Fix Applied** |

Added projectId filter into the queries, and add project id inside the cacheKey so that it can store data correctly
$cacheKey = "alert-metrics::{$projectId}::{$date}";
 $cacheKey = "alert-metrics::hourly::{$projectId}::{$date}";

Also added projectId passing inside DigestScheduler::getDigestStats()|

| **Regression Test** |
public function test_daily_and_hourly_metrics_are_scoped_to_project()
{
$project1 = Project::factory()->create();
$project2 = Project::factory()->create();

    Notification::factory(5)->create([
        'project_id' => $project1->id,
    ]);

    Notification::factory(3)->create([
        'project_id' => $project2->id,
    ]);

    $aggregator = app(MetricsAggregator::class);
    $date = now()->toDateString();

    // Daily count
    $this->assertEquals(
        5,
        $aggregator->getDailyAlertCount($project1->id, $date)
    );

    $this->assertEquals(
        3,
        $aggregator->getDailyAlertCount($project2->id, $date)
    );

    // Hourly breakdown
    $this->assertEquals(
        5,
        array_sum($aggregator->getHourlyBreakdown($project1->id, $date))
    );

    $this->assertEquals(
        3,
        array_sum($aggregator->getHourlyBreakdown($project2->id, $date))
    );

## }| |

**Prevention** |
Write comments, always include testing scenario with multiple projects involved.
|

| Field          | Description |
| -------------- | ----------- |
| **Ticket**     | AH-102      |
| **Root Cause** |

Missing external_id checking when attempting to retrieve subscriber. SubscriberResolver::36 only check existing subscriber based on email adddress, and when email address is not passed, it will be treated as null |
| **Fix Applied** |

Added extra external_id handling so that it checks for both email and external_id.
$subscriber = Subscriber::where('project_id', $projectId)
            ->where(function ($q) use ($email, $externalId) {
return $q->where('email', $email)->orWhere('external_id', $externalId);
})
->first();

        if ($subscriber) {
            return $subscriber;
        }
                                                     |

| **Regression Test** | Describe or include the test that verifies the fix |
The test should include 4 scenarios for

1. Email exists, external_id null
2. Email exists, external_id exists
3. Email null, external_id exists
4. Neither email or external_id is present

1, 2, and 3 are expected to return result if any of the values are present under the project, while 4 is expected to create the record as new subscriber.

class SubscriberResolverTest extends TestCase
{
use RefreshDatabase;

    public function test_resolves_subscriber_by_external_id_when_email_is_null(): void
    {
        $project = Project::factory()->create();
        $subscriber = Subscriber::factory()->create([
            'project_id'  => $project->id,
            'email'       => 'user@example.com',
            'external_id' => 'ext-abc-123',
        ]);

        $resolved = (new SubscriberResolver())->resolve(
            projectId:  $project->id,
            email:      null,           // email intentionally omitted
            externalId: 'ext-abc-123',
        );

        $this->assertNotNull($resolved, 'Expected a subscriber to be found by external_id alone.');
        $this->assertTrue($subscriber->is($resolved));
    }

    public function test_resolves_subscriber_by_email_when_external_id_is_null(): void
    {
        $project = Project::factory()->create();
        $subscriber = Subscriber::factory()->create([
            'project_id'  => $project->id,
            'email'       => 'user@example.com',
            'external_id' => null,
        ]);

        $resolved = (new SubscriberResolver())->resolve(
            projectId:  $project->id,
            email:      'user@example.com',
            externalId: null,
        );

        $this->assertNotNull($resolved);
        $this->assertTrue($subscriber->is($resolved));
    }

    public function test_returns_null_when_neither_email_nor_external_id_match(): void
    {
        $project = Project::factory()->create();

        $resolved = (new SubscriberResolver())->resolve(
            projectId:  $project->id,
            email:      null,
            externalId: 'does-not-exist',
        );

        $this->assertNull($resolved);
    }

    public function test_does_not_match_subscriber_from_different_project(): void
    {
        $projectA = Project::factory()->create();
        $projectB = Project::factory()->create();

        Subscriber::factory()->create([
            'project_id'  => $projectA->id,
            'external_id' => 'ext-abc-123',
        ]);

        $resolved = (new SubscriberResolver())->resolve(
            projectId:  $projectB->id,  // wrong project
            email:      null,
            externalId: 'ext-abc-123',
        );

        $this->assertNull($resolved, 'Should not resolve a subscriber belonging to another project.');
    }

}
| **Prevention** |
Create a function or scope to retrieve the subscriber with the logic so that it could be applied to other parts as well without modifying the logic multiple times.

---

| Field             | Description |
| ----------------- | ----------- |
| **Ticket** AH-103 |
| **Root Cause**    |

|
MetricsServiceProvider:47, DigestScheduled is ordered wrongly. GenerateDigestId that assign a referenceId to the event was fired after CalculateDigestWindow. CalculateDigestWindow:22 checks if no reference_id is found, it will not run the remaining logic and assign window to it |
| **Fix Applied** |

Move the GenerateDigestId to before CalculateDigestWindow so that the reference_id can be attached properly. |
| **Regression Test** |
|
public function test_digest_id_is_generated_before_window_calculation()
{
Event::fake([
\App\AlertMetrics\Events\DigestScheduled::class,
]);

    $event = new \App\AlertMetrics\Events\DigestScheduled([
        'subscriber_id' => 1,
        'payload' => [],
    ]);

    event($event);

    // Ensure event was dispatched
    Event::assertDispatched(\App\AlertMetrics\Events\DigestScheduled::class);

    // Assert listeners executed in correct order by checking required fields exist
    $this->assertNotNull($event->digest_id, 'Digest ID should be generated');
    $this->assertNotNull($event->window_start, 'Digest window should be calculated after ID generation');

}
| **Prevention** |

Add comments or add a Log::info inside the GenerateDigestId, so that process could be tracked back and noticed that GenerateDigestId is not fired at all.

---

| Field | Description |
| ------------------- | -------------------------------------------------------------------------- |**Ticket** | AH-104 |
| **Root Cause** |
| In SubscriberResolver.php, the cache lock uses Cache::lock($lockKey, 5)->get() which is non-blocking. When multiple digest jobs for the same subscriber are dispatched close together, only the first job acquires the lock. Subsequent jobs fail immediately, log a warning, and return null. |
| **Fix Applied** |

Replaced get() with block() so queued jobs wait for the lock instead of failing |
| **Regression Test** |
public function it_handles_multiple_jobs_for_same_subscriber() {
$resolver = app(SubscriberResolver::class);

        $projectId = 1;

        $payload = [
            'email' => 'test@example.com',
            'external_id' => 'user-123',
            'name' => 'Test User',
        ];

        $subscriber1 = $resolver->resolve($projectId, $payload);
        $subscriber2 = $resolver->resolve($projectId, $payload);
        $subscriber3 = $resolver->resolve($projectId, $payload);

        $this->assertNotNull($subscriber1);
        $this->assertNotNull($subscriber2);
        $this->assertNotNull($subscriber3);

        // Should only create one subscriber record
        $this->assertEquals(1, Subscriber::count());

        // All should resolve to the same subscriber
        $this->assertEquals($subscriber1->id, $subscriber2->id);
        $this->assertEquals($subscriber2->id, $subscriber3->id);
    }                                                                                                                                       |

| **Prevention** |
Avoid using non-blocking locks (get()) for required job processing where every event must be handled. Use block() or queue retry strategies instead like adding a catch
catch (LockTimeoutException $e) {
    // Fall back to read — subscriber likely exists by now
    return Subscriber::forIdentifiers($projectId, $email, $externalId)->first();
} |

---

| Field          | Description |
| -------------- | ----------- |
| **Ticket**     | AH-105      |
| **Root Cause** |

EngagementScorer::calculateScore function at line 25. The cache only stores based on the subscriberId, hence the latest overwrite change the cached value to 'digest', and when API is called again, the incorrect cached value is found and returned. |
| **Fix Applied** |
Added context inside the cacheKey so that separate 'realtime' and 'digest' score can be cached and retrieved accurately. |
| **Regression Test** |
Ensure that both cached values can be stored and retrieved independently.  
 public function test_realtime_and_digest_scores_are_cached_independently(): void
{
$subscriberId = 42;

        // Seed both cache entries as if each context was calculated once
        Cache::put("engagement::{$subscriberId}::realtime", 0.9, 3600);
        Cache::put("engagement::{$subscriberId}::digest",   0.3, 3600);

        $scorer = new EngagementScorer();

        $realtime = $scorer->calculateScore($subscriberId, 'realtime');
        $digest   = $scorer->calculateScore($subscriberId, 'digest');

        $this->assertSame(0.9, $realtime, 'Realtime score must not be overwritten by digest.');
        $this->assertSame(0.3, $digest,   'Digest score must not be overwritten by realtime.');
        $this->assertNotSame($realtime, $digest, 'Contexts must return independent cached values.');
    }
      |

| **Prevention** |Add comments related to the changes, add a helper function to auto assign and retrieve cache instead on in-line checking. |

---
