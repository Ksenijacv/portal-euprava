<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class ServiceRequestSeeder extends Seeder
{
    /**
     * Pravi zahteve tako da aplikacija ima smislen demo iz ugla svake uloge:
     *  - DEMO građanin (Ksenija) ima po jedan zahtev u svakom statusu,
     *  - DEMO službenik (Michael Johnson) ima i inbox (nedodeljeni SUBMITTED)
     *    i već obrađene zahteve ("Assigned to me"),
     *  - ostali korisnici daju obim podataka za statistiku.
     */
    public function run(): void
    {
        $services = Service::with('fields')->get()->values();

        $demoCitizen = User::where('email', 'ksenija@euprava.test')->first();
        $demoOfficer = User::where('email', 'officer@euprava.test')->first();

        $officers = User::where('role', 'OFFICER')->get();
        $otherCitizens = User::where('role', 'CITIZEN')
            ->where('id', '!=', optional($demoCitizen)->id)
            ->get();

        // 1) DEMO građanin: po jedan zahtev u SVAKOM statusu (svi prikazi + tok).
        $allStatuses = ['DRAFT', 'SUBMITTED', 'IN_REVIEW', 'APPROVED', 'REJECTED'];
        foreach ($allStatuses as $i => $status) {
            $service = $services[$i % $services->count()];
            $officerId = in_array($status, ['IN_REVIEW', 'APPROVED', 'REJECTED'], true)
                ? optional($demoOfficer)->id
                : null;
            $this->makeRequest($demoCitizen, $service, $status, $officerId);
        }

        // 2) INBOX službenika: nedodeljeni SUBMITTED zahtevi drugih građana.
        foreach ($otherCitizens->take(4) as $citizen) {
            $this->makeRequest($citizen, $services->random(), 'SUBMITTED', null);
        }

        // 3) "Assigned to me": zahtevi koje je DEMO službenik već obradio.
        $processed = ['IN_REVIEW', 'APPROVED', 'REJECTED'];
        foreach ($otherCitizens->take(5)->values() as $idx => $citizen) {
            $status = $processed[$idx % count($processed)];
            $this->makeRequest($citizen, $services->random(), $status, optional($demoOfficer)->id);
        }

        // 4) Ostatak — slučajna raspodela statusa za obim/statistiku.
        foreach ($otherCitizens as $citizen) {
            $service = $services->random();
            $status = $allStatuses[array_rand($allStatuses)];
            $officerId = in_array($status, ['IN_REVIEW', 'APPROVED', 'REJECTED'], true)
                ? $officers->random()->id
                : null;
            $this->makeRequest($citizen, $service, $status, $officerId);
        }
    }

    /**
     * Kreira jedan ServiceRequest sa popunjenom form_data mapom, prilogom i
     * statusom plaćanja u skladu sa servisom i statusom zahteva.
     */
    private function makeRequest(User $citizen, Service $service, string $status, ?int $officerId): void
    {
        $officerNote = null;
        if (in_array($status, ['IN_REVIEW', 'APPROVED', 'REJECTED'], true)) {
            $officerNote = $status === 'REJECTED'
                ? 'Nedostaju podaci ili dokumentacija.'
                : 'Zahtev je pregledan i evidentiran.';
        }

        // Form data se gradi iz definisanih polja servisa (dinamička forma).
        $formData = [];
        foreach ($service->fields as $field) {
            $formData[$field->key] = $this->fakeValueForField($field->data_type, $field->options);
        }

        // Prilog (ako servis to zahteva).
        $attachment = null;
        if ((bool) $service->requires_attachment) {
            $attachment = 'uploads/demo/attachment_' . $citizen->id . '_' . now()->timestamp . '.pdf';
        }

        // Plaćanje.
        $paymentStatus = 'NOT_REQUIRED';
        $paymentDate = null;
        if ((float) $service->fee > 0) {
            if ($status === 'APPROVED') {
                $paymentStatus = 'PAID';
                $paymentDate = now()->subDays(rand(0, 10));
            } else {
                $paymentStatus = 'NOT_PAID';
            }
        }

        ServiceRequest::factory()->create([
            'user_id' => $citizen->id,
            'service_id' => $service->id,
            'processed_by' => $officerId,
            'status' => $status,
            'citizen_note' => 'Molim obradu zahteva.',
            'officer_note' => $officerNote,
            'attachment' => $attachment,
            'form_data' => $formData,
            'payment_status' => $paymentStatus,
            'payment_date' => $paymentDate,
        ]);
    }

    private function fakeValueForField(string $dataType, $options)
    {
        return match ($dataType) {
            'STRING' => fake()->words(3, true),
            'NUMBER' => fake()->numberBetween(1, 5),
            'DATE' => fake()->dateTimeBetween('now', '+20 days')->format('Y-m-d'),
            'BOOLEAN' => fake()->boolean(),
            'SELECT' => is_array($options) && count($options) > 0 ? $options[array_rand($options)] : null,
            'FILE' => 'uploads/demo/file_' . now()->timestamp . '.pdf',
            default => null,
        };
    }
}
