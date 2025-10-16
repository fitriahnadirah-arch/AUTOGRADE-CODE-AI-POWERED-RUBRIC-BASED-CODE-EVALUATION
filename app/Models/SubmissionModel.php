<?php

namespace App\Models;

use CodeIgniter\Model;

class SubmissionModel extends Model
{
    protected $table = 'submissions';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'lecturer_id',
        'course_id',
        'assessment_id',
        'group_members',
        'filename',
        'uploaded_at',
        'text_extracted',
        'image_paths',
        'ai_score',
        'ai_feedback',
        'criteria_scores',
        'graded_at',
    ];

    protected $useTimestamps = false;

    /**
     * Get all submissions joined with related course and assessment data.
     */
    public function getSubmissionsWithDetails()
    {
        return $this->select(
                'submissions.*, 
                 courses.course_name, 
                 courses.course_code, 
                 assessments.title AS assessment_title'
            )
            ->join('courses', 'courses.id = submissions.course_id', 'left')
            ->join('assessments', 'assessments.id = submissions.assessment_id', 'left')
            ->orderBy('uploaded_at', 'DESC')
            ->findAll();
    }

    /**
     * Decode stored image paths JSON.
     */
    public function getImagePaths($submission)
    {
        if (empty($submission['image_paths'])) {
            return [];
        }

        return json_decode($submission['image_paths'], true) ?? [];
    }

    /**
     * Decode stored group members JSON.
     */
    public function getGroupMembers($submission)
    {
        if (empty($submission['group_members'])) {
            return [];
        }

        return json_decode($submission['group_members'], true) ?? [];
    }

    /**
     * Decode rubric scores JSON.
     */
    public function getCriteriaScores($submission)
    {
        if (empty($submission['criteria_scores'])) {
            return [];
        }

        return json_decode($submission['criteria_scores'], true) ?? [];
    }
}
