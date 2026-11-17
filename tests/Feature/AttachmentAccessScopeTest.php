<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Support\AttachmentAccess;
use PHPUnit\Framework\TestCase;

class AttachmentAccessScopeTest extends TestCase
{
    public function test_attachment_access_is_limited_to_the_accounts_assigned_scope(): void
    {
        $report = new Report(['school_name' => 'Alpha', 'district_id' => 10, 'province_id' => 1]);
        $otherSchool = new Report(['school_name' => 'Beta', 'district_id' => 11, 'province_id' => 2]);

        $school = new User(['role' => 'school', 'school_name' => 'Alpha']);
        $district = new User(['role' => 'district', 'district_id' => 10]);
        $province = new User(['role' => 'provincial', 'province_id' => 1]);
        $national = new User(['role' => 'national']);
        $admin = new User(['role' => 'admin']);

        $this->assertTrue(AttachmentAccess::canView($school, $report));
        $this->assertFalse(AttachmentAccess::canView($school, $otherSchool));
        $this->assertTrue(AttachmentAccess::canView($district, $report));
        $this->assertFalse(AttachmentAccess::canView($district, $otherSchool));
        $this->assertTrue(AttachmentAccess::canView($province, $report));
        $this->assertFalse(AttachmentAccess::canView($province, $otherSchool));
        $this->assertTrue(AttachmentAccess::canView($national, $otherSchool));
        $this->assertFalse(AttachmentAccess::canView($admin, $report));
        $this->assertFalse(AttachmentAccess::canView(new User(['role' => 'school']), $report));
    }
}
