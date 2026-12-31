<?php

declare(strict_types=1);

namespace App\Modules\Partner\Tests\Unit;

use App\Modules\Partner\Actions\DeletePartnerDomainAction;
use App\Modules\Partner\Actions\RegisterPartnerDomainAction;
use App\Modules\Partner\Actions\SetPrimaryPartnerDomainAction;
use App\Modules\Partner\Actions\VerifyPartnerDomainDnsAction;
use App\Modules\Partner\Dtos\RegisterPartnerDomainDto;
use App\Modules\Partner\Enums\PartnerDomainStatus;
use App\Modules\Partner\Enums\PartnerDomainType;
use App\Modules\Partner\Exceptions\DomainAlreadyRegisteredException;
use App\Modules\Partner\Exceptions\DomainVerificationFailedException;
use App\Modules\Partner\Tests\PartnerTestCase;

class PartnerDomainManagementTest extends PartnerTestCase
{
    protected RegisterPartnerDomainAction $registerAction;

    protected VerifyPartnerDomainDnsAction $verifyAction;

    protected SetPrimaryPartnerDomainAction $setPrimaryAction;

    protected DeletePartnerDomainAction $deleteAction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registerAction = app(RegisterPartnerDomainAction::class);
        $this->verifyAction = app(VerifyPartnerDomainDnsAction::class);
        $this->setPrimaryAction = app(SetPrimaryPartnerDomainAction::class);
        $this->deleteAction = app(DeletePartnerDomainAction::class);
    }

    public function test_registers_platform_subdomain_as_auto_verified(): void
    {
        $partner = $this->createPartner();

        $dto = new RegisterPartnerDomainDto(
            partner_id: $partner->id,
            domain: 'techcorp.maccpro.com',
            type: PartnerDomainType::SUBDOMAIN,
            is_primary: true,
        );

        $domain = $this->registerAction->run($dto);

        $this->assertSame('techcorp.maccpro.com', $domain->domain);
        $this->assertSame(PartnerDomainType::SUBDOMAIN, $domain->type);
        $this->assertTrue($domain->is_primary);
        $this->assertSame(PartnerDomainStatus::ACTIVE, $domain->status);
        $this->assertSame('active', $domain->ssl_status);
        $this->assertTrue($domain->isVerified());
    }

    public function test_registers_custom_domain_as_pending_verification(): void
    {
        $partner = $this->createPartner();

        $dto = new RegisterPartnerDomainDto(
            partner_id: $partner->id,
            domain: 'portal.mybrand.com.bd',
            type: PartnerDomainType::CUSTOM_SUBDOMAIN,
        );

        $domain = $this->registerAction->run($dto);

        $this->assertSame('portal.mybrand.com.bd', $domain->domain);
        $this->assertSame(PartnerDomainStatus::PENDING_VERIFICATION, $domain->status);
        $this->assertSame('pending', $domain->ssl_status);
        $this->assertFalse($domain->isVerified());
        $this->assertNotNull($domain->dns_verification_token);
        $this->assertStringStartsWith('maccpro-verify-', $domain->dns_verification_token);
    }

    public function test_rejects_duplicate_domain_registration(): void
    {
        $partner1 = $this->createPartner();
        $partner2 = $this->createPartner();

        $dto1 = new RegisterPartnerDomainDto(
            partner_id: $partner1->id,
            domain: 'duplicate.partnerstore.com',
        );
        $this->registerAction->run($dto1);

        $dto2 = new RegisterPartnerDomainDto(
            partner_id: $partner2->id,
            domain: 'duplicate.partnerstore.com',
        );

        $this->expectException(DomainAlreadyRegisteredException::class);
        $this->registerAction->run($dto2);
    }

    public function test_verifies_custom_domain_with_valid_token(): void
    {
        $partner = $this->createPartner();

        $domain = $this->registerAction->run(new RegisterPartnerDomainDto(
            partner_id: $partner->id,
            domain: 'cloud.retailpro.com',
            type: PartnerDomainType::CUSTOM_SUBDOMAIN,
        ));

        $this->assertFalse($domain->isVerified());

        // Verify with matching token
        $verifiedDomain = $this->verifyAction->run(
            domainId: $domain->id,
            providedToken: $domain->dns_verification_token
        );

        $this->assertSame(PartnerDomainStatus::ACTIVE, $verifiedDomain->status);
        $this->assertSame('active', $verifiedDomain->ssl_status);
        $this->assertTrue($verifiedDomain->isVerified());
    }

    public function test_verification_fails_with_invalid_token(): void
    {
        $partner = $this->createPartner();

        $domain = $this->registerAction->run(new RegisterPartnerDomainDto(
            partner_id: $partner->id,
            domain: 'invalid.retailpro.com',
            type: PartnerDomainType::CUSTOM_SUBDOMAIN,
        ));

        $this->expectException(DomainVerificationFailedException::class);
        $this->verifyAction->run(
            domainId: $domain->id,
            providedToken: 'WRONG-TOKEN-123'
        );
    }

    public function test_sets_primary_domain_and_unsets_previous_primary(): void
    {
        $partner = $this->createPartner();

        $domain1 = $this->registerAction->run(new RegisterPartnerDomainDto(
            partner_id: $partner->id,
            domain: 'dom1.maccpro.com',
            type: PartnerDomainType::SUBDOMAIN,
            is_primary: true,
        ));

        $domain2 = $this->registerAction->run(new RegisterPartnerDomainDto(
            partner_id: $partner->id,
            domain: 'dom2.maccpro.com',
            type: PartnerDomainType::SUBDOMAIN,
            is_primary: false,
        ));

        $this->assertTrue($domain1->fresh()->is_primary);
        $this->assertFalse($domain2->fresh()->is_primary);

        // Switch primary to domain2
        $this->setPrimaryAction->run($partner->id, $domain2->id);

        $this->assertFalse($domain1->fresh()->is_primary);
        $this->assertTrue($domain2->fresh()->is_primary);
    }

    public function test_deletes_partner_domain(): void
    {
        $partner = $this->createPartner();

        $domain = $this->registerAction->run(new RegisterPartnerDomainDto(
            partner_id: $partner->id,
            domain: 'to-delete.maccpro.com',
        ));

        $deleted = $this->deleteAction->run($partner->id, $domain->id);
        $this->assertTrue($deleted);
        $this->assertSoftDeleted($domain);
        $this->assertTrue($domain->fresh()->trashed());
    }
}
