<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddReportbroTemplateToReportTemplates extends Migration
{
    public function up()
    {
        $this->forge->addColumn('report_templates', [
            'reportbro_template' => [
                'type' => 'LONGTEXT',
                'null' => true,
                'after' => 'content_blocks',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('report_templates', 'reportbro_template');
    }
}
