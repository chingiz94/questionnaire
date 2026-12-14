<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Services\Period;

use App\Services\PollService;
class PollRequest extends FormRequest {
public function rules():array{
return [
'title'=>'required|string|min:3|max:255','description'=>'required|string|max:2000',
'category_id'=>'required|integer|exists:categories,id','status'=>'prohibited',
'starts_at'=>'nullable|date_format:Y-m-d\TH:i',
'ends_at'=>['nullable','date_format:Y-m-d\TH:i',Rule::when($this->filled('starts_at'),'after:starts_at')],
...PollService::rules()
];
}
}
