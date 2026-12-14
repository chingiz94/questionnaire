<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Services\Period;
class LoginRequest extends FormRequest {
public function rules():array {return ['login'=>'required|string|max:255','password'=>'required|string|max:1024'];}
}
