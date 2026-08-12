<?php

namespace Database\Seeders;

use App\Models\Admission;
use App\Models\AdmissionNote;
use App\Models\AntenatalVisit;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Consultation;
use App\Models\Delivery;
use App\Models\ImagingExam;
use App\Models\ImagingOrder;
use App\Models\Invoice;
use App\Models\LabTest;
use App\Models\LabOrder;
use App\Models\Medication;
use App\Models\Newborn;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * One-off demo/dev data populator: 30 staff across roles + 500 patients with
 * appointments, consultations, prescriptions, billing, admissions, lab/imaging
 * orders and maternity records spread across 2023-01-01 through end of 2026. Not
 * part of DatabaseSeeder's default chain — run explicitly with
 * `php artisan db:seed --class=DemoDataSeeder` on a dev/demo database only.
 */
class DemoDataSeeder extends Seeder
{
    private Carbon $rangeStart;

    private Carbon $rangeEnd;

    private Carbon $today;

    /** @var array<string, \Illuminate\Support\Collection> */
    private array $staffByRole = [];

    private array $beds = [];

    private array $services = [];

    private array $medications = [];

    private array $labTests = [];

    private array $imagingExams = [];

    /** @var array<int, array{id:int,sex:string,dob:?string,registered_at:Carbon}> */
    private array $patientInfo = [];

    private int $patientNumberCounter;

    private int $invoiceCounter;

    public function run(): void
    {
        $this->rangeStart = Carbon::create(2023, 1, 1, 8, 0, 0);
        $this->rangeEnd = Carbon::create(2026, 12, 31, 18, 0, 0);
        $this->today = Carbon::now();

        $this->info('Seeding 30 staff members...');
        $this->seedStaff();

        $this->beds = Bed::all()->all();
        $this->services = Service::all()->all();
        $this->medications = Medication::all()->all();
        $this->labTests = LabTest::all()->all();
        $this->imagingExams = ImagingExam::all()->all();

        $this->patientNumberCounter = (int) (Patient::withTrashed()->max('id') ?? 0);
        $this->invoiceCounter = (int) (Invoice::max('id') ?? 0);

        $this->info('Seeding 500 patients with clinical activity (this takes a few minutes)...');
        for ($i = 1; $i <= 500; $i++) {
            $this->seedPatientWithActivity();

            if ($i % 100 === 0) {
                $this->info("  ...{$i}/500 patients done");
            }
        }

        $this->info('Seeding admissions...');
        $this->seedAdmissions();

        $this->info('Seeding maternity records...');
        $this->seedMaternity();

        $this->info('Demo data seeding complete.');
    }

    private function info(string $message): void
    {
        if ($this->command) {
            $this->command->info($message);
        }
    }

    // ------------------------------------------------------------------
    // Staff
    // ------------------------------------------------------------------

