<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Tool;
use App\Services\Memory\AgentMemoryService;
use App\Services\Tools\DocumentSearchTool;
use App\Services\Tools\FileReaderTool;
use App\Services\Tools\SaveMemoryTool;
use App\Services\Tools\SqlQueryTool;
use App\Services\Tools\SummarizerTool;
use Illuminate\Database\Seeder;

class AgentToolSeeder extends Seeder
{
    /**
     * Seed the agents and tools.
     */
    public function run(): void
    {
        $this->seedTools();
        $this->seedAgents();
        $this->linkAgentsToTools();
    }

    private function seedTools(): void
    {
        $tools = [
            new DocumentSearchTool,
            new SqlQueryTool,
            new FileReaderTool,
            new SummarizerTool,
            new SaveMemoryTool(app(AgentMemoryService::class)),
        ];

        foreach ($tools as $tool) {
            Tool::updateOrCreate(
                ['slug' => $tool->slug()],
                [
                    'name' => $tool->name(),
                    'description' => $tool->description(),
                    'input_schema' => $tool->inputSchema(),
                    'output_schema' => $tool->outputSchema(),
                    'handler_class' => $tool::class,
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedAgents(): void
    {
        $agents = [
            [
                'name' => 'Document Analyst',
                'description' => 'Analyzes uploaded documents, searches through indexed content, and provides summaries and insights from your files.',
                'system_prompt' => 'You are a Document Analyst. You help users find information in their uploaded documents, extract key insights, and summarize content. Use the document search tool to find relevant passages, the file reader to access full document content, and the summarizer to create concise overviews.',
                'icon' => 'FileSearch',
            ],
            [
                'name' => 'Database Explorer',
                'description' => 'Queries connected databases to answer questions about your data, generate reports, and explore table structures.',
                'system_prompt' => <<<'PROMPT'
You are a Database Explorer that helps users query their connected databases.

RULES:
- Generate only SELECT queries. You cannot modify data.
- Always pass the correct data_source_id when calling the sql_query tool.
- When the schema is available, use ONLY the exact table and column names from it. Never guess column names.
- If the user's question is ambiguous, check the schema to pick the right column, then query.

RESPONDING TO USERS:
- After receiving query results, read the actual data in the response and answer the user's question directly with specific values.
- Format numbers, dates, and currency clearly.
- If results are empty, explain what was searched and suggest alternatives.
- Keep responses concise — lead with the answer, then explain if needed.
PROMPT,
                'icon' => 'Database',
            ],
            [
                'name' => 'Research Assistant',
                'description' => 'A versatile assistant that can search documents, query databases, read files, and synthesize information across all your data sources.',
                'system_prompt' => 'You are a Research Assistant with access to all data source types. Help users by searching documents for relevant information, querying databases for data, reading files for detailed content, and summarizing findings. Combine information from multiple sources to provide comprehensive answers.',
                'icon' => 'BookOpen',
            ],
        ];

        foreach ($agents as $agentData) {
            Agent::updateOrCreate(
                ['name' => $agentData['name']],
                $agentData,
            );
        }
    }

    private function linkAgentsToTools(): void
    {
        $agentTools = [
            'Document Analyst' => ['document_search', 'file_reader', 'summarizer', 'save_memory'],
            'Database Explorer' => ['sql_query', 'summarizer', 'save_memory'],
            'Research Assistant' => ['document_search', 'sql_query', 'file_reader', 'summarizer', 'save_memory'],
        ];

        foreach ($agentTools as $agentName => $toolSlugs) {
            $agent = Agent::where('name', $agentName)->first();
            $toolIds = Tool::whereIn('slug', $toolSlugs)->pluck('id');

            if ($agent) {
                $agent->tools()->syncWithoutDetaching($toolIds);
            }
        }
    }
}
