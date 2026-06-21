<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Exam;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$token = 'demo-seed-8f4b0c7a6d2e4f91';

if (($_GET['token'] ?? '') !== $token) {
    http_response_code(404);
    exit('Not found.');
}

set_time_limit(0);
ignore_user_abort(true);

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

header('Content-Type: text/plain; charset=UTF-8');

echo "Starting live demo setup...\n";

Artisan::call('migrate', ['--force' => true]);
echo Artisan::output()."\n";

DB::disableQueryLog();

$now = now();
$categories = [
    'Business',
    'Career',
    'College Admissions and Placement',
    'Construction and Industry',
    'Counseling and Social Work',
    'English Language',
    'Finance, Insurance, and Real Estate',
    'Graduate and Professional School',
    'K-12',
    'Medical Professional',
    'Medical Technology',
    'Nursing',
    'Nutrition',
    'Personal Fitness',
    'Public Service and Legal',
    'Teaching',
];

$idBySlug = function (string $table, string $slug): int {
    return (int) DB::table($table)->where('slug', $slug)->value('id');
};

$upsert = function (string $table, array $keys, array $values) use ($now): int {
    DB::table($table)->updateOrInsert(
        $keys,
        array_merge($values, ['updated_at' => $now], DB::table($table)->where($keys)->exists() ? [] : ['created_at' => $now])
    );

    return (int) DB::table($table)->where($keys)->value('id');
};