    private function seedStaff(): void
    {
        $roleCounts = [
            'doctor' => 8,
            'nurse' => 10,
            'receptionist' => 3,
            'cashier' => 2,
            'pharmacist' => 2,
            'lab-technician' => 2,
            'imaging-technician' => 2,
            'manager' => 1,
        ];

        $firstNamesM = ['Jean', 'Paul', 'Pierre', 'Éric', 'Brice', 'Serge', 'Yves', 'Alain', 'Blaise', 'Hervé', 'Georges', 'Bertrand', 'Cyrille', 'Aristide', 'Franck', 'Landry', 'Achille', 'Emmanuel', 'Rodrigue', 'Guy'];
        $firstNamesF = ['Marie', 'Sandrine', 'Yvette', 'Aminatou', 'Solange', 'Clémence', 'Pauline', 'Judith', 'Béatrice', 'Odile', 'Larissa', 'Nadège', 'Estelle', 'Chantal', 'Prisca', 'Flore', 'Colette', 'Huguette', 'Rosine', 'Vivianne'];
        $lastNames = ['Mballa', 'Ndongo', 'Fotso', 'Nguemo', 'Tchoumi', 'Onana', 'Ateba', 'Bekono', 'Essomba', 'Abena', 'Ngo Bidjeck', 'Kamga', 'Tabi', 'Nkeng', 'Ekotto', 'Owona', 'Meka', 'Zang', 'Biya', 'Njoya', 'Talla', 'Song', 'Ayissi', 'Belinga', 'Manga'];

        $usedEmails = [];
        $staff = collect();

        foreach ($roleCounts as $role => $count) {
            for ($i = 0; $i < $count; $i++) {
                $sex = fake()->boolean() ? 'M' : 'F';
                $first = $sex === 'M' ? fake()->randomElement($firstNamesM) : fake()->randomElement($firstNamesF);
                $last = fake()->randomElement($lastNames);
                $name = ($role === 'doctor' ? 'Dr ' : '')."{$first} {$last}";

                $emailBase = strtolower(str_replace(' ', '.', $this->stripAccents("{$first}.{$last}")));
                $email = "{$emailBase}@cliniquess.cm";
                $suffix = 1;
                while (in_array($email, $usedEmails, true)) {
                    $email = "{$emailBase}{$suffix}@cliniquess.cm";
                    $suffix++;
                }
                $usedEmails[] = $email;

                $hiredAt = fake()->dateTimeBetween('2021-06-01', '2023-12-31');

                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $this->randomPhone(),
                    'password' => 'password',
                    'is_active' => true,
                ]);
                $user->forceFill(['created_at' => $hiredAt, 'updated_at' => $hiredAt])->save();
                $user->assignRole($role);

                $staff->push($user);
            }
        }

        // A few inactive accounts to exercise the activate/deactivate feature.
        $staff->random(3)->each(fn (User $u) => $u->update(['is_active' => false]));

        $this->staffByRole = [
            'doctor' => $staff->filter(fn ($u) => $u->hasRole('doctor'))->values(),
            'nurse' => $staff->filter(fn ($u) => $u->hasRole('nurse'))->values(),
            'receptionist' => $staff->filter(fn ($u) => $u->hasRole('receptionist'))->values(),
            'cashier' => $staff->filter(fn ($u) => $u->hasRole('cashier'))->values(),
            'pharmacist' => $staff->filter(fn ($u) => $u->hasRole('pharmacist'))->values(),
            'lab-technician' => $staff->filter(fn ($u) => $u->hasRole('lab-technician'))->values(),
            'imaging-technician' => $staff->filter(fn ($u) => $u->hasRole('imaging-technician'))->values(),
            'manager' => $staff->filter(fn ($u) => $u->hasRole('manager'))->values(),
            'front_desk' => $staff->filter(fn ($u) => $u->hasRole('receptionist') || $u->hasRole('cashier'))->values(),
        ];
    }

    private function stripAccents(string $value): string
    {
        $unwanted = ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', "'" => '', ' ' => '-'];

        return strtr($value, $unwanted);
    }

    private function randomPhone(): string
    {
        $second = fake()->randomElement(['5', '7', '8', '9']).fake()->numerify('#');

        return sprintf('+237 6%s %s %s', $second, fake()->numerify('###'), fake()->numerify('###'));
    }

    // ------------------------------------------------------------------
    // Patients + per-patient clinical activity
    // ------------------------------------------------------------------

    private function seedPatientWithActivity(): void
    {
        $patient = $this->createPatient();

        $registeredAt = Carbon::instance($patient->created_at);
        $doctors = $this->staffByRole['doctor'];

        $numAppointments = fake()->numberBetween(1, 4);
        $windowEnd = $this->today->copy()->subDays(1);

        for ($i = 0; $i < $numAppointments; $i++) {
            $doctor = $doctors->random();
            $scheduledAt = $registeredAt->greaterThanOrEqualTo($windowEnd)
                ? $registeredAt->copy()
                : Carbon::instance(fake()->dateTimeBetween($registeredAt, $windowEnd));

            $statusRoll = fake()->numberBetween(1, 100);
            $status = $statusRoll <= 75 ? 'completed' : ($statusRoll <= 90 ? 'cancelled' : 'no_show');

            $appointment = Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'scheduled_at' => $scheduledAt,
                'reason' => fake()->randomElement($this->complaints())['complaint'],
                'status' => $status,
                'created_by' => $this->staffByRole['front_desk']->random()->id,
            ]);

            if ($status === 'completed') {
                $this->seedConsultationActivity($patient, $appointment, $doctor, $scheduledAt);
            }
        }

        // Sprinkle a few upcoming appointments, spread across the rest of the demo
        // window (not just the next two weeks) so future dates aren't clustered.
        if (fake()->boolean(20)) {
            $future = Carbon::instance(fake()->dateTimeBetween($this->today, $this->rangeEnd))
                ->setTime(fake()->numberBetween(8, 16), fake()->randomElement([0, 15, 30, 45]));
            Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctors->random()->id,
                'scheduled_at' => $future,
                'reason' => fake()->randomElement($this->complaints())['complaint'],
                'status' => fake()->randomElement(['scheduled', 'confirmed']),
                'created_by' => $this->staffByRole['front_desk']->random()->id,
            ]);
        }

        $this->patientInfo[] = [
            'id' => $patient->id,
            'sex' => $patient->sex,
            'dob' => $patient->date_of_birth,
            'registered_at' => $registeredAt,
        ];
    }

    private function createPatient(): Patient
    {
        $firstNamesM = ['Jean', 'Paul', 'Pierre', 'Éric', 'Brice', 'Serge', 'Yves', 'Alain', 'Blaise', 'Hervé', 'Georges', 'Bertrand', 'Cyrille', 'Aristide', 'Franck', 'Landry', 'Achille', 'Emmanuel', 'Rodrigue', 'Guy', 'Junior', 'Armand', 'Christian', 'Willy', 'Modeste'];
        $firstNamesF = ['Marie', 'Sandrine', 'Yvette', 'Aminatou', 'Solange', 'Clémence', 'Pauline', 'Judith', 'Béatrice', 'Odile', 'Larissa', 'Nadège', 'Estelle', 'Chantal', 'Prisca', 'Flore', 'Colette', 'Huguette', 'Rosine', 'Vivianne', 'Carine', 'Aurelie', 'Divine', 'Merveille', 'Grace'];
        $lastNames = ['Mballa', 'Ndongo', 'Fotso', 'Nguemo', 'Tchoumi', 'Onana', 'Ateba', 'Bekono', 'Essomba', 'Abena', 'Kamga', 'Tabi', 'Nkeng', 'Ekotto', 'Owona', 'Meka', 'Zang', 'Biya', 'Njoya', 'Talla', 'Song', 'Ayissi', 'Belinga', 'Manga', 'Mvondo', 'Etoundi', 'Nana', 'Djeukam', 'Wandji', 'Tchana'];
        $quartiers = ['Bastos', 'Mvog-Mbi', 'Nlongkak', 'Mendong', 'Essos', 'Ngousso', 'Biyem-Assi', 'Etoudi', 'Nkolbisson', 'Mvan', 'Emombo', 'Tsinga', 'Ekounou', 'Odza', 'Nsam'];

        $sex = fake()->boolean() ? 'M' : 'F';
        $firstName = $sex === 'M' ? fake()->randomElement($firstNamesM) : fake()->randomElement($firstNamesF);
        $lastName = fake()->randomElement($lastNames);

        $registeredAt = fake()->dateTimeBetween($this->rangeStart, $this->today->copy()->subDays(3));
        $dob = fake()->dateTimeBetween('-92 years', $registeredAt);

        $this->patientNumberCounter++;
        $patientNumber = 'P-'.str_pad((string) $this->patientNumberCounter, 6, '0', STR_PAD_LEFT);

        $creator = fake()->boolean(70)
            ? $this->staffByRole['receptionist']->random()
            : $this->staffByRole['front_desk']->random();

        $patient = Patient::create([
            'patient_number' => $patientNumber,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'date_of_birth' => Carbon::instance($dob)->toDateString(),
            'sex' => $sex,
            'phone' => $this->randomPhone(),
            'email' => fake()->boolean(35) ? strtolower($this->stripAccents("{$firstName}.{$lastName}")).'@gmail.com' : null,
            'address' => fake()->randomElement($quartiers).', Yaoundé',
            'csu_number' => fake()->boolean(50) ? 'CSU-'.fake()->numerify('#########') : null,
            'cnps_number' => fake()->boolean(25) ? 'CNPS-'.fake()->numerify('#######') : null,
            'emergency_contact_name' => fake()->boolean(70) ? fake()->randomElement($firstNamesM + $firstNamesF).' '.fake()->randomElement($lastNames) : null,
            'emergency_contact_phone' => fake()->boolean(70) ? $this->randomPhone() : null,
            'allergies' => fake()->boolean(18) ? fake()->randomElement(['Allergie à la pénicilline', 'Allergie aux sulfamides', 'Allergie à l\'aspirine', 'Allergie cutanée (latex)', 'Aucune allergie connue']) : null,
            'medical_history' => fake()->boolean(30) ? fake()->randomElement(['Hypertendu(e) connu(e)', 'Diabétique type 2 connu(e)', 'Antécédent de paludisme grave', 'Drépanocytaire (AS)', 'Asthmatique connu(e)', 'Opéré(e) d\'appendicite en 2019']) : null,
            'created_by' => $creator->id,
        ]);

        $patient->forceFill(['created_at' => $registeredAt, 'updated_at' => $registeredAt])->save();

        return $patient;
    }

    // ------------------------------------------------------------------
    // Consultation, prescription, billing, lab/imaging per completed appointment
    // ------------------------------------------------------------------

    private function seedConsultationActivity(Patient $patient, Appointment $appointment, User $doctor, Carbon $visitDate): void
    {
        $pair = fake()->randomElement($this->complaints());
        $diagnosis = fake()->randomElement($pair['diagnoses']);
        $ageYears = $patient->date_of_birth ? Carbon::parse($patient->date_of_birth)->diffInYears($visitDate) : 30;
        $vitals = $this->vitalsForAge($ageYears);

        $consultation = Consultation::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointment->id,
            'visit_date' => $visitDate,
            'chief_complaint' => $pair['complaint'],
            'temperature_c' => $vitals['temperature_c'],
            'blood_pressure' => $vitals['blood_pressure'],
            'pulse_bpm' => $vitals['pulse_bpm'],
            'weight_kg' => $vitals['weight_kg'],
            'height_cm' => $vitals['height_cm'],
            'notes' => fake()->boolean(40) ? fake()->randomElement(['Patient soulagé après traitement précédent.', 'Recommandation de repos et hydratation.', 'Contrôle prévu si absence d\'amélioration.', 'Éducation thérapeutique donnée au patient.']) : null,
            'diagnosis' => $diagnosis,
            'status' => 'completed',
        ]);

        $appointment->update(['status' => 'completed']);

        $prescriptionItems = [];
        if (fake()->boolean(55)) {
            $prescriptionItems = $this->seedPrescription($patient, $consultation, $doctor, $visitDate);
        }

        if (fake()->boolean(88)) {
            $this->seedInvoice($patient, $consultation, $visitDate, ! empty($prescriptionItems));
        }

        if (fake()->boolean(15)) {
            $this->seedLabOrder($patient, $consultation, $doctor, $visitDate);
        }

        if (fake()->boolean(10)) {
            $this->seedImagingOrder($patient, $consultation, $doctor, $visitDate);
        }
    }

    private function seedPrescription(Patient $patient, Consultation $consultation, User $doctor, Carbon $visitDate): array
    {
        $isOld = $visitDate->lt($this->today->copy()->subDays(14));
        $statusRoll = fake()->numberBetween(1, 100);
        $status = $isOld
            ? ($statusRoll <= 80 ? 'dispensed' : ($statusRoll <= 92 ? 'partially_dispensed' : ($statusRoll <= 97 ? 'pending' : 'cancelled')))
            : ($statusRoll <= 40 ? 'dispensed' : ($statusRoll <= 60 ? 'partially_dispensed' : ($statusRoll <= 95 ? 'pending' : 'cancelled')));

        $prescription = Prescription::create([
            'patient_id' => $patient->id,
            'consultation_id' => $consultation->id,
            'prescribed_by' => $doctor->id,
            'status' => $status,
            'prescribed_at' => $visitDate,
            'notes' => fake()->boolean(20) ? 'À prendre après les repas.' : null,
        ]);

        $dosages = [
            '1 comprimé matin et soir pendant 5 jours',
            '1 gélule 3 fois par jour pendant 7 jours',
            '1 sachet dans 200ml d\'eau, 1 fois par jour pendant 3 jours',
            '1 ampoule en intramusculaire par jour pendant 3 jours',
            '1 comprimé au coucher pendant 10 jours',
            '2 comprimés par jour pendant 5 jours',
            '1 poche en perfusion lente',
        ];

        $items = [];
        $numItems = fake()->numberBetween(1, 3);
        $chosenMeds = fake()->randomElements($this->medications, min($numItems, count($this->medications)));

        foreach ($chosenMeds as $medication) {
            $qtyPrescribed = fake()->numberBetween(1, 3);
            $qtyDispensed = match ($status) {
                'dispensed' => $qtyPrescribed,
                'partially_dispensed' => fake()->numberBetween(1, max(1, $qtyPrescribed - 1)),
                default => 0,
            };

            $items[] = $prescription->items()->create([
                'medication_id' => $medication->id,
                'dosage' => fake()->randomElement($dosages),
                'quantity_prescribed' => $qtyPrescribed,
                'quantity_dispensed' => $qtyDispensed,
            ]);
        }

        return $items;
    }

    private function seedInvoice(Patient $patient, Consultation $consultation, Carbon $visitDate, bool $hadPrescription): void
    {
        $consultService = fake()->randomElement(array_filter($this->services, fn ($s) => $s->category === 'Consultation'));

        $items = [
            ['service_id' => $consultService->id, 'description' => $consultService->name, 'quantity' => 1, 'unit_price' => $consultService->price, 'total' => $consultService->price],
        ];

        if ($hadPrescription && fake()->boolean(60)) {
            $medFee = fake()->numberBetween(1, 4) * 1000;
            $items[] = ['service_id' => null, 'description' => 'Médicaments dispensés', 'quantity' => 1, 'unit_price' => $medFee, 'total' => $medFee];
        }

        $subtotal = array_sum(array_column($items, 'total'));
        $isOld = $visitDate->lt($this->today->copy()->subDays(30));
        $statusRoll = fake()->numberBetween(1, 100);
        $status = $isOld
            ? ($statusRoll <= 88 ? 'paid' : ($statusRoll <= 96 ? 'partial' : 'unpaid'))
            : ($statusRoll <= 55 ? 'paid' : ($statusRoll <= 80 ? 'partial' : 'unpaid'));

        $amountPaid = match ($status) {
            'paid' => $subtotal,
            'partial' => (int) round($subtotal * fake()->randomFloat(2, 0.3, 0.8)),
            default => 0,
        };

        $this->invoiceCounter++;
        $invoiceNumber = 'INV-'.$visitDate->format('Ymd').'-'.str_pad((string) $this->invoiceCounter, 5, '0', STR_PAD_LEFT);

        $invoice = Invoice::create([
            'invoice_number' => $invoiceNumber,
            'patient_id' => $patient->id,
            'consultation_id' => $consultation->id,
            'subtotal' => $subtotal,
            'discount' => 0,
            'total' => $subtotal,
            'amount_paid' => $amountPaid,
            'status' => $status,
            'created_by' => $this->staffByRole['front_desk']->random()->id,
        ]);
        $invoice->forceFill(['created_at' => $visitDate, 'updated_at' => $visitDate])->save();
        $invoice->items()->createMany($items);

        if ($amountPaid > 0) {
            $method = fake()->randomElement(['cash', 'cash', 'cash', 'mtn_momo', 'orange_money']);
            $invoice->payments()->create([
                'amount' => $amountPaid,
                'method' => $method,
                'reference' => $method === 'cash' ? null : strtoupper(fake()->bothify('??########')),
                'paid_at' => $visitDate->copy()->addHours(fake()->numberBetween(0, 6)),
                'received_by' => $this->staffByRole['cashier']->random()->id,
            ]);
        }
    }

    private function seedLabOrder(Patient $patient, Consultation $consultation, User $doctor, Carbon $visitDate): void
    {
        $labTech = $this->staffByRole['lab-technician']->random();
        $isCompleted = fake()->boolean(80);

        $order = LabOrder::create([
            'patient_id' => $patient->id,
            'consultation_id' => $consultation->id,
            'ordered_by' => $doctor->id,
            'status' => $isCompleted ? 'completed' : fake()->randomElement(['ordered', 'collected']),
            'ordered_at' => $visitDate,
            'collected_at' => $isCompleted || fake()->boolean(50) ? $visitDate->copy()->addHours(1) : null,
        ]);

        $tests = fake()->randomElements($this->labTests, min(fake()->numberBetween(1, 2), count($this->labTests)));
        foreach ($tests as $test) {
            $order->items()->create([
                'lab_test_id' => $test->id,
                'result_value' => $isCompleted ? $this->labResultValue($test->code) : null,
                'result_flag' => $isCompleted ? fake()->randomElement(['normal', 'normal', 'normal', 'abnormal']) : null,
                'result_notes' => $isCompleted && fake()->boolean(15) ? 'À corréler avec la clinique.' : null,
                'resulted_at' => $isCompleted ? $visitDate->copy()->addHours(fake()->numberBetween(2, 24)) : null,
                'resulted_by' => $isCompleted ? $labTech->id : null,
            ]);
        }
    }

    private function labResultValue(string $code): string
    {
        return match ($code) {
            'GLYC' => fake()->randomFloat(2, 0.65, 1.4).' g/L',
            'CREAT' => fake()->numberBetween(5, 15).' mg/L',
            'TRANSA' => fake()->numberBetween(4, 45).' UI/L',
            'VIH' => fake()->boolean(92) ? 'Négatif' : 'Positif',
            'GE' => fake()->boolean(75) ? 'Négatif' : 'Positif (+ à +++)',
            'BHCG' => fake()->boolean(70) ? 'Négatif' : 'Positif',
            'GROUPAGE' => fake()->randomElement(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-']),
            default => 'Résultat dans les normes',
        };
    }

    private function seedImagingOrder(Patient $patient, Consultation $consultation, User $doctor, Carbon $visitDate): void
    {
        $tech = $this->staffByRole['imaging-technician']->random();
        $isCompleted = fake()->boolean(75);

        $order = ImagingOrder::create([
            'patient_id' => $patient->id,
            'consultation_id' => $consultation->id,
            'ordered_by' => $doctor->id,
            'status' => $isCompleted ? 'completed' : 'ordered',
            'ordered_at' => $visitDate,
        ]);

        $exams = fake()->randomElements($this->imagingExams, min(fake()->numberBetween(1, 2), count($this->imagingExams)));
        foreach ($exams as $exam) {
            $order->items()->create([
                'report_text' => $isCompleted ? fake()->randomElement(['Examen sans anomalie décelable.', 'Aspect radiologique normal.', 'Légère anomalie sans caractère de gravité, à surveiller.', 'Résultats compatibles avec le tableau clinique.']) : null,
                'resulted_at' => $isCompleted ? $visitDate->copy()->addHours(fake()->numberBetween(3, 48)) : null,
                'resulted_by' => $isCompleted ? $tech->id : null,
                'imaging_exam_id' => $exam->id,
            ]);
        }
    }

    private function vitalsForAge(int $age): array
    {
        if ($age < 2) {
            [$weight, $height] = [fake()->randomFloat(1, 3, 12), fake()->numberBetween(50, 85)];
        } elseif ($age < 12) {
            [$weight, $height] = [fake()->randomFloat(1, 12, 40), fake()->numberBetween(85, 145)];
        } elseif ($age < 18) {
            [$weight, $height] = [fake()->randomFloat(1, 35, 65), fake()->numberBetween(140, 175)];
        } else {
            [$weight, $height] = [fake()->randomFloat(1, 45, 95), fake()->numberBetween(150, 185)];
        }

        return [
            'temperature_c' => fake()->randomFloat(1, 36.0, 39.4),
            'blood_pressure' => fake()->numberBetween(9, 15).'0/'.fake()->numberBetween(6, 9).'0',
            'pulse_bpm' => fake()->numberBetween(58, 112),
            'weight_kg' => $weight,
            'height_cm' => $height,
        ];
    }

    private function complaints(): array
    {
        return [
            ['complaint' => 'Fièvre et frissons', 'diagnoses' => ['Paludisme simple', 'Paludisme grave', 'Grippe']],
            ['complaint' => 'Toux et difficulté respiratoire', 'diagnoses' => ['Infection respiratoire aiguë', 'Bronchite', 'Asthme']],
            ['complaint' => 'Douleurs abdominales', 'diagnoses' => ['Gastro-entérite aiguë', 'Ulcère gastroduodénal', 'Parasitose intestinale']],
            ['complaint' => 'Maux de tête persistants', 'diagnoses' => ['Hypertension artérielle', 'Migraine', 'Paludisme simple']],
            ['complaint' => 'Douleurs urinaires', 'diagnoses' => ['Infection urinaire', 'Lithiase urinaire (suspicion)']],
            ['complaint' => 'Fatigue et pâleur', 'diagnoses' => ['Anémie', 'Anémie falciforme (drépanocytose)', 'VIH (suivi)']],
            ['complaint' => 'Douleurs articulaires', 'diagnoses' => ['Rhumatisme', 'Lombalgie', 'Arthrose']],
            ['complaint' => 'Éruption cutanée', 'diagnoses' => ['Dermatose', 'Allergie cutanée']],
            ['complaint' => 'Contrôle de routine', 'diagnoses' => ['Diabète type 2', 'Hypertension artérielle', 'Bilan de santé normal']],
            ['complaint' => 'Douleur oculaire et rougeur', 'diagnoses' => ['Conjonctivite']],
            ['complaint' => 'Douleur auriculaire', 'diagnoses' => ['Otite moyenne aiguë']],
            ['complaint' => 'Traumatisme suite à accident', 'diagnoses' => ['Fracture', 'Entorse', 'Plaie superficielle']],
            ['complaint' => 'Mal de gorge', 'diagnoses' => ['Angine', 'Pharyngite']],
            ['complaint' => 'Toux chronique', 'diagnoses' => ['Tuberculose pulmonaire (suspicion)', 'Bronchite chronique']],
        ];
    }

    // ------------------------------------------------------------------
    // Admissions (subset)
    // ------------------------------------------------------------------

    private function seedAdmissions(): void
    {
        $reasons = [
            ['reason' => 'Surveillance post-paludisme grave', 'diagnosis' => 'Paludisme grave'],
            ['reason' => 'Réhydratation intraveineuse', 'diagnosis' => 'Gastro-entérite aiguë sévère'],
            ['reason' => 'Observation post-traumatique', 'diagnosis' => 'Traumatisme crânien léger'],
            ['reason' => 'Prise en charge hypertension sévère', 'diagnosis' => 'Hypertension artérielle sévère'],
            ['reason' => 'Suivi grossesse à risque', 'diagnosis' => 'Grossesse à risque (HTA gravidique)'],
            ['reason' => 'Prise en charge crise drépanocytaire', 'diagnosis' => 'Crise vaso-occlusive drépanocytaire'],
            ['reason' => 'Suites opératoires', 'diagnosis' => 'Post-opératoire appendicectomie'],
        ];
        $noteTexts = ['Patient stable, constantes normales.', 'Perfusion posée, tolérance correcte.', 'Douleur légère signalée, antalgique administré.', 'Amélioration clinique observée.', 'Aucune complication notée durant la garde.', 'Reprise progressive de l\'alimentation.'];

        $sample = fake()->randomElements($this->patientInfo, min(45, count($this->patientInfo)));
        $activeCount = 0;

        foreach ($sample as $info) {
            $doctor = $this->staffByRole['doctor']->random();
            $windowEnd = $this->today->copy()->subDays(2);
            $admittedAt = $info['registered_at']->greaterThanOrEqualTo($windowEnd)
                ? $info['registered_at']->copy()
                : Carbon::instance(fake()->dateTimeBetween($info['registered_at'], $windowEnd));

            $pair = fake()->randomElement($reasons);
            $isActive = $activeCount < 6 && $admittedAt->gt($this->today->copy()->subDays(5)) && fake()->boolean(40);

            $bed = fake()->randomElement($this->beds);

            $admission = Admission::create([
                'patient_id' => $info['id'],
                'bed_id' => $bed->id,
                'admitting_doctor_id' => $doctor->id,
                'reason' => $pair['reason'],
                'diagnosis' => $pair['diagnosis'],
                'status' => $isActive ? 'active' : 'discharged',
                'admitted_at' => $admittedAt,
                'discharged_at' => $isActive ? null : $admittedAt->copy()->addDays(fake()->numberBetween(1, 12)),
                'discharge_summary' => $isActive ? null : 'Évolution favorable, sortie autorisée. '.fake()->randomElement(['Traitement de sortie prescrit.', 'Contrôle en consultation externe recommandé.']),
                'created_by' => $doctor->id,
            ]);

            if ($isActive) {
                $bed->update(['status' => 'occupied']);
                $activeCount++;
            }

            $numNotes = fake()->numberBetween(1, 3);
            for ($i = 0; $i < $numNotes; $i++) {
                $author = fake()->boolean(70) ? $this->staffByRole['nurse']->random() : $doctor;
                AdmissionNote::create([
                    'admission_id' => $admission->id,
                    'author_id' => $author->id,
                    'note' => fake()->randomElement($noteTexts),
                ]);
            }
        }
    }

    // ------------------------------------------------------------------
    // Maternity (subset of female patients)
    // ------------------------------------------------------------------

    private function seedMaternity(): void
    {
        $eligible = array_values(array_filter($this->patientInfo, function ($info) {
            if ($info['sex'] !== 'F' || ! $info['dob']) {
                return false;
            }
            $age = Carbon::parse($info['dob'])->diffInYears($this->today);

            return $age >= 15 && $age <= 45;
        }));

        $sample = fake()->randomElements($eligible, min(220, count($eligible)));
        $deliveryComplications = [null, null, null, null, 'Hémorragie post-partum modérée', 'Pré-éclampsie', 'Rupture prématurée des membranes', 'Souffrance fœtale aiguë'];

        foreach ($sample as $info) {
            $windowEnd = $this->today->copy()->subDays(1);
            $start = $info['registered_at']->greaterThanOrEqualTo($windowEnd)
                ? $info['registered_at']->copy()
                : Carbon::instance(fake()->dateTimeBetween($info['registered_at'], $windowEnd));

            $numVisits = fake()->numberBetween(1, 4);
            $gestAge = fake()->numberBetween(8, 14);
            $visitDate = $start->copy();
            $lastVisitDate = null;
            $recorder = fake()->boolean(60) ? $this->staffByRole['nurse']->random() : $this->staffByRole['doctor']->random();

            for ($v = 0; $v < $numVisits; $v++) {
                if ($visitDate->gt($this->today)) {
                    break;
                }
                AntenatalVisit::create([
                    'patient_id' => $info['id'],
                    'visit_date' => $visitDate->toDateString(),
                    'gestational_age_weeks' => min($gestAge, 41),
                    'weight_kg' => fake()->randomFloat(1, 55, 85),
                    'blood_pressure' => fake()->numberBetween(9, 14).'0/'.fake()->numberBetween(6, 9).'0',
                    'fundal_height_cm' => $gestAge > 20 ? fake()->randomFloat(1, 18, 36) : null,
                    'fetal_heartbeat' => $gestAge > 12 ? fake()->randomElement(['present', 'present', 'present', 'not_checked']) : 'not_checked',
                    'next_visit_date' => $visitDate->copy()->addWeeks(4)->toDateString(),
                    'notes' => fake()->boolean(15) ? 'Grossesse évolutive, pas de signe de danger.' : null,
                    'recorded_by' => $recorder->id,
                ]);

                $lastVisitDate = $visitDate->copy();
                $gestAge += fake()->numberBetween(4, 6);
                $visitDate = $visitDate->copy()->addWeeks(fake()->numberBetween(4, 6));
            }

            // Roughly half of followed pregnancies go on to a recorded delivery, timed a
            // few weeks to a few months after the last logged antenatal visit — kept only
            // when that date has actually passed, so deliveries land throughout the demo
            // window instead of clumping on "today" (decoupled from the antenatal visit
            // count/gestational-age math above, which rarely reaches full term on its own).
            $deliveryDate = $lastVisitDate?->copy()->addWeeks(fake()->numberBetween(2, 16));
            if ($lastVisitDate && fake()->boolean(45) && $deliveryDate->lessThan($this->today)) {
                $doctor = $this->staffByRole['doctor']->random();

                $outcomeRoll = fake()->numberBetween(1, 100);
                $outcome = $outcomeRoll <= 92 ? 'live_birth' : ($outcomeRoll <= 97 ? 'stillbirth' : 'miscarriage');

                $delivery = Delivery::create([
                    'patient_id' => $info['id'],
                    'admission_id' => null,
                    'delivery_date' => $deliveryDate,
                    'mode' => fake()->randomElement(['vaginal', 'vaginal', 'vaginal', 'c_section', 'assisted']),
                    'outcome' => $outcome,
                    'complications' => fake()->randomElement($deliveryComplications),
                    'attended_by' => $doctor->id,
                    'notes' => fake()->boolean(20) ? 'Accouchement suivi sans complication majeure.' : null,
                    'created_by' => $doctor->id,
                ]);

                if ($outcome === 'live_birth') {
                    $numNewborns = fake()->boolean(3) ? 2 : 1;
                    for ($n = 0; $n < $numNewborns; $n++) {
                        Newborn::create([
                            'delivery_id' => $delivery->id,
                            'first_name' => fake()->boolean(50) ? null : fake()->firstName(),
                            'sex' => fake()->randomElement(['male', 'female']),
                            'birth_weight_grams' => fake()->numberBetween(2400, 4300),
                            'apgar_score_1min' => fake()->numberBetween(6, 10),
                            'apgar_score_5min' => fake()->numberBetween(8, 10),
                            'status' => fake()->boolean(97) ? 'alive' : 'deceased',
                        ]);
                    }
                }
            }
        }

        // A handful of deliveries dated this month, so the dashboard KPI isn't zero.
        $recentSample = fake()->randomElements($eligible, min(4, count($eligible)));
        foreach ($recentSample as $info) {
            $doctor = $this->staffByRole['doctor']->random();
            $deliveryDate = $this->today->copy()->subDays(fake()->numberBetween(0, min(7, $this->today->day - 1)));

            $delivery = Delivery::create([
                'patient_id' => $info['id'],
                'admission_id' => null,
                'delivery_date' => $deliveryDate,
                'mode' => fake()->randomElement(['vaginal', 'vaginal', 'c_section']),
                'outcome' => 'live_birth',
                'complications' => null,
                'attended_by' => $doctor->id,
                'notes' => null,
                'created_by' => $doctor->id,
            ]);

            Newborn::create([
                'delivery_id' => $delivery->id,
                'first_name' => null,
                'sex' => fake()->randomElement(['male', 'female']),
                'birth_weight_grams' => fake()->numberBetween(2600, 4100),
                'apgar_score_1min' => fake()->numberBetween(7, 10),
                'apgar_score_5min' => fake()->numberBetween(8, 10),
                'status' => 'alive',
            ]);
        }
    }
}
