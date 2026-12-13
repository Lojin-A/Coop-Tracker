<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlacementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'student_id'     => $this->student_id,
            'supervisor_id'  => $this->supervisor_id,
            'required_weeks' => $this->required_weeks,
            'student_name'   => $this->student->name,
            'phone'            => $this->student->phone,
            'telegram_chat_id' => $this->student->telegram_chat_id,
            'company_name'   => $this->company->name,
            'supervisor_name'  => $this->supervisor?->name,
            'supervisor_email' => $this->supervisor?->email,
            'start_date'     => $this->start_date,
            'end_date'       => $this->end_date,
            'status'         => $this->status,
        ];
    }
}