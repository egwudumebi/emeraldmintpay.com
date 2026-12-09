<?php

namespace Database\Seeders;

use App\ApplicationStatus;
use App\AuditAction;
use App\CorporateEntity;
use App\IdentityStatus;
use App\LegalPack;
use App\Models\AuditEvent;
use App\Models\User;
use App\Services\AuditLog;
use App\Services\PreviewLedger;
use App\StaffRole;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const PASSWORD = 'preview-pass';

    /**
     * Seed the application's database.
     */
    public function run(PreviewLedger $ledger): void
    {
        $ada = $this->user('Ada Treasury', 'ada.treasury@emeraldmint.test', CorporateEntity::Treasury);
        $this->openBook($ledger, $ada);
        $this->application($ada, ApplicationStatus::Pending);

        $bea = $this->user('Bea Treasury', 'bea.treasury@emeraldmint.test', CorporateEntity::Treasury);
        $this->openBook($ledger, $bea);
        $this->application($bea, ApplicationStatus::Pending);

        $nia = $this->user('Nia Client', 'nia.client@emeraldmint.test', CorporateEntity::Personal);
        $this->openBook($ledger, $nia);
        $this->application($nia, ApplicationStatus::Approved);
        $this->acceptIdentity($nia);
        if ($nia->live_cleared_at === null) {
            $nia->forceFill(['live_cleared_at' => now()])->save();
        }

        $leo = $this->user('Leo Client', 'leo.client@emeraldmint.test', CorporateEntity::Personal);
        $this->openBook($ledger, $leo);
        $this->application($leo, ApplicationStatus::Pending);

        $audit = app(AuditLog::class);
        if (AuditEvent::where('actor_id', $leo->id)->orWhere('subject_id', $leo->id)->doesntExist()) {
            $audit->record(
                $leo,
                $leo,
                AuditAction::TermsAccepted,
                'Accepted the terms, privacy rules, and fee schedule for '.LegalPack::VERSION.'.'
            );
            $audit->record(
                $leo,
                $leo,
                AuditAction::SampleLeft,
                'Opened institutional preview book and funded initial sandbox ledger balances.'
            );
        }

        $mina = $this->user('Mina Admin', 'mina.admin@emeraldmint.test', CorporateEntity::Institutional);
        $this->openBook($ledger, $mina);
        $mina->forceFill([
            'staff' => true,
            'staff_role' => StaffRole::Admin,
        ])->save();

        $rae = $this->user('Rae Review', 'rae.review@emeraldmint.test', CorporateEntity::Institutional);
        $this->openBook($ledger, $rae);
        $rae->forceFill([
            'staff' => true,
            'staff_role' => StaffRole::Reviewer,
        ])->save();

        $otto = $this->user('Otto Operate', 'otto.operate@emeraldmint.test', CorporateEntity::Institutional);
        $this->openBook($ledger, $otto);
        $otto->forceFill([
            'staff' => true,
            'staff_role' => StaffRole::Operator,
        ])->save();
    }

    private function user(string $name, string $email, CorporateEntity $entity): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->name = $name;
        $user->entity = $entity;
        $user->password = self::PASSWORD;
        $user->email_verified_at ??= now();
        $user->save();
        $user->acceptCurrentTerms();

        return $user;
    }

    private function openBook(PreviewLedger $ledger, User $user): void
    {
        if ($user->holdings()->doesntExist()) {
            $ledger->open($user);
        }
    }

    private function application(User $user, ApplicationStatus $status): void
    {
        $user->accountApplication()->firstOrCreate([], [
            'status' => $status,
            'reviewed_at' => $status === ApplicationStatus::Pending ? null : now(),
        ]);
    }

    private function acceptIdentity(User $user): void
    {
        $user->identityCheck()->firstOrCreate([], [
            'status' => IdentityStatus::Accepted,
            'legal_name' => $user->name,
            'country' => 'Portugal',
            'date_of_birth' => '1992-06-18',
            'reviewed_at' => now(),
        ]);
    }
}
