<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Generator;

/**
 * Plain PHP templates: Twig is reserved for emails and the installer (docs/architecture.md#rule-5-twig).
 */
final readonly class UseCaseTemplates
{
    /**
     * @return array<string, string> file name => contents
     */
    public function render(string $module, string $name): array
    {
        $namespace = \sprintf('App\%s\UseCase\%s', $module, $name);
        $path = '/' . \implode('-', $this->words($name));
        $routeName = \mb_strtolower($module) . '_' . \implode('_', $this->words($name));
        $toolName = \implode('_', $this->words($name));

        return [
            $name . '.php' => $this->input($namespace, $name),
            $name . 'Handler.php' => $this->handler($namespace, $name),
            $name . 'Output.php' => $this->output($namespace, $name),
            $name . 'Controller.php' => $this->controller($namespace, $name, $path, $routeName),
            $name . 'Tool.php' => $this->tool($namespace, $name, $toolName),
        ];
    }

    private function input(string $namespace, string $name): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            final readonly class {$name}
            {
            }

            PHP;
    }

    private function handler(string $namespace, string $name): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            final readonly class {$name}Handler
            {
                public function __invoke({$name} \$input): {$name}Output
                {
                    return new {$name}Output();
                }
            }

            PHP;
    }

    private function output(string $namespace, string $name): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            final readonly class {$name}Output
            {
            }

            PHP;
    }

    private function controller(string $namespace, string $name, string $path, string $routeName): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            use Nelmio\\ApiDocBundle\\Attribute\\Model;
            use OpenApi\\Attributes as OA;
            use Symfony\\Component\\HttpFoundation\\JsonResponse;
            use Symfony\\Component\\HttpKernel\\Attribute\\AsController;
            use Symfony\\Component\\HttpKernel\\Attribute\\MapRequestPayload;
            use Symfony\\Component\\Routing\\Attribute\\Route;

            #[AsController]
            final readonly class {$name}Controller
            {
                public function __construct(
                    private {$name}Handler \$handler,
                ) {
                }

                #[OA\\Post(summary: 'What the endpoint does, in one sentence for whoever reads the API description.')]
                #[Route('{$path}', name: '{$routeName}', methods: ['POST'])]
                #[OA\\Response(
                    response: 200,
                    description: 'The output of {$name}.',
                    content: new OA\\JsonContent(ref: new Model(type: {$name}Output::class)),
                )]
                public function __invoke(#[MapRequestPayload] {$name} \$input): JsonResponse
                {
                    return new JsonResponse((\$this->handler)(\$input));
                }
            }

            PHP;
    }

    private function tool(string $namespace, string $name, string $toolName): string
    {
        return <<<PHP
            <?php

            declare(strict_types=1);

            namespace {$namespace};

            use App\\Shared\\Infrastructure\\Mcp\\ToolInput;
            use Mcp\\Capability\\Attribute\\McpTool;
            use Mcp\\Schema\\ToolAnnotations;

            #[McpTool(
                name: '{$toolName}',
                description: 'What the tool does, for the model that picks it.',
                annotations: new ToolAnnotations(readOnlyHint: true, openWorldHint: false),
            )]
            final readonly class {$name}Tool
            {
                public function __construct(
                    private {$name}Handler \$handler,
                    private ToolInput \$input,
                ) {
                }

                public function __invoke(): {$name}Output
                {
                    return (\$this->handler)(\$this->input->validated(new {$name}()));
                }
            }

            PHP;
    }

    /**
     * @return list<string> lower-case words, keeping acronyms together ("ExportCSVFile" gives export, csv, file)
     */
    private function words(string $name): array
    {
        $words = \preg_split('/(?<=[a-z0-9])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', $name);

        return \array_map(\mb_strtolower(...), false === $words ? [$name] : $words);
    }
}
