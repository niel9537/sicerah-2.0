<?php

use App\Services\PlanningFinanceChecks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $validator = app(PlanningFinanceChecks::class);
        DB::table('planning_documents')->where('family', 'rkpd')->orderBy('id')->each(function ($document) use ($validator) {
            DB::transaction(function () use ($document, $validator) {
                $issues = $validator->issues($document->id);
                $report = json_decode($document->reconciliation ?? '{}', true, flags: JSON_THROW_ON_ERROR);
                $checks = ['hierarchy_total_difference', 'financial_rate_difference'];
                DB::table('planning_validation')->where('document_id', $document->id)->whereIn('code', $checks)->delete();
                foreach (array_chunk($issues, 400) as $chunk) {
                    DB::table('planning_validation')->insert($chunk);
                }
                $report['issues'] = DB::table('planning_validation')->where('document_id', $document->id)
                    ->groupBy('code')->selectRaw('code, COUNT(*) as total')->pluck('total', 'code')->all();
                DB::table('planning_documents')->where('id', $document->id)->update([
                    'status' => $report['issues'] ? 'review' : 'reconciled',
                    'reconciliation' => json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ]);
            });
        });
    }

    public function down(): void
    {
        // The validation findings remain part of each document's audit history.
    }
};
