<?php

namespace Tests\Unit\Enums;

use App\Enums\DocumentStatus;
use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class DocumentStatusTest extends TestCase
{
    public function test_exact_six_edges_match_approved_state_graph(): void
    {
        $allowed = [
            'draft:pending_approval',
            'pending_approval:approved',
            'pending_approval:rejected',
            'pending_approval:revision_required',
            'revision_required:resubmitted',
            'resubmitted:pending_approval',
        ];

        foreach (DocumentStatus::cases() as $from) {
            foreach (DocumentStatus::cases() as $to) {
                $edge = $from->value.':'.$to->value;
                $this->assertSame(in_array($edge, $allowed, true), $from->allowsTransitionTo($to), $edge);
            }
        }
        $this->assertTrue(DocumentStatus::Approved->isTerminal());
        $this->assertTrue(DocumentStatus::Rejected->isTerminal());
        $this->assertFalse(DocumentStatus::Resubmitted->isTerminal());
    }

    public function test_exact_three_user_roles_and_labels(): void
    {
        $this->assertSame(['administrator', 'kepala_cabang', 'pengirim'], array_column(UserRole::cases(), 'value'));
        $this->assertSame('Menunggu Persetujuan', DocumentStatus::PendingApproval->label());
        $this->assertSame('Dikirim Ulang', DocumentStatus::Resubmitted->label());
    }
}
