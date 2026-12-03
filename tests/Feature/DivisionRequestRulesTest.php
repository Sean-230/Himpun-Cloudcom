<?php

namespace Tests\Feature;

use App\Models\DivisionRequest;
use App\Models\Jobdesc;
use App\Models\Membership;
use App\Models\Organisation;
use App\Models\Proker;
use App\Models\ProkerAssignment;
use App\Models\ProkerDivision;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\OrganisationSeeder;
use Database\Seeders\RequestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Business rules of division requests (docs/pembagian-tugas.md 3.3).
 * Only the rules not already covered by DivisionRequestControllerTest, RequestUiTest and RoleAccessTest live here.
 */
class DivisionRequestRulesTest extends TestCase
{
    use RefreshDatabase;

    private Organisation $org;

    private Term $term;

    private Proker $proker;

    private Proker $otherProker;

    private ProkerDivision $event;

    private ProkerDivision $tech;

    private ProkerDivision $marketing;

    private ProkerDivision $otherEvent;

    private ProkerDivision $otherTech;

    private User $sender;

    private User $receiver;

    private User $secondCoordinator;

    private User $hod;

    private User $anggota;

    private User $otherProkerCoordinator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->org = Organisation::create(['name' => 'SU IMT', 'slug' => 'su-imt', 'type' => 'himpunan']);
        $this->term = Term::create([
            'organisation_id' => $this->org->id,
            'name' => '2025/2026',
            'is_active' => true,
            'starts_on' => now(),
            'ends_on' => now()->addYear(),
        ]);

        $hodJob = $this->jobdesc('President', 'hod');
        $koorJob = $this->jobdesc('Koordinator', 'koordinator');
        $staffJob = $this->jobdesc('Staff', 'staff');

        $this->proker = $this->makeProker('Proker Utama');
        $this->otherProker = $this->makeProker('Proker Lain');

        $this->event = ProkerDivision::create(['proker_id' => $this->proker->id, 'name' => 'Event']);
        $this->tech = ProkerDivision::create(['proker_id' => $this->proker->id, 'name' => 'Tech']);
        $this->marketing = ProkerDivision::create(['proker_id' => $this->proker->id, 'name' => 'Marketing']);
        $this->otherEvent = ProkerDivision::create(['proker_id' => $this->otherProker->id, 'name' => 'Event']);
        $this->otherTech = ProkerDivision::create(['proker_id' => $this->otherProker->id, 'name' => 'Tech']);

        $this->sender = $this->makeUser('Pengirim Event', $koorJob);
        $this->receiver = $this->makeUser('Penerima Tech', $koorJob);
        $this->secondCoordinator = $this->makeUser('Koor Tech Kedua', $koorJob);
        $this->otherProkerCoordinator = $this->makeUser('Koor Event Lain', $koorJob);
        $this->hod = $this->makeUser('Ketua', $hodJob);
        $this->anggota = $this->makeUser('Anggota Biasa', $staffJob);

