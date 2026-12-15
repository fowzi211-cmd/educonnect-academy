<?php

namespace App\Services\Assessments;

use App\Models\QuizQuestion;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel templates for adding many quiz questions at once: one sheet per question
 * type, so the lecturer never has to type type codes. The sheet's name says which
 * type its rows are; columns are read by position.
 */
class QuestionSheets
{
    public const MAX_ROWS = 300;

    private const OPTION_COLUMNS = 6;

    private const PAIR_COLUMNS = 5;

    /** Sheet names per type (Excel limits: 31 characters, no / \ ? * [ ] :). */
    private const NAMES = [
        QuizQuestion::TYPE_MCQ_SINGLE => ['ar' => 'اختيار إجابة واحدة', 'en' => 'Single choice'],
        QuizQuestion::TYPE_MCQ_MULTI => ['ar' => 'اختيار عدة إجابات', 'en' => 'Multiple answers'],
        QuizQuestion::TYPE_TRUE_FALSE => ['ar' => 'صح أو خطأ', 'en' => 'True or False'],
        QuizQuestion::TYPE_MATCHING => ['ar' => 'مطابقة', 'en' => 'Matching'],
        QuizQuestion::TYPE_SHORT_ANSWER => ['ar' => 'إجابة قصيرة', 'en' => 'Short answer'],
        QuizQuestion::TYPE_ESSAY => ['ar' => 'مقالي', 'en' => 'Essay'],
        QuizQuestion::TYPE_NUMERICAL => ['ar' => 'إجابة رقمية', 'en' => 'Numerical'],
        QuizQuestion::TYPE_FILE_UPLOAD => ['ar' => 'رفع ملف', 'en' => 'File upload'],
    ];

    /** @return array<string, string> type => label in the current language */
    public static function labels(): array
    {
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';

        return array_map(fn (array $names) => $names[$locale], self::NAMES);
    }

    /** A workbook with an empty sheet for one type (or all of them) plus instructions. */
    public function template(?string $type = null): Spreadsheet
    {
        $rtl = app()->getLocale() === 'ar';
        $labels = self::labels();
        $types = $type && isset($labels[$type]) ? [$type] : array_keys($labels);

        $book = new Spreadsheet;
        $book->removeSheetByIndex(0);

        foreach ($types as $code) {
            $sheet = $book->createSheet();
            $sheet->setTitle($labels[$code]);
            $sheet->setRightToLeft($rtl);
            $this->layout($sheet, $code);
        }

        $help = $book->createSheet();
        $help->setTitle(__('Instructions'));
        $help->setRightToLeft($rtl);
        $this->instructions($help, $types);

        $book->setActiveSheetIndex(0);

        return $book;
    }

    /** @return array<int, string> */
    private function headers(string $type): array
    {
        $headers = [__('Question'), __('Points')];

        if (in_array($type, [QuizQuestion::TYPE_MCQ_SINGLE, QuizQuestion::TYPE_MCQ_MULTI], true)) {
            foreach (range(1, self::OPTION_COLUMNS) as $n) {
                $headers[] = __('Option :n', ['n' => $n]);
            }
            $headers[] = $type === QuizQuestion::TYPE_MCQ_SINGLE
                ? __('Correct option number')
                : __('Correct option numbers');
        } elseif ($type === QuizQuestion::TYPE_TRUE_FALSE) {
            $headers[] = __('Correct answer (True or False)');
        } elseif ($type === QuizQuestion::TYPE_SHORT_ANSWER) {
            $headers[] = __('Correct answer');
        } elseif ($type === QuizQuestion::TYPE_NUMERICAL) {
            $headers[] = __('Correct number');
            $headers[] = __('Allowed error');
        } elseif ($type === QuizQuestion::TYPE_MATCHING) {
            foreach (range(1, self::PAIR_COLUMNS) as $n) {
                $headers[] = __('Item :n', ['n' => $n]);
                $headers[] = __('Match :n', ['n' => $n]);
            }
        }

        $headers[] = in_array($type, QuizQuestion::MANUALLY_GRADED_TYPES, true)
            ? __('Marking guidance (optional)')
            : __('Explanation (optional)');

        return $headers;
    }

    private function layout(Worksheet $sheet, string $type): void
    {
        $headers = $this->headers($type);
        $sheet->fromArray($headers, null, 'A1');
        $last = Coordinate::stringFromColumnIndex(count($headers));

        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$last}1")->getFill()->setFillType('solid')->getStartColor()->setRGB('DBEAFE');
        $sheet->getStyle("A1:{$last}".(self::MAX_ROWS + 1))->getAlignment()->setWrapText(true);
        $sheet->getStyle("A1:{$last}".(self::MAX_ROWS + 1))->getBorders()->getAllBorders()->setBorderStyle('thin');
        // Text cells: stops Excel turning answers such as 1/2 into dates.
        $sheet->getStyle("A2:{$last}".(self::MAX_ROWS + 1))->getNumberFormat()->setFormatCode('@');
        $sheet->freezePane('A2');

