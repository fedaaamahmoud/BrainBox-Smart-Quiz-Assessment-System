<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuizResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'title' => $this->title,

            'description' => $this->description,

            'duration_minutes' => $this->duration_minutes,

            'max_attempts' => $this->max_attempts,

            'pass_percentage' => $this->pass_percentage,

            'status' => $this->status,

            'available_from' => $this->available_from,

            'available_until' => $this->available_until,

            'shuffle_questions' => $this->shuffle_questions,

            'questions_count' => $this->whenCounted('questions'),

            'creator' => $this->whenLoaded('creator', function () {
                return [
                    'id' => $this->creator->id,
                    'name' => $this->creator->name,
                ];
            }),

            'created_at' => $this->created_at,

            'updated_at' => $this->updated_at,
        ];
    }
}