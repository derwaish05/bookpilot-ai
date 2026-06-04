<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Healthcare demo data seeder for BookPilot AI.
 * Inserts realistic doctors, departments, services, patients, and appointments.
 */
class BPAI_Demo_Seeder {

    /** @var BPAI_Database */
    private $db;

    /** @var wpdb */
    private $wpdb;

    /** Maps category name → id */
    private $cat_ids = array();

    /** Maps service name → id */
    private $svc_ids = array();

    /** Maps timeslot template name → id */
    private $tpl_ids = array();

    /** Maps staff name → id */
    private $staff_ids = array();

    /** Maps patient email → customer id */
    private $patient_ids = array();

    /** Collected log messages */
    private $log = array();

    public function __construct() {
        global $wpdb;
        $this->db   = new BPAI_Database();
        $this->wpdb = $wpdb;
    }

    /**
     * Run the full seeder.
     *
     * @return array { success: bool, log: string[] }
     */
    public function run() {
        try {
            $this->seed_categories();
            $this->seed_services();
            $this->seed_timeslot_templates();
            $this->seed_staff();
            $this->seed_patients();
            $this->seed_bookings();
            return array( 'success' => true, 'log' => $this->log );
        } catch ( Exception $e ) {
            $this->log[] = '❌ Fatal: ' . $e->getMessage();
            return array( 'success' => false, 'log' => $this->log );
        }
    }

    // =========================================================================
    // CATEGORIES (Departments)
    // =========================================================================

    private function seed_categories() {
        $departments = array(
            array( 'name' => 'Cardiology',        'type' => 'both', 'color' => '#e74c3c', 'description' => 'Heart and cardiovascular system' ),
            array( 'name' => 'Dermatology',        'type' => 'both', 'color' => '#e67e22', 'description' => 'Skin, hair and nail conditions' ),
            array( 'name' => 'Orthopedics',        'type' => 'both', 'color' => '#3858e9', 'description' => 'Bones, joints and musculoskeletal system' ),
            array( 'name' => 'Neurology',          'type' => 'both', 'color' => '#9b59b6', 'description' => 'Brain, spine and nervous system' ),
            array( 'name' => 'General Practice',   'type' => 'both', 'color' => '#27ae60', 'description' => 'Primary care and general medicine' ),
            array( 'name' => 'Pediatrics',         'type' => 'both', 'color' => '#f39c12', 'description' => 'Children\'s health and development' ),
            array( 'name' => 'Ophthalmology',      'type' => 'both', 'color' => '#1abc9c', 'description' => 'Eye care and vision' ),
            array( 'name' => 'ENT',                'type' => 'both', 'color' => '#2ecc71', 'description' => 'Ear, nose and throat' ),
        );

        foreach ( $departments as $dept ) {
            $id = $this->db->create_category( $dept );
            if ( $id ) {
                $this->cat_ids[ $dept['name'] ] = $id;
                $this->log[] = "✅ Department created: {$dept['name']} (ID: $id)";
            }
        }
    }

    // =========================================================================
    // SERVICES
    // =========================================================================

