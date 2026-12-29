<?php

use App\Services\JobTitleNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_offers', fn (Blueprint $table) => $table->string('normalized_title')->nullable()->index());
        $normalizer = new JobTitleNormalizer;
        DB::table('job_offers')->select(['id', 'title'])->orderBy('id')->chunkById(500, function ($offers) use ($normalizer) {
            foreach ($offers as $offer) {
                DB::table('job_offers')->where('id', $offer->id)->update(['normalized_title' => $normalizer->normalize($offer->title)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('job_offers', function (Blueprint $table) {
            $table->dropIndex(['normalized_title']);
            $table->dropColumn('normalized_title');
        });
    }
};
