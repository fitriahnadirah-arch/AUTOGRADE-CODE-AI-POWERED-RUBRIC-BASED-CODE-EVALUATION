<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGradesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'submission_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'score'         => ['type' => 'FLOAT', 'null' => true],
            'feedback'      => ['type' => 'TEXT', 'null' => true],

            // 🔹 Add this for detailed rubric breakdown
            'criteria_scores' => [
                'type' => 'TEXT',
                'null' => true,
                'comment' => 'JSON-encoded AI rubric breakdown'
            ],

            'graded_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('submission_id', 'submissions', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('grades');
    }

    public function down()
    {
        $this->forge->dropTable('grades');
    }
}
