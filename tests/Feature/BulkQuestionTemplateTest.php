<?php

namespace Tests\Feature;

use App\Livewire\Lecturer\QuizQuestions;
use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;
use App\Services\Assessments\QuestionSheets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BulkQuestionTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function quiz(): array
    {
        $lecturer = User::factory()->create();
        $course = Course::create(['title' => 'C', 'slug' => 'c', 'created_by' => $lecturer->id, 'status' => 'published']);
        $quiz = Quiz::create(['course_id' => $course->id, 'title' => 'Q', 'created_by' => $lecturer->id]);

        return [$lecturer, $quiz];
    }

    private function upload(Spreadsheet $book): UploadedFile
    {
        ob_start();
        (new Xlsx($book))->save('php://output');

        return UploadedFile::fake()->createWithContent('questions.xlsx', ob_get_clean());
    }

    /** The template for all types, with the given rows written from row 2 of each sheet. */
    private function filled(array $rows): Spreadsheet
    {
        $book = app(QuestionSheets::class)->template();
        $labels = QuestionSheets::labels();

        foreach ($rows as $type => $row) {
            $book->getSheetByName($labels[$type])->fromArray($row, null, 'A2', true);
        }

        return $book;
    }

    public function test_every_question_type_is_imported_from_the_filled_template(): void
    {
        app()->setLocale('ar');
        [$lecturer, $quiz] = $this->quiz();

        $book = $this->filled([
            'mcq_single' => ['عاصمة السودان؟', '١', 'القاهرة', 'الخرطوم', '', '', '', '', '٢', ''],
            'mcq_multi' => ['الأعداد الأولية؟', 2, '2', '3', '4', '', '', '', '1، 2', ''],
            'true_false' => ['يمر النيل بالسودان', 1, 'صح', ''],
            'matching' => ['طابق', 2, 'القلب', 'الدوري', 'الرئة', 'التنفسي', '', '', '', '', '', '', ''],
            'short_answer' => ['H2O?', '', 'ماء', ''],
            'essay' => ['اشرح', 5, 'اذكر الحجرات'],
            'numerical' => ['الحرارة؟', 1, '37', '0.5', ''],
            'file_upload' => ['ارفع الرسم', 5, ''],
        ]);

        Livewire::actingAs($lecturer)
            ->test(QuizQuestions::class, ['quiz' => $quiz])
            ->call('toggleBulkAdd')
            ->set('bulkAddFile', $this->upload($book))
            ->call('importBulkFile')
            ->assertHasNoErrors()
            ->assertSet('bulkAddCreated', 8);

        $questions = $quiz->questions()->with('options')->get()->keyBy('type');
        $this->assertCount(8, $questions);
        $this->assertSame('الخرطوم', $questions['mcq_single']->options->firstWhere('is_correct', true)->text);
        $this->assertSame(2, $questions['mcq_multi']->options->where('is_correct', true)->count());
        $this->assertCount(2, $questions['matching']->matching_pairs);
        $this->assertEquals(1, $questions['short_answer']->points);
        $this->assertEquals(0.5, $questions['numerical']->numerical_tolerance);
    }

    public function test_one_bad_row_adds_nothing_and_names_the_row(): void
    {
        [$lecturer, $quiz] = $this->quiz();

        $book = $this->filled([
            'short_answer' => ['Good question', 1, 'answer', ''],
            'mcq_single' => ['No correct answer', 1, 'a', 'b', '', '', '', '', '5', ''],
        ]);

        Livewire::actingAs($lecturer)
            ->test(QuizQuestions::class, ['quiz' => $quiz])
            ->call('toggleBulkAdd')
            ->set('bulkAddFile', $this->upload($book))
            ->call('importBulkFile')
            ->assertHasErrors('bulkAddFile')
            ->assertSee('row 2');

        $this->assertSame(0, $quiz->questions()->count());
    }

    public function test_a_template_can_be_downloaded(): void
    {
        [$lecturer, $quiz] = $this->quiz();

        Livewire::actingAs($lecturer)
            ->test(QuizQuestions::class, ['quiz' => $quiz])
            ->call('downloadTemplate', 'matching')
            ->assertFileDownloaded('questions-matching.xlsx')
            ->call('downloadTemplate')
            ->assertFileDownloaded('questions-all-types.xlsx');
    }
}