    private function seed_services() {
        $services = array(
            // Cardiology
            array( 'name' => 'Cardiology Consultation',  'category' => 'Cardiology',      'duration' => 60,  'price' => 150.00, 'color' => '#e74c3c', 'description' => 'Comprehensive evaluation of heart health, risk factors, and personalised treatment plan.' ),
            array( 'name' => 'ECG / Electrocardiogram',  'category' => 'Cardiology',      'duration' => 30,  'price' => 80.00,  'color' => '#c0392b', 'description' => 'Non-invasive test recording the electrical activity of the heart.' ),
            array( 'name' => 'Echocardiography',          'category' => 'Cardiology',      'duration' => 45,  'price' => 220.00, 'color' => '#e74c3c', 'description' => 'Ultrasound imaging of the heart to assess structure and function.' ),
            // Dermatology
            array( 'name' => 'Dermatology Consultation', 'category' => 'Dermatology',     'duration' => 45,  'price' => 120.00, 'color' => '#e67e22', 'description' => 'Full skin assessment and personalised treatment recommendations.' ),
            array( 'name' => 'Skin Biopsy',               'category' => 'Dermatology',     'duration' => 30,  'price' => 260.00, 'color' => '#d35400', 'description' => 'Minor surgical procedure to remove a small skin sample for lab analysis.' ),
            array( 'name' => 'Acne & Rosacea Treatment', 'category' => 'Dermatology',     'duration' => 30,  'price' => 95.00,  'color' => '#e67e22', 'description' => 'Targeted treatment for acne, rosacea, and related skin conditions.' ),
            // Orthopedics
            array( 'name' => 'Orthopedic Consultation',  'category' => 'Orthopedics',     'duration' => 60,  'price' => 140.00, 'color' => '#3858e9', 'description' => 'Evaluation of joint, bone, and muscle injuries or conditions.' ),
            array( 'name' => 'X-Ray Imaging',             'category' => 'Orthopedics',     'duration' => 20,  'price' => 75.00,  'color' => '#2980b9', 'description' => 'Digital X-ray for fractures, dislocations, and bone conditions.' ),
            array( 'name' => 'Physical Therapy Session',  'category' => 'Orthopedics',     'duration' => 45,  'price' => 110.00, 'color' => '#3858e9', 'description' => 'Guided rehabilitation exercises to restore strength and mobility.' ),
            // Neurology
            array( 'name' => 'Neurology Consultation',   'category' => 'Neurology',       'duration' => 60,  'price' => 180.00, 'color' => '#9b59b6', 'description' => 'Diagnosis and management of neurological disorders including headaches, epilepsy and MS.' ),
            array( 'name' => 'EEG Test',                  'category' => 'Neurology',       'duration' => 60,  'price' => 230.00, 'color' => '#8e44ad', 'description' => 'Records brain wave activity to diagnose epilepsy and other brain disorders.' ),
            array( 'name' => 'MRI Scan',                  'category' => 'Neurology',       'duration' => 45,  'price' => 380.00, 'color' => '#9b59b6', 'description' => 'High-resolution magnetic resonance imaging of the brain and spine.' ),
            // General Practice
            array( 'name' => 'General Health Checkup',   'category' => 'General Practice','duration' => 30,  'price' => 75.00,  'color' => '#27ae60', 'description' => 'Full annual health check including vitals, BMI, and lifestyle assessment.' ),
            array( 'name' => 'Blood Test & Analysis',     'category' => 'General Practice','duration' => 15,  'price' => 55.00,  'color' => '#2ecc71', 'description' => 'Comprehensive blood panel covering CBC, lipids, thyroid, and glucose.' ),
            array( 'name' => 'Vaccination',               'category' => 'General Practice','duration' => 15,  'price' => 65.00,  'color' => '#27ae60', 'description' => 'Routine and travel vaccinations with documentation.' ),
            // Pediatrics
            array( 'name' => 'Pediatric Consultation',   'category' => 'Pediatrics',      'duration' => 45,  'price' => 115.00, 'color' => '#f39c12', 'description' => 'Child health assessment covering growth, development, and wellness.' ),
            array( 'name' => 'Child Vaccination Program','category' => 'Pediatrics',      'duration' => 30,  'price' => 85.00,  'color' => '#e67e22', 'description' => 'Immunisation schedule for infants, toddlers, and school-age children.' ),
            // Ophthalmology
            array( 'name' => 'Eye Examination',           'category' => 'Ophthalmology',   'duration' => 45,  'price' => 100.00, 'color' => '#1abc9c', 'description' => 'Comprehensive vision and eye health examination.' ),
            // ENT
            array( 'name' => 'ENT Consultation',          'category' => 'ENT',             'duration' => 45,  'price' => 130.00, 'color' => '#2ecc71', 'description' => 'Assessment of ear, nose and throat conditions including hearing loss and sinusitis.' ),
        );

        foreach ( $services as $svc ) {
            $cat_id = $this->cat_ids[ $svc['category'] ] ?? null;
            $id = $this->db->create_service( array(
                'name'        => $svc['name'],
                'description' => $svc['description'],
                'duration'    => $svc['duration'],
                'price'       => $svc['price'],
                'capacity'    => 1,
                'color'       => $svc['color'],
                'status'      => 'active',
                'category_id' => $cat_id,
            ) );
            if ( $id ) {
                $this->svc_ids[ $svc['name'] ] = $id;
                $this->log[] = "✅ Service created: {$svc['name']} (ID: $id)";
            }
        }
    }

