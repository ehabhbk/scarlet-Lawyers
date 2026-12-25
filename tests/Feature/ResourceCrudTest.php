<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResourceCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBaseline();
        $this->actingAsRole('super-admin');
    }

    public function test_generic_resource_persists_all_configured_form_fields_on_create_and_update(): void
    {
        $payload = [
            'name' => 'موكل اختبار',
            'type' => 'individual',
            'code' => 'CLI-FORM-1',
            'national_id' => '29801010101010',
            'primary_phone' => '01000000001',
            'secondary_phone' => '01000000002',
            'email' => 'client@example.com',
            'contact_person' => 'مسؤول التواصل',
            'nationality' => 'مصري',
            'city' => 'القاهرة',
            'address' => 'شارع الاختبار',
            'notes' => 'ملاحظات الموكل',
        ];

        $created = $this->apiPost('/api/v1/clients', $payload);
        $created->assertCreated();
        foreach ($payload as $field => $value) {
            $created->assertJsonPath('data.' . $field, $value);
        }

        $id = $created->json('data.id');
        $updated = $this->apiPut('/api/v1/clients/' . $id, array_merge($payload, ['city' => 'الجيزة', 'notes' => 'تحديث الملاحظات']));
        $updated->assertOk();
        $updated->assertJsonPath('data.city', 'الجيزة');
        $updated->assertJsonPath('data.notes', 'تحديث الملاحظات');

        $this->apiDelete('/api/v1/clients/' . $id)->assertOk();
    }

    public function test_unique_validation_ignores_current_record_on_update(): void
    {
        $first = $this->apiPost('/api/v1/settings', ['key' => 'office.name', 'value' => 'SCARLET', 'group' => 'general', 'type' => 'string']);
        $first->assertCreated();
        $second = $this->apiPost('/api/v1/settings', ['key' => 'office.phone', 'value' => '123', 'group' => 'general', 'type' => 'string']);
        $second->assertCreated();

        $this->apiPut('/api/v1/settings/' . $second->json('data.id'), [
            'key' => 'office.phone', 'value' => '456', 'group' => 'contact', 'type' => 'string',
        ])->assertOk()->assertJsonPath('data.value', '456');
    }
}
