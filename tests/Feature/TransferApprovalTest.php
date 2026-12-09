<?php

namespace Tests\Feature;

use App\ApprovalStatus;
use App\CorporateEntity;
use App\Models\TransferApproval;
use App\Models\User;
use App\Policies\TransferApprovalPolicy;
use App\Services\PreviewLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_policy_lets_a_colleague_decide_and_hides_other_entities(): void
    {
        $requester = User::factory()->create(['entity' => CorporateEntity::Treasury]);
        $colleague = User::factory()->create(['entity' => CorporateEntity::Treasury]);
        $outsider = User::factory()->create(['entity' => CorporateEntity::Personal]);
        $approval = TransferApproval::factory()->for($requester, 'requester')->create();
        $policy = new TransferApprovalPolicy;

        $this->assertTrue($policy->approve($colleague, $approval)->allowed());
        $this->assertTrue($policy->decline($colleague, $approval)->allowed());
        $this->assertTrue($policy->decline($requester, $approval)->allowed());

        $ownApproval = $policy->approve($requester, $approval);
        $this->assertTrue($ownApproval->denied());
        $this->assertSame('A second person on this entity has to approve that move.', $ownApproval->message());
        $this->assertSame(404, $policy->approve($outsider, $approval)->status());
        $this->assertSame(404, $policy->decline($outsider, $approval)->status());

        $approval->status = ApprovalStatus::Approved;

        $closed = $policy->approve($colleague, $approval);
        $this->assertTrue($closed->denied());
        $this->assertSame('That move has already been decided.', $closed->message());
    }

    public function test_a_large_move_waits_without_changing_the_book(): void
    {
        $requester = $this->openBook(CorporateEntity::Treasury, 'Ada Treasury');

        $response = $this->actingAs($requester)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'reserve',
            'amount' => '5000',
        ]);

        $response->assertRedirect(route('desk'));
        $response->assertSessionHas('status', 'That move is waiting for a second person on this entity. The book is unchanged.');
        $this->assertSame(0, bccomp($this->amount($requester, 'operating'), '15000', 8));
        $this->assertSame(0, bccomp($this->amount($requester, 'reserve'), '8000', 8));
        $this->assertDatabaseHas('transfer_approvals', [
            'user_id' => $requester->id,
            'status' => ApprovalStatus::Pending->value,
            'from_bucket' => 'operating',
            'to_bucket' => 'reserve',
        ]);
        $this->assertDatabaseCount('ledger_entries', 0);
    }

    public function test_a_colleague_can_approve_a_large_move(): void
    {
        $requester = $this->openBook(CorporateEntity::Treasury, 'Ada Treasury');
        $colleague = User::factory()->create(['entity' => CorporateEntity::Treasury, 'name' => 'Bea Treasury']);
        $approval = $this->requestMove($requester, '5000');

        $desk = $this->actingAs($colleague)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Needs your approval');
        $desk->assertSee('Ada Treasury');
        $desk->assertSee('5,000.00 USD from Operating to Reserve');

        $response = $this->actingAs($colleague)->post(route('desk.approvals.approve', $approval));

        $response->assertRedirect(route('desk'));
        $response->assertSessionHas('status', 'Approved. Moved 5,000.00 USD from Operating to Reserve. Nothing left the preview book.');
        $this->assertSame(0, bccomp($this->amount($requester, 'operating'), '10000', 8));
        $this->assertSame(0, bccomp($this->amount($requester, 'reserve'), '13000', 8));
        $this->assertDatabaseHas('transfer_approvals', [
            'id' => $approval->id,
            'status' => ApprovalStatus::Approved->value,
            'approver_id' => $colleague->id,
        ]);
        $this->assertDatabaseHas('ledger_entries', [
            'user_id' => $requester->id,
            'kind' => 'transfer',
            'from_bucket' => 'operating',
            'to_bucket' => 'reserve',
        ]);
    }

    public function test_the_requester_cannot_approve_their_own_move(): void
    {
        $requester = $this->openBook(CorporateEntity::Treasury, 'Ada Treasury');
        $approval = $this->requestMove($requester, '5000');

        $response = $this->actingAs($requester)->post(route('desk.approvals.approve', $approval));

        $response->assertForbidden();
        $this->assertSame(0, bccomp($this->amount($requester, 'operating'), '15000', 8));
        $this->assertDatabaseHas('transfer_approvals', [
            'id' => $approval->id,
            'status' => ApprovalStatus::Pending->value,
        ]);
    }

    public function test_another_entity_cannot_see_the_approval(): void
    {
        $requester = $this->openBook(CorporateEntity::Treasury, 'Ada Treasury');
        $outsider = User::factory()->create(['entity' => CorporateEntity::Personal]);
        $approval = $this->requestMove($requester, '5000');

        $response = $this->actingAs($outsider)->post(route('desk.approvals.approve', $approval));

        $response->assertNotFound();
        $this->assertSame(0, bccomp($this->amount($requester, 'operating'), '15000', 8));
    }

    public function test_a_guest_is_sent_to_sign_in(): void
    {
        $requester = $this->openBook(CorporateEntity::Treasury, 'Ada Treasury');
        $approval = $this->requestMove($requester, '5000');

        auth()->logout();

        $response = $this->post(route('desk.approvals.approve', $approval));

        $response->assertRedirect(route('login'));
    }

    public function test_a_colleague_can_decline_a_large_move(): void
    {
        $requester = $this->openBook(CorporateEntity::FamilyOffice, 'Ada Office');
        $colleague = User::factory()->create(['entity' => CorporateEntity::FamilyOffice]);
        $approval = $this->requestMove($requester, '5000');

        $response = $this->actingAs($colleague)->post(route('desk.approvals.decline', $approval));

        $response->assertRedirect(route('desk'));
        $response->assertSessionHas('status', 'You declined that move. The book is unchanged.');
        $this->assertSame(0, bccomp($this->amount($requester, 'operating'), '15000', 8));
        $this->assertDatabaseHas('transfer_approvals', [
            'id' => $approval->id,
            'status' => ApprovalStatus::Declined->value,
            'approver_id' => $colleague->id,
        ]);
        $this->assertDatabaseCount('ledger_entries', 0);
    }

    public function test_the_requester_can_cancel_a_waiting_move(): void
    {
        $requester = $this->openBook(CorporateEntity::Treasury, 'Ada Treasury');
        $approval = $this->requestMove($requester, '5000');

        $desk = $this->actingAs($requester)->get(route('desk'));
        $desk->assertOk();
        $desk->assertSee('Waiting for a second person');
        $desk->assertDontSee('Needs your approval');

        $response = $this->actingAs($requester)->post(route('desk.approvals.decline', $approval));

        $response->assertRedirect(route('desk'));
        $response->assertSessionHas('status', 'You cancelled that move. The book is unchanged.');
        $this->assertDatabaseHas('transfer_approvals', [
            'id' => $approval->id,
            'status' => ApprovalStatus::Declined->value,
            'approver_id' => null,
        ]);
    }

    public function test_approval_fails_when_the_account_no_longer_covers_the_move(): void
    {
        $requester = $this->openBook(CorporateEntity::Treasury, 'Ada Treasury');
        $colleague = User::factory()->create(['entity' => CorporateEntity::Treasury]);
        $first = $this->requestMove($requester, '10000');
        $second = $this->requestMove($requester, '10000');

        $this->actingAs($colleague)->post(route('desk.approvals.approve', $first))->assertRedirect(route('desk'));

        $response = $this->actingAs($colleague)->from(route('desk'))->post(route('desk.approvals.approve', $second));

        $response->assertRedirect(route('desk'));
        $response->assertSessionHasErrors([
            'amount' => 'The Operating account does not have enough USD for that move.',
        ]);
        $this->assertSame(0, bccomp($this->amount($requester, 'operating'), '5000', 8));
        $this->assertDatabaseHas('transfer_approvals', [
            'id' => $second->id,
            'status' => ApprovalStatus::Pending->value,
        ]);
    }

    private function openBook(CorporateEntity $entity, string $name): User
    {
        $user = User::factory()->create([
            'entity' => $entity,
            'name' => $name,
        ]);
        app(PreviewLedger::class)->open($user);

        return $user;
    }

    private function requestMove(User $requester, string $amount): TransferApproval
    {
        $this->actingAs($requester)->post(route('desk.transfer'), [
            'from' => 'operating',
            'to' => 'reserve',
            'amount' => $amount,
        ])->assertRedirect(route('desk'));

        $approval = $requester->transferApprovals()->latest('id')->first();
        $this->assertInstanceOf(TransferApproval::class, $approval);

        return $approval;
    }

    private function amount(User $user, string $bucket): string
    {
        return (string) $user->holdings()->where('bucket', $bucket)->value('amount');
    }
}