        foreach (range(1, count($headers)) as $column) {
            $sheet->getColumnDimensionByColumn($column)->setWidth($column === 1 ? 55 : 18);
        }

        if ($type === QuizQuestion::TYPE_TRUE_FALSE) {
            $this->dropdown($sheet, 'C', [__('True'), __('False')]);
        }
        if ($type === QuizQuestion::TYPE_MCQ_SINGLE) {
            $this->dropdown($sheet, Coordinate::stringFromColumnIndex(3 + self::OPTION_COLUMNS), range(1, self::OPTION_COLUMNS));
        }
    }

    private function dropdown(Worksheet $sheet, string $column, array $values): void
    {
        $validation = new DataValidation;
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowErrorMessage(true);
        $validation->setFormula1('"'.implode(',', $values).'"');

        $sheet->setDataValidation("{$column}2:{$column}".(self::MAX_ROWS + 1), $validation);
    }

    private function instructions(Worksheet $sheet, array $types): void
    {
        $examples = [
            QuizQuestion::TYPE_MCQ_SINGLE => [__('Capital of Sudan?'), 1, 'Cairo', 'Khartoum', 'Nairobi', '', '', '', 2, ''],
            QuizQuestion::TYPE_MCQ_MULTI => [__('Which are primes?'), 2, '2', '3', '4', '5', '', '', '1,2,4', ''],
            QuizQuestion::TYPE_TRUE_FALSE => [__('The Nile flows through Sudan.'), 1, __('True'), ''],
            QuizQuestion::TYPE_MATCHING => [__('Match each organ to its system.'), 2, __('Heart'), __('Circulatory'), __('Lung'), __('Respiratory'), '', '', '', '', '', '', ''],
            QuizQuestion::TYPE_SHORT_ANSWER => ['H2O?', 1, __('water'), ''],
            QuizQuestion::TYPE_ESSAY => [__('Explain how the heart pumps blood.'), 5, __('Mention the four chambers.')],
            QuizQuestion::TYPE_NUMERICAL => [__('Normal body temperature in Celsius?'), 1, 37, 0.5, ''],
            QuizQuestion::TYPE_FILE_UPLOAD => [__('Upload a photo of your labelled diagram.'), 5, ''],
        ];

        $sheet->getColumnDimension('A')->setWidth(55);
        foreach (range(2, 3 + self::PAIR_COLUMNS * 2) as $column) {
            $sheet->getColumnDimensionByColumn($column)->setWidth(16);
        }

        $rows = [
            [__('Fill one question per row in the question sheets, starting from row 2. Do not rename the sheets or move columns.')],
            [__('This sheet is only an explanation; nothing here is imported.')],
            [__('Points may be left empty (1 is used). Unused sheets can stay empty.')],
            [''],
        ];
        $headings = [];

        foreach ($types as $type) {
            $headings[] = count($rows) + 1;
            $rows[] = [self::labels()[$type].' — '.__('example')];
            $rows[] = $this->headers($type);
            $rows[] = $examples[$type];
            $rows[] = [''];
        }

        $sheet->fromArray($rows, null, 'A1', true);
        $sheet->getStyle('A1:M'.count($rows))->getAlignment()->setWrapText(true);
        $sheet->getStyle('A1')->getFont()->setBold(true);

        foreach ($headings as $row) {
            $sheet->getStyle("A{$row}")->getFont()->setBold(true)->setSize(13);
        }
    }

    /**
     * Read the question sheets of a filled template.
     *
     * @return array{questions: array<int, array>, errors: array<int, array{line: string, error: string}>}|null
     *                                                                                                 null when no sheet name is a question type (not one of our templates)
     */
    public function parse(Spreadsheet $book): ?array
    {
        $questions = [];
        $errors = [];
        $recognised = false;

        foreach ($book->getAllSheets() as $sheet) {
            $type = $this->typeForName($sheet->getTitle());

            if (! $type) {
                continue;
            }

            $recognised = true;

            foreach ($sheet->toArray(null, false, false, false) as $index => $row) {
                $cells = array_map(fn ($cell) => $this->text($cell), $row);

                if ($index === 0 || collect($cells)->every(fn ($cell) => $cell === '')) {
                    continue;
                }

                $where = $sheet->getTitle().' — '.__('row :n', ['n' => $index + 1]);
                $question = $this->question($type, $cells);

                if (is_string($question)) {
                    $errors[] = ['line' => $where, 'error' => $question];
                } else {
                    $questions[] = $question;
                }
            }
        }

        return $recognised ? ['questions' => $questions, 'errors' => $errors] : null;
    }

    private function typeForName(string $name): ?string
    {
        $name = mb_strtolower(trim($name));

        foreach (self::NAMES as $type => $names) {
            if ($name === mb_strtolower($names['ar']) || $name === mb_strtolower($names['en'])) {
                return $type;
            }
        }

        return null;
    }

    private function text(mixed $cell): string
    {
        if (is_bool($cell)) {
            return $cell ? 'true' : 'false';
        }

        return trim((string) $cell);
    }

    /** Arabic and Persian digits and decimal separators, as typed on an Arabic keyboard. */
    private function digits(string $value): string
    {
        return strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٫' => '.',
        ]);
    }

    /** @return array<string, mixed>|string the question, or why the row is not valid */
    private function question(string $type, array $cells): array|string
    {
        $cell = fn (int $i) => $cells[$i] ?? '';
        $prompt = $cell(0);
        $points = $this->digits($cell(1)) === '' ? '1' : $this->digits($cell(1));

        if ($prompt === '') {
            return __('Prompt is required.');
        }

        if (! is_numeric($points) || (float) $points < 0.25) {
            return __('Points must be a number of at least 0.25.');
        }

        $data = [
            'type' => $type,
            'prompt' => $prompt,
            'points' => $points,
            'explanation' => null,
            'correct_short_answer' => null,
            'correct_numerical' => null,
            'numerical_tolerance' => 0,
            'matching_pairs' => null,
        ];
        $options = [];

        switch ($type) {
            case QuizQuestion::TYPE_MCQ_SINGLE:
            case QuizQuestion::TYPE_MCQ_MULTI:
                $correct = preg_split('/[\s,،;؛\-+]+/u', $this->digits($cell(2 + self::OPTION_COLUMNS)), -1, PREG_SPLIT_NO_EMPTY);
                $filled = [];

                foreach (range(1, self::OPTION_COLUMNS) as $n) {
                    if ($cell(1 + $n) !== '') {
                        $filled[$n] = $cell(1 + $n);
                    }
                }

                if (count($filled) < 2) {
                    return __('Provide at least two answer options.');
                }

                if ($correct === [] || array_filter($correct, fn ($n) => ! ctype_digit($n) || ! isset($filled[(int) $n])) !== []) {
                    return __('The correct option number must match a filled option (1 to 6).');
                }

                $correct = array_unique(array_map('intval', $correct));

                if ($type === QuizQuestion::TYPE_MCQ_SINGLE && count($correct) !== 1) {
                    return __('Mark exactly one option as correct.');
                }

                foreach ($filled as $n => $text) {
                    $options[] = ['text' => $text, 'is_correct' => in_array($n, $correct, true)];
                }
                $data['explanation'] = $cell(3 + self::OPTION_COLUMNS) ?: null;
                break;

            case QuizQuestion::TYPE_TRUE_FALSE:
                $answer = mb_strtolower($cell(2));
                $isTrue = in_array($answer, ['true', 'صح', 'صواب', 'صحيح', '1'], true);

                if (! $isTrue && ! in_array($answer, ['false', 'خطأ', 'خطا', 'خاطئ', '0'], true)) {
                    return __('The answer must be True or False.');
                }

                $options = [
                    ['text' => __('True'), 'is_correct' => $isTrue],
                    ['text' => __('False'), 'is_correct' => ! $isTrue],
                ];
                $data['explanation'] = $cell(3) ?: null;
                break;

            case QuizQuestion::TYPE_SHORT_ANSWER:
                if ($cell(2) === '') {
                    return __('The correct answer is required.');
                }
                $data['correct_short_answer'] = $cell(2);
                $data['explanation'] = $cell(3) ?: null;
                break;

            case QuizQuestion::TYPE_NUMERICAL:
                $number = $this->digits($cell(2));
                $tolerance = $this->digits($cell(3)) === '' ? '0' : $this->digits($cell(3));

                if (! is_numeric($number)) {
                    return __('The correct answer must be a number.');
                }
                if (! is_numeric($tolerance) || (float) $tolerance < 0) {
                    return __('The allowed error must be zero or a positive number.');
                }
                $data['correct_numerical'] = $number;
                $data['numerical_tolerance'] = $tolerance;
                $data['explanation'] = $cell(4) ?: null;
                break;

            case QuizQuestion::TYPE_MATCHING:
                $pairs = [];

                foreach (range(0, self::PAIR_COLUMNS - 1) as $n) {
                    [$left, $right] = [$cell(2 + $n * 2), $cell(3 + $n * 2)];

                    if (($left === '') !== ($right === '')) {
                        return __('Every item needs its match.');
                    }
                    if ($left !== '') {
                        $pairs[] = ['left' => $left, 'right' => $right];
                    }
                }

                if (count($pairs) < 2) {
                    return __('Provide at least two matching pairs.');
                }
                $data['matching_pairs'] = $pairs;
                $data['explanation'] = $cell(2 + self::PAIR_COLUMNS * 2) ?: null;
                break;

            default: // essay, file upload
                $data['explanation'] = $cell(2) ?: null;
        }

        return ['data' => $data, 'options' => $options];
    }
}
