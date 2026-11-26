<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;

        return [
            'id' => $this->id,

            'quiz_id' => $this->quiz_id,

            'question_text' => $this->question_text,

            'type' => $this->type,

            'points' => $this->points,

            'position' => $this->position,

            'explanation' => $this->when(
                $isAdmin,
                $this->explanation
            ),

            'options' => OptionResource::collection(
                $this->whenLoaded('options')
            ),

            'created_at' => $this->created_at,

            'updated_at' => $this->updated_at,
        ];
    }
}
