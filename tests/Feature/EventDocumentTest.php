<?php

namespace Tests\Feature;

use App\Models\EventDocument;
use App\Models\ScheduledEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function createEventFinanceUser(): User
    {
        return User::factory()->create([
            'usertype' => 'admin',
            'roles' => ['event_finance'],
        ]);
    }

    public function test_event_finance_user_can_create_quotation_with_categories_and_incld_items(): void
    {
        $user = $this->createEventFinanceUser();
        $event = ScheduledEvent::create([
            'title' => 'Konser Akhir Tahun',
            'event_type' => 'Concert',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-20',
            'location' => 'Jakarta',
            'client_name' => 'PT Maju Bersama',
            'contract_amount' => 50000000,
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($user)->post(route('admin.documents.store'), [
            'scheduled_event_id' => $event->id,
            'type' => 'quotation',
            'document_number' => '001/STK/Q/XII/2026',
            'document_date' => '2026-12-17',
            'company_name' => 'PT Maju Bersama',
            'pic_name' => 'Ibu Rina',
            'event_name' => 'Konser Akhir Tahun',
            'loading_date_gr' => 'H-1 Event',
            'show_day' => '20 Desember 2026',
            'location' => 'Jakarta',
            'discount_amount' => 1000000,
            'ppn_percent' => 11,
            'dp_amount' => 0,
            'status' => 'draft',
            'notes_terms' => '50% DP',
            'bank_name' => 'BCA',
            'bank_account_name' => 'Sultan Syarief',
            'bank_account_number' => '4910469326',
            'city' => 'Jakarta',
            'signer_name' => 'Sultan Syarief',
            'signer_role' => 'Project Manager',
            'items' => [
                [
                    'row_type' => 'category',
                    'description' => 'PERALATAN',
                ],
                [
                    'row_type' => 'item',
                    'description' => 'Sound System 20.000 Watt',
                    'quantity' => 1,
                    'unit' => 'Paket',
                    'duration' => 1.5,
                    'duration_unit' => 'Hari',
                    'unit_price' => 20000000,
                    'is_included' => 0,
                ],
                [
                    'row_type' => 'subitem',
                    'description' => '- Mixer Audio 32 Channel',
                    'quantity' => 1,
                    'unit' => 'Unit',
                    'duration' => 1.5,
                    'duration_unit' => 'Hari',
                    'unit_price' => 500000,
                    'is_included' => 1,
                ],
            ],
        ]);

        $doc = EventDocument::where('document_number', '001/STK/Q/XII/2026')->first();
        $this->assertNotNull($doc);
        $response->assertRedirect(route('admin.documents.show', $doc->id));

        // 1 * 1.5 * 20,000,000 = 30,000,000; subitem is INCLD so 0
        $this->assertEquals(30000000, (float) $doc->subtotal);
        // After discount 1,000,000 = 29,000,000; PPN 11% = 3,190,000; Total = 32,190,000
        $this->assertEquals(3190000, (float) $doc->ppn_amount);
        $this->assertEquals(32190000, (float) $doc->total_amount);
        $this->assertCount(3, $doc->items);
    }

    public function test_quotation_can_be_converted_to_invoice_printed_and_exported(): void
    {
        $user = $this->createEventFinanceUser();

        $doc = EventDocument::create([
            'type' => 'quotation',
            'document_number' => '002/STK/Q/XII/2026',
            'document_date' => '2026-12-17',
            'company_name' => 'PT Klien Hebat',
            'event_name' => 'Corporate Gathering',
            'subtotal' => 10000000,
            'total_amount' => 10000000,
            'status' => 'approved',
            'created_by' => $user->id,
        ]);

        $doc->items()->create([
            'sort_order' => 1,
            'row_type' => 'item',
            'description' => 'Lighting Sistem',
            'quantity' => 1,
            'unit' => 'Paket',
            'duration' => 1,
            'duration_unit' => 'Hari',
            'unit_price' => 10000000,
            'is_included' => false,
            'subtotal' => 10000000,
        ]);

        $convertRes = $this->actingAs($user)->post(route('admin.documents.convert-invoice', $doc->id));
        $invoice = EventDocument::where('type', 'invoice')->first();
        $this->assertNotNull($invoice);
        $convertRes->assertRedirect(route('admin.documents.edit', $invoice->id));
        $this->assertEquals(10000000, (float) $invoice->total_amount);

        $printRes = $this->actingAs($user)->get(route('admin.documents.print', $invoice->id));
        $printRes->assertStatus(200);
        $printRes->assertSee('INVOICE');
        $printRes->assertSee('Lighting Sistem');

        $excelRes = $this->actingAs($user)->get(route('admin.documents.export-excel', $invoice->id));
        $excelRes->assertStatus(200);
        $excelRes->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
    }

    public function test_unauthorized_staff_cannot_access_documents(): void
    {
        $staff = User::factory()->create([
            'usertype' => 'karyawan',
            'roles' => ['kru'],
        ]);

        $res = $this->actingAs($staff)->get(route('admin.documents.index'));
        $res->assertRedirect();

        $contentAdmin = User::factory()->create([
            'usertype' => 'admin',
            'roles' => ['content'],
        ]);

        $res2 = $this->actingAs($contentAdmin)->get(route('admin.documents.index'));
        $res2->assertRedirect();
    }

    public function test_invoice_cannot_be_converted_again_to_invoice(): void
    {
        $user = $this->createEventFinanceUser();

        $invoice = EventDocument::create([
            'type' => 'invoice',
            'document_number' => '001/STK/INV/XII/2026',
            'document_date' => '2026-12-17',
            'company_name' => 'PT Klien',
            'event_name' => 'Event Test',
            'subtotal' => 1000000,
            'total_amount' => 1000000,
            'status' => 'draft',
            'created_by' => $user->id,
        ]);

        $res = $this->actingAs($user)->post(route('admin.documents.convert-invoice', $invoice->id));
        $res->assertRedirect();
        $res->assertSessionHas('error');
        $this->assertEquals(1, EventDocument::where('type', 'invoice')->count());
    }

    public function test_full_crud_lifecycle_index_create_show_edit_update_status_and_destroy(): void
    {
        $user = $this->createEventFinanceUser();

        // 1. Index & Create pages
        $this->actingAs($user)->get(route('admin.documents.index'))->assertStatus(200);
        $this->actingAs($user)->get(route('admin.documents.create', ['type' => 'invoice']))->assertStatus(200);

        // 2. Store without scheduled_event_id key
        $storeRes = $this->actingAs($user)->post(route('admin.documents.store'), [
            'type' => 'quotation',
            'document_number' => '010/STK/Q/XII/2026',
            'document_date' => '2026-12-17',
            'company_name' => 'PT Uji Coba',
            'event_name' => 'Event Uji Coba',
            'status' => 'draft',
            'items' => [
                [
                    'row_type' => 'item',
                    'description' => 'LED Screen',
                    'quantity' => 2,
                    'unit' => 'Unit',
                    'duration' => 1,
                    'duration_unit' => 'Hari',
                    'unit_price' => 5000000,
                    'is_included' => 0,
                ],
            ],
        ]);

        $doc = EventDocument::where('document_number', '010/STK/Q/XII/2026')->firstOrFail();
        $storeRes->assertRedirect(route('admin.documents.show', $doc->id));

        // 3. Show & Edit views render cleanly (including $selectedEvent check)
        $this->actingAs($user)->get(route('admin.documents.show', $doc->id))->assertStatus(200)->assertSee('LED Screen');
        $this->actingAs($user)->get(route('admin.documents.edit', $doc->id))->assertStatus(200)->assertSee('Simpan Perubahan Dokumen');

        // 4. Update document & items
        $updateRes = $this->actingAs($user)->put(route('admin.documents.update', $doc->id), [
            'type' => 'quotation',
            'document_number' => '010/STK/Q/XII/2026',
            'document_date' => '2026-12-18',
            'company_name' => 'PT Uji Coba Baru',
            'event_name' => 'Event Uji Coba Update',
            'status' => 'sent',
            'discount_amount' => 1000000,
            'ppn_percent' => 10,
            'dp_amount' => 2000000,
            'items' => [
                [
                    'row_type' => 'item',
                    'description' => 'LED Screen P3.9',
                    'quantity' => 1,
                    'unit' => 'Paket',
                    'duration' => 2,
                    'duration_unit' => 'Hari',
                    'unit_price' => 6000000,
                    'is_included' => 0,
                ],
            ],
        ]);
        $updateRes->assertRedirect(route('admin.documents.show', $doc->id));
        $doc->refresh();
        // 1*2*6,000,000 = 12,000,000 - 1,000,000 = 11,000,000 + 10% (1,100,000) = 12,100,000
        $this->assertEquals(12100000, (float) $doc->total_amount);

        // 5. Quick update status
        $this->actingAs($user)->patch(route('admin.documents.update-status', $doc->id), ['status' => 'approved'])->assertRedirect();
        $this->assertEquals('approved', $doc->fresh()->status);

        // 6. Filter index
        $this->actingAs($user)->get(route('admin.documents.index', ['type' => 'quotation', 'status' => 'approved', 'search' => '010/STK']))
            ->assertStatus(200)
            ->assertSee('010/STK/Q/XII/2026');

        // 7. Destroy cascades items
        $this->actingAs($user)->delete(route('admin.documents.destroy', $doc->id))->assertRedirect(route('admin.documents.index'));
        $this->assertDatabaseMissing('event_documents', ['id' => $doc->id]);
        $this->assertDatabaseMissing('event_document_items', ['event_document_id' => $doc->id]);
    }
}