    // =========================================================================
    // TIMESLOT TEMPLATES
    // =========================================================================

    private function seed_timeslot_templates() {
        $templates = array(
            array(
                'name'          => 'Morning Clinic',
                'days'          => '[1,2,3,4,5]',
                'start_time'    => '08:00:00',
                'end_time'      => '13:00:00',
                'slot_duration' => 30,
            ),
            array(
                'name'          => 'Afternoon Clinic',
                'days'          => '[1,2,3,4,5]',
                'start_time'    => '13:00:00',
                'end_time'      => '18:00:00',
                'slot_duration' => 30,
            ),
            array(
                'name'          => 'Full Day Clinic',
                'days'          => '[1,2,3,4,5]',
                'start_time'    => '09:00:00',
                'end_time'      => '17:00:00',
                'slot_duration' => 60,
            ),
            array(
                'name'          => 'Saturday Morning',
                'days'          => '[6]',
                'start_time'    => '09:00:00',
                'end_time'      => '13:00:00',
                'slot_duration' => 30,
            ),
        );

        foreach ( $templates as $tpl ) {
            $result = $this->wpdb->insert(
                $this->wpdb->prefix . 'bpai_timeslot_templates',
                $tpl
            );
            if ( $result ) {
                $id = $this->wpdb->insert_id;
                $this->tpl_ids[ $tpl['name'] ] = $id;
                $this->log[] = "✅ Timeslot template: {$tpl['name']} (ID: $id)";
            }
        }
    }

    // =========================================================================
    // STAFF (Doctors)
    // =========================================================================

