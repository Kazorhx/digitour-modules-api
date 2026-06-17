<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::connection('digitour_db')->statement("
            CREATE OR REPLACE VIEW v_tourist_rankings AS
            SELECT
                t.id AS tourist_id,
                t.nickname AS tourist_nickname,
                t.code AS tourist_code,

                CAST(FLOOR(
                    COALESCE(SUM(
                        CASE
                            WHEN YEAR(a.created_at) = YEAR(CURDATE())
                                THEN a.points * 1.0

                            WHEN YEAR(a.created_at) = YEAR(CURDATE()) - 1
                                THEN a.points * 0.8

                            WHEN YEAR(a.created_at) = YEAR(CURDATE()) - 2
                                THEN a.points * 0.6

                            WHEN YEAR(a.created_at) = YEAR(CURDATE()) - 3
                                THEN a.points * 0.4

                            WHEN YEAR(a.created_at) = YEAR(CURDATE()) - 4
                                THEN a.points * 0.2

                            ELSE 0
                        END
                    ), 0)
                ) AS UNSIGNED) AS ranking_points

            FROM tourists t

            LEFT JOIN assignments a
                ON a.tourist_id = t.id
                AND a.softdeleted = 0
                AND a.points > 0
                AND a.assignment_type_id IN (1, 2, 3, 4)
                AND YEAR(a.created_at) >= YEAR(CURDATE()) - 4

            WHERE t.softdeleted = 0

            GROUP BY
                t.id,
                t.nickname,
                t.code
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::connection('digitour_db')->statement("
            DROP VIEW IF EXISTS v_tourist_rankings
        ");
    }
};