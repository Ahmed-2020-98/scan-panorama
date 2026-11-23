<?php

namespace Tests\Feature;

use App\Enums\CaseFileType;
use App\Livewire\CaseSharePanel;
use App\Models\CaseFile;
use App\Models\MedicalCase;
use App\Models\User;
use App\Models\ViewerLink;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PatientShareTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_link_shows_ready_files_without_doctor_notes(): void
    {
        $case = MedicalCase::factory()->create(['notes_for_doctor' => 'ملاحظة سرية للطبيب', 'medical_notes' => 'تشخيص داخلي']);
        $case->patient->update(['phone' => '01012345678']);
        Storage::disk('local')->put('cases/p/report.pdf', '%PDF-1.4');
        $file = CaseFile::factory()->create(['medical_case_id' => $case->id, 'path' => 'cases/p/report.pdf', 'mime' => 'application/pdf', 'original_name' => 'report-ready.pdf']);
        $other = MedicalCase::factory()->create();

        $url = $case->patientShareUrl();
        $this->assertNotSame($case->fresh()->share_token, $case->fresh()->patient_share_token);

        $this->get($url)->assertOk()->assertSee('report-ready.pdf')->assertSee($case->patient->name)
            ->assertDontSee('ملاحظة سرية للطبيب')->assertDontSee('تشخيص داخلي')->assertDontSee('كود الطبيب');
        $this->get(route('patient-share.file', [$case->fresh()->patient_share_token, $file, 'download']))->assertOk();
        $this->get(route('patient-share.file', [$other->patientShareUrl() ? $other->fresh()->patient_share_token : '', $file, 'download']))->assertNotFound();
        $this->get(route('shared.file', [$case->fresh()->patient_share_token, $file, 'view']))->assertNotFound();
        $this->assertSame(0, $case->fresh()->open_count, 'patient visits must not count as the doctor opening the case');
    }

    public function test_whatsapp_link_targets_the_patient_number_with_the_patient_link(): void
    {
        $case = MedicalCase::factory()->create();
        $case->patient->update(['phone' => '01012345678']);

        $url = (string) $case->fresh()->patientWhatsappUrl();
        $this->assertStringStartsWith('https://wa.me/201012345678?text=', $url);
        $this->assertStringContainsString(rawurlencode($case->fresh()->patientShareUrl()), $url);
    }

    public function test_invalid_or_missing_phone_has_no_whatsapp_link(): void
    {
        $case = MedicalCase::factory()->create();
        foreach ([null, '0101', '010123', '01012345678999'] as $phone) {
            $case->patient->update(['phone' => $phone]);
            $this->assertNull($case->fresh()->patientWhatsappUrl(), (string) $phone);
        }
        $this->assertTrue(Phone::isMobile('+966 50 123 4567'));
    }

    public function test_revoking_or_regenerating_the_case_link_kills_the_patient_link(): void
    {
        $case = MedicalCase::factory()->create();
        $old = $case->patientShareUrl();

        $case->revokeShareLink();
        $this->get($old)->assertStatus(410)->assertDontSee('دخول الأطباء');

        $case->regenerateShareLink();
        $this->get($old)->assertNotFound();
        $this->get($case->fresh()->patientShareUrl())->assertOk();
    }

    public function test_share_panel_shows_patient_whatsapp_button(): void
    {
        $case = MedicalCase::factory()->create();
        $case->patient->update(['phone' => '01012345678']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CaseSharePanel::class, ['medicalCase' => $case])->assertSee('واتساب المريض')->call('markPatientWhatsapp');
        $this->assertDatabaseHas('activity_logs', ['action' => 'share.patient_whatsapp']);
    }

    public function test_patient_whatsapp_message_has_case_details_and_file_summary(): void
    {
        $case = MedicalCase::factory()->create();
        $case->patient->update(['phone' => '01012345678']);
        $case->branch->update(['address' => '12 شارع التسعين']);
        CaseFile::factory()->count(2)->create(['medical_case_id' => $case->id, 'type' => CaseFileType::Image]);
        CaseFile::factory()->create(['medical_case_id' => $case->id, 'type' => CaseFileType::Report]);
        CaseFile::factory()->create(['medical_case_id' => $case->id, 'type' => CaseFileType::Image, 'is_shared' => false]);

        $message = $case->fresh()->patientWhatsappMessage();

        $this->assertStringContainsString('كود الحالة: '.$case->case_code, $message);
        $this->assertStringContainsString('رقم الملف: '.$case->patient->file_number, $message);
        $this->assertStringContainsString('الطبيب: '.$case->doctor->display_name, $message);
        $this->assertStringContainsString('الفرع: '.$case->branch->name.' — 12 شارع التسعين', $message);
        $this->assertStringContainsString('الملفات: 1 تقارير، 2 صور', $message);
        $this->assertStringNotContainsString('DICOM', $message, 'no DICOM line without a DICOM file');
    }

    public function test_dicom_link_is_added_only_for_a_shared_ready_dicom_file(): void
    {
        $case = MedicalCase::factory()->create();
        $pending = CaseFile::factory()->create(['medical_case_id' => $case->id, 'type' => CaseFileType::Dicom, 'storage_status' => 'pending']);
        $this->assertStringNotContainsString('/dicom', $case->fresh()->patientWhatsappMessage());

        $pending->update(['storage_status' => 'ready']);
        $message = $case->fresh()->patientWhatsappMessage();
        $this->assertStringContainsString('ملفات DICOM', $message);
        $this->assertStringContainsString($case->fresh()->patientDicomUrl(), $message);
    }

    public function test_dicom_page_lists_only_dicom_files_with_viewers_and_follows_the_link_state(): void
    {
        $case = MedicalCase::factory()->create(['notes_for_doctor' => 'ملاحظة سرية للطبيب', 'medical_notes' => 'تشخيص داخلي']);
        $dicom = CaseFile::factory()->create(['medical_case_id' => $case->id, 'type' => CaseFileType::Dicom, 'original_name' => 'scan-dicom.zip', 'mime' => 'application/zip']);
        CaseFile::factory()->create(['medical_case_id' => $case->id, 'type' => CaseFileType::Image, 'original_name' => 'photo-only.png']);
        CaseFile::factory()->create(['medical_case_id' => $case->id, 'type' => CaseFileType::Dicom, 'original_name' => 'hidden-dicom.zip', 'is_shared' => false]);
        ViewerLink::create(['name' => 'RadiAnt Viewer', 'platform' => 'windows', 'url' => 'https://example.test/radiant', 'sort' => 1]);

        $url = $case->patientDicomUrl();
        $this->get($url)->assertOk()
            ->assertSee('scan-dicom.zip')->assertDontSee('photo-only.png')->assertDontSee('hidden-dicom.zip')
            ->assertSee('RadiAnt Viewer')
            ->assertSee(route('patient-share.file', [$case->fresh()->patient_share_token, $dicom, 'download']), false)
            ->assertDontSee('ملاحظة سرية للطبيب')->assertDontSee('تشخيص داخلي');

        $this->get(route('patient-share.dicom', str_repeat('a', 48)))->assertNotFound();
        $case->revokeShareLink();
        $this->get($url)->assertStatus(410);
    }

    public function test_share_panel_offers_the_dicom_link_only_when_there_is_dicom(): void
    {
        $case = MedicalCase::factory()->create();
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(CaseSharePanel::class, ['medicalCase' => $case])->assertDontSee('نسخ رابط DICOM');

        CaseFile::factory()->create(['medical_case_id' => $case->id, 'type' => CaseFileType::Dicom]);
        Livewire::test(CaseSharePanel::class, ['medicalCase' => $case->fresh()])->assertSee('نسخ رابط DICOM')->assertSee('معاينة DICOM');
    }
}