    private function seed_staff() {
        $doctors = array(
            array(
                'name'     => 'Dr. Sarah Mitchell',
                'email'    => 'sarah.mitchell@healthclinic.demo',
                'phone'    => '+1 (555) 201-0001',
                'bio'      => 'Board-certified cardiologist with 15 years of experience specialising in preventive cardiology, heart failure management, and interventional procedures.',
                'status'   => 'active',
                'category' => 'Cardiology',
                'template' => 'Full Day Clinic',
                'services' => array( 'Cardiology Consultation', 'ECG / Electrocardiogram', 'Echocardiography' ),
                'photo'    => 'https://i.pravatar.cc/150?img=47',
            ),
            array(
                'name'     => 'Dr. James Chen',
                'email'    => 'james.chen@healthclinic.demo',
                'phone'    => '+1 (555) 201-0002',
                'bio'      => 'Cardiologist specialising in electrophysiology and cardiac imaging with expertise in treating arrhythmias and complex heart conditions.',
                'status'   => 'active',
                'category' => 'Cardiology',
                'template' => 'Morning Clinic',
                'services' => array( 'Cardiology Consultation', 'ECG / Electrocardiogram', 'Echocardiography' ),
                'photo'    => 'https://i.pravatar.cc/150?img=68',
            ),
            array(
                'name'     => 'Dr. Emily Rodriguez',
                'email'    => 'emily.rodriguez@healthclinic.demo',
                'phone'    => '+1 (555) 201-0003',
                'bio'      => 'Dermatologist and cosmetic skin specialist with a focus on acne, psoriasis, eczema, and skin cancer screening.',
                'status'   => 'active',
                'category' => 'Dermatology',
                'template' => 'Full Day Clinic',
                'services' => array( 'Dermatology Consultation', 'Skin Biopsy', 'Acne & Rosacea Treatment' ),
                'photo'    => 'https://i.pravatar.cc/150?img=56',
            ),
            array(
                'name'     => 'Dr. Michael Thompson',
                'email'    => 'michael.thompson@healthclinic.demo',
                'phone'    => '+1 (555) 201-0004',
                'bio'      => 'Orthopedic surgeon with subspecialty training in sports medicine, knee reconstruction, and minimally invasive joint replacement.',
                'status'   => 'active',
                'category' => 'Orthopedics',
                'template' => 'Morning Clinic',
                'services' => array( 'Orthopedic Consultation', 'X-Ray Imaging', 'Physical Therapy Session' ),
                'photo'    => 'https://i.pravatar.cc/150?img=15',
            ),
            array(
                'name'     => 'Dr. Lisa Anderson',
                'email'    => 'lisa.anderson@healthclinic.demo',
                'phone'    => '+1 (555) 201-0005',
                'bio'      => 'Neurologist specialising in headache disorders, multiple sclerosis, and movement disorders. Published researcher in neurodegenerative diseases.',
                'status'   => 'active',
                'category' => 'Neurology',
                'template' => 'Afternoon Clinic',
                'services' => array( 'Neurology Consultation', 'EEG Test', 'MRI Scan' ),
                'photo'    => 'https://i.pravatar.cc/150?img=49',
            ),
            array(
                'name'     => 'Dr. David Kim',
                'email'    => 'david.kim@healthclinic.demo',
                'phone'    => '+1 (555) 201-0006',
                'bio'      => 'Family medicine physician providing comprehensive primary care for patients of all ages. Special interest in diabetes management and preventive medicine.',
                'status'   => 'active',
                'category' => 'General Practice',
                'template' => 'Full Day Clinic',
                'services' => array( 'General Health Checkup', 'Blood Test & Analysis', 'Vaccination' ),
                'photo'    => 'https://i.pravatar.cc/150?img=59',
            ),
            array(
                'name'     => 'Dr. Jennifer Park',
                'email'    => 'jennifer.park@healthclinic.demo',
                'phone'    => '+1 (555) 201-0007',
                'bio'      => 'Pediatrician dedicated to newborn, infant, and adolescent health. Special interest in developmental disorders and childhood nutrition.',
                'status'   => 'active',
                'category' => 'Pediatrics',
                'template' => 'Morning Clinic',
                'services' => array( 'Pediatric Consultation', 'Child Vaccination Program' ),
                'photo'    => 'https://i.pravatar.cc/150?img=44',
            ),
            array(
                'name'     => 'Dr. Robert Wilson',
                'email'    => 'robert.wilson@healthclinic.demo',
                'phone'    => '+1 (555) 201-0008',
                'bio'      => 'Ophthalmologist specialising in cataract surgery, glaucoma management, and LASIK eye correction with over 12 years of clinical experience.',
                'status'   => 'active',
                'category' => 'Ophthalmology',
                'template' => 'Afternoon Clinic',
                'services' => array( 'Eye Examination' ),
                'photo'    => 'https://i.pravatar.cc/150?img=70',
            ),
            array(
                'name'     => 'Dr. Anna Foster',
                'email'    => 'anna.foster@healthclinic.demo',
                'phone'    => '+1 (555) 201-0009',
                'bio'      => 'ENT specialist experienced in treating chronic sinusitis, tonsillitis, hearing loss, and performing endoscopic sinus surgery.',
                'status'   => 'active',
                'category' => 'ENT',
                'template' => 'Saturday Morning',
                'services' => array( 'ENT Consultation' ),
                'photo'    => 'https://i.pravatar.cc/150?img=41',
            ),
        );

        foreach ( $doctors as $doc ) {
            $cat_id = $this->cat_ids[ $doc['category'] ] ?? null;
            $tpl_id = $this->tpl_ids[ $doc['template'] ] ?? null;

            $staff_id = $this->db->create_staff( array(
                'name'                 => $doc['name'],
                'email'                => $doc['email'],
                'phone'                => $doc['phone'],
                'bio'                  => $doc['bio'],
                'photo'                => $doc['photo'],
                'status'               => $doc['status'],
                'category_id'          => $cat_id,
                'timeslot_template_id' => $tpl_id,
                'user_id'              => 0,
            ) );

            if ( ! $staff_id ) continue;

            $this->staff_ids[ $doc['name'] ] = $staff_id;

            // Assign services
            $svc_ids = array();
            foreach ( $doc['services'] as $svc_name ) {
                if ( isset( $this->svc_ids[ $svc_name ] ) ) {
                    $svc_ids[] = $this->svc_ids[ $svc_name ];
                }
            }
            if ( $svc_ids ) {
                $this->db->save_staff_services( $staff_id, $svc_ids );
            }

            $this->log[] = "✅ Doctor created: {$doc['name']} (ID: $staff_id)";
        }
    }

