<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Services\Period;
class StatusRequest extends FormRequest {public function rules():array{return ['status'=>'required|in:published,closed'];}}
