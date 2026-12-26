<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Person;
use App\Models\Student;
use App\Models\User;
use App\Psb\Attempt;
use App\Psb\Document;
use App\Psb\Entry;
use App\Psb\Invoice;
use App\Psb\Notice;
use App\Psb\Offer;
use App\Psb\Period;
use App\Psb\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PsbTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/psb/';

    private array $cart;

    private int $snapStatus = 201;

    private string $redirect = 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-demo';

    private string $state = 'settlement';

    private User $admin;

    private Period $period;

    private array $answers = ['full_name' => 'Anak Contoh', 'birth_date' => '2020-11-01', 'gender' => 'Perempuan', 'guardian_name' => 'Contoh', 'guardian_phone' => '08123456789', 'address' => 'Alamat uji'];

    private function actor(User $actor): void
    {
        auth()->forgetGuards();
        $this->withToken($actor->createToken('test')->plainTextToken);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server' => 'fake', 'services.midtrans.client' => 'fake-client']);
        Notification::fake();
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/*' => fn () => Http::response($this->snapStatus === 201 ? ['token' => 'snap-demo', 'redirect_url' => $this->redirect] : ['error_messages' => ['invalid item_details sensitive-response']], $this->snapStatus),
            'https://api.sandbox.midtrans.com/*' => function ($request) {
                $id = basename(dirname($request->url()));

                return Http::response($this->payload(Attempt::findOrFail($id)));
            },
        ]);
        $this->admin = User::factory()->create()->assignRole('Superadmin');
        $year = AcademicYear::create(['name' => 'Contoh', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
        $this->period = Period::create(['name' => 'Contoh', 'year_id' => $year->id, 'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'deadline' => now()->addDays(3), 'active' => true]);
        $this->cart = ['period_id' => $this->period->id, 'items' => [], 'total' => 1];
        foreach (Template::orderBy('id')->get() as $i => $template) {
            $version = $template->versions()->create(['name' => $template->name, 'number' => 1, 'fields' => $template->draft]);
            $offer = Offer::create(['period_id' => $this->period->id, 'version_id' => $version->id, 'price' => 10000 * ($i + 1), 'grade_id' => Grade::first()->id, 'active' => true]);
            $this->cart['items'][] = ['offer_id' => $offer->id, 'quantity' => 2 - $i, 'price' => 1];
        }
    }

    private function payload(Attempt $attempt): array
    {
        $amount = $attempt->invoice->total.'.00';
        $code = $this->state === 'pending' ? '201' : '200';

        return ['order_id' => $attempt->id, 'transaction_status' => $this->state, 'status_code' => $code, 'fraud_status' => 'accept', 'gross_amount' => $amount, 'signature_key' => hash('sha512', $attempt->id.$code.$amount.'fake')];
    }

    private function token(User $user): string
    {
        return rawurldecode(explode('#', Notification::sent($user, Notice::class)->last()->url)[1]);
    }

    private function register(bool $pay = true): User
    {
        $profile = ['email' => 'demo@example.test', 'name' => 'Wali', 'phone' => '08123456789', 'password' => 'demo-pass', 'password_confirmation' => 'demo-pass', 'roles' => ['Superadmin']];
        foreach ([1, 2] as $n) {
            $this->postJson(self::BASE.'email/register', $profile + $this->cart)->assertNoContent();
        }
        $user = User::whereEmail($profile['email'])->sole();
        $this->assertSame('pending_payment', $user->accountStatus());
        $this->assertSame(['Orangtua'], $user->getRoleNames()->all());
        $this->assertSame(40000, Invoice::sole()->total);
        $this->postJson('/api/v1/login', $profile)->assertUnauthorized();
        if (! $pay) {
            return $user;
        }
        $this->postJson(self::BASE.'payment/snap', ['token' => $this->token($user), 'password' => 'demo-pass'])->assertOk()->assertJsonPath('snap', 'snap-demo');

        return $user->refresh();
    }

    private function notifyGateway(): void
    {
        $this->postJson(self::BASE.'webhook', $this->payload(Attempt::orderByDesc('id')->first()))->assertOk()->assertExactJson(['status' => 'ok']);
    }

    public function test_snap_uses_buyer_contact_only(): void
    {
        $this->register();
        Http::assertSent(fn ($request) => $request['customer_details'] === [
            'first_name' => 'Wali', 'email' => 'demo@example.test', 'phone' => '08123456789',
        ]);
    }

    public function test_explicit_signing_key_never_falls_back_to_server_key(): void
    {
        $this->register();
        $data = $this->payload(Attempt::sole());
        config(['services.midtrans.signing_mode' => 'dedicated', 'services.midtrans.signature_secret' => '']);
        $this->postJson(self::BASE.'webhook', $data)->assertStatus(503);
        config(['services.midtrans.signature_secret' => 'test-notification']);
        $this->postJson(self::BASE.'webhook', $data)->assertForbidden();
        $this->assertDatabaseCount('psb_entries', 0);
        $data['signature_key'] = hash('sha512', $data['order_id'].'20040000.00test-notification');
        $this->postJson(self::BASE.'webhook', $data)->assertOk();
        $this->assertDatabaseCount('psb_entries', 3);
    }

    public function test_mixed_cart_snapshot_duplicate_webhook_and_additional_order(): void
    {
        $user = $this->register();
        Offer::query()->update(['price' => 25000]);
        $this->postJson(self::BASE.'payment/snap', ['token' => $this->token($user)])->assertOk();
        $this->assertDatabaseCount('psb_attempts', 1);
        $this->postJson(self::BASE.'webhook', ['signature_key' => str_repeat('0', 128)] + $this->payload(Attempt::sole()))->assertForbidden();
        $this->state = 'pending';
        $this->notifyGateway();
        $this->assertDatabaseCount('psb_entries', 0);
        $this->state = 'settlement';
        $this->notifyGateway();
        $this->notifyGateway();
        $this->assertDatabaseCount('psb_entries', 3);
        $this->assertSame(2, Entry::distinct()->count('version_id'));
        $this->assertTrue($user->fresh()->active);
        $this->actor($user);
        $cart = ['period_id' => $this->period->id, 'request_key' => (string) Str::uuid(), 'items' => [$this->cart['items'][0]]];
        foreach ([1, 2] as $n) {
            $id = $this->postJson(self::BASE.'additional', $cart)->assertSuccessful()->assertJsonPath('total', 50000)->json('id');
        }
        $this->assertDatabaseCount('psb_invoices', 2);
        $this->postJson(self::BASE.'payment/snap', ['invoice_id' => $id])->assertOk();
        $this->assertDatabaseCount('psb_entries', 3);
        $this->assertTrue($user->fresh()->active);
        $this->notifyGateway();
        $this->assertDatabaseCount('psb_entries', 5);
        $this->state = 'refund';
        $this->notifyGateway();
        $this->assertTrue(Invoice::find($id)->review);
        $this->assertDatabaseCount('psb_entries', 5);
    }

    public function test_expired_repurchase_needs_confirmation_and_never_duplicates(): void
    {
        $user = $this->register();
        $old = $this->token($user);
        $this->state = 'expire';
        $this->notifyGateway();
        $this->assertSame('expired', Invoice::sole()->status);
        $this->postJson(self::BASE.'email/repeat', ['email' => $user->email, 'items' => [$this->cart['items'][1]]] + $this->cart)->assertNoContent();
        $this->assertDatabaseCount('psb_invoices', 1);
        $repeat = $this->token($user);
        foreach ([1, 2] as $i) {
            $this->postJson(self::BASE.'confirm', ['token' => $repeat])->assertNoContent();
        }
        $this->assertDatabaseCount('psb_invoices', 2);
        $this->assertDatabaseCount('guardians', 1);
        $this->postJson(self::BASE.'payment/snap', ['token' => $old])->assertConflict();
        $this->postJson(self::BASE.'payment/snap', ['token' => $this->token($user)])->assertOk();
        $this->state = 'capture';
        $this->notifyGateway();
        $this->assertDatabaseCount('psb_entries', 1);
        $this->assertTrue($user->fresh()->active);
    }

    public function test_disabled_user_is_not_reactivated_and_access_is_scoped(): void
    {
        $user = $this->register();
        $this->actor($this->admin);
        $this->putJson('/api/v1/users/'.$user->id, $user->only('name', 'email') + ['active' => false, 'disable_pending' => true, 'roles' => ['Orangtua']])->assertNoContent();
        $this->notifyGateway();
        $this->assertSame('disabled', $user->fresh()->accountStatus());
        $this->actor(User::factory()->create()->assignRole('Orangtua'));
        $this->getJson(self::BASE.'admin/entries')->assertForbidden();
        $this->getJson(self::BASE.'mine/entries')->assertJsonPath('total', 0);
        $this->putJson(self::BASE.'entries/'.Entry::first()->id, [])->assertForbidden();
    }

    public function test_private_documents_final_lock_deadline_and_idempotent_admission(): void
    {
        $user = $this->register();
        $this->notifyGateway();
        $this->actor($user);
        $entry = Entry::first();
        $uri = self::BASE.'entries/'.$entry->id;
        $this->putJson($uri, ['answers' => [], 'final' => false])->assertOk();
        $this->putJson($uri, ['answers' => [], 'final' => true])->assertUnprocessable();
        $file = $this->postJson($uri.'/files', ['field' => 'certificate', 'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSuccessful()->json('id');
        Storage::disk('local')->assertExists(Document::find($file)->path);
        $this->putJson($uri, ['answers' => $this->answers, 'final' => true])->assertOk();
        $this->deleteJson($uri.'/files/'.$file)->assertConflict();
        $this->getJson(self::BASE.'documents/'.$file)->assertOk();
        $this->actor(User::factory()->create()->assignRole('Orangtua'));
        $this->getJson(self::BASE.'documents/'.$file)->assertForbidden();
        $this->actor($this->admin);
        $this->getJson(self::BASE.'documents/'.$file)->assertOk();
        $review = self::BASE.'review/'.$entry->id;
        $this->postJson($review, ['verification' => 'verified'])->assertOk();
        foreach ([1, 2] as $i) {
            $this->postJson($review, ['selection' => 'passed'])->assertOk();
        }
        $this->assertDatabaseCount('students', 1);
        $this->assertSame($user->person->guardian->id, Student::sole()->guardians()->sole()->id);
        $this->getJson(self::BASE.'admin/entries?q=Anak')->assertJsonPath('total', 1);
        $this->actor($user);
        $this->period->update(['deadline' => now()->subMinute()]);
        $this->putJson(self::BASE.'entries/'.Entry::whereStatus('draft')->first()->id, ['answers' => $this->answers, 'final' => true])->assertConflict();
    }

    public function test_builder_protects_published_core_and_allows_new_versions(): void
    {
        $this->actor($this->admin);
        $t = Template::first();
        $path = self::BASE.'setup/templates/'.$t->id;
        $this->putJson($path, ['name' => 'Tes', 'draft' => [], 'publish' => true])->assertUnprocessable();
        $this->putJson($path, ['name' => 'Baru', 'draft' => $t->draft, 'publish' => true])->assertOk();
        $this->assertSame(2, $t->versions()->count());
        $this->assertNotSame('Baru', $t->versions()->whereNumber(1)->sole()->name);
        $this->deleteJson($path)->assertUnprocessable();
    }

    public function test_invoice_expiry_retry_and_non_success(): void
    {
        $parent = $this->register();
        $first = Attempt::sole();
        $token = $this->token($parent);
        $this->state = 'deny';
        $this->notifyGateway();
        $this->assertSame('failed', Invoice::sole()->status);
        $this->postJson(self::BASE.'payment/snap', ['token' => $token])->assertOk();
        $this->assertDatabaseCount('psb_attempts', 2);
        $this->state = 'settlement';
        $this->postJson(self::BASE.'webhook', $this->payload($first))->assertOk()->assertExactJson(['status' => 'ok']);
        $this->assertTrue(Invoice::sole()->review);
        $this->assertDatabaseCount('psb_entries', 0);
        $this->travel(config('services.midtrans.link_minutes') + 1)->minutes();
        $this->postJson(self::BASE.'payment/snap', ['token' => $token])->assertForbidden();
    }

    public function test_payments_need_correct_amount_and_verified_email(): void
    {
        $user = $this->register();
        $attempt = Attempt::sole();
        $this->postJson(self::BASE.'webhook', ['gross_amount' => '1.00', 'signature_key' => hash('sha512', $attempt->id.'2001.00fake')] + $this->payload($attempt))->assertUnprocessable();
        $this->postJson(self::BASE.'email/repeat', ['email' => $user->email] + $this->cart)->assertNoContent();
        $this->assertCount(1, Notification::sent($user, Notice::class));
        $this->assertDatabaseCount('psb_entries', 0);
        $this->period->update(['closes_at' => now()->subMinute()]);
        $this->postJson(self::BASE.'quote', $this->cart)->assertUnprocessable();
        $this->postJson(self::BASE.'payment/snap', ['token' => $this->token($user)])->assertConflict();
        $this->assertFalse($user->fresh()->active);
    }

    public function test_required_document_and_unsuccessful_candidate(): void
    {
        $version = Offer::find($this->cart['items'][0]['offer_id'])->version;
        $version->update(['fields' => collect($version->fields)->map(fn ($f) => $f['key'] === 'certificate' ? ['required' => true] + $f : $f)->all()]);
        $parent = $this->register();
        $this->notifyGateway();
        $this->actor($parent);
        $entry = Entry::whereVersionId($version->id)->firstOrFail();
        $uri = self::BASE.'entries/'.$entry->id;
        $final = ['answers' => $this->answers, 'final' => true];
        $this->putJson($uri, $final)->assertUnprocessable();
        $this->postJson($uri.'/files', ['field' => 'certificate', 'file' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain')])->assertUnprocessable();
        $file = fn () => UploadedFile::fake()->create('safe.pdf', 1, 'application/pdf');
        $doc = $this->postJson($uri.'/files', ['field' => 'certificate', 'file' => $file()])->assertCreated()->json('id');
        $this->postJson($uri.'/files', ['field' => 'certificate', 'file' => $file()])->assertUnprocessable();
        $this->postJson($uri.'/files', ['field' => 'certificate', 'file' => $file(), 'replace' => $doc])->assertCreated();
        $this->assertDatabaseCount('psb_documents', 1);
        $this->putJson($uri, $final)->assertSuccessful();
        $this->actor($this->admin);
        $this->postJson(self::BASE.'review/'.$entry->id, ['verification' => 'verified'])->assertOk();
        $this->postJson(self::BASE.'review/'.$entry->id, ['selection' => 'failed'])->assertOk();
        $this->assertDatabaseCount('students', 0);
    }

    public function test_conversion_resolves_existing_student_by_confirmed_code(): void
    {
        $user = $this->register();
        $this->notifyGateway();
        $person = Person::create(['name' => $this->answers['full_name'], 'code' => 'DEMO']);
        $student = Student::create(['code' => 'EXISTING', 'person_id' => $person->id]);
        $this->actor($user);
        $id = Entry::first()->id;
        $this->putJson(self::BASE.'entries/'.$id, ['answers' => $this->answers, 'final' => true])->assertOk();
        $this->actor($this->admin);
        $this->postJson(self::BASE.'review/'.$id, ['verification' => 'verified'])->assertOk();
        $this->postJson(self::BASE.'review/'.$id, ['selection' => 'passed'])->assertUnprocessable();
        $this->postJson(self::BASE.'review/'.$id, ['selection' => 'passed', 'student_code' => 'EXISTING'])->assertOk()->assertJsonPath('student_id', $student->id);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_snap_reuses_hosted_checkout_without_webhook_or_popup(): void
    {
        $user = $this->register(false);
        config(['services.midtrans.client' => '']);
        $body = ['token' => $this->token($user), 'password' => 'demo-pass'];
        foreach ([1, 2] as $n) {
            $this->postJson(self::BASE.'payment/snap', $body)->assertOk()
                ->assertJsonPath('redirect_url', $this->redirect)->assertJsonPath('snap', 'snap-demo')
                ->assertJsonMissingPath('invoice.attempts.0.redirect_url');
        }
        Http::assertSentCount(1);
        $this->assertDatabaseCount('psb_attempts', 1);
        $this->assertDatabaseCount('psb_entries', 0);
        $this->assertFalse($user->fresh()->active);
    }

    public function test_snap_failure_is_safe_and_retryable(): void
    {
        $user = $this->register(false);
        $body = ['token' => $this->token($user), 'password' => 'demo-pass'];
        foreach ([401, 400, 503] as $status) {
            $this->snapStatus = $status;
            $this->postJson(self::BASE.'payment/snap', $body)->assertStatus(502)
                ->assertJsonPath('payment_error', 'HTTP_'.$status)->assertDontSee('sensitive-response');
        }
        $this->assertDatabaseCount('psb_entries', 0);
        $this->assertSame('failed', Invoice::sole()->status);
        $this->snapStatus = 201;
        $this->redirect = 'https://example.test/snap/untrusted';
        $this->postJson(self::BASE.'payment/snap', $body)->assertOk()->assertJsonPath('redirect_url', null);
    }

    public function test_missing_server_key_does_not_call_gateway(): void
    {
        $user = $this->register(false);
        config(['services.midtrans.server' => '']);
        $this->postJson(self::BASE.'payment/snap', ['token' => $this->token($user), 'password' => 'demo-pass'])
            ->assertStatus(503)->assertJsonPath('payment_error', 'SERVER_KEY');
        Http::assertNothingSent();
    }
}
