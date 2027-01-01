<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Generator;

use App\Shared\Infrastructure\Generator\UseCaseTemplates;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UseCaseTemplatesTest extends TestCase
{
    #[Test]
    public function it_renders_input_handler_output_controller_and_tool(): void
    {
        $templates = new UseCaseTemplates();

        $files = $templates->render('Patrol', 'SignUpForRound');

        $this->assertSame(
            ['SignUpForRound.php', 'SignUpForRoundHandler.php', 'SignUpForRoundOutput.php', 'SignUpForRoundController.php', 'SignUpForRoundTool.php'],
            \array_keys($files),
        );
    }

    #[Test]
    public function every_file_declares_a_final_readonly_class_in_the_use_case_namespace(): void
    {
        $templates = new UseCaseTemplates();

        $files = $templates->render('Patrol', 'SignUpForRound');

        foreach ($files as $file => $code) {
            $this->assertStringContainsString("namespace App\\Patrol\\UseCase\\SignUpForRound;\n", $code, $file);
            $this->assertStringContainsString('final readonly class ' . \basename($file, '.php') . "\n", $code, $file);
        }
    }

    /**
     * McpToolGuardTest refuses a tool that does not say whether it only reads, since that decides its scope.
     */
    #[Test]
    public function tool_starts_as_a_reading_tool_on_the_snake_cased_name_that_validates_its_input(): void
    {
        $templates = new UseCaseTemplates();

        $tool = $templates->render('Patrol', 'SignUpForRound')['SignUpForRoundTool.php'];

        $this->assertStringContainsString("name: 'sign_up_for_round',", $tool);
        $this->assertStringContainsString('annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false),', $tool);
        $this->assertStringContainsString('$this->input->validated(new SignUpForRound())', $tool);
    }

    #[Test]
    public function handler_takes_the_input_and_returns_the_output(): void
    {
        $templates = new UseCaseTemplates();

        $handler = $templates->render('Patrol', 'SignUpForRound')['SignUpForRoundHandler.php'];

        $this->assertStringContainsString('public function __invoke(SignUpForRound $input): SignUpForRoundOutput', $handler);
    }

    /**
     * OpenApiCoverageTest refuses an operation without a successful answer, so a new use case starts with one.
     */
    #[Test]
    public function controller_documents_the_output_as_its_successful_answer(): void
    {
        $templates = new UseCaseTemplates();

        $controller = $templates->render('Patrol', 'SignUpForRound')['SignUpForRoundController.php'];

        $this->assertStringContainsString('content: new OA\\JsonContent(ref: new Model(type: SignUpForRoundOutput::class)),', $controller);
    }

    /**
     * OpenApiSummariesTest refuses an operation without a summary in an attribute, so a new use case starts with one.
     */
    #[Test]
    public function controller_starts_with_a_summary_for_the_api_description(): void
    {
        $templates = new UseCaseTemplates();

        $controller = $templates->render('Patrol', 'SignUpForRound')['SignUpForRoundController.php'];

        $this->assertStringContainsString("#[OA\\Post(summary: '", $controller);
    }

    #[Test]
    public function controller_starts_as_post_on_the_kebab_cased_name(): void
    {
        $templates = new UseCaseTemplates();

        $controller = $templates->render('Patrol', 'SignUpForRound')['SignUpForRoundController.php'];

        $this->assertStringContainsString(
            "#[Route('/sign-up-for-round', name: 'patrol_sign_up_for_round', methods: ['POST'])]",
            $controller,
        );
    }

    #[Test]
    public function route_keeps_an_acronym_together(): void
    {
        $templates = new UseCaseTemplates();

        $controller = $templates->render('Membership', 'ExportCSVFile')['ExportCSVFileController.php'];

        $this->assertStringContainsString(
            "#[Route('/export-csv-file', name: 'membership_export_csv_file', methods: ['POST'])]",
            $controller,
        );
    }
}
