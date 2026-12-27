<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ads as records of their own (0.3.0): one row an ad, its daily counts, where its card was placed by hand,
 * and which of the five slots of 0.2.0 were brought over.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adplacr_ads', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->boolean('live')->default(false);
            $table->string('area', 16);
            $table->jsonb('data');
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->timestampsTz();
            $table->index(['live', 'area']);
        });

        Schema::create('adplacr_counts', function (Blueprint $table): void {
            $table->unsignedBigInteger('ad_id');
            $table->string('version', 1);
            $table->date('day');
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->primary(['ad_id', 'day', 'version']);
            $table->index('day');
        });

        Schema::create('adplacr_cards', function (Blueprint $table): void {
            $table->string('item_id', 64);
            $table->string('card_id', 64);
            $table->unsignedBigInteger('ad_id')->index();
            $table->string('region', 64)->nullable();
            $table->string('theme', 64)->nullable();
            $table->primary(['item_id', 'card_id']);
        });

        Schema::create('adplacr_moved', function (Blueprint $table): void {
            $table->unsignedSmallInteger('slot')->primary();
            $table->unsignedBigInteger('ad_id');
        });
    }
};
