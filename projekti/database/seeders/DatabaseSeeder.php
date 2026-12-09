<?php

namespace Database\Seeders;

use App\Models\Lawyer;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $profiles = [
            ['existing_slug' => 'jordan-bennett', 'slug' => 'arta-krasniqi', 'name' => 'Arta Krasniqi', 'title' => 'Family Law Attorney', 'specialization' => 'Family and Divorce Law', 'city' => 'Tirana, Albania', 'years_experience' => 14, 'languages' => ['Albanian', 'English'], 'summary' => 'Demonstration profile for family law and divorce matters.', 'biography' => 'This fictional demonstration profile illustrates how a family-law listing can describe its services. It does not represent a real lawyer, qualification, or legal service.', 'qualifications' => null, 'education' => null, 'consultation_fee' => 180, 'photo_url' => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=760&q=85'],
            ['existing_slug' => 'marcus-cole', 'slug' => 'blerim-hoxha', 'name' => 'Blerim Hoxha', 'title' => 'Business & Corporate Counsel', 'specialization' => 'Business and Corporate Law', 'city' => 'Prishtina, Kosovo', 'years_experience' => 18, 'languages' => ['Albanian', 'English'], 'summary' => 'Demonstration profile for business and corporate legal topics.', 'biography' => 'This fictional demonstration profile illustrates how a business-law listing can be presented. It does not represent a real lawyer, qualification, or legal service.', 'qualifications' => null, 'education' => null, 'consultation_fee' => 220, 'photo_url' => 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=760&q=85'],
            ['existing_slug' => 'amina-hassan', 'slug' => 'elira-gashi', 'name' => 'Elira Gashi', 'title' => 'Immigration Attorney', 'specialization' => 'Immigration Law', 'city' => 'Shkodër, Albania', 'years_experience' => 11, 'languages' => ['Albanian', 'English'], 'summary' => 'Demonstration profile for immigration-law topics.', 'biography' => 'This fictional demonstration profile illustrates how an immigration-law listing can be presented. It does not represent a real lawyer, qualification, or legal service.', 'qualifications' => null, 'education' => null, 'consultation_fee' => 150, 'photo_url' => 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=760&q=85'],
            ['existing_slug' => 'oliver-reed', 'slug' => 'dritan-berisha', 'name' => 'Dritan Berisha', 'title' => 'Criminal Defense Attorney', 'specialization' => 'Criminal Law', 'city' => 'Durrës, Albania', 'years_experience' => 16, 'languages' => ['Albanian', 'English'], 'summary' => 'Demonstration profile for criminal-law topics.', 'biography' => 'This fictional demonstration profile illustrates how a criminal-law listing can be presented. It does not represent a real lawyer, qualification, or legal service.', 'qualifications' => null, 'education' => null, 'consultation_fee' => 200, 'photo_url' => 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=760&q=85'],
            ['existing_slug' => 'elena-garcia', 'slug' => 'mira-kelmendi', 'name' => 'Mira Kelmendi', 'title' => 'Employment Law Attorney', 'specialization' => 'Employment and Labor Law', 'city' => 'Prizren, Kosovo', 'years_experience' => 9, 'languages' => ['Albanian', 'English'], 'summary' => 'Demonstration profile for employment-law topics.', 'biography' => 'This fictional demonstration profile illustrates how an employment-law listing can be presented. It does not represent a real lawyer, qualification, or legal service.', 'qualifications' => null, 'education' => null, 'consultation_fee' => 125, 'photo_url' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=760&q=85'],
            ['existing_slug' => 'theo-parker', 'slug' => 'arben-leka', 'name' => 'Arben Leka', 'title' => 'Real Estate Attorney', 'specialization' => 'Property and Real Estate Law', 'city' => 'Vlorë, Albania', 'years_experience' => 12, 'languages' => ['Albanian', 'English'], 'summary' => 'Demonstration profile for property-law topics.', 'biography' => 'This fictional demonstration profile illustrates how a property-law listing can be presented. It does not represent a real lawyer, qualification, or legal service.', 'qualifications' => null, 'education' => null, 'consultation_fee' => 175, 'photo_url' => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=760&q=85'],
        ];

        foreach ($profiles as $profile) {
            $existingSlug = $profile['existing_slug'];
            unset($profile['existing_slug']);

            $lawyer = Lawyer::query()
                ->where('is_demo', true)
                ->where('slug', $existingSlug)
                ->first()
                ?? Lawyer::query()
                    ->where('is_demo', true)
                    ->where('slug', $profile['slug'])
                    ->first()
                ?? new Lawyer;

            $lawyer->fill([
                ...$profile,
                'is_demo' => true,
                'email' => null,
                'phone' => null,
                'user_id' => null,
                'verified_at' => now(),
                'verification_status' => 'approved',
                'account_status' => 'active',
            ])->save();
        }
    }
}
