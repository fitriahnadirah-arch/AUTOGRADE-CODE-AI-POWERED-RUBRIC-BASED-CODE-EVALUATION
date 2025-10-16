<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSubmissionsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],

            // Associations
            'lecturer_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'course_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'assessment_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],

            // Submission metadata
            'group_members' => [
                'type' => 'TEXT',
                'null' => true,
                'comment' => 'JSON array of student IDs or names in a group',
            ],
            'filename' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'uploaded_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],

            // Extracted content
            'text_extracted' => [
                'type' => 'LONGTEXT',
                'null' => true,
                'comment' => 'Text extracted from source file or PDF (with OCR)',
            ],
            'image_paths' => [
                'type' => 'LONGTEXT',
                'null' => true,
                'comment' => 'JSON array of image paths extracted from PDF pages',
            ],

            // AI grading results
            'ai_score' => [
                'type'       => 'FLOAT',
                'null'       => true,
                'comment'    => 'Overall AI evaluation score',
            ],
            'ai_feedback' => [
                'type' => 'LONGTEXT',
                'null' => true,
                'comment' => 'Detailed AI feedback and summary comments',
            ],
            'criteria_scores' => [
                'type' => 'LONGTEXT',
                'null' => true,
                'comment' => 'JSON-encoded rubric criteria breakdown from AI grading',
            ],
            'graded_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        // Primary key
        $this->forge->addKey('id', true);

        // Foreign keys
        $this->forge->addForeignKey('lecturer_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('course_id', 'courses', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('assessment_id', 'assessments', 'id', 'CASCADE', 'CASCADE');

        // Create the table
        $this->forge->createTable('submissions');
    }

    public function down()
    {
        $this->forge->dropTable('submissions');
    }
}
