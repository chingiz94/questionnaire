<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Services\Period;
class TokenRequest extends FormRequest {
public function rules():array{return ['name'=>'required|string|max:64'];}
}
