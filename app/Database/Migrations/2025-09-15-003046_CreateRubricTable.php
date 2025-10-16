<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRubricsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true
            ],
            'assessment_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true
            ],
            'section' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'comment'    => 'Contoh: RUBRIC QUESTION 1 / RUBRIC QUESTION 2'
            ],
            'criteria' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false
            ],
            'scales' => [
                'type' => 'JSON',
                'null' => true,
                'comment' => '{"Excellent":"description","Proficient":"description"}'
            ],
            'marks' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('assessment_id', 'assessments', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('rubrics');
    }

    public function down()
    {
        $this->forge->dropTable('rubrics');
    }
}
