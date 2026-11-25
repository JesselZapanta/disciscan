<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class StudentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_number' => $this->id_number,
            'firstname' => $this->firstname,
            'middlename' => $this->middlename,
            'lastname' => $this->lastname,
            'extension' => $this->extension,
            'name' => $this->full_name,
            'contact_no' => $this->contact_no,
            'program_and_year' => $this->program_and_year,
            'academic_year_id' => $this->academic_year_id,
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'status' => $this->non_compliant_count === null
                ? null
                : ($this->non_compliant_count > 0 ? 'Non-compliant' : 'Resolved'),
            'last_scanned_at' => $this->last_scanned_at?->toIso8601String(),
            'last_log_type' => $this->last_log_type,
            'last_violation_at' => $this->last_violation_at
                ? Carbon::parse($this->last_violation_at)->toIso8601String()
                : null,
            'created_at' => $this->created_at,
        ];
    }
}
