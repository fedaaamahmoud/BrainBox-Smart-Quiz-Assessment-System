<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttemptAnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isFinalized = $this->relationLoaded('attempt')
            && $this->attempt->status !== 'in_progress';

        return [
            'id' => $this->id,
            'question_id' => $this->question_id,

            'selected_options' => OptionResource::collection(
                $this->whenLoaded('selectedOptions')
            ),

            'points_awarded' => $this->when(
                $isFinalized,
                $this->points_awarded
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