    // =========================================================================
    // PATIENTS (Customers)
    // =========================================================================

    private function seed_patients() {
        $patients = array(
            array(
                'name'             => 'Diana Ushakova',
                'email'            => 'diana@maitai.ae',
                'phone'            => '+971 50 123 4567',
                'date_of_birth'    => '1985-03-14',
                'country'          => 'UAE',
                'city'             => 'Dubai',
                'state'            => 'Dubai',
                'street_address'   => 'Al Wasl Road',
                'street_number'    => '204',
                'postal_code'      => '00000',
                'tags'             => 'vip,returning',
                'notes'            => 'Patient has a known penicillin allergy. Prefers morning appointments.',
            ),
            array(
                'name'             => 'Walid Jawdeh',
                'email'            => 'walid@jawdeh.com',
                'phone'            => '+971 55 987 6543',
                'date_of_birth'    => '1978-07-22',
                'country'          => 'UAE',
                'city'             => 'Abu Dhabi',
                'state'            => 'Abu Dhabi',
                'street_address'   => 'Corniche Road',
                'street_number'    => '10',
                'postal_code'      => '00000',
                'tags'             => 'returning',
                'notes'            => 'Diabetic patient — monitor blood sugar before procedures.',
            ),
            array(
                'name'             => 'Yasir Shabbir',
                'email'            => 'yasirbha@gmail.com',
                'phone'            => '+92 300 123 4567',
                'date_of_birth'    => '1990-11-05',
                'country'          => 'Pakistan',
                'city'             => 'Lahore',
                'state'            => 'Punjab',
                'street_address'   => 'Model Town',
                'street_number'    => '55',
                'postal_code'      => '54000',
                'tags'             => '',
                'notes'            => '',
            ),
            array(
                'name'             => 'Emma Clarke',
                'email'            => 'emma.clarke@demo.health',
                'phone'            => '+44 7700 900001',
                'date_of_birth'    => '1993-05-18',
                'country'          => 'United Kingdom',
                'city'             => 'London',
                'state'            => 'England',
                'street_address'   => 'Baker Street',
                'street_number'    => '221B',
                'postal_code'      => 'NW1 6XE',
                'tags'             => 'new',
                'notes'            => 'First visit. Referred by Dr. Wilson.',
            ),
            array(
                'name'             => 'Marcus Johnson',
                'email'            => 'marcus.johnson@demo.health',
                'phone'            => '+1 (555) 300-1001',
                'date_of_birth'    => '1970-09-30',
                'country'          => 'United States',
                'city'             => 'New York',
                'state'            => 'New York',
                'street_address'   => '5th Avenue',
                'street_number'    => '350',
                'postal_code'      => '10001',
                'tags'             => 'returning,high-risk',
                'notes'            => 'History of hypertension. On daily aspirin therapy.',
            ),
            array(
                'name'             => 'Sofia Martínez',
                'email'            => 'sofia.martinez@demo.health',
                'phone'            => '+34 612 345 678',
                'date_of_birth'    => '1988-12-03',
                'country'          => 'Spain',
                'city'             => 'Madrid',
                'state'            => 'Community of Madrid',
                'street_address'   => 'Calle Gran Vía',
                'street_number'    => '42',
                'postal_code'      => '28013',
                'tags'             => 'returning',
                'notes'            => 'Speaks Spanish and English.',
            ),
            array(
                'name'             => 'Ahmed Al-Rashidi',
                'email'            => 'ahmed.rashidi@demo.health',
                'phone'            => '+965 9876 5432',
                'date_of_birth'    => '1982-06-15',
                'country'          => 'Kuwait',
                'city'             => 'Kuwait City',
                'state'            => 'Al Asimah',
                'street_address'   => 'Gulf Road',
                'street_number'    => '78',
                'postal_code'      => '13001',
                'tags'             => 'vip',
                'notes'            => 'Executive health package. Priority scheduling.',
            ),
            array(
                'name'             => 'Priya Nair',
                'email'            => 'priya.nair@demo.health',
                'phone'            => '+91 98765 43210',
                'date_of_birth'    => '1995-02-28',
                'country'          => 'India',
                'city'             => 'Mumbai',
                'state'            => 'Maharashtra',
                'street_address'   => 'Marine Drive',
                'street_number'    => '14',
                'postal_code'      => '400020',
                'tags'             => 'new',
                'notes'            => 'Vegetarian. Allergy to latex gloves.',
            ),
            array(
                'name'             => 'Thomas Müller',
                'email'            => 'thomas.muller@demo.health',
                'phone'            => '+49 151 23456789',
                'date_of_birth'    => '1965-04-12',
                'country'          => 'Germany',
                'city'             => 'Munich',
                'state'            => 'Bavaria',
                'street_address'   => 'Marienplatz',
                'street_number'    => '3',
                'postal_code'      => '80331',
                'tags'             => 'returning,high-risk',
                'notes'            => 'Post-bypass surgery patient. Monthly cardiology follow-up required.',
            ),
            array(
                'name'             => 'Fatima Hassan',
                'email'            => 'fatima.hassan@demo.health',
                'phone'            => '+20 100 234 5678',
                'date_of_birth'    => '2001-08-20',
                'country'          => 'Egypt',
                'city'             => 'Cairo',
                'state'            => 'Cairo Governorate',
                'street_address'   => 'Tahrir Square',
                'street_number'    => '5',
                'postal_code'      => '11511',
                'tags'             => 'pediatric',
                'notes'            => 'Asthma patient. Uses Ventolin inhaler.',
            ),
            array(
                'name'             => 'Oliver Bennett',
                'email'            => 'oliver.bennett@demo.health',
                'phone'            => '+44 7911 123456',
                'date_of_birth'    => '1975-01-08',
                'country'          => 'United Kingdom',
                'city'             => 'Manchester',
                'state'            => 'England',
                'street_address'   => 'Deansgate',
                'street_number'    => '100',
                'postal_code'      => 'M3 2EQ',
                'tags'             => 'returning',
                'notes'            => 'Chronic lower back pain. Referred for physiotherapy.',
            ),
            array(
                'name'             => 'Mei Lin',
                'email'            => 'mei.lin@demo.health',
                'phone'            => '+86 138 0013 8000',
                'date_of_birth'    => '1998-09-17',
                'country'          => 'China',
                'city'             => 'Shanghai',
                'state'            => 'Shanghai',
                'street_address'   => 'The Bund',
                'street_number'    => '20',
                'postal_code'      => '200002',
                'tags'             => 'new',
                'notes'            => '',
            ),
        );

        foreach ( $patients as $p ) {
            $id = $this->db->create_customer( $p );
            if ( $id ) {
                $this->patient_ids[ $p['email'] ] = $id;
                $this->log[] = "✅ Patient created: {$p['name']} (ID: $id)";
            }
        }
    }