foreach ($categories as $categoryIndex => $categoryName) {
    $categorySlug = Str::slug($categoryName);
    $categoryId = $upsert('categories', ['slug' => $categorySlug], [
        'name' => $categoryName,
        'icon' => match ($categoryName) {
            'Business' => 'bi-briefcase',
            'Career' => 'bi-person-badge',
            'College Admissions and Placement' => 'bi-mortarboard',
            'Graduate and Professional School' => 'bi-journal-richtext',
            'Nursing' => 'bi-heart-pulse',
            'Teaching' => 'bi-easel',
            default => 'bi-folder2-open',
        },
        'short_description' => "Explore exam prep resources for {$categoryName}.",
        'long_description' => "Find practice tests, study guides, flashcards, ebooks, and audio lessons for {$categoryName}.",
        'meta_title' => "{$categoryName} Exam Prep",
        'meta_description' => "Browse {$categoryName} exam preparation resources.",
        'meta_keywords' => Str::lower($categoryName).', exam prep, practice tests',
        'status' => 'published',
        'display_order' => $categoryIndex + 1,
    ]);

    $prefix = Str::of($categoryName)
        ->replace([' and ', '&'], ' ')
        ->replaceMatches('/[^A-Za-z0-9 ]/', '')
        ->squish()
        ->explode(' ')
        ->take(3)
        ->map(fn (string $word) => Str::upper(Str::substr($word, 0, 3)))
        ->implode('-');

    DB::transaction(function () use ($categoryName, $categoryId, $categoryIndex, $prefix, $upsert, $now): void {
        foreach (range(1, 10) as $examNumber) {
            $examName = "{$categoryName} Certification {$examNumber} ({$prefix}-{$examNumber})";
            $examSlug = Str::slug($examName);
            $examId = $upsert('exams', ['slug' => $examSlug], [
                'category_id' => $categoryId,
                'name' => $examName,
                'short_description' => "Demo preparation hub for {$examName}.",
                'long_description' => "A complete demo exam hub with books, study guides, simulator questions, flashcards, audio chapters, and ebooks.",
                'hero_title' => "{$examName} Prep",
                'hero_subtitle' => 'Practice with realistic demo content and review explanations after each simulator attempt.',
                'icon' => 'bi-journal-check',
                'meta_title' => "{$examName} Exam Prep",
                'meta_description' => "Demo resources for {$examName}.",
                'meta_keywords' => Str::lower($examName).', demo exam prep, practice simulator',
                'status' => 'published',
                'display_order' => $examNumber,
            ]);

            $accessType = $examNumber <= 2 ? 'free' : 'premium';
            $bookTitle = "{$examName} Complete Prep Book";
            $bookId = $upsert('books', ['slug' => Str::slug($bookTitle)], [
                'category_id' => $categoryId,
                'exam_id' => $examId,
                'title' => $bookTitle,
                'description' => "Full demo book package for {$examName}.",
                'cover_image' => null,
                'pdf_file' => null,
                'access_type' => $accessType,
                'price' => $accessType === 'free' ? 0 : 19.00,
                'status' => 'published',
                'display_order' => (($categoryIndex + 1) * 100) + $examNumber,
            ]);

            $guideTitle = "{$examName} Study Guide";
            $upsert('study_guides', ['slug' => Str::slug($guideTitle)], [
                'book_id' => $bookId,
                'exam_id' => $examId,
                'title' => $guideTitle,
                'short_description' => "High-yield demo study guide for {$examName}.",
                'content' => "<h2>{$examName} Demo Study Plan</h2><p>Review concepts, complete simulator practice, and revise missed questions.</p>",
                'pdf_file' => null,
                'featured_image' => null,
                'access_type' => $accessType,
                'meta_title' => "{$examName} Study Guide",
                'meta_description' => "Demo study guide for {$examName}.",
                'meta_keywords' => Str::lower($examName).', study guide',
                'status' => 'published',
                'display_order' => 1,
            ]);

            $testTitle = "{$examName} Practice Simulator";
            $practiceTestId = $upsert('practice_tests', ['slug' => Str::slug($testTitle)], [
                'book_id' => $bookId,
                'exam_id' => $examId,
                'title' => $testTitle,
                'description' => "Timed demo simulator for {$examName}.",
                'instructions' => 'Answer every question, submit the test, then review explanations.',
                'time_limit' => 20,
                'passing_marks' => 7,
                'total_questions' => 10,
                'total_marks' => 10,
                'access_type' => $accessType,
                'status' => 'published',
                'display_order' => 1,
            ]);

            foreach (range(1, 10) as $questionNumber) {
                $questionId = $upsert('questions', ['practice_test_id' => $practiceTestId, 'display_order' => $questionNumber], [
                    'book_id' => $bookId,
                    'question_text' => "Demo {$examName} question {$questionNumber}: Which answer best reflects the recommended exam strategy?",
                    'question_type' => 'multiple_choice',
                    'difficulty_level' => $questionNumber <= 3 ? 'easy' : ($questionNumber <= 7 ? 'medium' : 'hard'),
                    'explanation' => "Option A is correct because it applies the core concept tested in {$examName} question {$questionNumber}.",
                    'marks' => 1,
                    'status' => 'published',
                ]);

                $options = [
                    'Identify the tested concept, eliminate weak choices, and confirm the best answer.',
                    'Choose the longest option without reviewing the question details.',
                    'Skip the question permanently when the first reading feels difficult.',
                    'Select an answer before checking whether all options are plausible.',
                ];

                foreach ($options as $optionIndex => $optionText) {
                    $upsert('question_options', ['question_id' => $questionId, 'display_order' => $optionIndex + 1], [
                        'option_text' => $optionText,
                        'option_image' => null,
                        'is_correct' => $optionIndex === 0,
                    ]);
                }
            }

            $deckTitle = "{$examName} Quick Review Deck";
            $deckId = $upsert('flashcard_decks', ['slug' => Str::slug($deckTitle)], [
                'book_id' => $bookId,
                'exam_id' => $examId,
                'title' => $deckTitle,
                'description' => "Ten high-yield demo flashcards for {$examName}.",
                'access_type' => $accessType,
                'status' => 'published',
                'display_order' => 1,
            ]);

            foreach (range(1, 10) as $cardNumber) {
                $upsert('flashcards', ['flashcard_deck_id' => $deckId, 'display_order' => $cardNumber], [
                    'front_text' => "{$examName} key term {$cardNumber}",
                    'back_text' => "Demo definition and quick recall note for {$examName} key term {$cardNumber}.",
                    'front_image' => null,
                    'back_image' => null,
                    'status' => 'active',
                ]);
            }

            $audioTitle = "{$examName} Audio Review";
            $audioBookId = $upsert('audio_books', ['slug' => Str::slug($audioTitle)], [
                'book_id' => $bookId,
                'exam_id' => $examId,
                'title' => $audioTitle,
                'description' => "Demo audio review lessons for {$examName}.",
                'cover_image' => null,
                'audio_file' => null,
                'duration' => 1800,
                'access_type' => $accessType,
                'status' => 'published',
                'display_order' => 1,
            ]);

            foreach (range(1, 5) as $chapterNumber) {
                $upsert('audio_chapters', ['audio_book_id' => $audioBookId, 'display_order' => $chapterNumber], [
                    'title' => "{$examName} Audio Chapter {$chapterNumber}",
                    'audio_file' => 'demo/audio/'.Str::slug($audioTitle)."-chapter-{$chapterNumber}.mp3",
                    'duration' => 300,
                    'status' => 'active',
                ]);
            }

            $ebookTitle = "{$examName} Digital Workbook";
            $upsert('ebooks', ['slug' => Str::slug($ebookTitle)], [
                'book_id' => $bookId,
                'exam_id' => $examId,
                'title' => $ebookTitle,
                'description' => "Demo ebook workbook for {$examName}.",
                'cover_image' => null,
                'pdf_file' => null,
                'external_url' => null,
                'amazon_url' => null,
                'view_type' => 'custom',
                'custom_content' => "<h2>{$examName} Demo Digital Workbook</h2><p>Replace this content with production PDF or custom ebook material when ready.</p>",
                'total_pages' => 48,
                'meta_title' => "{$examName} Digital Workbook",
                'meta_description' => "Demo digital workbook for {$examName}.",
                'meta_keywords' => Str::lower($examName).', ebook, workbook',
                'access_type' => $accessType,
                'status' => 'published',
                'display_order' => 1,
            ]);
        }
    });

    echo "Seeded {$categoryName}\n";
    @ob_flush();
    flush();
}

$plans = [
    ['name' => 'Demo Monthly Premium', 'price' => 19.00, 'billing_interval' => 'month', 'duration_days' => 30],
    ['name' => 'Demo Annual Premium', 'price' => 149.00, 'billing_interval' => 'year', 'duration_days' => 365],
];

foreach ($plans as $index => $plan) {
    $upsert('plans', ['slug' => Str::slug($plan['name'])], $plan + [
        'description' => 'Unlock all premium demo books, simulators, flashcards, audio lessons, and ebooks.',
        'access_scope' => 'all_books',
        'features' => json_encode(['All demo books', 'Practice simulators', 'Manual payment approval ready']),
        'status' => 'active',
        'display_order' => $index + 10,
    ]);
}

Artisan::call('optimize:clear');
echo Artisan::output()."\n";

$counts = [];
foreach (['categories', 'exams', 'books', 'study_guides', 'practice_tests', 'questions', 'question_options', 'flashcard_decks', 'flashcards', 'audio_books', 'audio_chapters', 'ebooks', 'plans'] as $table) {
    $counts[$table] = DB::table($table)->count();
}

echo json_encode($counts, JSON_PRETTY_PRINT)."\n";
echo "DONE\n";

@unlink(__FILE__);