        $this->assign($this->sender, $this->proker, $this->event, ProkerAssignment::ROLE_KOORDINATOR);
        $this->assign($this->receiver, $this->proker, $this->tech, ProkerAssignment::ROLE_KOORDINATOR);
        $this->assign($this->secondCoordinator, $this->proker, $this->tech, ProkerAssignment::ROLE_KOORDINATOR);
        $this->assign($this->otherProkerCoordinator, $this->otherProker, $this->otherEvent, ProkerAssignment::ROLE_KOORDINATOR);
    }

    private function jobdesc(string $title, string $level): Jobdesc
    {
        return Jobdesc::create([
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'title' => $title,
            'level' => $level,
        ]);
    }

    private function makeProker(string $name): Proker
    {
        return Proker::create([
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'name' => $name,
            'type' => 'new',
            'status' => 'Berjalan',
            'starts_on' => now(),
            'ends_on' => now()->addDay(),
        ]);
    }

    private function makeUser(string $name, Jobdesc $jobdesc): User
    {
        $user = User::factory()->create(['name' => $name]);
        Membership::create([
            'user_id' => $user->id,
            'organisation_id' => $this->org->id,
            'term_id' => $this->term->id,
            'jobdesc_id' => $jobdesc->id,
            'status' => 'active',
        ]);

        return $user;
    }

    private function assign(User $user, Proker $proker, ProkerDivision $division, string $role): void
    {
        ProkerAssignment::create([
            'proker_id' => $proker->id,
            'membership_id' => Membership::where('user_id', $user->id)->value('id'),
            'proker_division_id' => $division->id,
            'role' => $role,
        ]);
    }

    private function makeRequest(string $status = DivisionRequest::STATUS_MENUNGGU): DivisionRequest
    {
        return DivisionRequest::create([
            'proker_id' => $this->proker->id,
            'from_proker_division_id' => $this->event->id,
            'to_proker_division_id' => $this->tech->id,
            'from_user_id' => $this->sender->id,
            'to_user_id' => $this->receiver->id,
            'title' => 'Permintaan uji',
            'due_on' => now()->addWeek(),
            'status' => $status,
        ]);
    }

    /** A valid store payload: Event (led by the sender) to Tech (led by the receiver). */
    private function payload(array $override = []): array
    {
        return $override + [
            'proker_id' => $this->proker->id,
            'from_proker_division_id' => $this->event->id,
            'to_proker_division_id' => $this->tech->id,
            'title' => 'Pinjam 2 meja panjang',
            'note' => 'Untuk registrasi',
            'due_on' => now()->addWeek()->format('Y-m-d'),
        ];
    }

    // ---- Sender rules -------------------------------------------------------------------

    public function test_valid_request_is_addressed_to_the_coordinator_of_the_target_division(): void
    {
        $this->actingAs($this->sender)
            ->post(route('request.store'), $this->payload())
            ->assertRedirect(route('request.index'));

        $this->assertDatabaseCount('division_requests', 1);
        $this->assertDatabaseHas('division_requests', [
            'from_user_id' => $this->sender->id,
            'to_user_id' => $this->receiver->id,
            'from_proker_division_id' => $this->event->id,
            'to_proker_division_id' => $this->tech->id,
            'status' => DivisionRequest::STATUS_MENUNGGU,
        ]);
    }

    public function test_sender_must_coordinate_the_from_division(): void
    {
        // The receiver coordinates Tech, not Event, so Event cannot be the sending division.
        $this->actingAs($this->receiver)
            ->post(route('request.store'), $this->payload())
            ->assertSessionHasErrors('from_proker_division_id');

        $this->assertDatabaseCount('division_requests', 0);
    }

    public function test_coordinating_the_same_division_name_in_another_proker_does_not_count(): void
    {
        // This user coordinates "Event", but in a different proker.
        $this->actingAs($this->otherProkerCoordinator)
            ->post(route('request.store'), $this->payload())
            ->assertSessionHasErrors('from_proker_division_id');

        $this->assertDatabaseCount('division_requests', 0);
    }

    // ---- Division rules: belong to the proker and differ --------------------------------

    public function test_from_division_must_belong_to_the_proker(): void
    {
        $this->actingAs($this->sender)
            ->post(route('request.store'), $this->payload([
                'from_proker_division_id' => $this->otherEvent->id,
            ]))
            ->assertSessionHasErrors('from_proker_division_id');

        $this->assertDatabaseCount('division_requests', 0);
    }

    public function test_to_division_must_belong_to_the_proker(): void
    {
        $this->actingAs($this->sender)
            ->post(route('request.store'), $this->payload([
                'to_proker_division_id' => $this->otherTech->id,
            ]))
            ->assertSessionHasErrors('to_proker_division_id');

        $this->assertDatabaseCount('division_requests', 0);
    }

    public function test_from_and_to_division_must_differ(): void
    {
        $this->actingAs($this->sender)
            ->post(route('request.store'), $this->payload([
                'to_proker_division_id' => $this->event->id,
            ]))
            ->assertSessionHasErrors('to_proker_division_id');

        $this->assertDatabaseCount('division_requests', 0);
    }

    public function test_target_division_without_a_coordinator_is_refused(): void
    {
        $this->actingAs($this->sender)
            ->post(route('request.store'), $this->payload([
                'to_proker_division_id' => $this->marketing->id,
            ]))
            ->assertSessionHasErrors('to_proker_division_id');

        $this->assertDatabaseCount('division_requests', 0);
    }

    public function test_unknown_proker_is_refused(): void
    {
        $this->actingAs($this->sender)
            ->post(route('request.store'), $this->payload(['proker_id' => 999999]))
            ->assertSessionHasErrors('proker_id');

        $this->assertDatabaseCount('division_requests', 0);
    }

    // ---- Validation limits --------------------------------------------------------------

    public static function invalidPayloads(): array
    {
        return [
            'title missing' => [['title' => ''], 'title'],
            'title over 150 characters' => [['title' => str_repeat('a', 151)], 'title'],
            'note over 1000 characters' => [['note' => str_repeat('a', 1001)], 'note'],
            'due_on missing' => [['due_on' => ''], 'due_on'],
            'due_on not a date' => [['due_on' => 'bukan tanggal'], 'due_on'],
            'from division missing' => [['from_proker_division_id' => ''], 'from_proker_division_id'],
            'to division missing' => [['to_proker_division_id' => ''], 'to_proker_division_id'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_store_rejects_invalid_input(array $override, string $field): void
    {
        $this->actingAs($this->sender)
            ->post(route('request.store'), $this->payload($override))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('division_requests', 0);
    }

    public function test_title_of_exactly_150_characters_and_note_of_1000_are_accepted(): void
    {
        $this->actingAs($this->sender)
            ->post(route('request.store'), $this->payload([
                'title' => str_repeat('a', 150),
                'note' => str_repeat('b', 1000),
            ]))
            ->assertRedirect(route('request.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('division_requests', 1);
    }

    // ---- Receiver-only answers ----------------------------------------------------------

    public static function nonReceivers(): array
    {
        return [
            'the sender' => ['sender'],
            'another coordinator of the same division' => ['secondCoordinator'],
            'an HOD' => ['hod'],
            'a plain member' => ['anggota'],
        ];
    }

    #[DataProvider('nonReceivers')]
    public function test_only_the_addressed_receiver_can_answer(string $who): void
    {
        $request = $this->makeRequest();

        $this->actingAs($this->{$who})
            ->patch(route('request.update-status', $request), ['status' => DivisionRequest::STATUS_DIPROSES])
            ->assertForbidden();

        $this->assertSame(DivisionRequest::STATUS_MENUNGGU, $request->fresh()->status);
    }

    // ---- Status transitions -------------------------------------------------------------

    /** Every (current, next) pair: the allowed ones are Menunggu->Diproses/Ditolak and Diproses->Selesai. */
    public static function statusTransitions(): array
    {
        $m = DivisionRequest::STATUS_MENUNGGU;
        $d = DivisionRequest::STATUS_DIPROSES;
        $s = DivisionRequest::STATUS_SELESAI;
        $t = DivisionRequest::STATUS_DITOLAK;

        return [
            'Menunggu -> Diproses' => [$m, $d, true],
            'Menunggu -> Ditolak' => [$m, $t, true],
            'Menunggu -> Selesai' => [$m, $s, false],
            'Menunggu -> Menunggu' => [$m, $m, false],
            'Diproses -> Selesai' => [$d, $s, true],
            'Diproses -> Ditolak' => [$d, $t, false],
            'Diproses -> Menunggu' => [$d, $m, false],
            'Diproses -> Diproses' => [$d, $d, false],
            'Selesai -> Menunggu' => [$s, $m, false],
            'Selesai -> Diproses' => [$s, $d, false],
            'Selesai -> Ditolak' => [$s, $t, false],
            'Selesai -> Selesai' => [$s, $s, false],
            'Ditolak -> Menunggu' => [$t, $m, false],
            'Ditolak -> Diproses' => [$t, $d, false],
            'Ditolak -> Selesai' => [$t, $s, false],
            'Ditolak -> Ditolak' => [$t, $t, false],
        ];
    }

    #[DataProvider('statusTransitions')]
    public function test_status_transition_is_allowed_only_along_the_workflow(string $from, string $to, bool $allowed): void
    {
        $request = $this->makeRequest($from);

        $response = $this->actingAs($this->receiver)
            ->patch(route('request.update-status', $request), ['status' => $to]);

        if ($allowed) {
            $response->assertRedirect(route('request.index'))->assertSessionHasNoErrors();
            $this->assertSame($to, $request->fresh()->status);
        } else {
            $response->assertSessionHasErrors('status');
            $this->assertSame($from, $request->fresh()->status);
        }
    }

    public function test_unknown_status_value_is_rejected(): void
    {
        $request = $this->makeRequest();

        $this->actingAs($this->receiver)
            ->patch(route('request.update-status', $request), ['status' => 'Bebas'])
            ->assertSessionHasErrors('status');

        $this->assertSame(DivisionRequest::STATUS_MENUNGGU, $request->fresh()->status);
    }

    // ---- HOD is read-only ---------------------------------------------------------------

    public function test_hod_sees_every_request_but_cannot_answer_them(): void
    {
        $request = $this->makeRequest();

        $this->actingAs($this->hod)
            ->get(route('request.index'))
            ->assertOk()
            ->assertSee($request->title);

        $this->actingAs($this->hod)
            ->patch(route('request.update-status', $request), ['status' => DivisionRequest::STATUS_DIPROSES])
            ->assertForbidden();

        $this->assertSame(DivisionRequest::STATUS_MENUNGGU, $request->fresh()->status);
    }

    // ---- RequestSeeder ------------------------------------------------------------------

    public function test_request_seeder_runs_after_organisation_seeder(): void
    {
        $this->seed([OrganisationSeeder::class, RequestSeeder::class]);

        $request = DivisionRequest::with(['fromDivision', 'toDivision'])->firstOrFail();

        $this->assertSame(1, DivisionRequest::count());
        $this->assertSame(DivisionRequest::STATUS_MENUNGGU, $request->status);
        $this->assertSame('Event', $request->fromDivision->name);
        $this->assertSame('Tech', $request->toDivision->name);
        $this->assertSame($request->fromDivision->proker_id, $request->proker_id);
        $this->assertSame($request->toDivision->proker_id, $request->proker_id);
    }
}