    // =========================================================================
    // BOOKINGS (Appointments)
    // =========================================================================

    private function seed_bookings() {
        $today    = gmdate( 'Y-m-d' );
        $base_ts  = strtotime( $today );

        // Helper: offset days from today
        $d = function( $offset ) use ( $base_ts ) {
            return gmdate( 'Y-m-d', $base_ts + ( $offset * DAY_IN_SECONDS ) );
        };

        $appointments = array(
            // ── Past confirmed bookings ──────────────────────────────────────
            array( 'patient' => 'diana@maitai.ae',          'doctor' => 'Dr. Sarah Mitchell', 'service' => 'Cardiology Consultation',  'date' => $d(-14), 'time' => '09:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'Annual cardiac check. ECG normal.' ),
            array( 'patient' => 'walid@jawdeh.com',          'doctor' => 'Dr. David Kim',       'service' => 'General Health Checkup',   'date' => $d(-12), 'time' => '10:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'Routine checkup. Blood pressure slightly elevated.' ),
            array( 'patient' => 'marcus.johnson@demo.health','doctor' => 'Dr. Sarah Mitchell',  'service' => 'ECG / Electrocardiogram',  'date' => $d(-10), 'time' => '11:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'stripe', 'notes' => 'Follow-up ECG post medication change.' ),
            array( 'patient' => 'thomas.muller@demo.health', 'doctor' => 'Dr. James Chen',      'service' => 'Echocardiography',          'date' => $d(-9),  'time' => '08:30:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'Post-bypass annual echo. Good ventricular function.' ),
            array( 'patient' => 'sofia.martinez@demo.health','doctor' => 'Dr. Emily Rodriguez', 'service' => 'Dermatology Consultation', 'date' => $d(-8),  'time' => '14:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'Suspicious mole on left arm — biopsy scheduled.' ),
            array( 'patient' => 'priya.nair@demo.health',    'doctor' => 'Dr. Emily Rodriguez', 'service' => 'Skin Biopsy',               'date' => $d(-7),  'time' => '09:30:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'stripe', 'notes' => 'Sample sent to lab. Results in 5 days.' ),
            array( 'patient' => 'oliver.bennett@demo.health','doctor' => 'Dr. Michael Thompson','service' => 'Orthopedic Consultation',  'date' => $d(-6),  'time' => '10:30:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'L4/L5 disc herniation confirmed. Physio recommended.' ),
            array( 'patient' => 'oliver.bennett@demo.health','doctor' => 'Dr. Michael Thompson','service' => 'Physical Therapy Session',  'date' => $d(-4),  'time' => '08:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'Session 1 of 8. Good compliance.' ),
            array( 'patient' => 'fatima.hassan@demo.health', 'doctor' => 'Dr. Jennifer Park',   'service' => 'Pediatric Consultation',   'date' => $d(-5),  'time' => '09:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'Asthma management review. Inhaler technique corrected.' ),
            array( 'patient' => 'ahmed.rashidi@demo.health', 'doctor' => 'Dr. Lisa Anderson',   'service' => 'Neurology Consultation',   'date' => $d(-3),  'time' => '14:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'stripe', 'notes' => 'Migraine management. Preventive therapy started.' ),
            array( 'patient' => 'emma.clarke@demo.health',   'doctor' => 'Dr. Robert Wilson',   'service' => 'Eye Examination',           'date' => $d(-2),  'time' => '15:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'Mild myopia. Prescription updated.' ),
            array( 'patient' => 'mei.lin@demo.health',       'doctor' => 'Dr. David Kim',       'service' => 'Blood Test & Analysis',    'date' => $d(-2),  'time' => '10:00:00', 'status' => 'completed', 'payment_status' => 'paid',   'payment_method' => 'cash',   'notes' => 'CBC and metabolic panel. Results normal.' ),
            // ── Today ────────────────────────────────────────────────────────
            array( 'patient' => 'diana@maitai.ae',           'doctor' => 'Dr. Sarah Mitchell',  'service' => 'Cardiology Consultation',  'date' => $d(0),   'time' => '09:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => '' ),
            array( 'patient' => 'marcus.johnson@demo.health', 'doctor' => 'Dr. David Kim',      'service' => 'General Health Checkup',   'date' => $d(0),   'time' => '11:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => 'Annual checkup.' ),
            array( 'patient' => 'priya.nair@demo.health',    'doctor' => 'Dr. Emily Rodriguez', 'service' => 'Acne & Rosacea Treatment', 'date' => $d(0),   'time' => '14:30:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => '' ),
            // ── Upcoming confirmed ───────────────────────────────────────────
            array( 'patient' => 'walid@jawdeh.com',           'doctor' => 'Dr. James Chen',     'service' => 'ECG / Electrocardiogram',  'date' => $d(2),   'time' => '09:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => '' ),
            array( 'patient' => 'thomas.muller@demo.health',  'doctor' => 'Dr. Sarah Mitchell', 'service' => 'Cardiology Consultation',  'date' => $d(3),   'time' => '10:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'stripe', 'notes' => 'Monthly follow-up.' ),
            array( 'patient' => 'sofia.martinez@demo.health', 'doctor' => 'Dr. Emily Rodriguez','service' => 'Skin Biopsy',               'date' => $d(4),   'time' => '09:30:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => 'Biopsy results follow-up.' ),
            array( 'patient' => 'oliver.bennett@demo.health', 'doctor' => 'Dr. Michael Thompson','service' => 'Physical Therapy Session', 'date' => $d(5),   'time' => '08:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => 'Session 2 of 8.' ),
            array( 'patient' => 'ahmed.rashidi@demo.health',  'doctor' => 'Dr. Lisa Anderson',  'service' => 'EEG Test',                  'date' => $d(6),   'time' => '14:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'stripe', 'notes' => 'Pre-op EEG assessment.' ),
            array( 'patient' => 'emma.clarke@demo.health',    'doctor' => 'Dr. David Kim',      'service' => 'Vaccination',               'date' => $d(7),   'time' => '09:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => 'Travel vaccines for SE Asia trip.' ),
            array( 'patient' => 'mei.lin@demo.health',        'doctor' => 'Dr. Jennifer Park',  'service' => 'Child Vaccination Program', 'date' => $d(8),   'time' => '10:00:00', 'status' => 'pending',   'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => '' ),
            array( 'patient' => 'fatima.hassan@demo.health',  'doctor' => 'Dr. Anna Foster',    'service' => 'ENT Consultation',          'date' => $d(9),   'time' => '09:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => 'Recurring ear infections.' ),
            array( 'patient' => 'yasirbha@gmail.com',         'doctor' => 'Dr. Robert Wilson',  'service' => 'Eye Examination',           'date' => $d(10),  'time' => '15:00:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => '' ),
            array( 'patient' => 'marcus.johnson@demo.health', 'doctor' => 'Dr. Lisa Anderson',  'service' => 'MRI Scan',                  'date' => $d(12),  'time' => '14:30:00', 'status' => 'pending',   'payment_status' => 'unpaid', 'payment_method' => 'stripe', 'notes' => 'Brain MRI for chronic headaches.' ),
            array( 'patient' => 'thomas.muller@demo.health',  'doctor' => 'Dr. James Chen',     'service' => 'Echocardiography',          'date' => $d(14),  'time' => '08:30:00', 'status' => 'confirmed', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => '' ),
            // ── Cancelled ────────────────────────────────────────────────────
            array( 'patient' => 'priya.nair@demo.health',    'doctor' => 'Dr. David Kim',       'service' => 'General Health Checkup',   'date' => $d(-6),  'time' => '11:00:00', 'status' => 'cancelled', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => 'Patient cancelled — rescheduled.' ),
            array( 'patient' => 'mei.lin@demo.health',       'doctor' => 'Dr. Michael Thompson','service' => 'Orthopedic Consultation',  'date' => $d(-3),  'time' => '09:00:00', 'status' => 'cancelled', 'payment_status' => 'unpaid', 'payment_method' => 'cash',   'notes' => 'No show.' ),
        );

        foreach ( $appointments as $appt ) {
            $patient_id = $this->patient_ids[ $appt['patient'] ] ?? 0;
            $staff_id   = $this->staff_ids[ $appt['doctor'] ]   ?? 0;
            $service_id = $this->svc_ids[ $appt['service'] ]    ?? 0;

            if ( ! $patient_id || ! $staff_id || ! $service_id ) {
                $this->log[] = "⚠️ Skipped booking: {$appt['doctor']} + {$appt['patient']} ({$appt['service']}) — missing reference";
                continue;
            }

            $customer = $this->db->get_customer( $patient_id );
            $service  = $this->db->get_service( $service_id );

            // Calculate end time based on service duration
            $start_ts = strtotime( $appt['date'] . ' ' . $appt['time'] );
            $end_ts   = $start_ts + ( (int) $service->duration * 60 );
            $end_time = gmdate( 'H:i:s', $end_ts );

            $price = (float) $service->price;

            $booking_id = $this->db->create_booking( array(
                'service_id'      => $service_id,
                'staff_id'        => $staff_id,
                'customer_name'   => $customer->name,
                'customer_email'  => $customer->email,
                'customer_phone'  => $customer->phone,
                'booking_date'    => $appt['date'],
                'start_time'      => $appt['time'],
                'end_time'        => $end_time,
                'status'          => $appt['status'],
                'payment_status'  => $appt['payment_status'],
                'payment_method'  => $appt['payment_method'],
                'total_price'     => $price,
                'notes'           => $appt['notes'],
            ) );

            if ( $booking_id ) {
                $ref = '#' . str_pad( $booking_id, 6, '0', STR_PAD_LEFT );
                $this->log[] = "✅ Booking $ref: {$appt['doctor']} ← {$customer->name} ({$appt['service']}) on {$appt['date']}";
            }
        }
    }
}
